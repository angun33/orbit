<?php

declare(strict_types=1);

namespace Tests;

use App\Features\FriendProfile\FriendProfile;
use App\Seeders\AppSeeder;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;

use function Tempest\Database\query;

/**
 * @internal
 */
final class CreateNoteControllerTest extends IntegrationTestCase
{
    #[PreCondition]
    protected function configure(): void
    {
        $this->database->setup();
        $this->container->get(AppSeeder::class)->run(null);
    }

    #[Test]
    public function profile_renders_the_autosave_composer(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $html = $this->render("/friends/{$chloe['id']}");

        $this->assertStringContainsString("hx-post=\"/friends/{$chloe['id']}/notes\"", $html);
        $this->assertStringContainsString('hx-trigger="input changed delay:1500ms"', $html);
        $this->assertStringContainsString('hx-target="#composer-status-chip"', $html);
        $this->assertStringContainsString('hx-indicator="#composer-status"', $html);
        $this->assertStringContainsString('Saving…', $html);
        $this->assertStringContainsString('id="composer-status-chip"', $html);
        $this->assertStringContainsString('id="notes-list"', $html);
        $this->assertStringContainsString('name="note_id"', $html);
        $this->assertStringContainsString('name="updated_at"', $html);

        $grace = $this->friend('Grace Kim');
        $graceHtml = $this->render("/friends/{$grace['id']}");

        $this->assertStringContainsString('id="notes-empty"', $graceHtml);
    }

    #[Test]
    public function posting_a_note_persists_it_scoped_to_friend_and_user(): void
    {
        $chloe = $this->friend('Chloe Nguyen');
        $user = $this->firstUser();

        $this->http
            ->post("/friends/{$chloe['id']}/notes", body: ['body' => 'Learning Spanish for the Madrid trip'])
            ->assertOk();

        /** @var array{body: string, friend_id: int, user_id: int, deleted_at: null}|null $note */
        $note = query('notes')->select()->where('body = ?', 'Learning Spanish for the Madrid trip')->first();

        $this->assertNotNull($note, 'The note must be persisted');
        $this->assertSame($chloe['id'], $note['friend_id']);
        $this->assertSame($user['id'], $note['user_id']);
        $this->assertNull($note['deleted_at']);
    }

    #[Test]
    public function saved_note_appears_at_the_top_of_the_notes_list(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $this->http
            ->post("/friends/{$chloe['id']}/notes", body: ['body' => 'Closing dinner is on Friday'])
            ->assertOk();

        $this->http
            ->get("/friends/{$chloe['id']}")
            ->assertOk()
            ->assertViewData('profile', function (array $data, FriendProfile $profile): void {
                $this->assertSame(
                    'Closing dinner is on Friday',
                    $profile->notes[0]->note->body,
                    'A fresh note must be the newest',
                );
            });
    }

    #[Test]
    public function empty_and_whitespace_only_notes_are_not_persisted(): void
    {
        $chloe = $this->friend('Chloe Nguyen');
        $before = $this->noteCountFor($chloe['id']);

        $this->http->post("/friends/{$chloe['id']}/notes", body: ['body' => ''])->assertOk();
        $this->http->post("/friends/{$chloe['id']}/notes", body: ['body' => "   \n\t  "])->assertOk();

        $this->assertSame($before, $this->noteCountFor($chloe['id']));
    }

    #[Test]
    public function unknown_friend_id_returns_404(): void
    {
        $this->http
            ->post('/friends/999999/notes', body: ['body' => 'nope'])
            ->assertNotFound();
    }

    #[Test]
    public function create_response_swaps_a_saved_chip_and_prepends_the_note_card(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $html = $this->renderResponse("/friends/{$chloe['id']}/notes", ['body' => 'She is learning to bake sourdough']);

        $this->assertStringContainsString('Saved', $html);
        $this->assertStringContainsString('hx-swap-oob="afterbegin:#notes-list"', $html);
        $this->assertStringContainsString('hx-swap-oob="delete:#notes-empty"', $html);
        $this->assertStringContainsString('She is learning to bake sourdough', $html);
        $this->assertStringContainsString('id="note-id-field"', $html);
        $this->assertStringContainsString('id="updated-at-field"', $html);
    }

    #[Test]
    public function second_save_updates_the_same_note_in_place(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $first = $this->renderResponse("/friends/{$chloe['id']}/notes", ['body' => 'Park run at 7 on Saturday']);
        $noteId = $this->fieldValue($first, 'note-id-field');
        $updatedAt = $this->fieldValue($first, 'updated-at-field');

        $this->assertNotSame('', $noteId);

        $this->http
            ->post("/friends/{$chloe['id']}/notes", body: [
                'body' => 'Park run at 8 on Saturday',
                'note_id' => $noteId,
                'updated_at' => $updatedAt,
            ])
            ->assertOk();

        /** @var list<array{body: string}> $parkRunNotes */
        $parkRunNotes = query('notes')
            ->select()
            ->where('friend_id = ?', $chloe['id'])
            ->where('body LIKE ?', 'Park run%')
            ->all();

        $this->assertCount(1, $parkRunNotes, 'A continuing write must not duplicate the note');
        $this->assertSame('Park run at 8 on Saturday', $parkRunNotes[0]['body']);
    }

    #[Test]
    public function stale_updated_at_token_discards_the_write(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $first = $this->renderResponse("/friends/{$chloe['id']}/notes", ['body' => 'Booked the flights']);
        $noteId = $this->fieldValue($first, 'note-id-field');

        $this->http
            ->post("/friends/{$chloe['id']}/notes", body: [
                'body' => 'Booked the flights for next week',
                'note_id' => $noteId,
                'updated_at' => '1234',
            ])
            ->assertOk();

        /** @var array{body: string}|null $note */
        $note = query('notes')
            ->select()
            ->whereField('id', $noteId)
            ->first();

        $this->assertNotNull($note);
        $this->assertSame('Booked the flights', $note['body'], 'A stale write must not overwrite the note');
    }

    #[Test]
    public function empty_response_clears_the_composer_state(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $html = $this->renderResponse("/friends/{$chloe['id']}/notes", ['body' => '   ']);

        $this->assertStringNotContainsString('✓ Saved', $html);
        $this->assertStringContainsString('name="note_id" value', $html);
        $this->assertStringContainsString('name="updated_at" value', $html);
        $this->assertStringNotContainsString('afterbegin:#notes-list', $html);
    }

    #[Test]
    public function clearing_the_composer_keeps_the_note_binding(): void
    {
        $chloe = $this->friend('Chloe Nguyen');

        $first = $this->renderResponse("/friends/{$chloe['id']}/notes", ['body' => 'Park run at 7 on Saturday']);
        $noteId = $this->fieldValue($first, 'note-id-field');
        $updatedAt = $this->fieldValue($first, 'updated-at-field');

        $this->assertNotSame('', $noteId);

        $cleared = $this->renderResponse("/friends/{$chloe['id']}/notes", [
            'body' => '   ',
            'note_id' => $noteId,
            'updated_at' => $updatedAt,
        ]);
        $this->assertSame($noteId, $this->fieldValue($cleared, 'note-id-field'), 'Clearing must keep the note binding');
        $this->assertSame($updatedAt, $this->fieldValue($cleared, 'updated-at-field'));

        $this->http
            ->post("/friends/{$chloe['id']}/notes", body: [
                'body' => 'Park run at 8 on Saturday',
                'note_id' => $noteId,
                'updated_at' => $updatedAt,
            ])
            ->assertOk();

        /** @var list<array{body: string}> $parkRunNotes */
        $parkRunNotes = query('notes')
            ->select()
            ->where('friend_id = ?', $chloe['id'])
            ->where('body LIKE ?', 'Park run%')
            ->all();

        $this->assertCount(1, $parkRunNotes, 'A continuing write must not duplicate the note');
        $this->assertSame('Park run at 8 on Saturday', $parkRunNotes[0]['body']);
    }

    /** @return array{id: int, name: string} */
    private function friend(string $name): array
    {
        /** @var array{id: int, name: string}|null $friend */
        $friend = query('friends')->select()->where('name = ?', $name)->first();

        $this->assertNotNull($friend);

        return $friend;
    }

    /** @return array{id: int, name: string, email: string} */
    private function firstUser(): array
    {
        /** @var array{id: int, name: string, email: string}|null $user */
        $user = query('users')->select()->first();

        $this->assertNotNull($user);

        return $user;
    }

    private function noteCountFor(int $friendId): int
    {
        return count(query('notes')->select()->where('friend_id = ?', $friendId)->all());
    }

    private function render(string $uri): string
    {
        $response = $this->http->get($uri)->assertOk();

        /** @var \Tempest\View\View $body */
        $body = $response->body;

        $this->assertInstanceOf(\Tempest\View\View::class, $body);

        return $this->container->get(\Tempest\View\ViewRenderer::class)->render($body);
    }

    private function renderResponse(string $uri, array $body): string
    {
        $response = $this->http->post($uri, body: $body)->assertOk();

        /** @var \Tempest\View\View $responseBody */
        $responseBody = $response->body;

        $this->assertInstanceOf(\Tempest\View\View::class, $responseBody);

        return $this->container->get(\Tempest\View\ViewRenderer::class)->render($responseBody);
    }

    private function fieldValue(string $html, string $fieldId): string
    {
        $matches = null;
        $pattern = '/id="' . preg_quote($fieldId, '/') . '"[^>]*?value="([^"]*)"/';

        if (preg_match($pattern, $html, $matches) !== 1) {
            $this->fail("Hidden field #{$fieldId} not found in response");
        }

        return $matches[1];
    }
}
