<?php

namespace App\Models;

use App\Enums\LegalDocumentType;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'public_id',
    'type',
    'version',
    'locale',
    'title',
    'summary',
    'body',
    'is_material',
    'effective_at',
    'is_current',
    'published_by',
])]
class LegalDocument extends Model
{
    use HasPublicUlid;

    public const ?string UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (LegalDocument $document): void {
            $dirty = array_keys($document->getDirty());
            if ($dirty !== ['is_current']) {
                throw new LogicException('Legal documents are immutable once published. Create a new version instead.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Legal documents cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LegalDocumentType::class,
            'is_material' => 'boolean',
            'is_current' => 'boolean',
            'effective_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public static function currentFor(LegalDocumentType $type, string $locale = 'en'): ?self
    {
        return self::query()
            ->where('type', $type->value)
            ->where('locale', $locale)
            ->where('is_current', true)
            ->latest('id')
            ->first();
    }
}
