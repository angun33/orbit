<?php

declare(strict_types=1);

namespace App\Features\FriendProfile;

use Tempest\Http\Responses\NotFound;
use Tempest\Router\Get;
use Tempest\View\View;

use function Tempest\View\view;

final readonly class FriendProfileController
{
    public function __construct(
        private GetFriendProfile $profile,
    ) {}

    #[Get('/friends/{id:[0-9]+}')]
    public function __invoke(int $id): View|NotFound
    {
        $profile = $this->profile->__invoke($id);

        if ($profile === null) {
            return new NotFound();
        }

        return view('./friend-profile.view.php', profile: $profile);
    }
}
