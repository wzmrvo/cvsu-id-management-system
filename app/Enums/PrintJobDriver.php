<?php

namespace App\Enums;

enum PrintJobDriver: string
{
    case Browser = 'browser';
    case Agent = 'agent';
    case Pdf = 'pdf';
}
