<?php

namespace Tzsmm\NextBlade\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InitCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'next-blade:init
        {--force : Overwrite existing frontend directory}';

    /**
     * The console command description.
     */
    protected $description = 'Scaffold a Next.js frontend directory pre-configured for Laravel Blade compilation.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $frontendPath = config('next-blade.frontend_path', base_path('frontend'));

        if (File::isDirectory($frontendPath) && !$this->option('force')) {
            $this->warn("Frontend directory already exists at: {$frontendPath}");
            $this->info("Use --force to overwrite, or configure 'frontend_path' in config/next-blade.php");
            return self::FAILURE;
        }

        // Publish config
        $this->call('vendor:publish', [
            '--tag' => 'next-blade-config',
            '--force' => true,
        ]);

        // Copy frontend stubs
        $stubsPath = dirname(__DIR__, 2) . '/stubs/frontend';

        if (!File::isDirectory($stubsPath)) {
            $this->error('Frontend stubs not found. Package may be incorrectly installed.');
            return self::FAILURE;
        }

        if (!File::isDirectory($frontendPath)) {
            File::makeDirectory($frontendPath, 0755, true);
        }

        File::copyDirectory($stubsPath, $frontendPath);

        $this->newLine();
        $this->info('Frontend directory scaffolded at: ' . $frontendPath);
        $this->newLine();
        $this->line('Next steps:');
        $this->line('  1. cd frontend');
        $this->line('  2. npm install');
        $this->line('  3. npm run dev        (start development server)');
        $this->line('  4. npm run build      (build and sync to Laravel)');
        $this->newLine();
        $this->line('Or from the Laravel root:');
        $this->line('  php artisan next-blade:build --npm');
        $this->newLine();

        return self::SUCCESS;
    }
}
