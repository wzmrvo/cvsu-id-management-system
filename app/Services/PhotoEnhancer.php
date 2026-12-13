<?php

namespace App\Services;

use App\Models\ApplicationDocument;
use App\Models\PhotoEnhancement;
use App\Models\User;

interface PhotoEnhancer
{
    /**
     * Enhance a submitted photo into a new derived document without altering the original.
     *
     * @param  list<string>  $operations
     */
    public function enhance(
        ApplicationDocument $source,
        array $operations,
        User $actor,
        ?string $instruction = null,
    ): PhotoEnhancement;
}
