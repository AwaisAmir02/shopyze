<?php

namespace App\Plugins\SeoTools;

use Illuminate\Database\Eloquent\Model;

/** Follows the records that have a page on the store (SearchAppearance::TYPES, but for the homepage). */
class SubjectObserver
{
    public function __construct(private SearchAppearance $appearance, private Redirects $redirects)
    {
    }

    /** A page that shoppers could open moved: keep its old address working. */
    public function updated(Model $subject): void
    {
        if (! $subject->wasChanged('slug') || ! app()->bound('tenant') || app('tenant')->id !== $subject->tenant_id) {
            return;
        }

        $wasOpen = in_array($subject->getOriginal('status'), [null, 'active', 'published'], true); // categories have no status
        if ($wasOpen && $this->redirects->areOn()) {
            $this->redirects->pageMoved($subject, $subject->getOriginal('slug'));
        }
    }

    public function deleted(Model $subject): void
    {
        $this->appearance->forget($subject);
    }
}
