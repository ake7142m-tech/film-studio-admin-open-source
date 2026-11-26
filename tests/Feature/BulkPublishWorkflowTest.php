<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Movie;
use App\Models\MovieStatusAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkPublishWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_publish_only_publishes_selected_draft_movies(): void
    {
        $admin = Admin::create(['name' => 'Publish Admin', 'username' => 'publish-admin', 'password' => 'strong-password-123']);
        $draft = Movie::create(['title' => 'Draft One', 'slug' => 'draft-one', 'status' => 'draft']);
        $draftTwo = Movie::create(['title' => 'Draft Two', 'slug' => 'draft-two', 'status' => 'draft']);
        $archived = Movie::create(['title' => 'Archived', 'slug' => 'archived', 'status' => 'archived']);
        $deleted = Movie::create(['title' => 'Deleted', 'slug' => 'deleted', 'status' => 'draft']);
        $deleted->delete();

        $this->actingAs($admin, 'admin')->post('/movies/bulk-publish', [
            'movie_ids' => [$draft->id, $archived->id, $deleted->id],
        ])->assertRedirect('/movies');

        $this->assertDatabaseHas('movies', ['id' => $draft->id, 'status' => 'published']);
        $this->assertDatabaseHas('movies', ['id' => $draftTwo->id, 'status' => 'draft']);
        $this->assertDatabaseHas('movies', ['id' => $archived->id, 'status' => 'archived']);
        $this->assertSoftDeleted('movies', ['id' => $deleted->id]);
        $this->assertDatabaseHas('movie_status_audits', [
            'movie_id' => $draft->id,
            'from_status' => 'draft',
            'to_status' => 'published',
            'reason' => 'admin_bulk_publish',
        ]);

        $this->getJson('/api/public/series')->assertOk()->assertJsonPath('data.0.id', $draft->id);
    }

    public function test_bulk_publish_requires_admin_authentication(): void
    {
        $movie = Movie::create(['title' => 'Private Draft', 'slug' => 'private-draft', 'status' => 'draft']);

        $this->post('/movies/bulk-publish', ['movie_ids' => [$movie->id]])
            ->assertRedirect('/login');
        $this->assertDatabaseHas('movies', ['id' => $movie->id, 'status' => 'draft']);
        $this->assertDatabaseCount('movie_status_audits', 0);
    }
}
