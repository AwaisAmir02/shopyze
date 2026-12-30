<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Product;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockRegistry;
use App\Support\StoreTime;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

class MoreBlocksTest extends StoreTestCase
{
    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/home/{$path}"), $data + ['revision' => BuilderDraft::value('revision')]);
    }

    private function add(string $type): string
    {
        $this->asOwner()->getJson($this->url('admin/builder/home/draft'))->assertOk();
        $uid = $this->change('POST', 'blocks', ['type' => $type])->assertCreated()->json('uid');
        $this->asOwner()->get($this->url("admin/builder/home/blocks/{$uid}"))->assertOk();

        return $uid;
    }

    /** Saves the block, publishes it, and is the store's home page. */
    private function publish(string $uid, array $config, array $style = []): TestResponse
    {
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'A <b>title</b>', 'config' => $config, 'style' => $style])->assertOk();
        $this->change('POST', 'publish')->assertOk();

        return $this->shop('/')->assertOk();
    }

    private function refuses(string $uid, array $config, string $field): void
    {
        $this->change('PATCH', "blocks/{$uid}", ['config' => $config])->assertStatus(422)->assertJsonValidationErrors("config.{$field}");
    }

    public function test_every_new_block_can_be_added_and_edited(): void
    {
        foreach (['multicolumn', 'category_grid', 'blog_posts', 'newsletter', 'faq', 'map', 'countdown', 'rich_columns'] as $type) {
            $this->add($type);
            $block = app(BlockRegistry::class)->find($type);
            $this->assertEquals($block->normalize($block->defaults()), $block->normalize($block->normalize($block->defaults())), $type);
        }
        // The other defaults are ready to publish; a map needs its address first.
        $this->change('POST', 'publish')->assertStatus(422)->assertJsonCount(1, 'errors')->assertSee('Enter the address to show on the map.');
    }

    public function test_multicolumn(): void
    {
        $uid = $this->add('multicolumn');
        $row = ['icon' => 'truck', 'heading' => 'Fast <i>', 'text' => 'Two days', 'link_label' => 'More', 'link_url' => '/pages/about'];
        $this->refuses($uid, ['items' => [['icon' => 'skull'] + $row]], 'items.0.icon');
        $this->refuses($uid, ['items' => [['link_url' => 'javascript:x'] + $row]], 'items.0.link_url');
        $this->publish($uid, ['items' => [$row, ['icon' => '', 'heading' => '', 'text' => '', 'link_label' => '', 'link_url' => '']]], ['padding' => 'lg', 'columns' => '2'])
            ->assertSee('A &lt;b&gt;title&lt;/b&gt;', false)->assertSee('Fast &lt;i&gt;', false)->assertSee('href="/pages/about"', false)
            ->assertSee('data-padding="lg"', false)->assertSee('data-columns="2"', false);
        $this->assertCount(1, StorefrontSection::where('section_type', 'multicolumn')->first()->config['items']);

        StorefrontSection::where('section_type', 'multicolumn')->update(['config' => ['items' => [['link_url' => 'javascript:x'] + $row]]]);
        $this->shop('/')->assertSee('Two days')->assertDontSee('javascript:x', false);
    }

    public function test_the_category_list_follows_the_categories(): void
    {
        $uid = $this->add('category_grid');
        $shoes = Category::create(['name' => 'Only Shoes', 'slug' => 'only-shoes']);
        $boots = Category::create(['name' => 'Only Boots', 'slug' => 'only-boots', 'parent_id' => $shoes->id]);
        foreach ([[$shoes, 'active'], [$boots, 'active'], [$boots, 'draft']] as $i => [$category, $status]) {
            Product::create(['name' => "Pair {$i}", 'slug' => "pair-{$i}", 'price' => 10, 'status' => $status, 'category_id' => $category->id]);
        }
        $grid = fn () => app(BlockRegistry::class)->find('category_grid')->resolve(StorefrontSection::where('section_type', 'category_grid')->first());
        $names = fn () => array_map(fn ($item) => $item['category']->name, $grid()['items'] ?? []);

        $this->publish($uid, ['source' => 'top', 'limit' => 24, 'count' => 'show'])->assertSee('data-section="category-grid"', false)->assertSee($shoes->url(), false);
        $this->assertContains('Only Shoes', $names());
        $this->assertNotContains('Only Boots', $names());
        $this->assertSame(2, collect($grid()['items'])->firstWhere('category.id', $shoes->id)['count']);

        $this->change('PATCH', "blocks/{$uid}", ['config' => ['source' => 'inside', 'category_id' => '', 'limit' => 4, 'count' => 'show']])->assertOk();
        $this->change('POST', 'publish')->assertStatus(422)->assertSee('Choose the category to look in.');
        $this->refuses($uid, ['source' => 'inside', 'category_id' => 999999, 'limit' => 4, 'count' => 'show'], 'category_id');
        $this->publish($uid, ['source' => 'inside', 'category_id' => $shoes->id, 'limit' => 4, 'count' => 'hide']);
        $this->assertSame(['Only Boots'], $names());
        $this->assertNull($grid()['items'][0]['count']);

        // Nothing inside it any more: the block is not shown.
        $boots->update(['parent_id' => null]);
        $this->shop('/')->assertDontSee('data-section="category-grid"', false);
    }

    public function test_blog_posts_shows_the_newest_published_ones(): void
    {
        $uid = $this->add('blog_posts');
        Post::query()->delete();
        $this->refuses($uid, ['limit' => 50, 'more' => 'show'], 'limit');
        $this->publish($uid, ['limit' => 1, 'more' => 'hide'])->assertDontSee('data-section="blog-posts"', false);

        Post::create(['title' => 'Older post', 'slug' => 'older', 'status' => 'published', 'body' => '<div>x</div>'])->forceFill(['published_at' => now()->subDay()])->save();
        Post::create(['title' => 'Newer post', 'slug' => 'newer', 'status' => 'published', 'body' => '<div>Its beginning</div>']);
        Post::create(['title' => 'Draft post', 'slug' => 'draft', 'status' => 'draft', 'body' => '<div>x</div>']);
        $this->shop('/')->assertSee('data-post-slug="newer"', false)->assertSee('Its beginning')->assertDontSee('data-post-slug="older"', false)->assertDontSee('Draft post');
        $this->publish($uid, ['limit' => 3, 'more' => 'show'])->assertSeeInOrder(['data-post-slug="newer"', 'data-post-slug="older"', 'All posts'], false);
    }

    public function test_the_newsletter_block_signs_up_without_promising_a_code(): void
    {
        $uid = $this->add('newsletter');
        $this->publish($uid, ['text' => 'News <b>', 'button_label' => 'Join us'])->assertSee('News &lt;b&gt;', false)->assertSee('Join us')->assertSee('name="from" value="block"', false);

        $this->post($this->url('newsletter/subscribe'), ['email' => 'new@example.test', 'from' => 'block'])->assertSessionHas('success', 'Thanks for subscribing!');
        $this->assertTrue(NewsletterSubscriber::where('email', 'new@example.test')->exists());
        $this->post($this->url('newsletter/subscribe'), ['email' => 'other@example.test'])->assertSessionHas('success', fn ($text) => str_contains($text, '10% off'));
    }

    public function test_faq(): void
    {
        $uid = $this->add('faq');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['items' => [['question' => 'Only a question', 'answer' => '']], 'open' => 'none']])->assertOk();
        $this->change('POST', 'publish')->assertStatus(422)->assertSee('Each question needs an answer.');
        $this->publish($uid, ['items' => [['question' => 'Where?', 'answer' => 'Here <script>x</script>'], ['question' => 'When?', 'answer' => 'Now']], 'open' => 'first'])
            ->assertSee('<details class="group/faq"  open >', false)->assertSee('Here &lt;script&gt;x', false)->assertSee('When?');
    }

    public function test_map_only_ever_frames_google_maps(): void
    {
        $uid = $this->add('map');
        $this->publish($uid, ['address' => '12 Mall Road, "Lahore" & more', 'hours' => "Mon 9-5\nSun closed", 'phone' => '0300 123<b>', 'height' => 'large'])
            ->assertSee('src="https://maps.google.com/maps?q=12%20Mall%20Road%2C%20%22Lahore%22%20%26%20more&amp;z=15&amp;output=embed&amp;hl=en"', false)
            ->assertSee('Sun closed')->assertSee('href="tel:0300123"', false)->assertSee('Get directions');
        $this->refuses($uid, ['address' => str_repeat('a', 300)], 'address');
    }

    public function test_countdown(): void
    {
        $uid = $this->add('countdown');
        $zone = StoreTime::zone();
        $at = fn ($time) => $time->copy()->setTimezone($zone)->format('Y-m-d\TH:i');
        $soon = now()->addDays(2)->startOfMinute();
        $config = ['ends_at' => $at($soon), 'button_label' => 'Shop', 'button_url' => '/cart', 'after' => 'hide', 'ended_text' => ''];
        $this->refuses($uid, ['ends_at' => 'tomorrow'] + $config, 'ends_at');
        $this->refuses($uid, ['button_url' => 'javascript:x'] + $config, 'button_url');

        $this->publish($uid, $config)->assertSee('data-countdown="' . $soon->getTimestamp() . '"', false)->assertSee('href="/cart"', false);

        // Over: gone, or its text.
        $this->travel(3)->days();
        $this->shop('/')->assertDontSee('data-section="countdown"', false);
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['after' => 'text'] + $config])->assertOk();
        $this->change('POST', 'publish')->assertStatus(422)->assertSee('Write what to show when the time is up.');
        $this->publish($uid, ['after' => 'text', 'ended_text' => 'The sale is over'] + $config)->assertSee('The sale is over')->assertDontSee('data-countdown=', false);
    }

    public function test_rich_columns_are_sanitized(): void
    {
        $uid = $this->add('rich_columns');
        $this->refuses($uid, ['columns' => array_fill(0, 4, ['html' => 'x']), 'layout' => 'equal'], 'columns');
        $this->publish($uid, ['columns' => [['html' => '<div><strong>One</strong><script>alert(1)</script></div>'], ['html' => '<div onclick="x()">Two</div>']], 'layout' => 'left'])
            ->assertSee('<strong>One</strong>', false)->assertSee('md:grid-cols-[2fr_1fr]', false)->assertDontSee('alert(1)', false)->assertDontSee('onclick="x()"', false);

        StorefrontSection::where('section_type', 'rich_columns')->update(['config' => ['columns' => [['html' => '<img src=x onerror=alert(1)>Raw']], 'layout' => 'x']]);
        $this->shop('/')->assertSee('Raw')->assertDontSee('onerror', false);
    }
}
