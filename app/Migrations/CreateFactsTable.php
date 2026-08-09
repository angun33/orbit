<?php

declare(strict_types=1);

namespace App\Migrations;

use Tempest\Database\MigratesDown;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\DropTableStatement;

final class CreateFactsTable implements MigratesUp, MigratesDown
{
    public string $name = '2026-08-04_06_create_facts_table';

    public function up(): QueryStatement
    {
        return new CreateTableStatement('facts')
            ->primary()
            ->belongsTo('facts.user_id', 'users.id')
            ->belongsTo('facts.friend_id', 'friends.id')
            ->string('key')
            ->string('value')
            ->datetime('updated_at');
    }

    public function down(): QueryStatement
    {
        return new DropTableStatement('facts');
    }
}
