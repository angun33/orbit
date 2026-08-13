<?php

declare(strict_types=1);

namespace App\Features\CreateNote;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\Repositories\FriendRepository;
use App\Features\FriendList\Domain\Repositories\NoteRepository;
use App\Features\FriendList\Domain\Repositories\UserRepository;
use App\Features\FriendList\RelativeTime;
use App\Features\FriendProfile\ProfileNote;

final readonly class CreateNote
{
    public function __construct(
        private FriendRepository $friends,
        private NoteRepository $notes,
        private UserRepository $users,
    ) {}

    /**
     * Persists a composer note for a friend.
     *
     * Returns null when the friend does not exist. Writes are idempotent: a
     * `note_id` (optionally paired with its `updated_at` token) updates that
     * note in place instead of creating a duplicate, and stale writes — whose
     * token no longer matches — are discarded.
     *
     * @param int|null $updatedAt unix timestamp of the note's `updated_at` as returned by the previous write
     */
    public function __invoke(int $friendId, string $body, ?int $noteId = null, ?int $updatedAt = null): ?CreatedNote
    {
        if (trim($body) === '') {
            return CreatedNote::nothing();
        }

        $friend = $this->friends->find($friendId);

        if ($friend === null) {
            return null;
        }

        if ($noteId !== null) {
            return $this->update($friend, $body, $noteId, $updatedAt);
        }

        $user = $this->users->first() ?? throw new \RuntimeException('No user to attribute the note to');

        $note = $this->notes->create($friend, $user, $body);

        return CreatedNote::created($this->item($note));
    }

    private function update(Friend $friend, string $body, int $noteId, ?int $updatedAt): CreatedNote
    {
        $note = $this->notes->findForFriend($noteId, $friend);

        // Unknown note, soft-deleted note or stale token: discard the write.
        if ($note === null || $note->deleted_at !== null || $updatedAt !== $note->updated_at->getTimestamp()->getSeconds()) {
            return CreatedNote::nothing();
        }

        return CreatedNote::updated($this->item($this->notes->update($note, $body)));
    }

    private function item(Note $note): ProfileNote
    {
        return new ProfileNote(
            note: $note,
            time: RelativeTime::format($note->created_at),
        );
    }
}
