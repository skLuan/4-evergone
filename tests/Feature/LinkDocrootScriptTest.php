<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Corre scripts/hostinger/link-docroot.sh (ADR-0022) sobre carpetas temporales. */
class LinkDocrootScriptTest extends TestCase
{
    private string $root;

    private string $public;

    private string $docroot;

    protected function setUp(): void
    {
        parent::setUp();

        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('The script runs on the server (bash and symlinks).');
        }

        $this->root = sys_get_temp_dir().'/link-docroot-'.bin2hex(random_bytes(4));
        $this->public = $this->root.'/production/public';
        $this->docroot = $this->root.'/public_html';

        $this->write($this->public.'/index.php', 'app');
        $this->write($this->public.'/favicon.ico', 'ico');
        $this->write($this->public.'/build/manifest.json', '{}');
        $this->write($this->public.'/.htaccess', "RewriteEngine On\n");

        $this->write($this->docroot.'/default.php', 'hPanel');
        $this->write($this->docroot.'/.htaccess', "# from Hostinger\n");
        $this->write($this->docroot.'/staging/index.php', 'staging');
        $this->write($this->docroot.'/.well-known/token', 'ssl');
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            File::deleteDirectory($this->root);
        }

        parent::tearDown();
    }

    public function test_links_public_and_keeps_staging_and_ssl(): void
    {
        $this->assertTrue($this->link()->isSuccessful());

        $this->assertSame($this->public.'/index.php', readlink($this->docroot.'/index.php'));
        $this->assertSame('{}', File::get($this->docroot.'/build/manifest.json'));
        $this->assertSame('staging', File::get($this->docroot.'/staging/index.php'));
        $this->assertSame('ssl', File::get($this->docroot.'/.well-known/token'));
        $this->assertFalse(is_link($this->docroot.'/.htaccess'));
        $this->assertStringContainsString('RewriteEngine On', File::get($this->docroot.'/.htaccess'));
    }

    public function test_previous_files_are_moved_out_of_the_web_only_once(): void
    {
        $this->link();
        $this->link();

        $backups = File::directories($this->root.'/production/storage/app/docroot-backup');
        $this->assertCount(1, $backups);
        $this->assertSame('hPanel', File::get($backups[0].'/default.php'));
        $this->assertSame("# from Hostinger\n", File::get($backups[0].'/.htaccess'));
        $this->assertFileDoesNotExist($this->docroot.'/default.php');
        $this->assertSame(1, substr_count(File::get($this->docroot.'/.htaccess'), 'managed-by-deploy'));
    }

    public function test_keeps_extra_names_and_removes_stale_links(): void
    {
        $this->write($this->docroot.'/other-site/index.php', 'other');
        $this->link('other-site');
        File::delete($this->public.'/favicon.ico');
        $this->link('other-site');

        $this->assertSame('other', File::get($this->docroot.'/other-site/index.php'));
        $this->assertFalse(is_link($this->docroot.'/favicon.ico'));
    }

    public function test_refuses_a_docroot_that_belongs_to_another_app(): void
    {
        // Como luane.online: public_html es un enlace al public/ de otra app.
        $this->write($this->root.'/other/artisan', '');
        $this->write($this->root.'/other/public/index.php', 'other app');
        File::deleteDirectory($this->docroot);
        symlink($this->root.'/other/public', $this->docroot);

        $this->assertSame(1, $this->link()->getExitCode());
        $this->assertSame('other app', File::get($this->root.'/other/public/index.php'));

        // Como thelamb.studio: carpeta real con index.php enlazado a otra app.
        unlink($this->docroot);
        File::makeDirectory($this->docroot);
        symlink($this->root.'/other/public/index.php', $this->docroot.'/index.php');

        $this->assertSame(1, $this->link()->getExitCode());
        $this->assertSame($this->root.'/other/public/index.php', readlink($this->docroot.'/index.php'));
    }

    public function test_refuses_a_docroot_that_does_not_exist(): void
    {
        File::deleteDirectory($this->docroot);

        $this->assertSame(1, $this->link()->getExitCode());
        $this->assertDirectoryDoesNotExist($this->docroot);
    }

    private function link(string ...$keep): Process
    {
        $process = new Process(['bash', base_path('scripts/hostinger/link-docroot.sh'), $this->public, $this->docroot, ...$keep]);
        $process->run();

        return $process;
    }

    private function write(string $path, string $content): void
    {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
    }
}
