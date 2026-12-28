<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BuilderDraft;
use App\Services\Builder\BlockRegistry;
use App\Services\Builder\BuilderContext;
use App\Services\Builder\DraftManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The page builder's API for one page: {context} is "home" or "page:<id>".
 * Each change answers with the draft's new state, and must send the revision
 * it was made on (409 when that is out of date).
 */
class BuilderController extends Controller
{
    public function __construct(private DraftManager $drafts, private BlockRegistry $blocks)
    {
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
        ]);
        [$draft, $uid] = $this->drafts->add($context, $this->revision($request), $data['type'], $data['before'] ?? null);

        return $this->state($context, $draft, ['uid' => $uid], 201);
    }

    /** Autosave of one block: any of title, subtitle, is_enabled and config. */
    public function updateBlock(Request $request, string $context, string $uid): JsonResponse
    {
        $context = BuilderContext::fromKey($context);
        $values = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'subtitle' => 'sometimes|nullable|string|max:255',
            'is_enabled' => 'sometimes|boolean',
            'config' => 'sometimes|nullable|array',
        ]);
        if ($request->has('config')) {
            $values['config'] = $request->input('config') ?? [];
        }
        if (isset($values['is_enabled'])) {
            $values['is_enabled'] = $request->boolean('is_enabled');
        }

        return $this->state($context, $this->drafts->update($context, $this->revision($request), $uid, $values));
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
        return response()->json($extra + [
            'revision' => $draft->revision,
            'has_changes' => $this->drafts->hasChanges($draft),
            'live_changed' => $this->drafts->liveChanged($context, $draft),
            'can_undo' => $draft->previous_blocks !== null,
            'last_published_at' => $draft->last_published_at?->toIso8601String(),
            'blocks' => array_map(fn (array $block) => [
                'uid' => $block['uid'],
                'type' => $block['type'],
                'label' => $this->blocks->label($block['type']),
                'title' => $block['title'],
                'is_enabled' => $block['is_enabled'],
                'pinned' => (bool) $this->blocks->find($block['type'])?->pinned(),
            ], $draft->blocks),
        ], $status);
    }
}
