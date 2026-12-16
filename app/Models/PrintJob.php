<?php

namespace App\Models;

use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Models\Concerns\Trashable;
use Database\Factories\PrintJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'claim_id',
    'card_template_id',
    'template_version',
    'requested_by',
    'driver',
    'printer_name',
    'status',
    'attempts',
    'leased_until',
    'file_path',
    'file_sha256',
    'error',
    'sent_at',
    'printed_at',
    'reprint_reason',
    'spoiled_reason',
])]
class PrintJob extends Model
{
    /** @use HasFactory<PrintJobFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driver' => PrintJobDriver::class,
            'status' => PrintJobStatus::class,
            'leased_until' => 'datetime',
            'sent_at' => 'datetime',
            'printed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function cardTemplate(): BelongsTo
    {
        return $this->belongsTo(CardTemplate::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
