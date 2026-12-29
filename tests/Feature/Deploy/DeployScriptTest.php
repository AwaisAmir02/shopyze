<?php

namespace Tests\Feature\Deploy;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Runs deploy.sh in an empty folder, with stand-ins for git, composer, npm
 * and php that only write down what was asked of them.
 */
class DeployScriptTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = str_replace('\\', '/', sys_get_temp_dir()) . '/deploy-test-' . uniqid();
        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/vendor");
        File::ensureDirectoryExists("{$this->folder}/.git");
        File::put("{$this->folder}/vendor/autoload.php", '');
        File::copy(base_path('deploy.sh'), "{$this->folder}/deploy.sh");
        foreach (['git', 'composer', 'npm', 'php'] as $command) {
            File::put("{$this->folder}/bin/{$command}", "#!/usr/bin/env bash\necho \"{$command} \$*\" >> log\nif [ -n \"\${FAIL:-}\" ] && [[ \"{$command} \$*\" == \$FAIL* ]]; then exit 1; fi\n");
            chmod("{$this->folder}/bin/{$command}", 0755);
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    /** @return array{0: bool, 1: list<string>, 2: string} whether it succeeded, the commands it ran, what it said */
    private function deploy(string $fail = ''): array
    {
        File::delete("{$this->folder}/log");
        $result = Process::path($this->folder)->env(['FAIL' => $fail])
            ->run([$this->bash(), '-c', 'PATH="$PWD/bin:$PATH" bash deploy.sh']);

        return [$result->successful(), File::lines("{$this->folder}/log")->filter()->values()->all(), $result->output() . $result->errorOutput()];
    }

    /** On Windows the first "bash" can be that of WSL, which has a file system of its own: use the one of Git. */
    private function bash(): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return 'bash';
        }
        $git = trim(Process::run(['git', '--exec-path'])->output()); // <Git>/mingw64/libexec/git-core
        $bash = dirname($git, 3) . '/bin/bash.exe';

        return is_file($bash) ? $bash : $this->markTestSkipped('Needs the bash of Git for Windows.');
    }

    /** The place of the first command that starts like this. */
    private function place(array $commands, string $start): int
    {
        foreach ($commands as $i => $command) {
            if (str_starts_with($command, $start)) {
                return $i;
            }
        }
        $this->fail("\"{$start}\" was never run:\n" . implode("\n", $commands));
    }

    public function test_the_site_is_down_from_before_the_new_code_until_after_the_migrations(): void
    {
        [$ok, $commands] = $this->deploy();
        $this->assertTrue($ok);

        $order = ['php artisan down', 'git merge', 'composer install', 'npm run build', 'php artisan assets:verify', 'php artisan migrate', 'php artisan optimize', 'php artisan up'];
        $places = array_map(fn (string $start) => $this->place($commands, $start), $order);
        $sorted = $places;
        sort($sorted);
        $this->assertSame($sorted, $places, implode("\n", $commands));
        $this->assertSame('php artisan up', end($commands));
        // A finished page: while composer replaces vendor/, Laravel itself can't make one.
        $this->assertStringContainsString('--render=errors::503', $commands[$places[0]]);
    }

    public function test_a_deploy_that_fails_halfway_leaves_the_site_down_and_says_so(): void
    {
        foreach (['composer install', 'npm run build', 'php artisan assets:verify', 'php artisan migrate', 'php artisan optimize'] as $step) {
            [$ok, $commands, $output] = $this->deploy(fail: $step);
            $this->assertFalse($ok, $step);
            $this->assertStringStartsWith($step, end($commands), 'nothing runs after the failure');
            $this->assertStringContainsString('maintenance mode', $output);
        }
    }

    public function test_the_site_comes_back_when_the_new_code_could_not_be_fetched(): void
    {
        [$ok, $commands] = $this->deploy(fail: 'git fetch');
        $this->assertFalse($ok);
        $this->assertNotContains('php artisan migrate --force', $commands);
        $this->assertStringNotContainsString('artisan down', implode("\n", $commands), 'it never went down');

        [$ok, $commands] = $this->deploy(fail: 'git merge');
        $this->assertFalse($ok);
        $this->assertSame('php artisan up', end($commands), 'the old code is still in place');
        $this->assertStringNotContainsString('migrate', implode("\n", $commands));
    }

    public function test_without_git_the_uploaded_code_is_deployed(): void
    {
        File::deleteDirectory("{$this->folder}/.git");
        [$ok, $commands] = $this->deploy();
        $this->assertTrue($ok);
        $this->assertStringNotContainsString('git ', implode("\n", $commands));
        $this->assertStringStartsWith('php artisan down', $commands[0]);
        $this->assertSame('php artisan up', end($commands));
    }
}
