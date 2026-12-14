<?php

namespace App\Enums;

enum DataSubjectRequestType: string
{
    case Access = 'access';
    case Correction = 'correction';
    case ErasureOrBlocking = 'erasure_or_blocking';
    case Objection = 'objection';
    case Portability = 'portability';
    case Complaint = 'complaint';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Access => 'Right to Access',
            self::Correction => 'Right to Rectification / Correction',
            self::ErasureOrBlocking => 'Right to Erasure or Blocking',
            self::Objection => 'Right to Object',
            self::Portability => 'Right to Data Portability',
            self::Complaint => 'Privacy Complaint',
            self::Other => 'Other Privacy Request',
        };
    }
}
