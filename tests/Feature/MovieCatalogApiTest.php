<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_movie_api_returns_published_movies_without_internal_playback_url(): void
    {
        $genre = Category::create(['name' => 'Action', 'slug' => 'action', 'is_active' => true]);
        Movie::create([
            'category_id' => $genre->id,
            'title' => 'Visible Film',
            'slug' => 'visible-film',
            'status' => 'published',
            'is_featured' => true,
            'playback_url' => 'https://private.example/secret?token=do-not-return',
            'episodes' => [['id' => 'ep-1', 'number' => 1, 'video_url' => 'https://cdn.example/watch.mp4']],
        ]);
        Movie::create(['title' => 'Hidden Draft', 'slug' => 'hidden-draft', 'status' => 'draft']);

        $response = $this->getJson('/api/movies')->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.slug', 'visible-film')
            ->assertJsonPath('data.0.genre.slug', 'action')
            ->assertJsonPath('data.0.is_featured', true);
        $this->assertStringNotContainsString('secret', $response->getContent());
        $this->assertStringNotContainsString('playback_url', $response->getContent());
        $this->assertStringNotContainsString('cdn.example', $response->getContent());
        $response->assertJsonPath('data.0.episodes.0.has_playback', true);
    }

    public function test_movie_api_filters_by_genre_and_search(): void
    {
        $action = Category::create(['name' => 'Action', 'slug' => 'action', 'is_active' => true]);
        $drama = Category::create(['name' => 'Drama', 'slug' => 'drama', 'is_active' => true]);
        Movie::create(['category_id' => $action->id, 'title' => 'Night Chase', 'slug' => 'night-chase', 'status' => 'published']);
        Movie::create(['category_id' => $drama->id, 'title' => 'Quiet River', 'slug' => 'quiet-river', 'status' => 'published']);

        $this->getJson('/api/movies?genre=action&q=Night')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'night-chase');
    }

    public function test_movie_detail_is_published_only_and_genre_list_is_active_only(): void
    {
        Category::create(['name' => 'Action', 'slug' => 'action', 'is_active' => true]);
        Category::create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);
        Movie::create(['title' => 'Visible Film', 'slug' => 'visible-film', 'status' => 'published']);
        Movie::create(['title' => 'Draft Film', 'slug' => 'draft-film', 'status' => 'draft']);

        $this->getJson('/api/genres')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'action');
        $this->getJson('/api/movies/visible-film')->assertOk()->assertJsonPath('data.slug', 'visible-film');
        $this->getJson('/api/movies/draft-film')->assertNotFound();
    }
}
