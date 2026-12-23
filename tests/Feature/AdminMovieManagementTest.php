<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMovieManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_movie_and_public_api_can_read_it_after_publishing(): void
    {
        $admin = Admin::create(['name' => 'Demo Admin', 'username' => 'movie-admin', 'password' => 'strong-password-123']);
        $genre = Category::create(['name' => 'Action', 'slug' => 'action', 'is_active' => true]);

        $this->actingAs($admin, 'admin')->post('/movies', [
            'title' => 'Night Chase',
            'slug' => 'night-chase',
            'category_id' => $genre->id,
            'overview' => 'An original demo synopsis.',
            'age_rating' => '13+',
            'language' => 'ไทย',
            'status' => 'published',
            'is_featured' => '1',
            'sort_order' => '1',
        ])->assertRedirect('/movies');

        $this->assertDatabaseHas('movies', ['slug' => 'night-chase', 'status' => 'published', 'category_id' => $genre->id]);
        $this->getJson('/api/movies/night-chase')->assertOk()->assertJsonPath('data.title', 'Night Chase');
    }

    public function test_movie_admin_routes_require_authentication(): void
    {
        $this->get('/movies')->assertRedirect('/login');
        $this->get('/genres')->assertRedirect('/login');
        $this->get('/integration')->assertRedirect('/login');
    }

    public function test_admin_can_save_episode_urls_and_multilingual_subtitles_as_json(): void
    {
        $admin = Admin::create(['name' => 'Media Admin', 'username' => 'media-admin', 'password' => 'strong-password-123']);
        $episodes = [[
            'id' => 'ep-1',
            'number' => 1,
            'title' => 'ตอนแรก',
            'video_url' => 'https://cdn.example/episode.m3u8',
            'subtitles' => [
                ['url' => 'https://cdn.example/th.vtt', 'language' => 'th', 'label' => 'ไทย', 'default' => true],
                ['url' => 'https://cdn.example/en.vtt', 'language' => 'en', 'label' => 'English'],
            ],
        ]];

        $this->actingAs($admin, 'admin')->post('/movies', [
            'title' => 'Subtitle Series',
            'slug' => 'subtitle-series',
            'age_rating' => 'ทั่วไป',
            'status' => 'published',
            'is_featured' => '0',
            'sort_order' => '0',
            'episodes' => json_encode($episodes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ])->assertRedirect('/movies');

        $movie = Movie::where('slug', 'subtitle-series')->firstOrFail();
        $this->assertSame('en', $movie->episodes[0]['subtitles'][1]['language']);
        $this->getJson('/api/movies/subtitle-series')
            ->assertOk()
            ->assertJsonPath('data.episodes.0.has_playback', true)
            ->assertJsonMissingPath('data.episodes.0.video_url');
    }

    public function test_admin_cannot_save_invalid_subtitle_urls(): void
    {
        $admin = Admin::create(['name' => 'Media Admin', 'username' => 'invalid-media-admin', 'password' => 'strong-password-123']);

        $this->actingAs($admin, 'admin')->post('/movies', [
            'title' => 'Invalid Subtitle',
            'slug' => 'invalid-subtitle',
            'age_rating' => 'ทั่วไป',
            'status' => 'draft',
            'is_featured' => '0',
            'sort_order' => '0',
            'episodes' => json_encode([[
                'video_url' => 'https://cdn.example/episode.mp4',
                'subtitles' => [['url' => 'not-a-url', 'language' => 'th']],
            ]]),
        ])->assertSessionHasErrors('episodes');
    }
}
