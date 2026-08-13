<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain\Repositories;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\User;

interface NoteRepository
{
    public function create(Friend $friend, User $user, string $body): Note;

    public function findForFriend(int $id, Friend $friend): ?Note;

    public function update(Note $note, string $body): Note;
}
