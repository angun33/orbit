<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use App\Features\FriendList\Accent;
use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\Repositories\FriendRepository;
use App\Features\FriendList\RelativeTime;

use function Tempest\Support\arr;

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
        return array_values(
            arr($friend->notes)
                ->filter(fn (Note $note): bool => $note->deleted_at === null)
                ->sortByCallback(fn (Note $a, Note $b): int => $b->created_at->getTimestamp()->getSeconds() <=> $a->created_at->getTimestamp()->getSeconds())
                ->map(fn (Note $note): ProfileNote => new ProfileNote(
                    note: $note,
                    time: RelativeTime::format($note->created_at),
                ))
                ->toArray(),
        );
    }
}
