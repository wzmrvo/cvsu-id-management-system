<?php

namespace App\Services\Messaging;

use App\Models\Setting;
use App\Models\User;
use DomainException;

class MessageSanitizer
{
    public function sanitize(string $rawBody, User $sender): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rawBody) ?? '';
        $clean = strip_tags($clean);
        $clean = preg_replace("/\r\n|\r/", "\n", $clean) ?? $clean;
        $clean = preg_replace("/[ \t]+/", ' ', $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;
        $clean = trim($clean);

        if ($clean === '') {
            throw new DomainException('Message body cannot be empty.');
        }

        $maxChars = (int) (Setting::getValue('messaging.max_body_chars', ['value' => 2000])['value'] ?? 2000);
        if (mb_strlen($clean) > $maxChars) {
            throw new DomainException("Message body cannot exceed {$maxChars} characters.");
        }

        $urls = $this->extractUrls($clean);
        if ($urls !== []) {
            if ($sender->isStudent()) {
                throw new DomainException('Links and URLs are not allowed in student messages.');
            }

            $allowExternal = (bool) (Setting::getValue('messaging.allow_external_links', ['value' => false])['value'] ?? false);
            if (! $allowExternal) {
                $appHost = strtolower((string) parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST));
                foreach ($urls as $url) {
                    $candidate = str_starts_with(strtolower($url), 'http') ? $url : 'https://'.$url;
                    $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));
                    if ($host !== '' && $host !== $appHost) {
                        throw new DomainException('External links are disabled; only portal links are allowed.');
                    }
                }
            }
        }

        return $clean;
    }

    public function sanitizeSubject(string $rawSubject): string
    {
        $clean = preg_replace('/[\r\n\x00-\x1F\x7F]/u', ' ', $rawSubject) ?? '';
        $clean = trim(strip_tags($clean));

        if ($clean === '') {
            throw new DomainException('Subject cannot be empty.');
        }

        if (mb_strlen($clean) > 150) {
            throw new DomainException('Subject cannot exceed 150 characters.');
        }

        return $clean;
    }

    /**
     * @return list<string>
     */
    private function extractUrls(string $text): array
    {
        preg_match_all(
            '/(?:https?:\/\/[^\s]+|www\.[^\s]+|\b[a-z0-9-]+\.(?:com|net|org|ph|edu|gov|io|co|xyz|me)\b(?:\/[^\s]*)?)/i',
            $text,
            $matches,
        );

        return $matches[0] ?? [];
    }
}
