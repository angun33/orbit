<?php

declare(strict_types=1);

namespace App\Features\CreateNote;

use App\Features\FriendList\Domain\Note;

/**
 * Optimistic-concurrency token for a note write: the note's id paired with the
 * `updated_at` unix timestamp returned by the previous write.
 */
final readonly class NoteToken
{
    public function __construct(
        public int $noteId,
        public ?int $updatedAt,
    ) {}

    public static function from(Note $note): self
    {
        return new self(
            noteId: (int) $note->id->value,
            updatedAt: $note->updatedAtSeconds(),
        );
    }
}
