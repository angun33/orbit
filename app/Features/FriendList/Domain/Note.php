<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class Note
{
    public PrimaryKey $id;

    public ?User $user = null;

    public ?Friend $friend = null;

    public function __construct(
        public string $body,
        public DateTime $created_at,
        public DateTime $updated_at,
        public ?DateTime $deleted_at = null,
    ) {}
}
