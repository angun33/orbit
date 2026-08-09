<?php

declare(strict_types=1);

namespace App\Seeders;

use App\Features\FriendList\Domain\Fact;
use App\Features\FriendList\Domain\Friend;
use App\Features\FriendList\Domain\Group;
use App\Features\FriendList\Domain\Note;
use App\Features\FriendList\Domain\User;
use Tempest\Database\DatabaseSeeder;
use Tempest\DateTime\DateTime;
use UnitEnum;

use function Tempest\Database\query;

final class AppSeeder implements DatabaseSeeder
{
    public function run(string|UnitEnum|null $database): void
    {
        $now = DateTime::now();

        $user = $this->user($database, $now);

        $work = $this->group('Work', $database, $user, $now);
        $running = $this->group('Running', $database, $user, $now);
        $family = $this->group('Family', $database, $user, $now);
        $university = $this->group('University', $database, $user, $now);

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Chloe Nguyen',
            accent: 'emerald',
            groups: [$work, $running],
            summary: 'Product designer and running buddy. Just closed on an apartment near the park and is mid-renovation — very opinionated about floor lamps. Training again for a half-marathon in October after a long knee break.',
            facts: [
                ['Born',         'June 3, 1994'],
                ['Met',          '2019 · running club'],
                ['Work',         'Product designer @ Studio North'],
                ['City',         'Melbourne'],
                ['Relationship', 'Friend'],
            ],
            notes: [
                ['Drafted a birthday message for the park run — deleted it, will just call her.', 1, true],
                ['Closing went through — house-warming gift should be a floor lamp, she has been sending links.', 3],
                ['Back to half-marathon training. First long run this weekend, knee feels fine.', 7],
                ['Her pitch won at work — she is leading the new design system.', 14],
            ],
        );

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Ben Carter',
            accent: 'sky',
            groups: [$running],
            summary: 'Marathon runner, coach\'s son. Training hard again after a knee break last autumn.',
            facts: [
                ['Born',         'Feb 14, 1990'],
                ['Met',          '2017 · Parkrun'],
                ['Work',         'Physiotherapist'],
                ['City',         'Melbourne'],
                ['Relationship', 'Friend'],
            ],
            notes: [
                ['New personal best at the weekend long run — 18km and feeling strong.', 7],
                ['Recovered from the knee break; cleared to race again in September.',   21],
            ],
        );

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Amelia Hart',
            accent: 'rose',
            groups: [$work],
            summary: 'Senior engineer, sharp and warm. Interviewed her last week; she moved cross-country for the role.',
            facts: [
                ['Born',         'Oct 22, 1991'],
                ['Met',          '2021 · Studio North'],
                ['Work',         'Senior engineer @ Studio North'],
                ['City',         'Sydney'],
                ['Relationship', 'Colleague'],
            ],
            notes: [
                ['Interview went really well — she starts next month.', 2],
                ['Moved to Sydney for the role; settling in nicely.',   5],
            ],
        );

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Isla Morgan',
            accent: 'orange',
            groups: [$university],
            summary: 'Fellow alum, always cooking something ambitious. Quit her finance job to open a bakery.',
            facts: [
                ['Born',         'Dec 1, 1992'],
                ['Met',          '2014 · University'],
                ['Work',         'Bakery owner (new!)'],
                ['City',         'Melbourne'],
                ['Relationship', 'Friend'],
            ],
            notes: [
                ['Signed the lease on the bakery space in Brunswick.', 4],
                ['Quit her finance job — going all in on the bakery.', 30],
            ],
        );

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Grace Kim',
            accent: 'fuchsia',
            groups: [$family],
            summary: 'Aunt, retired teacher. We drifted apart after she moved south. Keep meaning to reach out.',
            archived: true,
            facts: [
                ['Born',         'Apr 9, 1960'],
                ['Relationship', 'Aunt'],
                ['City',         'Geelong'],
            ],
            notes: [],
        );

        $this->friend(
            $database,
            $user,
            $now,
            name: 'Liam Walker',
            accent: 'red',
            groups: [],
            summary: 'Best friend since school, chaos personified. Getting married next spring — I am best man.',
            ai_generated: false,
            facts: [
                ['Born',         'Jul 30, 1991'],
                ['Met',          '2003 · school'],
                ['Work',         'Musician'],
                ['City',         'Melbourne'],
                ['Relationship', 'Best friend'],
            ],
            notes: [
                ['Getting married next spring — I am best man.', 6],
            ],
        );
    }

    private function user(string|UnitEnum|null $database, DateTime $now): User
    {
        $user = new User(name: 'Alex', email: 'alex@orbit.test', created_at: $now);

        $user->id = query(User::class)
            ->insert($user)
            ->onDatabase($database)
            ->execute() ?? throw new \RuntimeException('Failed to persist user');

        return $user;
    }

    private function group(string $name, string|UnitEnum|null $database, User $user, DateTime $now): Group
    {
        $group = new Group(name: $name, created_at: $now);
        $group->user = $user;

        $group->id = query(Group::class)
            ->insert($group)
            ->onDatabase($database)
            ->execute() ?? throw new \RuntimeException('Failed to persist group');

        return $group;
    }

    /**
     * @param list<Group> $groups
     * @param list<array{0: string, 1: string}> $facts
     * @param list<array{0: string, 1: int, 2?: bool}> $notes note body + age in days + soft-deleted flag
     */
    private function friend(
        string|UnitEnum|null $database,
        User $user,
        DateTime $now,
        string $name,
        string $accent,
        array $groups,
        string $summary,
        array $facts,
        array $notes,
        bool $archived = false,
        bool $ai_generated = true,
    ): void {
        $friend = new Friend(
            name: $name,
            accent: $accent,
            created_at: $now,
            summary: $summary,
            summary_generated_at: $ai_generated ? $now : null,
            archived_at: $archived ? $now : null,
        );
        $friend->user = $user;

        $friendId = query(Friend::class)
            ->insert($friend)
            ->onDatabase($database)
            ->execute();

        $friend->id = $friendId ?? throw new \RuntimeException('Failed to persist friend');

        foreach ($groups as $group) {
            query('friend_group')
                ->insert([
                    'friend_id' => $friend->id->value,
                    'group_id' => $group->id->value,
                    'user_id' => $user->id->value,
                ])
                ->onDatabase($database)
                ->execute();
        }

        foreach ($facts as [$key, $value]) {
            $fact = new Fact(key: $key, value: $value, updated_at: $now);
            $fact->user = $user;
            $fact->friend = $friend;

            query(Fact::class)
                ->insert($fact)
                ->onDatabase($database)
                ->execute();
        }

        foreach ($notes as $note) {
            [$body, $daysAgo] = $note;
            $deleted = $note[2] ?? false;
            $createdAt = $now->minusDays($daysAgo);
            $noteModel = new Note(body: $body, created_at: $createdAt, updated_at: $createdAt);
            $noteModel->user = $user;
            $noteModel->friend = $friend;
            $noteModel->deleted_at = $deleted ? $now : null;

            query(Note::class)
                ->insert($noteModel)
                ->onDatabase($database)
                ->execute();
        }
    }
}
