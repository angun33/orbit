<?php

declare(strict_types=1);

namespace Tests;

use App\Features\FriendList\Domain\Friend;
use App\Features\FriendProfile\FriendProfile;
use App\Features\FriendProfile\GetFriendProfile;
use App\Seeders\AppSeeder;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;

use function Tempest\Database\query;

/**
 * @internal
 */
final class FriendProfileControllerTest extends IntegrationTestCase
{
    #[PreCondition]
    protected function configure(): void
    {
        $this->database->setup();
        $this->container->get(AppSeeder::class)->run(null);
    }

    #[Test]
    public function profile_renders_hero_header_on_the_accent_wash(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertSee('Chloe Nguyen')
            ->assertSee('CN')
            ->assertSee('Work')
            ->assertSee('Running')
            ->assertSee('from-emerald-500/10')
            ->assertSee('bg-emerald-500');
    }

    #[Test]
    public function ai_generated_summary_is_flagged(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertSee('AI-generated')
            ->assertSee('Product designer and running buddy');
    }

    #[Test]
    public function manually_written_summary_is_not_flagged(): void
    {
        $liam = $this->friend('Liam Walker');

        $this->http
            ->get("/friends/{$liam['id']}")
            ->assertOk()
            ->assertSee('Getting married next spring')
            ->assertNotSee('AI-generated');
    }

    #[Test]
    public function facts_render_as_label_value_pairs_with_accent_dots(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $html = $this->render("/friends/{$chloe['id']}");

        $this->assertStringContainsString('>Born', $html);
        $this->assertStringContainsString('June 3, 1994</dd>', $html);
        $this->assertStringContainsString('bg-emerald-500', $html);
        $this->assertStringContainsString('rounded-full', $html);
    }

    #[Test]
    public function notes_render_newest_first_and_exclude_soft_deleted(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertViewData('profile', function (array $data, FriendProfile $profile): void {
                $this->assertSame(
                    'Closing went through — house-warming gift should be a floor lamp, she has been sending links.',
                    $profile->notes[0]->note->body,
                    'The newest non-deleted note must come first',
                );
                $this->assertSame(
                    'Her pitch won at work — she is leading the new design system.',
                    $profile->notes[2]->note->body,
                    'Older notes must follow in reverse chronological order',
                );

                foreach ($profile->notes as $item) {
                    $this->assertNull($item->note->deleted_at, 'Soft-deleted notes must be excluded');
                }
            })
            ->assertNotSee('Drafted a birthday message for the park run — deleted it, will just call her.');
    }

    #[Test]
    public function notes_carry_a_relative_time_label(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertViewData('profile', function (array $data, FriendProfile $profile): void {
                $this->assertSame('3 days ago', $profile->notes[0]->time);
            });
    }

    #[Test]
    public function unknown_friend_id_returns_404(): void
    {
        $this->http
            ->get('/friends/999999')
            ->assertNotFound();
    }

    #[Test]
    public function friend_list_cards_link_to_their_profile(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->get('/')
            ->assertOk()
            ->assertSee("href=\"/friends/{$chloe['id']}\"");
    }

    #[Test]
    public function unknown_friend_id_returns_no_profile(): void
    {
        $this->assertNull($this->container->get(GetFriendProfile::class)(999_999));
    }

    #[Test]
    public function friend_without_notes_has_empty_notes_list(): void
    {
        $grace = $this->friend('Grace Kim');

        $this->http
            ->get("/friends/{$grace['id']}")
            ->assertOk()
            ->assertViewData('profile', function (array $data, FriendProfile $profile): void {
                $this->assertSame([], $profile->notes);
            })
            ->assertSee('No notes yet.');
    }

    #[Test]
    public function friend_without_summary_has_no_summary_card(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        query(Friend::class)
            ->update(summary: null)
            ->whereField('id', $chloe['id'])
            ->execute();

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertNotSee('Lifetime summary');
    }

    /** @return array{id: int, name: string} */
    private function friend(string $name): array
    {
        /** @var array{id: int, name: string}|null $friend */
        $friend = query('friends')->select()->where('name = ?', $name)->first();

        $this->assertNotNull($friend);

        return $friend;
    }

    private function render(string $uri): string
    {
        $response = $this->http->get($uri)->assertOk();

        /** @var \Tempest\View\View $body */
        $body = $response->body;

        $this->assertInstanceOf(\Tempest\View\View::class, $body);

        return $this->container->get(\Tempest\View\ViewRenderer::class)->render($body);
    }
}
