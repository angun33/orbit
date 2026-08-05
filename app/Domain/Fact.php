<?php

declare(strict_types=1);

namespace App\Domain;

use Tempest\Database\IsDatabaseModel;
use Tempest\DateTime\DateTime;

final class Fact
{
    use IsDatabaseModel;

    public ?User $user = null;

    public ?Friend $friend = null;

    public function __construct(
        public string $key,
        public string $value,
        public DateTime $updated_at,
    ) {}
}
