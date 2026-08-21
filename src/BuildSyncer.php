<?php

namespace Tzsmm\NextBlade;

use Illuminate\Support\Facades\File;

class BuildSyncer
{
    protected array $config;
    protected HtmlToBladeCompiler $compiler;
    protected int $filesCopied = 0;
    protected int $htmlCompiled = 0;

    public function __construct(array $config, HtmlToBladeCompiler $compiler)
    {
        $this->config = $config;
        $this->compiler = $compiler;
    }

    /**
     * Run the full sync pipeline:
     * 1. Clean the views target directory
     * 2. Process all files from the Next.js out/ directory
     * 3. Copy assets to public/, compile HTML to Blade in views/
     * 4. Ensure subfolder index copies for Laravel view resolution
     * 5. Clean stale HTML/txt from public/
     */
    public function sync(): array
    {
        $outDir = $this->config['out_dir'] ?? base_path('frontend/out');
        $viewsSubdir = $this->config['views_subdir'] ?? 'frontend';
        $viewsDir = resource_path("views/{$viewsSubdir}");
        $publicDir = public_path();

        if (!File::isDirectory($outDir)) {
            return [
                'success' => false,
                'error' => "Next.js output directory not found: {$outDir}. Run 'next build' first.",
            ];
        }

        // 1. Clean views target
        if (File::isDirectory($viewsDir)) {
            File::deleteDirectory($viewsDir);
        }
        File::makeDirectory($viewsDir, 0755, true);

        // 2. Process the build output
        $this->processBuildOutput($outDir, $publicDir, $viewsDir);

        // 3. Ensure subfolder indexes
        $this->ensureFolderIndexes($viewsDir);

        // 4. Clean stale HTML/txt from public root
        $this->cleanPublicRoot($publicDir);

        // 5. Clear compiled views cache
        $this->clearCompiledViews();

        return [
            'success' => true,
            'files_copied' => $this->filesCopied,
            'html_compiled' => $this->htmlCompiled,
        ];
    }

    /**
     * Process the Next.js build output directory.
     * - _next/ and other asset dirs go to public/
     * - .html files get compiled to Blade and placed in views/
     * - Other static files (images, fonts) go to public/
     */
    protected function processBuildOutput(string $src, string $destPublic, string $destViews): void
    {
        $entries = File::files($src);
        $dirs = File::directories($src);
        $publicAssetDirs = $this->config['public_asset_dirs'] ?? ['_next'];
        $protectedFiles = $this->config['protected_files'] ?? ['index.php', '.htaccess'];

        // Process directories
        foreach ($dirs as $dirPath) {
            $dirName = basename($dirPath);

            if (in_array($dirName, $publicAssetDirs)) {
                // Asset directory → copy to public/
                $this->copyRecursive($dirPath, "{$destPublic}/{$dirName}", false);
            } else {
                // Page directory → copy to views/ (HTML files get compiled)
                $this->copyRecursive($dirPath, "{$destViews}/{$dirName}", true);

                // Clean matching folder from public if it exists
                $publicFolder = "{$destPublic}/{$dirName}";
                if (File::isDirectory($publicFolder)) {
                    File::deleteDirectory($publicFolder);
                }
            }
        }

        // Process root-level files
        foreach ($entries as $file) {
            $fileName = $file->getFilename();

            if (in_array($fileName, $protectedFiles)) {
                continue;
            }

            if ($file->getExtension() === 'html' || $file->getExtension() === 'txt') {
                // Page file → goes to views/
                $destPath = "{$destViews}/{$fileName}";

                if ($file->getExtension() === 'html') {
                    $html = File::get($file->getPathname());
                    $compiled = $this->compiler->compile($html);
                    File::put($destPath, $compiled);
                    $this->htmlCompiled++;
                } else {
                    File::copy($file->getPathname(), $destPath);
                }
                $this->filesCopied++;

                // Delete matching file from public
                $publicFile = "{$destPublic}/{$fileName}";
                if (File::exists($publicFile)) {
                    File::delete($publicFile);
                }
            } else {
                // Static asset → goes to public/
                File::copy($file->getPathname(), "{$destPublic}/{$fileName}");
                $this->filesCopied++;
            }
        }
    }

    /**
     * Recursively copy a directory. If $compileHtml is true,
     * HTML files are compiled through the Blade compiler.
     */
    protected function copyRecursive(string $src, string $dest, bool $compileHtml): void
    {
        if (!File::isDirectory($dest)) {
            File::makeDirectory($dest, 0755, true);
        }

        $entries = scandir($src);

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $srcPath = "{$src}/{$entry}";
            $destPath = "{$dest}/{$entry}";

            if (is_dir($srcPath)) {
                $this->copyRecursive($srcPath, $destPath, $compileHtml);
            } else {
                if ($compileHtml && str_ends_with($entry, '.html')) {
                    $html = File::get($srcPath);
                    $compiled = $this->compiler->compile($html);
                    File::put($destPath, $compiled);
                    $this->htmlCompiled++;
                } else {
                    File::copy($srcPath, $destPath);
                }
                $this->filesCopied++;
            }
        }
    }

    /**
     * For each .html file in views/, create a subfolder with an index.html copy.
     * This allows Laravel to resolve views as both `frontend.page` and `frontend.page.index`.
     */
    protected function ensureFolderIndexes(string $dir): void
    {
        $entries = scandir($dir);

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = "{$dir}/{$entry}";

            if (is_dir($fullPath)) {
                $this->ensureFolderIndexes($fullPath);
            } elseif (
                str_ends_with($entry, '.html') &&
                $entry !== 'index.html' &&
                $entry !== '404.html' &&
                $entry !== '_not-found.html'
            ) {
                $routeName = str_replace('.html', '', $entry);
                $routeFolder = "{$dir}/{$routeName}";

                if (!File::isDirectory($routeFolder)) {
                    File::makeDirectory($routeFolder, 0755, true);
                }

                File::copy($fullPath, "{$routeFolder}/index.html");
            }
        }
    }

    /**
     * Remove stale .html and .txt files from public/ root
     * that should be served through Laravel views instead.
     */
    protected function cleanPublicRoot(string $publicDir): void
    {
        $protectedFiles = $this->config['protected_files'] ?? [];

        foreach (File::files($publicDir) as $file) {
            $name = $file->getFilename();
            $ext = $file->getExtension();

            if (in_array($ext, ['html', 'txt']) && !in_array($name, $protectedFiles)) {
                File::delete($file->getPathname());
            }
        }
    }

    /**
     * Clear Laravel's compiled views cache so fresh Blade templates are compiled.
     */
    protected function clearCompiledViews(): void
    {
        $compiledPath = config('view.compiled', storage_path('framework/views'));

        if (File::isDirectory($compiledPath)) {
            foreach (File::files($compiledPath) as $file) {
                File::delete($file->getPathname());
            }
        }
    }
}
