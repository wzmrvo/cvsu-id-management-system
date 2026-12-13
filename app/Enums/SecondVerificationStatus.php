<?php

namespace App\Enums;

enum SecondVerificationStatus: string
{
    case PhotoValid = 'photo_valid';
    case PhotoInvalid = 'photo_invalid';
}
