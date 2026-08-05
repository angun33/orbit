<?php

declare(strict_types=1);

namespace App\Domain;

use Tempest\Database\IsDatabaseModel;
use Tempest\DateTime\DateTime;

final class User
{
    use IsDatabaseModel;

    public function __construct(
        public string $name,
        public string $email,
        public DateTime $created_at,
    ) {}
}
