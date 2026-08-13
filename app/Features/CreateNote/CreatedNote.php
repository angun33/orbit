<?php

declare(strict_types=1);

namespace App\Features\CreateNote;

use App\Features\FriendProfile\ProfileNote;

final readonly class CreatedNote
{
    public static function nothing(): self
    {
        return new self(item: null, isNew: false);
    }

    public static function created(ProfileNote $item): self
    {
        return new self(item: $item, isNew: true);
    }

    public static function updated(ProfileNote $item): self
    {
        return new self(item: $item, isNew: false);
    }

    public function __construct(
        public ?ProfileNote $item,
        public bool $isNew,
    ) {}
}
