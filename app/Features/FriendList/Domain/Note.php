<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class Note
{
    public PrimaryKey $id;

    public ?User $user = null;

    public ?Friend $friend = null;

    public function __construct(
        public string $body,
        public DateTime $created_at,
        public DateTime $updated_at,
        public ?DateTime $deleted_at = null,
    ) {}

    public function updatedAtSeconds(): int
    {
        return $this->updated_at->getTimestamp()->getSeconds();
    }

    /**
     * @param array<Note> $notes
     *
     * @return list<Note>
     */
    public static function liveNewestFirst(array $notes): array
    {
        $live = array_values(array_filter($notes, fn (Note $note): bool => $note->deleted_at === null));

        usort($live, fn (Note $a, Note $b): int => $b->created_at->compare($a->created_at)->value);

        return $live;
    }
}
