<?php

namespace Tests\Feature\Builder;

use App\Models\BuilderDraft;
use App\Models\BuilderDraftStep;
use App\Models\StorefrontSection;
use App\Services\Builder\DraftHistory;
use Illuminate\Testing\TestResponse;
use Tests\Support\StoreTestCase;

class HistoryTest extends StoreTestCase
{
    private function change(string $method, string $path, array $data = []): TestResponse
    {
        return $this->asOwner()->json($method, $this->url("admin/builder/home/{$path}"), $data + ['revision' => BuilderDraft::value('revision') ?? 1]);
    }

    private function titles(): array
    {
        return array_column(BuilderDraft::first()->blocks, 'title');
    }

    private function carousel(): string
    {
        return collect(BuilderDraft::first()->blocks)->firstWhere('type', 'product_carousel')['uid'];
    }

    public function test_undo_and_redo_walk_through_the_changes(): void
    {
        $this->change('GET', 'draft')->assertOk()->assertJsonPath('steps', ['undo' => false, 'redo' => false]);
        $start = BuilderDraft::first()->blocks;
        $uid = $this->carousel();
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'One'])->assertJsonPath('steps', ['undo' => true, 'redo' => false]);
        $this->travel(10)->seconds();
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'Two']);
        $this->change('DELETE', "blocks/{$uid}")->assertOk();

        $this->change('POST', 'undo')->assertOk()->assertJsonPath('steps', ['undo' => true, 'redo' => true]);
        $this->assertContains('Two', $this->titles());
        $this->change('POST', 'undo');
        $this->assertContains('One', $this->titles());
        $this->change('POST', 'undo')->assertJsonPath('steps', ['undo' => false, 'redo' => true])->assertJsonPath('has_changes', false);
        $this->assertEquals($start, BuilderDraft::first()->blocks);
        $this->change('POST', 'undo')->assertStatus(422);

        $this->change('POST', 'redo');
        $this->change('POST', 'redo')->assertOk();
        $this->assertContains('Two', $this->titles());
        // A new change starts a new future.
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'Three'])->assertJsonPath('steps', ['undo' => true, 'redo' => false]);
        $this->assertSame(2 + 1, BuilderDraftStep::count());
        // Nothing of this reached the shop.
        $this->shop('/')->assertSee('New Arrivals')->assertDontSee('Three');
    }

    public function test_typing_is_one_step_and_the_history_has_an_end(): void
    {
        $this->freezeTime(); // however slow the requests are
        $this->change('GET', 'draft');
        $uid = $this->carousel();
        foreach (['H', 'He', 'Hel', 'Hell', 'Hello'] as $title) {
            $this->change('PATCH', "blocks/{$uid}", ['title' => $title]);
            $this->travel(2)->seconds();
        }
        $this->change('PATCH', "blocks/{$uid}", ['is_enabled' => false]);
        // Saving what is there already is no step.
        $this->change('PATCH', "blocks/{$uid}", ['is_enabled' => false]);
        $this->assertSame(2, BuilderDraftStep::count());

        for ($i = 0; $i < DraftHistory::MAX_STEPS + 3; $i++) {
            $this->change('PATCH', "blocks/{$uid}", ['is_enabled' => (bool) ($i % 2 === 0)]);
            $this->travel(5)->seconds();
        }
        $this->assertSame(DraftHistory::MAX_STEPS, BuilderDraftStep::count());
    }

    public function test_a_duplicate_follows_its_block_and_is_independent(): void
    {
        $this->change('GET', 'draft');
        $uid = $this->carousel();
        $this->change('POST', 'blocks', ['type' => 'text_block'])->assertCreated();
        $this->change('PATCH', "blocks/{$uid}", ['title' => 'Original', 'style' => ['align' => 'center']])->assertOk();
        $copy = $this->change('POST', "blocks/{$uid}/duplicate")->assertCreated()->assertJsonStructure(['uid', 'html'])->json('uid');
        $blocks = BuilderDraft::first()->blocks;
        $this->assertSame(['hero_slider', 'product_carousel', 'product_carousel', 'text_block'], array_column($blocks, 'type'));
        $this->assertSame([$copy, null, 'Original'], [$blocks[2]['uid'], $blocks[2]['id'], $blocks[2]['title']]);
        $this->assertEquals([$blocks[1]['config'], $blocks[1]['style']], [$blocks[2]['config'], $blocks[2]['style']]);

        $this->change('PATCH', "blocks/{$copy}", ['title' => 'Copy']);
        $this->assertSame([null, 'Original', 'Copy', null], [null, ...array_slice($this->titles(), 1)]);
        $this->change('POST', "blocks/{$blocks[0]['uid']}/duplicate")->assertStatus(422);
        $this->change('POST', 'blocks/nope/duplicate')->assertNotFound();
    }

    public function test_the_history_outlives_a_publish_and_a_discard(): void
    {
        $this->change('GET', 'draft');
        $copy = $this->change('POST', "blocks/{$this->carousel()}/duplicate")->json('uid');
        $this->change('PATCH', "blocks/{$copy}", ['title' => 'Second row']);
        $this->change('POST', 'publish')->assertOk()->assertJsonPath('steps.undo', true);
        $live = StorefrontSection::where('title', 'Second row')->value('id');

        // Back before the title, and live again under the same section.
        $this->change('POST', 'undo')->assertOk()->assertJsonPath('has_changes', true);
        $this->change('POST', 'publish')->assertOk();
        $this->assertNotNull($section = StorefrontSection::find($live));
        $this->assertNotSame('Second row', $section->title);

        $this->travel(10)->seconds();
        $this->change('PATCH', "blocks/{$copy}", ['title' => 'Regretted']);
        $this->change('POST', 'discard')->assertJsonPath('has_changes', false);
        $this->change('POST', 'undo')->assertOk();
        $this->assertContains('Regretted', $this->titles());
    }
}
