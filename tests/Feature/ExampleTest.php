<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/movies')->assertRedirect('/login');
        $this->get('/genres')->assertRedirect('/login');
    }

    public function test_admin_can_log_in_and_create_a_movie_genre(): void
    {
        Admin::create(['name' => 'T', 'username' => 'tester', 'password' => 'secret-pass-1']);

        $this->post('/login', ['username' => 'tester', 'password' => 'secret-pass-1'])
            ->assertRedirect('/');

        $this->post('/genres', ['name' => 'Action', 'slug' => 'action', 'is_active' => '1'])
            ->assertRedirect('/genres');
        $this->assertDatabaseHas('categories', ['name' => 'Action', 'slug' => 'action']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        Admin::create(['name' => 'T', 'username' => 'tester', 'password' => 'secret-pass-1']);

        $this->post('/login', ['username' => 'tester', 'password' => 'nope'])
            ->assertSessionHasErrors('username');
        $this->assertGuest('admin');
    }
}
