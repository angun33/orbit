<?php

declare(strict_types=1);

namespace App\Features\FriendList\Domain;

use Tempest\Database\BelongsToMany;
use Tempest\Database\PrimaryKey;
use Tempest\DateTime\DateTime;

final class Friend
{
    public PrimaryKey $id;

    public ?User $user = null;

    /** @var \App\Features\FriendList\Domain\Group[] */
    #[BelongsToMany(pivot: 'friend_group')]
    public array $groups = [];

    /** @var \App\Features\FriendList\Domain\Note[] */
    public array $notes = [];

    /** @var \App\Features\FriendList\Domain\Fact[] */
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
