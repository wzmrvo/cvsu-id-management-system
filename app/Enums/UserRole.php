<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Registrar = 'registrar';
    case Admin = 'admin';
}
