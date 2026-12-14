<?php

namespace App\Enums;

enum LegalDocumentType: string
{
    case PrivacyPolicy = 'privacy_policy';
    case Terms = 'terms';
    case CookiePolicy = 'cookie_policy';

    public function label(): string
    {
        return match ($this) {
            self::PrivacyPolicy => 'Privacy Policy',
            self::Terms => 'Terms and Conditions',
            self::CookiePolicy => 'Cookie Policy',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::PrivacyPolicy => 'legal.privacy',
            self::Terms => 'legal.terms',
            self::CookiePolicy => 'legal.cookies',
        };
    }
}
