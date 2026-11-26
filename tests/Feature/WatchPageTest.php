<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WatchPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_movie_has_a_public_watch_page_and_increments_views(): void
    {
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
            ]],
        ]);

        $this->get('/watch/night-chase')
            ->assertOk()
            ->assertSee('Night Chase')
            ->assertSee('ตอนแรก')
            ->assertSee('night-chase.mp4');

        $this->assertDatabaseHas('movies', ['id' => $movie->id, 'views' => 5]);
    }

    public function test_watch_page_can_select_an_episode_and_hides_unpublished_movies(): void
    {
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
}
