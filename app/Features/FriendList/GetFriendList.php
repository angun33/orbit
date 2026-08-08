<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Group;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\Repositories\FriendRepository;
use App\Features\FriendList\Domain\Repositories\GroupRepository;
use Tempest\DateTime\DateTime;

use function Tempest\Support\arr;

final readonly class GetFriendList
{
    public function __construct(
        private FriendRepository $friends,
        private GroupRepository $groups,
    ) {}

    public function __invoke(): FriendList
    {
        $friends = $this->friends->all();

        $sections = [];

        foreach ($this->groups->all() as $group) {
            $items = [];

            foreach ($friends as $friend) {
                if (! $this->isInGroup($friend, $group)) {
                    continue;
                }

                $items[] = $this->item($friend);
            }

            if ($items !== []) {
                $sections[] = new FriendGroupSection($group->name, $items);
            }
        }

        $ungrouped = [];

        foreach ($friends as $friend) {
            if ($friend->groups !== []) {
                continue;
            }

            $ungrouped[] = $this->item($friend);
        }

        if ($ungrouped !== []) {
            $sections[] = new FriendGroupSection(null, $ungrouped);
        }

        return new FriendList($sections, count($friends));
    }

    private function item(Friend $friend): FriendListItem
    {
        return new FriendListItem(
            friend: $friend,
            accent: Accent::forFriend($friend),
            lastContact: $this->lastContact($friend),
        );
    }

    private function isInGroup(Friend $friend, Group $group): bool
    {
        foreach ($friend->groups as $friendGroup) {
            if ($friendGroup->id->value === $group->id->value) {
                return true;
            }
        }

        return false;
    }

    private function lastContact(Friend $friend): ?string
    {
        $notes = arr($friend->notes)
            ->filter(fn (Note $note): bool => $note->deleted_at === null)
            ->sortByCallback(fn (Note $a, Note $b): int => $b->created_at->getTimestamp()->getSeconds() <=> $a->created_at->getTimestamp()->getSeconds());

        if ($notes->isEmpty()) {
            return null;
        }

        /** @var Note $latest */
        $latest = $notes->first();

        return self::relativeTime($latest->created_at);
    }

    private static function relativeTime(DateTime $date): string
    {
        $seconds = DateTime::now()->getTimestamp()->getSeconds() - $date->getTimestamp()->getSeconds();

        if ($seconds < 60) {
            return 'just now';
        }

        $minutes = intdiv($seconds, 60);

        if ($minutes < 60) {
            return $minutes === 1 ? '1 minute ago' : "{$minutes} minutes ago";
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return $hours === 1 ? '1 hour ago' : "{$hours} hours ago";
        }

        $days = intdiv($hours, 24);

        if ($days < 7) {
            return $days === 1 ? '1 day ago' : "{$days} days ago";
        }

        $weeks = intdiv($days, 7);

        if ($weeks < 5) {
            return $weeks === 1 ? '1 week ago' : "{$weeks} weeks ago";
        }

        $months = intdiv($days, 30);

        if ($months < 12) {
            return $months === 1 ? '1 month ago' : "{$months} months ago";
        }

        $years = intdiv($days, 365);

        return $years === 1 ? '1 year ago' : "{$years} years ago";
    }
}
