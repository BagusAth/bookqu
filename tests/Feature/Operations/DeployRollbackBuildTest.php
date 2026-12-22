<?php

namespace Tests\Feature\Operations;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/** BQ-179: the rollback block of the deploy script, run on a copy of the folders with `php` and `composer` stubbed. */
class DeployRollbackBuildTest extends TestCase
{
    private const array RESTORED_FOLDERS = ['app', 'bootstrap', 'config', 'database', 'resources', 'routes'];

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/bookqu-bq179-'.bin2hex(random_bytes(8));

        foreach (self::RESTORED_FOLDERS as $folder) {
            $this->write("laravel/{$folder}/code.txt", 'new');
            $this->write("backup/{$folder}/code.txt", 'old');
        }
        foreach (['composer.json', 'composer.lock'] as $file) {
            $this->write("laravel/{$file}", 'new');
            $this->write("backup/{$file}", 'old');
        }
        foreach (['laravel/public/build', 'public/build'] as $build) {
            $this->write("{$build}/manifest.json", 'new manifest');
            $this->write("{$build}/assets/app-new.css", 'new');
        }
    }

    protected function tearDown(): void
    {
        $root = realpath($this->root);
        if ($root !== false && str_starts_with($root, realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR.'bookqu-bq179-')) {
            (new Filesystem)->deleteDirectory($root);
        }
        parent::tearDown();
    }

    public function test_a_rollback_restores_the_same_old_build_for_the_web_root_and_for_laravel(): void
    {
        $this->write('backup/public-build/manifest.json', 'old manifest');
        $this->write('backup/public-build/assets/app-old.css', 'old');

        $process = $this->rollback();

        $this->assertSame(1, $process->getExitCode(), $process->getErrorOutput());
        foreach (['laravel/public/build', 'public/build'] as $build) {
            $this->assertStringEqualsFile("{$this->root}/{$build}/manifest.json", 'old manifest');
            $this->assertFileExists("{$this->root}/{$build}/assets/app-old.css");
            $this->assertFileDoesNotExist("{$this->root}/{$build}/assets/app-new.css");
        }
        $this->assertStringEqualsFile("{$this->root}/laravel/app/code.txt", 'old');
        $this->assertStringContainsString('Build manifests match after the rollback.', $process->getOutput());
        $this->assertStringNotContainsString('restore public/build by hand', $process->getErrorOutput());
    }

    /** @return array<string, array{array<string, string>}> */
    public static function unusableBackups(): array
    {
        return [
            'no build in the backup' => [[]],
            'a build without a manifest' => [['backup/public-build/assets/app-old.css' => 'old']],
        ];
    }

    /** @param array<string, string> $backup */
    #[DataProvider('unusableBackups')]
    public function test_a_rollback_without_a_usable_build_says_so_and_still_restores_the_code(array $backup): void
    {
        foreach ($backup as $path => $content) {
            $this->write($path, $content);
        }

        $process = $this->rollback();

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('Build manifests are missing or differ after the rollback', $process->getErrorOutput());
        $this->assertStringContainsString('code rollback attempted', $process->getOutput());
        $this->assertStringEqualsFile("{$this->root}/laravel/routes/code.txt", 'old');
    }

    private function rollback(): Process
    {
        $bash = PHP_OS_FAMILY === 'Windows' ? 'C:/Program Files/Git/bin/bash.exe' : '/bin/bash';
        if (! is_file($bash)) {
            $this->markTestSkipped('Bash is required to exercise the deployment rollback function.');
        }
        $source = file_get_contents(dirname(__DIR__, 3).'/.github/workflows/deploy-production.yml');
        $this->assertSame(1, preg_match('/(^            rollback\(\) \{.*?^            \})\r?\n            trap rollback EXIT/ms', $source, $body));
        $script = <<<'BASH'
set -Eeuo pipefail
LARAVEL_DIR="$1/laravel"
PUBLIC_DIR="$1/public"
BACKUP_DIR="$1/backup"
CREDENTIALS_MIGRATION="database/migrations/none.php"
DEPLOY_STARTED=1
MIGRATIONS_STARTED=0
MAINTENANCE_ON=1
DB_CNF=""
php() { return 0; }
composer() { return 0; }
BASH;
        $this->write('rollback.sh', str_replace("\r", '', $script."\n".$body[1])."\ntrap rollback EXIT\nfalse\n");
        $process = new Process([$bash, $this->root.'/rollback.sh', $this->root]);
        $process->setTimeout(20);
        $process->run();

        return $process;
    }

    private function write(string $path, string $content): void
    {
        $file = $this->root.'/'.$path;
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, $content);
    }
}
