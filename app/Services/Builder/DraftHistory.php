<?php

namespace App\Services\Builder;

use App\Models\BuilderDraft;
use App\Models\BuilderDraftStep;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The undo and redo steps of a draft. Call it while the draft is locked. */
class DraftHistory
{
    public const MAX_STEPS = 50;

    /** Typing is saved every half second; within this many seconds it stays one step. */
    private const MERGE_SECONDS = 3;

    /** Remember $blocks, which the draft held before a change. */
    public function push(BuilderDraft $draft, array $blocks, ?string $mergeKey = null): void
    {
        $last = $this->steps($draft, false)->first();
        $hadRedo = $this->steps($draft, true)->delete() > 0;

        if ($last && $mergeKey && ! $hadRedo && $last->merge_key === $mergeKey && $last->updated_at->gte(now()->subSeconds(self::MERGE_SECONDS))) {
            $last->touch();

            return;
        }
        $draft->steps()->create(['merge_key' => $mergeKey, 'blocks' => $blocks]);
        $keep = $this->steps($draft, false)->limit(self::MAX_STEPS)->pluck('id');
        $draft->steps()->whereNotIn('id', $keep)->delete();
    }

    /** Move one step back, or forward again ($redo). False when there is none. */
    public function step(BuilderDraft $draft, bool $redo): bool
    {
        $step = $this->steps($draft, $redo)->first();
        if (! $step) {
            return false;
        }

        // A block published since then has a live section by now.
        $ids = array_column($draft->blocks, 'id', 'uid');
        $blocks = array_map(fn ($block) => ['id' => $block['id'] ?? $ids[$block['uid']] ?? null] + $block, $step->blocks);
        $draft->steps()->create(['is_redo' => ! $redo, 'blocks' => $draft->blocks]);
        $draft->blocks = $blocks;
        $step->delete();

        return true;
    }

    public function clear(BuilderDraft $draft): void
    {
        $draft->steps()->delete();
    }

    /** @return array{undo: bool, redo: bool} whether there is a step each way */
    public function available(BuilderDraft $draft): array
    {
        $kinds = $draft->steps()->distinct()->pluck('is_redo')->all();

        return ['undo' => in_array(false, $kinds, true), 'redo' => in_array(true, $kinds, true)];
    }

    private function steps(BuilderDraft $draft, bool $redo): HasMany
    {
        return $draft->steps()->where('is_redo', $redo)->latest('id');
    }
}
