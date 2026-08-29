<?php

declare(strict_types=1);

namespace App\Features\CreateNote;

use Tempest\Http\Request;
use Tempest\Http\Responses\NotFound;
use Tempest\Router\Post;
use Tempest\View\View;

use function Tempest\View\view;

final readonly class CreateNoteController
{
    public function __construct(
        private CreateNote $createNote,
    ) {}

    #[Post('/friends/{id:[0-9]+}/notes')]
    public function __invoke(int $id, Request $request): View|NotFound
    {
        $result = $this->createNote->__invoke(
            friendId: $id,
            body: (string) $request->get('body', ''),
            token: $this->token($request),
        );

        if ($result === null) {
            return new NotFound();
        }

        return view(
            './create-note.response.view.php',
            item: $result->item,
            isNew: $result->isNew,
            noteId: $result->noteId(),
            updatedAt: $result->updatedAt(),
        );
    }

    private function token(Request $request): ?NoteToken
    {
        $noteId = $this->int($request->get('note_id'));

        if ($noteId === null) {
            return null;
        }

        return new NoteToken(
            noteId: $noteId,
            updatedAt: $this->int($request->get('updated_at')),
        );
    }

    private function int(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
