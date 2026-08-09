<?php

declare(strict_types=1);

namespace Tests;

use App\Features\FriendList\FriendList;
use App\Features\FriendList\FriendListItem;
use App\Features\FriendList\GetFriendList;
use App\Seeders\AppSeeder;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;

use function Tempest\Database\query;

/**
 * @internal
 */
final class FriendListControllerTest extends IntegrationTestCase
{
    #[PreCondition]
    protected function configure(): void
    {
        $this->database->setup();
        $this->container->get(AppSeeder::class)->run(null);
    }

    #[Test]
    public function index_renders_the_friend_list(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('Friends')
            ->assertSee('Chloe Nguyen')
            ->assertSee('Ben Carter')
            ->assertSee('Amelia Hart')
            ->assertSee('Isla Morgan')
            ->assertSee('Grace Kim')
            ->assertSee('Liam Walker');
    }

    #[Test]
    public function index_groups_friends_under_their_groups(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('Work')
            ->assertSee('Running')
            ->assertSee('University')
            ->assertSee('Family')
            ->assertSee('Ungrouped');
    }

    #[Test]
    public function index_shows_last_contact_hint(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('Talked');
    }

    #[Test]
    public function friend_without_notes_has_no_last_contact_hint(): void
    {
        $list = $this->container->get(GetFriendList::class)();

        $grace = $this->itemFor($list, 'Grace Kim');
        $chloe = $this->itemFor($list, 'Chloe Nguyen');

        $this->assertNull($grace?->lastContact);
        $this->assertNotNull($chloe?->lastContact);
    }

    #[Test]
    public function ungrouped_friends_end_up_in_the_ungrouped_section(): void
    {
        $list = $this->container->get(GetFriendList::class)();

        $ungrouped = null;

        foreach ($list->sections as $section) {
            if ($section->name !== null) {
                continue;
            }

            $ungrouped = $section;
        }

        $this->assertNotNull($ungrouped);
        $this->assertSame('Liam Walker', $ungrouped->friends[0]->friend->name);
    }

    #[Test]
    public function index_renders_data_driven_accent_classes(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('bg-emerald-500')
            ->assertSee('bg-sky-500')
            ->assertSee('bg-rose-500')
            ->assertSee('bg-fuchsia-500');
    }

    #[Test]
    public function index_renders_two_line_summary_preview(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('line-clamp-2');
    }

    #[Test]
    public function index_renders_archived_friends_normally(): void
    {
        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee('Grace Kim')
            ->assertSee('Aunt, retired teacher');
    }

    #[Test]
    public function pivot_rows_carry_the_seeded_user_id(): void
    {
        /** @var array{id: int, email: string}|null $user */
        $user = query('users')->select()->where('email = ?', 'alex@orbit.test')->first();

        $this->assertNotNull($user);

        /** @var \Tempest\Database\Builder\QueryBuilders\SelectQueryBuilder<array{user_id: int}> $pivot */
        $pivot = query('friend_group')->select();

        $rows = $pivot->all();

        // Chloe (work+running), Ben (running), Amelia (work),
        // Isla (university), Grace (family): six memberships in total.
        $this->assertCount(6, $rows);

        foreach ($rows as $row) {
            $this->assertNotNull($row['user_id'], 'Pivot row must carry a non-null user_id');
            $this->assertSame($user['id'], $row['user_id'], 'Pivot row must carry the seeded user_id');
        }
    }

    #[Test]
    public function friend_without_groups_has_no_pivot_rows(): void
    {
        /** @var array{id: int, name: string}|null $liam */
        $liam = query('friends')->select()->where('name = ?', 'Liam Walker')->first();

        $this->assertNotNull($liam);

        /** @var \Tempest\Database\Builder\QueryBuilders\SelectQueryBuilder<array{friend_id: int}> $pivot */
        $pivot = query('friend_group')->select()->where('friend_id = ?', $liam['id']);

        $this->assertSame([], $pivot->all(), 'A friend with zero groups must have no pivot rows');
    }

    private function itemFor(FriendList $list, string $name): ?FriendListItem
    {
        foreach ($list->sections as $section) {
            foreach ($section->friends as $item) {
                if ($item->friend->name === $name) {
                    return $item;
                }
            }
        }

        return null;
    }
}
