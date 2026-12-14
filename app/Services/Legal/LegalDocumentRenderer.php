<?php

namespace App\Services\Legal;

use App\Models\LegalDocument;
use App\Models\Setting;
use Illuminate\Support\Str;

class LegalDocumentRenderer
{
    public function render(LegalDocument $document): string
    {
        $replacements = [
            '{{controller_name}}' => $this->setting('legal.controller_name'),
            '{{office_name}}' => $this->setting('legal.office_name'),
            '{{address}}' => $this->setting('legal.address'),
            '{{dpo_name}}' => $this->setting('legal.dpo_name'),
            '{{dpo_email}}' => $this->setting('legal.dpo_email'),
            '{{dpo_phone}}' => $this->setting('legal.dpo_phone'),
            '{{retention_photos_days}}' => $this->retentionPhotosText(),
            '{{retention_records_note}}' => $this->setting('legal.retention_records_note'),
            '{{hosting_location}}' => $this->setting('legal.hosting_location'),
            '{{email_provider}}' => $this->setting('legal.email_provider'),
            '{{sms_provider}}' => $this->setting('legal.sms_provider'),
            '{{lost_id_fee_note}}' => $this->setting('legal.lost_id_fee_note'),
            '{{cookie_table}}' => $this->cookieMarkdownTable(),
        ];

        $markdown = strtr($document->body, $replacements);

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function isReviewed(): bool
    {
        return (bool) (Setting::getValue('legal.reviewed', ['value' => false])['value'] ?? false);
    }

    /**
     * @return list<array{name: string, purpose: string, duration: string, type: string}>
     */
    public function activeCookies(): array
    {
        $lifetime = (int) config('session.lifetime', 120);

        return [
            [
                'name' => (string) config('session.cookie', 'laravel-session'),
                'purpose' => 'Maintains your signed-in session and portal state.',
                'duration' => "{$lifetime} minutes (session)",
                'type' => 'Strictly Necessary',
            ],
            [
                'name' => 'XSRF-TOKEN',
                'purpose' => 'Protects forms against Cross-Site Request Forgery (CSRF) attacks.',
                'duration' => "{$lifetime} minutes (session)",
                'type' => 'Strictly Necessary',
            ],
            [
                'name' => 'remember_web_*',
                'purpose' => 'Keeps you signed in only if you check "Remember me" on sign-in.',
                'duration' => '5 years (only when requested)',
                'type' => 'Strictly Necessary (Optional Login)',
            ],
        ];
    }

    private function setting(string $key): string
    {
        $val = Setting::getValue($key, ['value' => '[TO BE CONFIRMED BY THE UNIVERSITY]']);

        return (string) ($val['value'] ?? '[TO BE CONFIRMED BY THE UNIVERSITY]');
    }

    private function retentionPhotosText(): string
    {
        $raw = $this->setting('legal.retention_photos_days');

        return is_numeric($raw) ? "{$raw} days after ID issuance or closure" : $raw;
    }

    private function cookieMarkdownTable(): string
    {
        $lines = [
            '| Cookie Name | Purpose | Duration | Type |',
            '| :--- | :--- | :--- | :--- |',
        ];

        foreach ($this->activeCookies() as $cookie) {
            $lines[] = "| `{$cookie['name']}` | {$cookie['purpose']} | {$cookie['duration']} | {$cookie['type']} |";
        }

        return implode("\n", $lines);
    }
}
