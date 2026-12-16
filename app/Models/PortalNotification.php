<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Notifications\DatabaseNotification;

class PortalNotification extends DatabaseNotification
{
    use Trashable;

    protected $table = 'notifications';
}
