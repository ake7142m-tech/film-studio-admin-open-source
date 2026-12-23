<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WatchPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_movie_has_a_public_watch_page_and_increments_views(): void
    {
        $this->actingAs($this->activeMember(), 'member');
        $movie = Movie::create([
            'title' => 'Night Chase',
            'slug' => 'night-chase',
            'status' => 'published',
            'views' => 4,
            'playback_url' => 'https://cdn.example/night-chase.mp4',
            'episodes' => [[
                'id' => 'ep-1',
                'number' => 1,
                'title' => 'ตอนแรก',
                'video_url' => 'https://cdn.example/episode-1.mp4',
                'subtitles' => [[
                    'url' => 'https://cdn.example/th.vtt',
                    'language' => 'th',
                    'label' => 'ไทย',
                    'default' => true,
                ]],
            ]],
        ]);

        $this->get('/watch/night-chase?episode=ep-1')
            ->assertOk()
            ->assertSee('Night Chase')
            ->assertSee('ตอนแรก')
            ->assertSee('kind="subtitles"', false)
            ->assertSee('episode-1.mp4');

        $this->assertDatabaseHas('movies', ['id' => $movie->id, 'views' => 5]);
    }

    public function test_watch_page_can_select_an_episode_and_hides_unpublished_movies(): void
    {
        $this->actingAs($this->activeMember(), 'member');
        Movie::create([
            'title' => 'Episode Film',
            'slug' => 'episode-film',
            'status' => 'published',
            'episodes' => [[
                'id' => 'ep-special',
                'number' => 2,
                'title' => 'ตอนพิเศษ',
                'video_url' => 'https://cdn.example/special.mp4',
            ]],
        ]);
        Movie::create(['title' => 'Draft Film', 'slug' => 'draft-film', 'status' => 'draft']);

        $this->get('/watch/episode-film?episode=ep-special')
            ->assertOk()
            ->assertSee('special.mp4')
            ->assertSee('กำลังเล่นตอนที่ 2');

        $this->get('/watch/draft-film')->assertNotFound();
    }

    public function test_watch_page_requires_an_active_trial_or_subscription(): void
    {
        $movie = Movie::create(['title' => 'Member Film', 'slug' => 'member-film', 'status' => 'published']);

        $this->get('/watch/member-film')->assertRedirect(route('member.login'));

        $member = Member::create([
            'name' => 'Expired',
            'username' => 'expired-member',
            'password' => 'password-123',
            'trial_ends_at' => now()->subDay(),
        ]);
        $this->actingAs($member, 'member')->get('/watch/'.$movie->slug)
            ->assertRedirect(route('membership.show'));
    }

    private function activeMember(): Member
    {
        return Member::create([
            'name' => 'Viewer',
            'username' => 'viewer-'.uniqid(),
            'password' => 'password-123',
            'trial_ends_at' => now()->addDays(14),
        ]);
    }
}
