<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Models\MediaAsset;
use App\Models\StorefrontSection;
use App\Services\Media\MediaLibrary;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

class DraftTest extends StoreTestCase
{
    private string $context = 'home';

    private function api(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/{$this->context}/{$path}"), $data);
    }

    private function open(): array
    {
        return $this->api('GET', 'draft')->assertOk()->json();
    }

    /** Make a change on the current revision. */
    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->api($method, $path, $data + ['revision' => BuilderDraft::where('context', $this->context)->value('revision')]);
    }

    private function add(string $type, array $config = [], ?string $before = null): string
    {
        $uid = $this->change('POST', 'blocks', ['type' => $type, 'before' => $before])->assertCreated()->json('uid');
        if ($config) {
            $this->change('PATCH', "blocks/{$uid}", ['config' => $config])->assertOk();
        }

        return $uid;
    }

    private function live(): array
    {
        return StorefrontSection::where('page_id', $this->context === 'home' ? null : (int) substr($this->context, 5))
            ->orderBy('sort_order')->get()->toArray();
    }

    public function test_opening_creates_a_draft_from_the_live_sections(): void
    {
        $before = $this->live();
        $state = $this->open();
        $this->assertSame([1, false, false, false, null], [$state['revision'], $state['has_changes'], $state['live_changed'], $state['can_undo'], $state['last_published_at']]);
        $this->assertSame(['hero_slider', 'product_carousel'], array_column($state['blocks'], 'type'));
        $this->assertSame(['s' . $before[0]['id'], 's' . $before[1]['id']], array_column($state['blocks'], 'uid'));
        $this->assertSame(1, $this->open()['revision']);
        $this->assertSame(1, BuilderDraft::count());
        $this->assertSame($before, $this->live());
    }

    public function test_changes_stay_in_the_draft(): void
    {
        $this->open();
        $before = $this->live();
        $carousel = 's' . $before[1]['id'];
        $text = $this->add('text_block', ['html' => '<h1>Draft words</h1><script>x</script>'], $carousel);
        $this->change('PATCH', "blocks/{$carousel}", ['title' => 'Renamed', 'is_enabled' => false])->assertOk()->assertJsonPath('has_changes', true);

        $draft = BuilderDraft::first();
        $this->assertSame(['s' . $before[0]['id'], $text, $carousel], array_column($draft->blocks, 'uid'));
        $this->assertSame('<h2>Draft words</h2>', $draft->block($text)['config']['html']);
        $this->assertSame(['Renamed', false, 8], [$draft->block($carousel)['title'], $draft->block($carousel)['is_enabled'], $draft->block($carousel)['config']['limit']]);
        $this->assertSame($this->owner->id, $draft->updated_by);

        $this->assertSame($before, $this->live());
        $this->shop('/')->assertSee('New Arrivals')->assertDontSee('Draft words');

        $this->change('DELETE', "blocks/{$text}")->assertOk();
        $this->change('DELETE', "blocks/{$text}")->assertNotFound();
        $this->change('POST', 'discard')->assertOk()->assertJsonPath('has_changes', false);
        $this->assertSame('New Arrivals', BuilderDraft::first()->block($carousel)['title']);
    }

    public function test_a_stale_revision_is_refused(): void
    {
        $state = $this->open();
        $uid = $state['blocks'][1]['uid'];
        $this->api('PATCH', "blocks/{$uid}", ['revision' => 1, 'title' => 'Tab one'])->assertOk()->assertJsonPath('revision', 2);

        foreach ([['PATCH', "blocks/{$uid}", ['title' => 'Tab two']], ['POST', 'blocks', ['type' => 'divider']], ['DELETE', "blocks/{$uid}", []],
            ['POST', 'reorder', ['order' => array_column($state['blocks'], 'uid')]], ['POST', 'publish', []], ['POST', 'discard', []], ['POST', 'undo-publish', []]] as [$method, $path, $data]) {
            $this->api($method, $path, $data + ['revision' => 1])->assertStatus(409)->assertJsonPath('reason', 'revision');
        }
        $this->assertSame(['Tab one', 2], [BuilderDraft::first()->block($uid)['title'], BuilderDraft::first()->revision]);
        $this->api('PATCH', "blocks/{$uid}", ['title' => 'x'])->assertStatus(422)->assertJsonValidationErrors('revision');
    }

    public function test_drafts_are_checked_for_format_and_publishing_for_completeness(): void
    {
        $this->open();
        $uid = $this->add('image_text');
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['alt' => 'No image yet', 'image_position' => 'left']])->assertOk();
        $this->change('PATCH', "blocks/{$uid}", ['config' => ['image_url' => 'javascript:x']])->assertStatus(422)->assertJsonValidationErrors('config.image_url');
        $this->assertSame('No image yet', BuilderDraft::first()->block($uid)['config']['alt']);

        $before = $this->live();
        $this->change('POST', 'publish')->assertStatus(422)->assertJsonValidationErrors("blocks.{$uid}");
        $this->assertSame($before, $this->live());

        // A hidden block may stay unfinished.
        $this->change('PATCH', "blocks/{$uid}", ['is_enabled' => false])->assertOk();
        $this->change('POST', 'publish')->assertOk();
        $this->assertCount(3, $this->live());
    }

    public function test_publish_keeps_section_ids(): void
    {
        $gone = $this->section('divider', ['style' => 'line', 'size' => 'sm']);
        $same = $this->section('text_block', ['html' => '<div>Same</div>'], ['sort_order' => 60, 'title' => 'Keep']);
        StorefrontSection::query()->update(['updated_at' => '2020-01-01 00:00:00']);
        [$hero, $carousel] = $this->live();

        $state = $this->open();
        $new = $this->add('text_block', ['html' => '<div>Fresh block</div>']);
        $this->change('PATCH', "blocks/s{$carousel['id']}", ['title' => 'Best picks'])->assertOk();
        $this->change('DELETE', "blocks/s{$gone->id}")->assertOk();
        $this->change('POST', 'reorder', ['order' => ["s{$hero['id']}", $new, "s{$same->id}", "s{$carousel['id']}"]])->assertOk();
        $this->change('POST', 'publish')->assertOk()->assertJson(['has_changes' => false, 'live_changed' => false, 'can_undo' => true]);

        $live = $this->live();
        $this->assertSame([$hero['id'], $live[1]['id'], $same->id, $carousel['id']], array_column($live, 'id'));
        $this->assertSame([0, 1, 2, 3], array_column($live, 'sort_order'));
        $this->assertGreaterThan($same->id, $live[1]['id']);
        $this->assertSame('Best picks', $live[3]['title']);
        $this->assertNull(StorefrontSection::find($gone->id));
        // An untouched section in the same place isn't rewritten.
        $this->assertStringStartsWith('2020-01-01', $live[0]['updated_at']);
        $this->shop('/')->assertSeeInOrder(['Fresh block', 'Same', 'Best picks']);

        // The draft keeps the block's uid, now tied to its row: publishing again updates it.
        $this->assertSame($live[1]['id'], BuilderDraft::first()->block($new)['id']);
        $this->change('PATCH', "blocks/{$new}", ['title' => 'Again'])->assertOk();
        $this->change('POST', 'publish')->assertOk();
        $this->assertSame(array_column($live, 'id'), array_column($this->live(), 'id'));
        $this->assertNotNull(BuilderDraft::first()->last_published_at);
        $this->assertNotSame([], $state);
    }

    public function test_undo_restores_the_previous_live_sections_with_their_ids(): void
    {
        $gone = $this->section('text_block', ['html' => '<div>Old text</div>']);
        $columns = fn () => array_map(fn ($s) => array_diff_key($s, ['created_at' => 1, 'updated_at' => 1, 'sort_order' => 1]), $this->live());
        $before = $columns();

        $this->open();
        $this->change('POST', 'undo-publish')->assertStatus(422);
        $this->change('DELETE', "blocks/s{$gone->id}");
        $this->add('text_block', ['html' => '<div>New text</div>']);
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/')->assertSee('New text')->assertDontSee('Old text');

        // Publishing again without changes must not use up the undo.
        $this->change('POST', 'publish')->assertOk()->assertJsonPath('can_undo', true);

        $this->change('POST', 'undo-publish')->assertOk()->assertJson(['can_undo' => false, 'has_changes' => false]);
        $this->assertEquals($before, $columns());
        $this->shop('/')->assertSee('Old text')->assertDontSee('New text');
    }

    public function test_reordering_rows_inside_a_block_is_a_change(): void
    {
        $rows = [['image_url' => 'https://x.test/b.jpg', 'caption' => null], ['image_url' => 'https://x.test/a.jpg', 'caption' => null]];
        $gallery = $this->section('image_gallery', ['images' => $rows]);
        $this->open();
        $this->change('PATCH', "blocks/s{$gallery->id}", ['config' => ['images' => array_reverse($rows)]])->assertJsonPath('has_changes', true);
        $this->change('POST', 'publish')->assertOk();
        $this->assertSame('https://x.test/a.jpg', $gallery->fresh()->config['images'][0]['image_url']);
    }

    public function test_undo_keeps_newer_draft_changes(): void
    {
        $this->open();
        $first = $this->add('text_block', ['html' => '<div>Published</div>']);
        $this->change('POST', 'publish')->assertOk();
        $second = $this->add('text_block', ['html' => '<div>Newer work</div>']);
        $this->change('POST', 'undo-publish')->assertOk()->assertJsonPath('has_changes', true);
        $this->assertCount(2, $this->live());

        $this->change('POST', 'publish')->assertOk();
        $this->assertCount(4, $this->live());
        $this->assertNotNull(BuilderDraft::first()->block($first)['id']);
        $this->assertNotNull(BuilderDraft::first()->block($second)['id']);
    }

    public function test_live_edits_outside_the_builder(): void
    {
        $carousel = $this->live()[1]['id'];
        $this->open();

        // No draft changes: the draft just follows.
        StorefrontSection::find($carousel)->update(['title' => 'Edited in the form']);
        $this->assertSame('Edited in the form', $this->open()['blocks'][1]['title']);

        // With draft changes: publish asks first.
        $this->change('PATCH', "blocks/s{$carousel}", ['title' => 'Draft title'])->assertOk();
        StorefrontSection::find($carousel)->update(['title' => 'Form again']);
        $this->assertTrue($this->open()['live_changed']);
        $this->change('POST', 'publish')->assertStatus(409)->assertJsonPath('reason', 'live_changed');
        $this->assertSame('Form again', StorefrontSection::find($carousel)->title);
        $this->change('POST', 'publish', ['force' => true])->assertOk();
        $this->assertSame('Draft title', StorefrontSection::find($carousel)->title);

        // Undo is just as careful.
        StorefrontSection::find($carousel)->update(['title' => 'Third edit']);
        $this->change('POST', 'undo-publish')->assertStatus(409)->assertJsonPath('reason', 'live_changed');
        $this->change('POST', 'undo-publish', ['force' => true])->assertOk();
        $this->assertSame('Form again', StorefrontSection::find($carousel)->title);
    }

    public function test_hero_is_single_and_always_first(): void
    {
        $page = $this->cmsPage();
        $this->context = "page:{$page->id}";
        $this->open();
        $text = $this->add('text_block');
        $hero = $this->add('hero_slider');
        $this->assertSame([$hero, $text], array_column(BuilderDraft::first()->blocks, 'uid'));
        $this->change('POST', 'reorder', ['order' => [$text, $hero]])->assertOk()->assertJsonPath('blocks.0.uid', $hero);
        $this->change('POST', 'blocks', ['type' => 'hero_slider'])->assertStatus(422);
        $this->change('POST', 'blocks', ['type' => 'seo_block'])->assertStatus(422);
        $this->change('POST', 'reorder', ['order' => [$text]])->assertStatus(422);
    }

    public function test_page_drafts_are_separate_and_deleted_with_the_page(): void
    {
        $page = $this->cmsPage();
        $home = $this->live();
        $this->open();
        $this->context = "page:{$page->id}";
        $this->assertSame([], $this->open()['blocks']);
        $this->add('text_block', ['html' => '<div>On the page</div>']);
        $this->change('POST', 'publish')->assertOk();
        $this->shop('/pages/lookbook')->assertSee('On the page');
        $this->shop('/')->assertDontSee('On the page');
        // The page was empty before, and undo can go back to that.
        $this->change('POST', 'undo-publish')->assertOk();
        $this->assertSame([], $this->live());

        $page->delete();
        $this->assertSame(['home'], BuilderDraft::pluck('context')->all());
        $this->context = 'home';
        $this->assertSame($home, $this->live());
    }

    public function test_only_the_owner_and_only_their_store(): void
    {
        $path = $this->url('admin/builder/home/draft');
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs($this->makeStaff(), 'client')->getJson($path)->assertForbidden();

        $page = $this->cmsPage();
        [, $otherOwner] = $this->makeStore('other');
        $this->actingAs($otherOwner, 'client')->getJson($this->url("admin/builder/page:{$page->id}/draft", 'other'))->assertNotFound();
        $this->asOwner()->getJson($this->url('admin/builder/nope/draft'))->assertNotFound();

        // Same context key, two stores, two drafts.
        $this->actingAs($otherOwner, 'client')->getJson($this->url('admin/builder/home/draft', 'other'))->assertOk();
        $this->asOwner()->getJson($path)->assertOk();
        $this->assertSame(2, BuilderDraft::withoutGlobalScopes()->count());
    }

    public function test_images_in_a_draft_count_as_used(): void
    {
        $asset = MediaAsset::create(['path' => 'x', 'url' => $this->upload('draft.jpg'), 'original_name' => 'draft.jpg', 'mime_type' => 'image/jpeg', 'size' => 1]);
        $this->open();
        $this->add('image_gallery', ['images' => [['image_url' => $asset->url, 'caption' => null]]]);
        $this->assertSame(['Page builder draft of “Homepage”'], app(MediaLibrary::class)->usages($asset));
    }
}
