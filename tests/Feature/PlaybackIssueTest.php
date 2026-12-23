<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Movie;
use App\Models\PlaybackIssue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaybackIssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_can_report_only_a_known_episode_error(): void
    {
        $member = Member::create([
            'name' => 'Viewer',
            'username' => 'playback-viewer',
            'password' => 'strong-password',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $movie = Movie::create([
            'title' => 'Test Series',
            'slug' => 'test-series',
            'status' => 'published',
            'episodes' => [['id' => 'episode-1', 'video_url' => 'https://cdn.example/episode.mp4']],
        ]);

        $this->actingAs($member, 'member')
            ->postJson(route('member.playback-issues.store', $movie->id), [
                'episode_id' => 'episode-1',
                'error_code' => 'hls_network',
            ])->assertCreated()
            ->assertJsonPath('reported', true);

        $this->assertDatabaseHas('playback_issues', [
            'movie_id' => $movie->id,
            'member_id' => $member->id,
            'episode_id' => 'episode-1',
            'error_code' => 'hls_network',
            'status' => 'open',
        ]);

        $this->postJson(route('member.playback-issues.store', $movie->id), [
            'episode_id' => 'missing-episode',
            'error_code' => 'source',
        ])->assertUnprocessable();
    }

    public function test_content_manager_can_resolve_a_reported_playback_issue(): void
    {
        $admin = Admin::create([
            'name' => 'Editor',
            'username' => 'issue-editor',
            'password' => 'strong-password',
            'role' => 'content_manager',
        ]);
        $member = Member::create(['name' => 'Viewer', 'username' => 'issue-viewer', 'password' => 'strong-password']);
        $movie = Movie::create(['title' => 'Test Series', 'slug' => 'test-series', 'status' => 'published']);
        $issue = PlaybackIssue::create([
            'movie_id' => $movie->id,
            'member_id' => $member->id,
            'error_code' => 'source',
        ]);

        $this->actingAs($admin, 'admin')->get(route('media-issues.index'))->assertOk();
        $this->post(route('media-issues.resolve', $issue->id))->assertRedirect();

        $this->assertDatabaseHas('playback_issues', [
            'id' => $issue->id,
            'status' => 'resolved',
            'resolved_by' => $admin->id,
        ]);
    }
}
