<?php

declare(strict_types=1);

namespace App\Features\CreateNote;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Repositories\FriendRepository;
use App\Features\FriendList\Domain\Repositories\NoteRepository;
use App\Features\FriendList\Domain\Repositories\UserRepository;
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
     * `NoteToken` updates that note in place instead of creating a duplicate,
     * and stale writes — whose token no longer matches — are discarded.
     * An empty body is never persisted; when it carries a token, the composer
     * keeps its binding to that note.
     */
    public function __invoke(int $friendId, string $body, ?NoteToken $token = null): ?CreatedNote
    {
        if (trim($body) === '') {
            return $token !== null
                ? CreatedNote::unchanged($token)
                : CreatedNote::nothing();
        }

        $friend = $this->friends->find($friendId);

        if ($friend === null) {
            return null;
        }

        if ($token !== null) {
            return $this->update($friend, $body, $token);
        }

        $user = $this->users->first() ?? throw new \RuntimeException('No user to attribute the note to');

        $note = $this->notes->create($friend, $user, $body);

        return CreatedNote::created(ProfileNote::from($note));
    }

    private function update(Friend $friend, string $body, NoteToken $token): CreatedNote
    {
        $note = $this->notes->findForFriend($token->noteId, $friend);

        // Unknown note, soft-deleted note or stale token: discard the write.
        if ($note === null || $note->deleted_at !== null || $token->updatedAt !== $note->updatedAtSeconds()) {
            return CreatedNote::nothing();
        }

        return CreatedNote::updated(ProfileNote::from($this->notes->update($note, $body)));
    }
}
