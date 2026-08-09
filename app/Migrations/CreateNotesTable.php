<?php

declare(strict_types=1);

namespace App\Migrations;

use Tempest\Database\MigratesDown;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\DropTableStatement;

final class CreateNotesTable implements MigratesUp, MigratesDown
{
    public string $name = '2026-08-04_05_create_notes_table';

    public function up(): QueryStatement
    {
        return new CreateTableStatement('notes')
            ->primary()
            ->belongsTo('notes.user_id', 'users.id')
            ->belongsTo('notes.friend_id', 'friends.id')
            ->text('body')
            ->datetime('created_at')
            ->datetime('updated_at')
            ->datetime('deleted_at', nullable: true);
    }

    public function down(): QueryStatement
    {
        return new DropTableStatement('notes');
    }
}
