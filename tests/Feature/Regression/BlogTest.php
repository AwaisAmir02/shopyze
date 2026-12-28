<?php

namespace Tests\Feature\Regression;

use App\Models\Post;
use Tests\Support\StoreTestCase;

class BlogTest extends StoreTestCase
{
    public function test_write_publish_and_read(): void
    {
        $this->asOwner()->post($this->url('admin/posts'), [
            'title' => 'Summer Lookbook', 'status' => 'draft', 'body' => '<div>Hello blog</div><script>x()</script>', 'featured_image' => 'https://x.test/p.jpg',
        ])->assertSessionHasNoErrors();
        $post = Post::where('slug', 'summer-lookbook')->firstOrFail();
        $this->assertSame('<div>Hello blog</div>', $post->body);
        $this->assertSame($this->owner->id, $post->author_id);
        $this->shop('/blog/summer-lookbook')->assertNotFound();

        $this->asOwner()->patch($this->url("admin/posts/{$post->id}/status"), ['status' => 'published']);
        $this->assertNotNull($post->fresh()->published_at);
        $this->shop('/blog')->assertOk()->assertSee('Summer Lookbook');
        $this->shop('/blog/summer-lookbook')->assertOk()->assertSee('Hello blog');
    }

    public function test_validation_and_delete(): void
    {
        $this->asOwner()->post($this->url('admin/posts'), ['title' => 'A', 'status' => 'draft', 'featured_image' => 'javascript:x'])->assertSessionHasErrors('featured_image');
        $post = Post::create(['title' => 'B', 'slug' => 'b', 'status' => 'published']);
        $this->asOwner()->get($this->url("admin/posts/{$post->id}/edit"))->assertOk();
        $this->asOwner()->delete($this->url("admin/posts/{$post->id}"));
        $this->assertNull(Post::find($post->id));
    }
}
