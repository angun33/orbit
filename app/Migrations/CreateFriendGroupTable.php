<?php

declare(strict_types=1);

namespace App\Migrations;

use Tempest\Database\MigratesDown;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\DropTableStatement;
use Tempest\Database\QueryStatements\OnDelete;

final class CreateFriendGroupTable implements MigratesUp, MigratesDown
{
    public string $name = '2026-08-04_04_create_friend_group_table';

    public function up(): QueryStatement
    {
        return new CreateTableStatement('friend_group')
            ->primary()
            ->belongsTo('friend_group.friend_id', 'friends.id', onDelete: OnDelete::CASCADE)
            ->belongsTo('friend_group.group_id', 'groups.id', onDelete: OnDelete::CASCADE)
            ->belongsTo('friend_group.user_id', 'users.id')
            ->unique('friend_id', 'group_id');
    }

    public function down(): QueryStatement
    {
        return new DropTableStatement('friend_group');
    }
}
