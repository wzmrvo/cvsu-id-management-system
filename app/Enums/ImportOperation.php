<?php

namespace App\Enums;

enum ImportOperation: string
{
    case AddNew = 'add_new';
    case Update = 'update';
    case Sync = 'sync';
    case Remove = 'remove';

    public function label(): string
    {
        return match ($this) {
            self::AddNew => 'Add new records',
            self::Update => 'Update existing records',
            self::Sync => 'Sync (replace full master list)',
            self::Remove => 'Remove / update status by CSV',
        };
    }
}
