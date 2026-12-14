<?php

namespace App\Services\Records;

use App\Models\Setting;
use Illuminate\Support\Str;

class EnrollmentNormalizationService
{
    /**
     * @var list<string>
     */
    public const array VALID_BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /**
     * @var array<string, list<string>>
     */
    public const array HEADER_ALIASES = [
        'student_number' => ['student_number', 'student_no', 'id_number', 'stud_no', 'student_id'],
        'last_name' => ['last_name', 'surname', 'lname', 'family_name'],
        'first_name' => ['first_name', 'given_name', 'fname'],
        'middle_name' => ['middle_name', 'mname', 'middle_initial', 'mi'],
        'program' => ['program', 'course', 'degree_program', 'course_name'],
        'sex' => ['sex', 'gender'],
        'blood_type' => ['blood_type', 'blood', 'blood_group'],
        'guardian_name' => ['guardian_name', 'guardian', 'emergency_contact_name', 'parent_name'],
        'guardian_contact' => ['guardian_contact', 'guardian_phone', 'guardian_no', 'emergency_contact', 'contact_no'],
        'academic_year' => ['academic_year', 'school_year', 'sy', 'ay'],
        'semester' => ['semester', 'sem', 'term'],
        'year_level' => ['year_level', 'yr_level', 'year'],
        'section' => ['section', 'sec'],
        'email' => ['email', 'cvsu_email', 'email_address'],
        'address' => ['address', 'home_address'],
    ];

    public function normalizeWhitespace(?string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    public function normalizeMiddleName(?string $value): ?string
    {
        $clean = $this->normalizeWhitespace($value);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z]\.?$/', $clean) === 1) {
            return rtrim($clean, '.').'.';
        }

        return $clean;
    }

    public function middleNamesEqual(?string $a, ?string $b): bool
    {
        $na = $this->normalizeMiddleName($a);
        $nb = $this->normalizeMiddleName($b);

        if ($na === null && $nb === null) {
            return true;
        }

        return mb_strtolower((string) $na) === mb_strtolower((string) $nb);
    }

    public function normalizeSex(?string $value): ?string
    {
        $clean = strtolower($this->normalizeWhitespace($value));
        if ($clean === '') {
            return null;
        }

        return match ($clean) {
            'm', 'male', 'boy' => 'Male',
            'f', 'female', 'girl' => 'Female',
            default => null,
        };
    }

    /**
     * @return array{value: ?string, valid: bool}
     */
    public function normalizeBloodType(?string $value): array
    {
        $clean = strtoupper(str_replace(' ', '', $this->normalizeWhitespace($value)));
        if ($clean === '') {
            return ['value' => null, 'valid' => true];
        }

        if (in_array($clean, self::VALID_BLOOD_TYPES, true)) {
            return ['value' => $clean, 'valid' => true];
        }

        return ['value' => null, 'valid' => false];
    }

    public function normalizePhone(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            return '0'.$digits;
        }

        return $digits;
    }

    public function formatPhone(?string $normalized): string
    {
        if ($normalized === null || $normalized === '') {
            return '—';
        }

        if (strlen($normalized) === 11 && str_starts_with($normalized, '09')) {
            return substr($normalized, 0, 4).'-'.substr($normalized, 4, 3).'-'.substr($normalized, 7, 4);
        }

        return $normalized;
    }

    public function maskPhone(?string $normalized): string
    {
        if ($normalized === null || $normalized === '') {
            return '—';
        }

        $len = strlen($normalized);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($normalized, 0, 2).str_repeat('*', max(0, $len - 6)).substr($normalized, -4);
    }

    public function maskName(?string $name): string
    {
        $clean = $this->normalizeWhitespace($name);
        if ($clean === '') {
            return '—';
        }

        $parts = explode(' ', $clean);

        return collect($parts)
            ->map(fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)).'.')
            ->implode(' ');
    }

    /**
     * @return array{value: string, errors: list<string>, warnings: list<string>}
     */
    public function normalizeStudentNumber(?string $raw): array
    {
        $trimmed = trim((string) $raw);
        $errors = [];
        $warnings = [];

        if ($trimmed === '') {
            return ['value' => '', 'errors' => ['Student number is required.'], 'warnings' => []];
        }

        if (preg_match('/e[+-]?\d+/i', $trimmed) === 1) {
            $errors[] = 'Student number appears in scientific notation (Excel formatting corruption).';
        }

        $stripped = preg_replace('/[\s-]+/', '', $trimmed) ?? '';

        if ($stripped === '' || preg_match('/^\d+$/', $stripped) !== 1) {
            $errors[] = 'Student number must contain digits only.';
        }

        $patterns = Setting::getValue('enrollment.student_number_patterns', [
            ['regex' => '^20\d{2}\d{5}$', 'active' => true],
            ['regex' => '^\d{2}\d{7}$', 'active' => true],
        ]);

        if ($errors === [] && is_array($patterns)) {
            $matched = false;
            foreach ($patterns as $pattern) {
                if (! ($pattern['active'] ?? true)) {
                    continue;
                }
                $regex = (string) ($pattern['regex'] ?? '');
                if ($regex !== '' && @preg_match('/'.$regex.'/', $stripped) === 1) {
                    $matched = true;
                    break;
                }
            }

            if (! $matched) {
                $warnings[] = 'Student number pattern is unrecognized by active rules.';
            }
        }

        return ['value' => $stripped, 'errors' => $errors, 'warnings' => $warnings];
    }

    public function detectDelimiter(string $line): string
    {
        $line = $this->stripBom($line);
        $semicolons = substr_count($line, ';');
        $commas = substr_count($line, ',');

        return $semicolons > $commas ? ';' : ',';
    }

    public function stripBom(string $text): string
    {
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }

    /**
     * @param  list<string>  $csvHeaders
     * @return array<string, string>
     */
    public function suggestMapping(array $csvHeaders): array
    {
        $mapping = [];
        foreach ($csvHeaders as $rawHeader) {
            $normalizedHeader = preg_replace('/[^a-z0-9_]/', '_', strtolower($this->normalizeWhitespace($this->stripBom($rawHeader)))) ?? '';
            $mapped = 'ignore';
            foreach (self::HEADER_ALIASES as $systemField => $aliases) {
                if (in_array($normalizedHeader, $aliases, true)) {
                    $mapped = $systemField;
                    break;
                }
            }
            $mapping[$rawHeader] = $mapped;
        }

        return $mapping;
    }

    public function normalizeNameForComparison(?string $name): string
    {
        return mb_strtolower($this->normalizeWhitespace(str_replace('.', '', (string) $name)));
    }

    public function fullNameMatches(string $typedFullName, string $firstName, string $lastName): bool
    {
        $typed = $this->normalizeNameForComparison($typedFullName);
        $first = $this->normalizeNameForComparison($firstName);
        $last = $this->normalizeNameForComparison($lastName);

        if ($typed === '' || $first === '' || $last === '') {
            return false;
        }

        return Str::contains($typed, $first) && Str::contains($typed, $last);
    }
}
