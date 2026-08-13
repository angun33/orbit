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
            noteId: $this->int($request->get('note_id')),
            updatedAt: $this->int($request->get('updated_at')),
        );

        if ($result === null) {
            return new NotFound();
        }

        return view(
            './create-note.response.view.php',
            item: $result->item,
            isNew: $result->isNew,
            noteId: $result->item?->note->id->value,
            updatedAt: $result->item?->note->updated_at->getTimestamp()->getSeconds(),
        );
    }

    private function int(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
