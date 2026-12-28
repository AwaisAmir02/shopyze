<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A page builder change that would overwrite someone else's (HTTP 409). */
class BuilderConflict extends RuntimeException
{
    /** The draft was changed in another tab or by another user. */
    public const REVISION = 'revision';

    /** The live sections were changed outside the builder. */
    public const LIVE_CHANGED = 'live_changed';

    private function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function revision(): self
    {
        return new self(self::REVISION, 'This page was changed in another tab or by someone else. Reload to get the latest version.');
    }

    public static function liveChanged(): self
    {
        return new self(self::LIVE_CHANGED, 'The live page was changed outside the builder since this draft was started. Continuing replaces those changes.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'reason' => $this->reason], 409);
    }
}
