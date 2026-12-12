<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Fails when public/build is missing or stale: every Vite entry point listed
 * in vite.config.js must be in public/build/manifest.json, and every file the
 * manifest names must exist. public/build is gitignored, so a deploy that
 * skips `npm run build` keeps an old manifest, and any page using an entry
 * added since (e.g. resources/js/editor.js) fails with
 * "Unable to locate file in Vite manifest". Run after every build (deploy.sh).
 */
class VerifyAssets extends Command
{
    protected $signature = 'assets:verify';

    protected $description = 'Check that the built front-end assets (public/build) match vite.config.js';

    public function handle(): int
    {
        $manifestPath = public_path('build/manifest.json');
        if (! is_file($manifestPath)) {
            $this->error('public/build/manifest.json is missing. Run: npm ci && npm run build');

            return self::FAILURE;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest)) {
            $this->error('public/build/manifest.json is not valid JSON. Run: npm run build');

            return self::FAILURE;
        }

        $problems = [];
        foreach ($this->entryPoints() as $entry) {
            if (! isset($manifest[$entry])) {
                $problems[] = "{$entry} is not in the manifest (the build is older than this code)";
            }
        }
        foreach ($manifest as $source => $chunk) {
            foreach (array_merge([$chunk['file'] ?? null], $chunk['css'] ?? []) as $file) {
                if ($file !== null && ! is_file(public_path('build/' . $file))) {
                    $problems[] = "public/build/{$file} (for {$source}) is missing";
                }
            }
        }

        if ($problems) {
            foreach ($problems as $problem) {
                $this->error($problem);
            }
            $this->line('Fix: npm ci && npm run build (on the server, or build locally and upload all of public/build/).');

            return self::FAILURE;
        }

        $this->info('Front-end assets OK: ' . count($this->entryPoints()) . ' entry points built, all files present.');

        return self::SUCCESS;
    }

    /** The `input: [...]` list of vite.config.js. */
    private function entryPoints(): array
    {
        $config = (string) @file_get_contents(base_path('vite.config.js'));
        if (! preg_match('/input:\s*\[([^\]]*)\]/', $config, $m)) {
            return [];
        }
        preg_match_all('/[\'"]([^\'"]+)[\'"]/', $m[1], $files);

        return $files[1];
    }
}
