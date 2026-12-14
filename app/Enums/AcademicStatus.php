<?php

namespace App\Enums;

enum AcademicStatus: string
{
    case Enrolled = 'enrolled';
    case Graduated = 'graduated';
    case Withdrawn = 'withdrawn';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Enrolled => 'Enrolled',
            self::Graduated => 'Graduated',
            self::Withdrawn => 'Withdrawn',
            self::Inactive => 'Inactive',
        };
    }

    public function blocksIdIssuance(): bool
    {
        return $this !== self::Enrolled;
    }
}
