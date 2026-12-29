<?php

namespace App\Services\Builder\Blocks\Regions;

class AnnouncementBlock extends RegionBlock
{
    public function type(): string
    {
        return 'header_announcement';
    }

    public function label(): string
    {
        return 'Announcement bar';
    }

    public function icon(): string
    {
        return 'M4 7h16v5H4zM7 9.5h7';
    }

    public function view(): string
    {
        return 'storefront.header.announcement';
    }

    public function region(): string
    {
        return self::HEADER;
    }

    public function fields(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text', 'type' => 'text', 'help' => 'Empty: the text from Appearance → Header.'],
            ['name' => 'links', 'label' => 'Links on the right', 'type' => 'select', 'options' => self::SHOW, 'help' => 'Track order, contact and login.'],
        ];
    }

    public function shownByDefault(): bool
    {
        return (bool) app('tenant')->announcement_bar_enabled;
    }
}
