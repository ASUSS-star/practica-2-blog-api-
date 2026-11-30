<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_unauthenticated_post_requests(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
    }

    public function test_it_creates_a_post_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/posts', [
            'title' => 'My first post',
            'content' => 'Written through the API.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'My first post')
            ->assertJsonPath('data.is_published', false);

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'title' => 'My first post',
        ]);
    }

    public function test_it_blocks_access_to_posts_owned_by_another_user(): void
    {
        $post = Post::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/posts/{$post->id}")->assertForbidden();
    }

    public function test_it_only_lists_the_authenticated_users_posts(): void
    {
        $user = User::factory()->create();
        $ownPost = Post::factory()->for($user)->create();
        Post::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPost->id);
    }

    public function test_it_paginates_posts_fifteen_per_page(): void
    {
        $user = User::factory()->create();
        Post::factory()->count(16)->for($user)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16);
    }

    public function test_it_registers_and_returns_a_sanctum_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Blog User',
            'email' => 'blog@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'blog@example.com')
            ->assertJsonStructure(['user', 'token']);

        $this->assertDatabaseHas('users', ['email' => 'blog@example.com']);
    }

    public function test_it_logs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'blog@example.com',
            'password' => 'strong-password',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'strong-password',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_it_revokes_the_current_token_on_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_logout_also_handles_stateful_session_authentication(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_demo_seeder_creates_repeatable_login_and_post_data(): void
    {
        $this->seed();
        $this->seed();

        $user = User::where('email', 'demo@blog-api.test')->firstOrFail();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('posts', 3);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'title' => 'Bienvenido a Blog API',
            'is_published' => true,
        ]);
        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'title' => 'Borrador de ejemplo',
            'is_published' => false,
        ]);
    }
}
