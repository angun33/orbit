<?php

declare(strict_types=1);

namespace Tests;

use App\Features\FriendList\FriendList;
use App\Features\FriendList\FriendListItem;
use App\Features\FriendList\GetFriendList;
use App\Seeders\AppSeeder;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;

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
