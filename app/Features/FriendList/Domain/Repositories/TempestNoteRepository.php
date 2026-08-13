<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\User;
use Tempest\Container\Autowire;
use Tempest\DateTime\DateTime;

use function Tempest\Database\query;

#[Autowire]
final readonly class TempestNoteRepository implements NoteRepository
{
    public function create(Friend $friend, User $user, string $body): Note
    {
        $now = DateTime::now();

        $note = new Note(body: $body, created_at: $now, updated_at: $now);
        $note->user = $user;
        $note->friend = $friend;

        $note->id = query(Note::class)
            ->insert($note)
            ->execute() ?? throw new \RuntimeException('Failed to persist note');

        return $note;
    }

    public function findForFriend(int $id, Friend $friend): ?Note
    {
        // @mago-ignore analysis:mixed-return-statement
        return query(Note::class)
            ->select()
            ->whereField('id', $id)
            ->whereField('friend_id', $friend->id->value)
            ->first();
    }

    public function update(Note $note, string $body): Note
    {
        $now = DateTime::now();

        $note->body = $body;
        $note->updated_at = $now;

        query(Note::class)
            ->update(body: $body, updated_at: $now)
            ->whereField('id', $note->id->value)
            ->execute();

        return $note;
    }
}
