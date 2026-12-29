<?php

namespace App\Services\Builder;

use App\Exceptions\BuilderConflict;
use App\Models\ActivityLog;
use App\Models\BuilderDraft;
use App\Services\Builder\Blocks\Block;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Everything the page builder does to a page: open its draft, change blocks,
 * undo and redo that, publish the draft to the live sections, undo that, or
 * discard the draft.
 * The storefront only ever reads live sections, so nothing shows to shoppers
 * before publish().
 *
 * Every change names the revision it was made on. If the draft has moved on
 * (another tab, another user), it is refused with a BuilderConflict.
 */
class DraftManager
{
    public const MAX_BLOCKS = 100;

    public function __construct(
        private BlockRegistry $registry,
        private LiveSections $live,
        private BlockValidator $validator,
        private DraftHistory $history,
    ) {
    }

    /**
     * The page's draft, started from the live sections the first time. A
     * draft without changes of its own follows edits made to the live
     * sections elsewhere (the section forms).
     */
    public function open(BuilderContext $context): BuilderDraft
    {
        $live = $this->live->blocks($context);

        $draft = BuilderDraft::createOrFirst(['context' => $context->key], [
            'blocks' => $live,
            'revision' => 1,
            'base_hash' => $this->live->fingerprint($live),
        ]);

        if (! $draft->wasRecentlyCreated && ! $this->hasChanges($draft) && $this->liveChanged($context, $draft)) {
            return $this->locked($context, $draft->revision, function (BuilderDraft $draft) use ($context) {
                $this->restart($draft, $this->live->blocks($context));
                $this->history->clear($draft);
            });
        }

        return $draft;
    }

    /** Whether the draft differs from the live sections it started from. */
    public function hasChanges(BuilderDraft $draft): bool
    {
        return $this->live->fingerprint($draft->blocks) !== $draft->base_hash;
    }

    /** Whether the live sections were edited outside the builder since then. */
    public function liveChanged(BuilderContext $context, BuilderDraft $draft): bool
    {
        return $this->live->fingerprint($this->live->blocks($context)) !== $draft->base_hash;
    }

    /**
     * Add a block before the block $before, or at the end.
     *
     * @return array{0: BuilderDraft, 1: string} the draft and the new block's uid
     */
    public function add(BuilderContext $context, int $revision, string $type, ?string $before = null, string $preset = 'default'): array
    {
        $block = $this->registry->allowedIn($context)[$type]
            ?? throw ValidationException::withMessages(['type' => 'This block can’t be added to this page.']);
        $config = $block->presets()[$preset]['config'] ?? $block->defaults();
        $uid = 'n' . Str::lower(Str::random(12));

        $draft = $this->change($context, $revision, function (array $blocks) use ($block, $config, $uid, $before) {
            $this->requireRoom($blocks);
            if ($block->single() && collect($blocks)->contains(fn ($b) => $b['type'] === $block->type()
                || ($block->pinned() && $this->registry->find($b['type'])?->pinned()))) {
                throw ValidationException::withMessages(['type' => "There is already one of these ({$this->lower($block)}). Edit that one instead."]);
            }

            $index = array_search($before, array_column($blocks, 'uid'), true);
            array_splice($blocks, $index === false ? count($blocks) : $index, 0, [[
                'uid' => $uid,
                'id' => null,
                'type' => $block->type(),
                'title' => null,
                'subtitle' => null,
                'is_enabled' => true,
                'config' => $config,
                'style' => null,
            ]]);

            return $blocks;
        });

        return [$draft, $uid];
    }

    /**
     * A copy of a block, right after it.
     *
     * @return array{0: BuilderDraft, 1: string} the draft and the copy's uid
     */
    public function duplicate(BuilderContext $context, int $revision, string $uid): array
    {
        $copy = 'n' . Str::lower(Str::random(12));

        $draft = $this->change($context, $revision, function (array $blocks) use ($uid, $copy) {
            $this->requireRoom($blocks);
            $index = $this->indexOf($blocks, $uid);
            if ($this->registry->find($blocks[$index]['type'])?->single()) {
                throw ValidationException::withMessages(['type' => 'There can be only one of these.']);
            }
            array_splice($blocks, $index + 1, 0, [['uid' => $copy, 'id' => null] + $blocks[$index]]);

            return $blocks;
        });

        return [$draft, $copy];
    }

    /** Take back the draft's last change, or put it there again ($redo). Shoppers see nothing of it. */
    public function step(BuilderContext $context, int $revision, bool $redo): BuilderDraft
    {
        return $this->locked($context, $revision, function (BuilderDraft $draft) use ($redo) {
            if (! $this->history->step($draft, $redo)) {
                throw ValidationException::withMessages(['step' => $redo ? 'There is nothing to redo.' : 'There is nothing to undo.']);
            }
        });
    }

    /** @return array{undo: bool, redo: bool} */
    public function steps(BuilderDraft $draft): array
    {
        return $this->history->available($draft);
    }

    /**
     * Change one block. $values may hold title, subtitle, is_enabled, config
     * and style (each of the last two as a whole); what is left out stays as
     * it is.
     */
    public function update(BuilderContext $context, int $revision, string $uid, array $values): BuilderDraft
    {
        return $this->change($context, $revision, function (array $blocks) use ($uid, $values) {
            $index = $this->indexOf($blocks, $uid);

            if (array_key_exists('config', $values) || array_key_exists('style', $values)) {
                $block = $this->registry->find($blocks[$index]['type']);
                abort_unless((bool) $block, 422, 'This block can’t be edited.');
            }

            if (($values['is_enabled'] ?? true) === false) {
                $this->mayGo($blocks[$index]);
            }

            $errors = [];
            if (array_key_exists('config', $values)) {
                $errors += $this->errors('config', $this->validator->forDraft($block, $values['config'] ?? []));
            }
            if (array_key_exists('style', $values)) {
                $errors += $this->errors('style', $this->validator->forStyle($values['style'] ?? []));
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            if (array_key_exists('config', $values)) {
                $values['config'] = $block->normalize($values['config'] ?? []);
            }
            if (array_key_exists('style', $values)) {
                $values['style'] = BlockStyle::normalize($block, $values['style']);
            }

            $blocks[$index] = array_merge($blocks[$index], $values);

            return $blocks;
        }, "{$uid}:" . implode(',', array_keys($values)));
    }

    public function remove(BuilderContext $context, int $revision, string $uid): BuilderDraft
    {
        return $this->change($context, $revision, function (array $blocks) use ($uid) {
            $index = $this->indexOf($blocks, $uid);
            $this->mayGo($blocks[$index]);
            unset($blocks[$index]);

            return array_values($blocks);
        });
    }

    /** @param  list<string>  $uids  every block of the draft, in the new order */
    public function reorder(BuilderContext $context, int $revision, array $uids): BuilderDraft
    {
        return $this->change($context, $revision, function (array $blocks) use ($uids) {
            $byUid = array_column($blocks, null, 'uid');
            if (count($uids) !== count($blocks) || array_diff_key($byUid, array_flip($uids))) {
                throw ValidationException::withMessages(['order' => 'The new order must list every block once.']);
            }

            return array_map(fn ($uid) => $byUid[$uid], $uids);
        });
    }

    /** Throw the draft's changes away and start again from the live sections. */
    public function discard(BuilderContext $context, int $revision): BuilderDraft
    {
        return $this->locked($context, $revision, function (BuilderDraft $draft) use ($context) {
            $before = $draft->blocks;
            $this->restart($draft, $this->live->blocks($context));
            $this->remember($draft, $before);
        });
    }

    /**
     * Write the draft to the live sections, in one transaction.
     *
     * @param  bool  $force  replace live edits made outside the builder
     */
    public function publish(BuilderContext $context, int $revision, bool $force = false): BuilderDraft
    {
        return $this->locked($context, $revision, function (BuilderDraft $draft) use ($context, $force) {
            $before = $this->live->blocks($context);
            if (! $force && $this->live->fingerprint($before) !== $draft->base_hash) {
                throw BuilderConflict::liveChanged();
            }
            if ($this->live->fingerprint($before) === $this->live->fingerprint($draft->blocks)) {
                return; // Nothing to publish; keep the last publish undoable.
            }
            $this->requireComplete($draft->blocks, $before);

            $blocks = $this->live->replace($context, $draft->blocks);
            $this->restart($draft, $blocks);
            $draft->fill(['previous_blocks' => $before, 'last_published_at' => now()]);

            ActivityLog::log('builder.published', "Published \"{$context->name()}\" from the page builder", $context->page);
        });
    }

    /**
     * Put the live sections back to how they were before the last publish.
     * The draft follows, unless it has newer unpublished changes: those are
     * kept. One step only.
     *
     * @param  bool  $force  replace live edits made outside the builder
     */
    public function undoPublish(BuilderContext $context, int $revision, bool $force = false): BuilderDraft
    {
        return $this->locked($context, $revision, function (BuilderDraft $draft) use ($context, $force) {
            if ($draft->previous_blocks === null) {
                throw ValidationException::withMessages(['undo' => 'There is no publish to undo.']);
            }
            if (! $force && $this->liveChanged($context, $draft)) {
                throw BuilderConflict::liveChanged();
            }

            $before = $draft->blocks;
            $hadChanges = $this->hasChanges($draft);
            $blocks = $this->live->replace($context, $draft->previous_blocks, restoreIds: true);
            $this->restart($draft, $blocks, keepBlocks: $hadChanges);
            $this->remember($draft, $before);
            $draft->previous_blocks = null;

            ActivityLog::log('builder.publish_undone', "Undid the last publish of \"{$context->name()}\"", $context->page);
        });
    }

    /** Base the draft on what is live now. */
    private function restart(BuilderDraft $draft, array $live, bool $keepBlocks = false): void
    {
        $draft->base_hash = $this->live->fingerprint($live);
        if (! $keepBlocks) {
            $draft->blocks = $live;
        }
    }

    /**
     * Blocks that are new or changed must be complete before shoppers see
     * them. Hidden blocks, and live ones left as they were, may stay as is.
     */
    private function requireComplete(array $blocks, array $live): void
    {
        $live = array_column($live, null, 'id');
        $errors = [];

        foreach ($blocks as $block) {
            $type = $this->registry->find($block['type']);
            $unchanged = $block['id'] && isset($live[$block['id']])
                && $this->live->fingerprint([$block]) === $this->live->fingerprint([$live[$block['id']]]);
            if (! $type || ! $block['is_enabled'] || $unchanged) {
                continue;
            }

            $validator = $this->validator->forPublish($type, $block['config']);
            if ($validator->fails()) {
                $errors["blocks.{$block['uid']}"] = array_map(
                    fn ($message) => "{$type->label()}: {$message}", $validator->errors()->all()
                );
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Apply $edit to the block list. Changes with the same $mergeKey shortly after each other are undone together. */
    private function change(BuilderContext $context, int $revision, Closure $edit, ?string $mergeKey = null): BuilderDraft
    {
        return $this->locked($context, $revision, function (BuilderDraft $draft) use ($edit, $mergeKey) {
            $before = $draft->blocks;
            $draft->blocks = $this->live->pinnedFirst($edit($before));
            $this->remember($draft, $before, $mergeKey);
        });
    }

    /** Make the change since $before one that can be undone, if it is one. */
    private function remember(BuilderDraft $draft, array $before, ?string $mergeKey = null): void
    {
        if ($this->live->fingerprint($before) !== $this->live->fingerprint($draft->blocks)) {
            $this->history->push($draft, $before, $mergeKey);
        }
    }

    private function mayGo(array $block): void
    {
        $type = $this->registry->find($block['type']);
        if ($type?->essential()) {
            throw ValidationException::withMessages(['type' => "Your store needs this part ({$this->lower($type)}). You can move and change it."]);
        }
    }

    private function requireRoom(array $blocks): void
    {
        if (count($blocks) >= self::MAX_BLOCKS) {
            throw ValidationException::withMessages(['type' => 'A page can have at most ' . self::MAX_BLOCKS . ' blocks.']);
        }
    }

    /** Run $work on the draft, locked and at the expected revision, then save it as the next one. */
    private function locked(BuilderContext $context, int $revision, Closure $work): BuilderDraft
    {
        return DB::transaction(function () use ($context, $revision, $work) {
            $draft = BuilderDraft::where('context', $context->key)->lockForUpdate()->firstOrFail();
            if ($draft->revision !== $revision) {
                throw BuilderConflict::revision();
            }

            $work($draft);
            $draft->fill(['revision' => $revision + 1, 'updated_by' => auth('client')->id()])->save();

            return $draft;
        });
    }

    /** A validator's messages, keyed under $prefix ("config.slides.0.image_url"). */
    private function errors(string $prefix, Validator $validator): array
    {
        return collect($validator->errors()->messages())->mapWithKeys(fn ($errors, $key) => ["{$prefix}.{$key}" => $errors])->all();
    }

    private function indexOf(array $blocks, string $uid): int
    {
        $index = array_search($uid, array_column($blocks, 'uid'), true);
        abort_if($index === false, 404, 'That block is no longer on the page.');

        return $index;
    }

    private function lower(Block $block): string
    {
        return lcfirst($block->label());
    }
}
