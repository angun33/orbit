<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use Tempest\Router\Get;
use Tempest\View\View;

use function Tempest\View\view;

final readonly class FriendListController
{
    public function __construct(
        private GetFriendList $friends,
    ) {}

    #[Get('/')]
    public function __invoke(): View
    {
        return view('./friend-list.view.php', list: $this->friends->__invoke());
    }
}
