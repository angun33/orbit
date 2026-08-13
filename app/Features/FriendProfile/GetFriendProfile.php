<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use App\Features\FriendList\Accent;
use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\Repositories\FriendRepository;

final readonly class GetFriendProfile
{
    public function __construct(
        private FriendRepository $friends,
    ) {}

    public function __invoke(int $id): ?FriendProfile
    {
        $friend = $this->friends->find($id);

        if ($friend === null) {
            return null;
        }

        return new FriendProfile(
            friend: $friend,
            accent: Accent::forFriend($friend),
            notes: $this->notes($friend),
        );
    }

    /**
     * @return list<ProfileNote>
     */
    private function notes(Friend $friend): array
    {
        return array_map(
            ProfileNote::from(...),
            Note::liveNewestFirst($friend->notes),
        );
    }
}
