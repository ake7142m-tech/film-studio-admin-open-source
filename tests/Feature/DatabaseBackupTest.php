<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use DatabaseMigrations;

    public function test_database_can_be_backed_up_and_restored_with_a_safety_copy(): void
    {
        Storage::fake('local');
        $member = Member::create(['name' => 'Before', 'username' => 'before', 'password' => 'strong-password']);

        $service = app(DatabaseBackupService::class);
        $filename = $service->create();
        $member->update(['name' => 'After']);

        $safetyBackup = $service->restore($filename);

        $this->assertSame('Before', Member::findOrFail($member->id)->name);
        Storage::disk('local')->assertExists('backups/'.$filename);
        Storage::disk('local')->assertExists('backups/'.$safetyBackup);
    }

    public function test_database_restore_rejects_paths_outside_the_backup_directory(): void
    {
        $this->expectException(\RuntimeException::class);
        app(DatabaseBackupService::class)->restore('../outside.json.gz');
    }
}
