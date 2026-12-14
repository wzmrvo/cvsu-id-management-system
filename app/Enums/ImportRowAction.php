<?php

namespace App\Enums;

enum ImportRowAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Invalid = 'invalid';
    case Duplicate = 'duplicate';
    case Conflict = 'conflict';
    case Remove = 'remove';
    case Skip = 'skip';
}
