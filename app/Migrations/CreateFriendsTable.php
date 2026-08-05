<?php

declare(strict_types=1);

namespace App\Migrations;

use Tempest\Database\MigratesDown;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\DropTableStatement;

final class CreateFriendsTable implements MigratesUp, MigratesDown
{
    public string $name = '2026-08-04_03_create_friends_table';

    public function up(): QueryStatement
    {
        return new CreateTableStatement('friends')
            ->primary()
            ->belongsTo('friends.user_id', 'users.id')
            ->string('name')
            ->string('accent')
            ->text('summary', nullable: true)
            ->datetime('summary_generated_at', nullable: true)
            ->datetime('archived_at', nullable: true)
            ->datetime('created_at');
    }

    public function down(): QueryStatement
    {
        return new DropTableStatement('friends');
    }
}
