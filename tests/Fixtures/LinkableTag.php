<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Tests\Fixtures;

use Statikbe\FilamentFlexibleContentBlockPages\Models\Concerns\HasMenuItemTrait;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Tag;

/**
 * A project model that is linkable in menus and, unlike pages, does not block its deletion.
 */
class LinkableTag extends Tag
{
    use HasMenuItemTrait;

    public function getMorphClass(): string
    {
        return 'linkable-tag';
    }
}
