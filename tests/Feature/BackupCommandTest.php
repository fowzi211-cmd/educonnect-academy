<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/backup-test-'.uniqid();
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_the_backup_contains_a_consistent_openable_copy_of_the_database(): void
    {
        config(['database.connections.sqlite.database' => $this->dir.'/live.sqlite']);
        DB::purge('sqlite');
        touch($this->dir.'/live.sqlite');

        DB::statement('create table notes (id integer primary key, body text)');
        DB::table('notes')->insert(['body' => 'keep me']);

        $this->app->useStoragePath($this->dir.'/storage');
        File::ensureDirectoryExists($this->dir.'/storage/app/public');
        file_put_contents($this->dir.'/storage/app/public/receipt.txt', 'receipt');

        $this->artisan('app:backup')->assertSuccessful();

        $zips = glob($this->dir.'/storage/backups/backup_*.zip');
        $this->assertCount(1, $zips);
        $this->assertSame([], glob($this->dir.'/storage/backups/snapshot_*'), 'no temporary snapshot is left behind');

        $zip = new ZipArchive;
        $zip->open($zips[0]);
        $this->assertNotFalse($zip->locateName('database.sqlite'));
        $this->assertNotFalse($zip->locateName('storage/public/receipt.txt'));

        $restored = $this->dir.'/restored.sqlite';
        file_put_contents($restored, $zip->getFromName('database.sqlite'));
        $zip->close();

        $pdo = new \PDO('sqlite:'.$restored);
        $this->assertSame('keep me', $pdo->query('select body from notes')->fetchColumn());
    }
}
