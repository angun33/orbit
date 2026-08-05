<?php

declare(strict_types=1);

namespace App\Domain;

use Tempest\Database\BelongsToMany;
use Tempest\Database\IsDatabaseModel;
use Tempest\DateTime\DateTime;

final class Friend
{
    use IsDatabaseModel;

    public ?User $user = null;

    /** @var \App\Domain\Group[] */
    #[BelongsToMany(pivot: 'friend_group')]
    public array $groups = [];

    /** @var \App\Domain\Note[] */
    public array $notes = [];

    /** @var \App\Domain\Fact[] */
    public array $facts = [];

    public function __construct(
        public string $name,
        public string $accent,
        public DateTime $created_at,
        public ?string $summary = null,
        public ?DateTime $summary_generated_at = null,
        public ?DateTime $archived_at = null,
    ) {}
}
