<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BuilderDraft;
use App\Models\Category;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\BuilderContext;
use App\Services\Builder\Canvas;
use App\Services\Builder\DraftManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The page builder for one page: {context} is "home" or "page:<id>".
 * Each change answers with the draft's new state, and must send the revision
 * it was made on (409 when that is out of date).
 */
class BuilderController extends Controller
{
    public function __construct(
        private DraftManager $drafts,
        private BlockRegistry $blocks,
        private Canvas $canvas,
    ) {
    }

    /** The editor. */
    public function show(Request $request, string $context): View
    {
        $context = BuilderContext::fromKey($context);

        return view('client.builder.show', [
            'context' => $context,
            'blocks' => $this->blocks->allowedIn($context),
            'state' => $this->stateData($context, $this->drafts->open($context)),
            'select' => $request->query('block'),
        ]);
    }

    /** The draft as a storefront page, shown in the editor's iframe. */
    public function canvas(string $context): View
    {
        $context = BuilderContext::fromKey($context);

        return $this->canvas->page($context, $this->drafts->open($context));
    }

    /** The settings form of one block. */
    public function editBlock(string $context, string $uid): View
    {
        $block = $this->drafts->open(BuilderContext::fromKey($context))->block($uid);
        abort_unless((bool) $block, 404);

        return view('client.builder.panel', [
            'block' => $block,
            'type' => $this->blocks->find($block['type']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** The draft, created from the live page if there is none yet. */
    public function draft(string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->open($context));
    }

    public function storeBlock(Request $request, string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);
        $data = $request->validate([
            'type' => 'required|string',
            'before' => 'nullable|string',
            'preset' => 'nullable|string',
        ]);
        [$draft, $uid] = $this->drafts->add($context, $this->revision($request), $data['type'], $data['before'] ?? null, $data['preset'] ?? 'default');

        return $this->state($context, $draft, ['uid' => $uid, 'html' => $this->canvas->block($draft, $uid)], 201);
    }

    /** Autosave of one block: any of title, subtitle, is_enabled, config and style. */
    public function updateBlock(Request $request, string $context, string $uid): JsonResponse
    {
        $context = BuilderContext::fromKey($context);
        $values = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'subtitle' => 'sometimes|nullable|string|max:255',
            'is_enabled' => 'sometimes|boolean',
            'config' => 'sometimes|nullable|array',
            'style' => 'sometimes|nullable|array',
        ]);
        foreach (['config', 'style'] as $key) {
            if ($request->has($key)) {
                $values[$key] = $request->input($key) ?? [];
            }
        }
        if (isset($values['is_enabled'])) {
            $values['is_enabled'] = $request->boolean('is_enabled');
        }

        $draft = $this->drafts->update($context, $this->revision($request), $uid, $values);

        return $this->state($context, $draft, ['html' => $this->canvas->block($draft, $uid)]);
    }

    public function duplicateBlock(Request $request, string $context, string $uid): JsonResponse
    {
        $context = BuilderContext::fromKey($context);
        [$draft, $copy] = $this->drafts->duplicate($context, $this->revision($request), $uid);

        return $this->state($context, $draft, ['uid' => $copy, 'html' => $this->canvas->block($draft, $copy)], 201);
    }

    /** Undo or redo a change of the draft. */
    public function step(Request $request, string $context, string $direction): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->step($context, $this->revision($request), $direction === 'redo'));
    }

    public function destroyBlock(Request $request, string $context, string $uid): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->remove($context, $this->revision($request), $uid));
    }

    /** Expects order[] = every block's uid in the new sequence. */
    public function reorder(Request $request, string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);
        $data = $request->validate(['order' => 'required|array', 'order.*' => 'string|distinct']);

        return $this->state($context, $this->drafts->reorder($context, $this->revision($request), $data['order']));
    }

    public function publish(Request $request, string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->publish($context, $this->revision($request), $request->boolean('force')));
    }

    public function undoPublish(Request $request, string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->undoPublish($context, $this->revision($request), $request->boolean('force')));
    }

    public function discard(Request $request, string $context): JsonResponse
    {
        $context = BuilderContext::fromKey($context);

        return $this->state($context, $this->drafts->discard($context, $this->revision($request)));
    }

    private function revision(Request $request): int
    {
        return (int) $request->validate(['revision' => 'required|integer'])['revision'];
    }

    private function state(BuilderContext $context, BuilderDraft $draft, array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json($extra + $this->stateData($context, $draft), $status);
    }

    private function stateData(BuilderContext $context, BuilderDraft $draft): array
    {
        return [
            'revision' => $draft->revision,
            'has_changes' => $this->drafts->hasChanges($draft),
            'live_changed' => $this->drafts->liveChanged($context, $draft),
            'can_undo' => $draft->previous_blocks !== null,
            'steps' => $this->drafts->steps($draft),
            'last_published_at' => $draft->last_published_at?->toIso8601String(),
            'blocks' => array_map(fn (array $block) => [
                'uid' => $block['uid'],
                'type' => $block['type'],
                'label' => $this->blocks->label($block['type']),
                'title' => $block['title'],
                'is_enabled' => $block['is_enabled'],
                'pinned' => (bool) $this->blocks->find($block['type'])?->pinned(),
                'single' => (bool) $this->blocks->find($block['type'])?->single(),
            ], $draft->blocks),
        ];
    }
}
