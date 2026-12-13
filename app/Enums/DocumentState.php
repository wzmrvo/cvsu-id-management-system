<?php

namespace App\Enums;

enum DocumentState: string
{
    case Active = 'active';
    case Superseded = 'superseded';
}
