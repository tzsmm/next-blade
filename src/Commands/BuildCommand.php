<?php

namespace Tzsmm\NextBlade\Commands;

use Illuminate\Console\Command;
use Tzsmm\NextBlade\BuildSyncer;

class BuildCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'next-blade:build
        {--npm : Also run npm run build in the frontend directory before syncing}
        {--fresh : Clear compiled views cache before building}';

    /**
     * The console command description.
     */
    protected $description = 'Compile Next.js static export into Laravel Blade templates and sync to views/public directories.';

    /**
     * Execute the console command.
     */
    public function handle(BuildSyncer $syncer): int
    {
        $frontendPath = config('next-blade.frontend_path', base_path('frontend'));

        // Optionally run npm build first
        if ($this->option('npm')) {
            $this->info('Running npm run build in frontend directory...');

            $process = proc_open(
                'npm run build',
                [
                    0 => STDIN,
                    1 => STDOUT,
                    2 => STDERR,
                ],
                $pipes,
                $frontendPath
            );

            if (is_resource($process)) {
                $exitCode = proc_close($process);
                if ($exitCode !== 0) {
                    $this->error('npm run build failed with exit code: ' . $exitCode);
                    return self::FAILURE;
                }
            } else {
                $this->error('Could not start npm process. Make sure Node.js is installed.');
                return self::FAILURE;
            }
        }

        // Optionally clear compiled views
        if ($this->option('fresh')) {
            $this->call('view:clear');
        }

        $this->info('Syncing Next.js static export into Laravel...');

        $result = $syncer->sync();

        if (!$result['success']) {
            $this->error($result['error']);
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Done! Build synced to Laravel.');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Files copied', $result['files_copied']],
                ['HTML pages compiled to Blade', $result['html_compiled']],
            ]
        );

        return self::SUCCESS;
    }
}
