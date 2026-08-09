<?php

declare(strict_types=1);

namespace App\Migrations;

use Tempest\Database\MigratesDown;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\DropTableStatement;

final class CreateGroupsTable implements MigratesUp, MigratesDown
{
    public string $name = '2026-08-04_02_create_groups_table';

    public function up(): QueryStatement
    {
        return new CreateTableStatement('groups')
            ->primary()
            ->belongsTo('groups.user_id', 'users.id')
            ->string('name')
            ->datetime('created_at');
    }

    public function down(): QueryStatement
    {
        return new DropTableStatement('groups');
    }
}
