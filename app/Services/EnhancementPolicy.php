<?php

namespace App\Services;

class EnhancementPolicy
{
    /**
     * Whitelisted non-identity photo enhancement operations.
     *
     * @var list<string>
     */
    public const array ALLOWED_OPERATIONS = [
        'crop',
        'rotate',
        'brightness',
        'contrast',
        'background_whitening',
    ];

    /**
     * Terms indicating prohibited identity/facial alteration.
     *
     * @var list<string>
     */
    private const array PROHIBITED_TERMS = [
        'add ',
        'remove ',
        'face',
        'age',
        'younger',
        'older',
        'skin',
        'expression',
        'smile',
        'hair',
        'glasses',
        'makeup',
        'slim',
        'morph',
        'beauty',
    ];

    /**
     * Validate requested operations and optional free-text instruction.
     *
     * @param  list<string>  $operations
     */
    public function isAllowed(array $operations, ?string $instruction = null): bool
    {
        if ($operations === []) {
            return false;
        }

        foreach ($operations as $operation) {
            if (! in_array($operation, self::ALLOWED_OPERATIONS, true)) {
                return false;
            }
        }

        if ($instruction !== null && trim($instruction) !== '') {
            $lower = mb_strtolower($instruction);
            foreach (self::PROHIBITED_TERMS as $term) {
                if (str_contains($lower, $term)) {
                    return false;
                }
            }
        }

        return true;
    }
}
