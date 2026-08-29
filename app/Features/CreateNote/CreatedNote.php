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

    public static function unchanged(NoteToken $token): self
    {
        return new self(item: null, isNew: false, token: $token);
    }

    public static function created(ProfileNote $item): self
    {
        return new self(item: $item, isNew: true, token: NoteToken::from($item->note));
    }

    public static function updated(ProfileNote $item): self
    {
        return new self(item: $item, isNew: false, token: NoteToken::from($item->note));
    }

    public function __construct(
        public ?ProfileNote $item,
        public bool $isNew,
        private ?NoteToken $token = null,
    ) {}

    public function noteId(): ?int
    {
        return $this->token?->noteId;
    }

    public function updatedAt(): ?int
    {
        return $this->token?->updatedAt;
    }
}
