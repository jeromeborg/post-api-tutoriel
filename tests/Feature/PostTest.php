<?php

namespace Tests\Feature;

use App\Http\Resources\PostResource;
use App\Models\Author;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;


    public function test_guest_could_receive_a_list_of_authors(): void {
        // ARRANGE
        $authorsNumber = 2;
        $authors = Author::factory($authorsNumber)->create();

        // ACT
        $response = $this->getJson('/api/authors');

        // ASSERT
        $response->assertStatus(200);
        $response->assertJsonIsArray();
        $response->assertJsonCount($authorsNumber);
        $response->assertJsonFragment(
            ['id' => $authors[0]->id, 'name' => $authors[0]->name],
            ['id' => $authors[1]->id, 'name' => $authors[1]->name],
        );
    }

    public function test_guest_could_receive_posts_by_page_one(): void {
        // ARRANGE
        $author = Author::factory()->create();
        $posts = Post::factory(16)->create(['author_id' => $author->id]);

        // ACT
        $response = $this->getJson('/api/posts');

        // ASSERT
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data', 'links', 'meta'
        ]);
        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.from', 1);
        $response->assertJsonPath('meta.to', 15);
        $response->assertJsonPath('meta.total', 16);
    }

    public function test_guest_could_receive_post_by_page_two(): void {
        // ARRANGE
        $author = Author::factory()->create();
        $posts = Post::factory(16)->create(['author_id' => $author->id]);

        // ACT
        $response = $this->getJson('/api/posts?page=2');

        // ASSERT
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data', 'links', 'meta'
        ]);
        $response->assertJsonPath('meta.current_page', 2);
        $response->assertJsonPath('meta.from', 16);
        $response->assertJsonPath('meta.to', 16);
        $response->assertJsonPath('meta.total', 16);
    }

    public function test_guest_could_receive_a_post_with_author_by_id(): void
    {
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);

        // ACT
        $response = $this->getJson('/api/posts/' . $post->id);

        // ASSERT
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data'
        ]);
        $response->assertJsonFragment( [
            'data' => [
                'id' => $post->id, 
                'title' => $post->title,
                'body' => $post->body,
                'picture' => $post->picture,
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'biography' => $author->biography,
                ],
                'created_at' => $post->created_at->format('d-m-Y')
                ]
            ]
        );
    }

    public function test_guest_could_not_receive_an_non_existing_post(): void
    {
        // ARRANGE

        // ACT
        $response = $this->getJson('/api/posts/' . 12);

        // ASSERT
        $response->assertStatus(404);
    }

    public function test_guest_could_create_a_new_post(): void 
    {
        // ARRANGE
        $author = Author::factory()->create();

        // ACT
        $response = $this->postJson('/api/posts', [
            'title' => 'new post',
            'body' => 'body',
            'picture' => null,
            'author_id' => $author->id
        ]);

        // ASSERT
        $response->assertStatus(201);
        $post = Post::first();
        $response->assertJsonFragment( [
            'data' => [
                'id' => $post->id, 
                'title' => 'new post',
                'body' => 'body',
                'picture' => null,
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'biography' => $author->biography,
                ],
                'created_at' => $post->created_at->format('d-m-Y')
                ]
            ]
        );
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', ['title' => 'new post']);
    }

    public function test_guest_could_create_a_new_post_with_a_picture(): void 
    {
        Storage::fake();
        $picture = UploadedFile::fake()->image('avatar.jpg');
        // ARRANGE
        $author = Author::factory()->create();

        // ACT
        $response = $this->postJson('/api/posts', [
            'title' => 'new post',
            'body' => 'body',
            'picture' => $picture,
            'author_id' => $author->id
        ]);

        // ASSERT
        $response->assertStatus(201);
        $post = Post::first();
        $response->assertJsonFragment( [
            'data' => [
                'id' => $post->id, 
                'title' => 'new post',
                'body' => 'body',
                'picture' => config('app.url') . '/storage/' . $post->id . '.jpg',
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'biography' => $author->biography,
                ],
                'created_at' => $post->created_at->format('d-m-Y')
                ]
            ]
        );
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', ['title' => 'new post']);
        Storage::disk()->assertExists($post->picture);
    }

    public function test_guest_could_not_create_a_new_post_without_validation(): void 
    {
        // ARRANGE
        $author = Author::factory()->create();

        // ACT
        $response = $this->postJson('/api/posts', [
            'title' => str_repeat('a', 300),
            'body' => '',
            'picture' => null,
            'author_id' => null
        ]);

        // ASSERT
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title', 'body', 'author_id']);
        // OR
        $response->assertJsonValidationErrorFor('title');
        $response->assertJsonValidationErrorFor('body');
        $response->assertJsonValidationErrorFor('author_id');
        $this->assertDatabaseCount('posts', 0);
    }

   public function test_guest_could_update_a_post(): void 
    {
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);

        // ACT
        $response = $this->putJson('/api/posts/' . $post->id , [
            'title' => 'update post',
            'body' => $post->body,
            'picture' => null,
            'author_id' => $author->id
        ]);

        // ASSERT
        $response->assertStatus(200);
        $post->refresh();
        $response->assertJsonFragment( [
            'data' => [
                'id' => $post->id, 
                'title' => $post->title,
                'body' => $post->body,
                'picture' => $post->picture,
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'biography' => $author->biography,
                ],
                'created_at' => $post->created_at->format('d-m-Y')
                ]
            ]
        );
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', ['title' => 'update post']);
    }

    public function test_guest_could_update_a_post_with_a_picture(): void 
    {
        Storage::fake();
        $picture = UploadedFile::fake()->image('avatar.jpg');
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);

        // ACT
        $response = $this->putJson('/api/posts/' . $post->id, [
            'title' => 'update post',
            'body' => $post->body,
            'picture' => $picture,
            'author_id' => $author->id
        ]);

        // ASSERT
        $response->assertStatus(200);
        $post->refresh();
        $response->assertJsonFragment( [
            'data' => [
                'id' => $post->id, 
                'title' => $post->title,
                'body' => $post->body,
                'picture' => config('app.url') . '/storage/' . $post->id . '.jpg',
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'biography' => $author->biography,
                ],
                'created_at' => $post->created_at->format('d-m-Y')
                ]
            ]
        );
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', ['title' => 'update post']);
        Storage::disk()->assertExists($post->picture);
    }

    public function test_guest_could_not_update_a_post_without_validation(): void 
    {
        Storage::fake();
        $picture = UploadedFile::fake()->image('avatar.jpg')->size(3500);
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);

        // ACT
        $response = $this->putJson('/api/posts/' . $post->id, [
            'title' => str_repeat('a', 300),
            'body' => '',
            'picture' => $picture,
            'author_id' => null
        ]);

        // ASSERT
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title', 'body', 'author_id', 'picture']);
        // OR
        $response->assertJsonValidationErrorFor('title');
        $response->assertJsonValidationErrorFor('body');
        $response->assertJsonValidationErrorFor('author_id');
        $response->assertJsonValidationErrorFor('picture');
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_guest_could_not_update_a_non_existing_post(): void 
    {
        // ARRANGE
        $author = Author::factory()->create();

        // ACT
        $response = $this->putJson('/api/posts/' . 1, [
            'title' => 'update post',
            'body' => 'body',
            'picture' => null,
            'author_id' => $author->id,
        ]);

        // ASSERT
        $response->assertStatus(404);
    }

    public function test_guest_could_delete_a_post(): void
    {
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);

        // ACT
        $response = $this->deleteJson('/api/posts/' . $post->id);

        // ASSERT
        $response->assertJsonFragment([
            'code' => 200,
            'status' => 'success',
            'message' => 'Post deleted successfully',
        ]);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_guest_could_delete_a_post_and_the_picture(): void
    {
        Storage::fake();
        $picture = UploadedFile::fake()->image('avatar.jpg');
        // ARRANGE
        $author = Author::factory()->create();

        // ACT
        $response = $this->postJson('/api/posts', [
            'title' => 'new post',
            'body' => 'body',
            'picture' => $picture,
            'author_id' => $author->id
        ]);
        
        $post = Post::first();

        // ACT
        $response = $this->deleteJson('/api/posts/' . $post->id);

        // ASSERT
        $response->assertJsonFragment([
            'code' => 200,
            'status' => 'success',
            'message' => 'Post deleted successfully',
        ]);
        $this->assertDatabaseCount('posts', 0);
        Storage::disk()->assertMissing($post->picture);
    }

    public function test_guest_could_not_delete_a_non_existing_post(): void
    {
        // ARRANGE
        $author = Author::factory()->create();
        $post = Post::factory()->create(['author_id' => $author->id]);
        // ACT
        $response = $this->deleteJson('/api/posts/' . $post->id + 1);

        // ASSERT
        $response->assertStatus(404);
        $this->assertDatabaseCount('posts', 1);
    }
}
