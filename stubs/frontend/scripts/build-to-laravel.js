/**
 * NextBlade — Build-to-Laravel Sync Script (Node.js)
 *
 * This script is the Node.js companion to the `php artisan next-blade:build` command.
 * It runs after `next build` and prepares the static HTML export for Laravel's Blade compiler,
 * then syncs everything into the correct Laravel directory structure.
 *
 * What it does:
 *   - Escapes non-Blade @ symbols (@context, @type in JSON-LD) → @@context, @@type
 *   - Decodes HTML entities inside Blade expressions ({{ }}, {!! !!}, @directive())
 *   - Copies HTML files to resources/views/frontend/
 *   - Copies static assets (_next/, images, etc.) to public/
 *
 * What it does NOT do:
 *   - No SEO injection — write {{ $title }}, {{ $meta_description }}, etc. directly in your Next.js components
 *   - No favicon replacement — use Blade variables in your layout.tsx
 *   - No schema injection — use @if/@endif in your components
 *
 * Laravel's Blade compiler handles ALL variable compilation natively.
 * You can use any Blade syntax: {{ }}, {!! !!}, @if, @foreach, @include, etc.
 *
 * Usage:
 *   npm run build        (runs next build && node scripts/build-to-laravel.js)
 *   npm run sync         (runs only the sync step without rebuilding)
 *
 * You can also use the PHP artisan command instead:
 *   php artisan next-blade:build
 *   php artisan next-blade:build --npm   (runs npm build + sync in one step)
 */

const fs = require('fs');
const path = require('path');

const outDir = path.join(__dirname, '..', 'out');
const laravelPublicDir = path.join(__dirname, '..', '..', 'public');
const laravelViewsDir = path.join(__dirname, '..', '..', 'resources', 'views', 'frontend');

if (!fs.existsSync(outDir)) {
  console.error('Error: "out" directory not found. Please run next build first.');
  process.exit(1);
}

// 1. Clean views target
if (fs.existsSync(laravelViewsDir)) {
  fs.rmSync(laravelViewsDir, { recursive: true, force: true });
}
fs.mkdirSync(laravelViewsDir, { recursive: true });

function decodeHtmlEntities(str) {
  return str
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#x27;/g, "'")
    .replace(/&#39;/g, "'");
}

/**
 * Prepare HTML for Laravel's Blade compiler.
 *
 * This function does NOT inject any variables. Users write Blade syntax
 * directly in their Next.js components ({{ $title }}, @if($user), etc.)
 * and Laravel compiles them natively.
 *
 * This only handles two things:
 * 1. Escape non-Blade @ symbols so JSON-LD @context/@type don't crash Blade
 * 2. Decode HTML entities that Next.js encodes inside Blade expressions
 */
function processHtmlForBlade(html) {
  // 1. Escape non-Blade @ symbols (like @context, @type, @id in JSON-LD)
  //    Known Blade directives are preserved, everything else becomes @@
  html = html.replace(/(?<=^|[\s()\[\]{}\x27",;:])@(?!if\b|else\b|elseif\b|endif\b|auth\b|elseauth\b|endauth\b|guest\b|endguest\b|unless\b|endunless\b|isset\b|endisset\b|empty\b|endempty\b|switch\b|case\b|default\b|endswitch\b|foreach\b|endforeach\b|for\b|endfor\b|forelse\b|endforelse\b|while\b|endwhile\b|break\b|continue\b|include\b|includeIf\b|includeWhen\b|includeFirst\b|extends\b|section\b|endsection\b|yield\b|show\b|parent\b|stack\b|push\b|endpush\b|prepend\b|endprepend\b|once\b|endonce\b|php\b|endphp\b|json\b|js\b|class\b|style\b|checked\b|selected\b|disabled\b|readonly\b|required\b|error\b|enderror\b|vite\b|env\b|production\b|endproduction\b|props\b|aware\b|can\b|cannot\b|endcan\b|endcannot\b|hasSection\b|sectionMissing\b|csrf\b|method\b|dd\b|dump\b|verbatim\b|endverbatim\b|component\b|endcomponent\b|slot\b|endslot\b)([a-zA-Z_]+)/g, '@@$1');

  // 2. Decode HTML entities inside {{ ... }} expressions
  //    Next.js encodes quotes as &#x27; and &quot; which break PHP syntax
  html = html.replace(/\{\{\s*(.*?)\s*\}\}/gs, (match, p1) => {
    return '{{ ' + decodeHtmlEntities(p1) + ' }}';
  });

  // 3. Decode HTML entities inside {!! ... !!} raw expressions
  html = html.replace(/\{!!\s*(.*?)\s*!!\}/gs, (match, p1) => {
    return '{!! ' + decodeHtmlEntities(p1) + ' !!}';
  });

  // 4. Decode HTML entities inside @directive(...) arguments
  html = html.replace(/@([a-zA-Z_]+)\s*\((.*?)\)/gs, (match, p1, p2) => {
    return '@' + p1 + '(' + decodeHtmlEntities(p2) + ')';
  });

  return html;
}

// 2. Main copy logic
function processBuildOutput(src, destPublic, destViews) {
  const entries = fs.readdirSync(src, { withFileTypes: true });

  for (const entry of entries) {
    const srcPath = path.join(src, entry.name);

    if (entry.isDirectory()) {
      if (entry.name === '_next') {
        copyRecursive(srcPath, path.join(destPublic, entry.name));
      } else {
        copyRecursive(srcPath, path.join(destViews, entry.name));
        const publicFolder = path.join(destPublic, entry.name);
        if (fs.existsSync(publicFolder)) {
          fs.rmSync(publicFolder, { recursive: true, force: true });
        }
      }
    } else {
      if (entry.name === 'index.php' || entry.name === '.htaccess') continue;

      if (entry.name.endsWith('.html') || entry.name.endsWith('.txt')) {
        const destPath = path.join(destViews, entry.name);
        const parentDir = path.dirname(destPath);
        if (!fs.existsSync(parentDir)) fs.mkdirSync(parentDir, { recursive: true });

        if (entry.name.endsWith('.html')) {
          let html = fs.readFileSync(srcPath, 'utf8');
          html = processHtmlForBlade(html);
          fs.writeFileSync(destPath, html, 'utf8');
        } else {
          fs.copyFileSync(srcPath, destPath);
        }

        const publicFile = path.join(destPublic, entry.name);
        if (fs.existsSync(publicFile)) fs.unlinkSync(publicFile);
      } else {
        fs.copyFileSync(srcPath, path.join(destPublic, entry.name));
      }
    }
  }
}

function copyRecursive(src, dest) {
  if (!fs.existsSync(dest)) fs.mkdirSync(dest, { recursive: true });

  const entries = fs.readdirSync(src, { withFileTypes: true });

  for (const entry of entries) {
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);

    if (entry.isDirectory()) {
      copyRecursive(srcPath, destPath);
    } else {
      if (entry.name.endsWith('.html')) {
        let html = fs.readFileSync(srcPath, 'utf8');
        html = processHtmlForBlade(html);
        fs.writeFileSync(destPath, html, 'utf8');
      } else {
        fs.copyFileSync(srcPath, destPath);
      }
    }
  }
}

console.log('📦 Syncing Next.js static build into Laravel...');
processBuildOutput(outDir, laravelPublicDir, laravelViewsDir);

// 3. Ensure subfolder indexes
function ensureFolderIndexes(dir) {
  const entries = fs.readdirSync(dir, { withFileTypes: true });
  for (const entry of entries) {
    const fullPath = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      ensureFolderIndexes(fullPath);
    } else if (
      entry.name.endsWith('.html') &&
      entry.name !== 'index.html' &&
      entry.name !== '404.html' &&
      entry.name !== '_not-found.html'
    ) {
      const routeName = entry.name.replace('.html', '');
      const routeFolder = path.join(dir, routeName);
      if (!fs.existsSync(routeFolder)) fs.mkdirSync(routeFolder, { recursive: true });
      fs.copyFileSync(fullPath, path.join(routeFolder, 'index.html'));
    }
  }
}

ensureFolderIndexes(laravelViewsDir);

// 4. Clean stale HTML/txt from public root
const publicFiles = fs.readdirSync(laravelPublicDir);
for (const file of publicFiles) {
  if ((file.endsWith('.html') || file.endsWith('.txt')) && file !== 'robots.txt' && file !== 'sitemap.xml') {
    const filePath = path.join(laravelPublicDir, file);
    if (fs.existsSync(filePath)) fs.unlinkSync(filePath);
  }
}

console.log('✅ Next.js frontend synced to Laravel! Blade compiler will handle all variables.');
