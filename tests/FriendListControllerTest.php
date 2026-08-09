<?php

declare(strict_types=1);

namespace Tests;

use App\Features\FriendList\Domain\Group;
use App\Features\FriendList\FriendList;
use App\Features\FriendList\FriendListItem;
use App\Features\FriendList\GetFriendList;
use App\Seeders\AppSeeder;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;
use Tempest\Database\Exceptions\QueryWasInvalid;
use Tempest\View\View;
use Tempest\View\ViewRenderer;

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

    #[Test]
    public function friend_items_carry_their_group_memberships(): void
    {
        $list = $this->container->get(GetFriendList::class)();

        $chloe = $this->itemFor($list, 'Chloe Nguyen');
        $liam = $this->itemFor($list, 'Liam Walker');

        $this->assertNotNull($chloe);
        $this->assertNotNull($liam);

        $this->assertEqualsCanonicalizing(
            ['Work', 'Running'],
            array_map(fn (Group $group): string => $group->name, $chloe->friend->groups),
            'A multi-group friend must carry every membership',
        );

        $this->assertSame([], $liam->friend->groups, 'A friend in zero groups must carry none');
    }

    #[Test]
    public function friend_cards_render_their_group_memberships(): void
    {
        $html = $this->renderList();

        $chloe = $this->cardFor($html, 'Chloe Nguyen');
        $liam = $this->cardFor($html, 'Liam Walker');

        $this->assertStringContainsString(
            '<span class="badge badge-ghost badge-xs">Work</span>',
            $chloe,
            'A multi-group card must render each of its memberships as a chip',
        );

        $this->assertStringContainsString('<span class="badge badge-ghost badge-xs">Running</span>', $chloe);

        $this->assertStringNotContainsString(
            'class="badge badge-ghost badge-xs"',
            $liam,
            'A zero-group card must render no membership chips',
        );
    }

    #[Test]
    public function friend_cards_render_no_last_contact_hint_without_notes(): void
    {
        $html = $this->renderList();

        $grace = $this->cardFor($html, 'Grace Kim');
        $chloe = $this->cardFor($html, 'Chloe Nguyen');

        $this->assertStringNotContainsString('Talked', $grace, 'A friend with no notes must render no last-contact hint');
        $this->assertStringContainsString('Talked', $chloe);
    }

    #[Test]
    public function seeded_friends_carry_a_summary_generated_at(): void
    {
        /** @var array{summary_generated_at: string|null}|null $chloe */
        $chloe = query('friends')->select()->where('name = ?', 'Chloe Nguyen')->first();

        $this->assertNotNull($chloe);
        $this->assertNotNull($chloe['summary_generated_at'], 'A friend with a summary must carry its generation timestamp');
    }

    #[Test]
    public function a_friend_cannot_join_the_same_group_twice(): void
    {
        /** @var array{id: int, user_id: int, name: string}|null $chloe */
        $chloe = query('friends')->select()->where('name = ?', 'Chloe Nguyen')->first();

        /** @var array{id: int, name: string}|null $work */
        $work = query('groups')->select()->where('name = ?', 'Work')->first();

        $this->assertNotNull($chloe);
        $this->assertNotNull($work);

        $this->expectException(QueryWasInvalid::class);

        query('friend_group')
            ->insert([
                'friend_id' => $chloe['id'],
                'group_id' => $work['id'],
                'user_id' => $chloe['user_id'],
            ])
            ->execute();
    }

    private function renderList(): string
    {
        $response = $this->http->get('/')->assertOk();

        /** @var View $body */
        $body = $response->body;

        $this->assertInstanceOf(View::class, $body);

        return $this->container->get(ViewRenderer::class)->render($body);
    }

    /**
     * Returns the card markup containing the given friend name, bounded at the
     * opening of the next card so a single card can be inspected in isolation.
     */
    private function cardFor(string $html, string $name): string
    {
        $namePos = strpos($html, $name);

        if ($namePos === false) {
            $this->fail("No card found for [{$name}]");
        }

        $start = strrpos(substr($html, 0, $namePos), '<div class="card ');

        if ($start === false) {
            $this->fail("No card opening found for [{$name}]");
        }

        $next = strpos($html, '<div class="card ', $start + 1);

        if ($next === false) {
            return substr($html, $start);
        }

        return substr($html, $start, $next - $start);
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
