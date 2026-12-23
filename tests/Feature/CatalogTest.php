<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_browse_page_only_lists_published_movies_and_filters_search(): void
    {
        Movie::create(['title' => 'Published Drama', 'slug' => 'published-drama', 'overview' => 'A secret story', 'status' => 'published']);
        Movie::create(['title' => 'Draft Drama', 'slug' => 'draft-drama', 'overview' => 'A secret story', 'status' => 'draft']);

        $this->get('/browse?q=secret')
            ->assertOk()
            ->assertSee('Published Drama')
            ->assertDontSee('Draft Drama');
    }
}
