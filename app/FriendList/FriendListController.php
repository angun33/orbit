<?php

declare(strict_types=1);

namespace App\FriendList;

use Tempest\Router\Get;
use Tempest\View\View;

use function Tempest\View\view;

final readonly class FriendListController
{
    public function __construct(
        private FriendListService $friends,
    ) {}

    #[Get('/')]
    public function __invoke(): View
    {
        return view('./friend-list.view.php', list: $this->friends->list());
    }
}
