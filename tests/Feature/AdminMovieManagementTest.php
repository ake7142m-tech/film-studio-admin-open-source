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
}
