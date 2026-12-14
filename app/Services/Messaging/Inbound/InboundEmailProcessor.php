<?php

namespace App\Services\Messaging\Inbound;

use App\Enums\ApprovalStatus;
use App\Enums\InboundEmailStatus;
use App\Enums\MessageSource;
use App\Models\InboundEmail;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\Messaging\MessageService;

class InboundEmailProcessor
{
    public function __construct(private readonly MessageService $messageService) {}

    /**
     * Validate, authenticate, strip quotes, and route an inbound email reply.
     *
     * @param  array{message_id: string, from: string, thread_token: string, body: string, spf_pass: bool, dkim_pass: bool, dmarc_pass: bool}  $payload
     */
    public function process(array $payload): InboundEmail
    {
        $enabled = (bool) (Setting::getValue('messaging.inbound_enabled', ['value' => false])['value'] ?? false);
        if (! $enabled) {
            return $this->record($payload, null, null, InboundEmailStatus::Rejected, 'Inbound email is disabled.');
        }

        $messageIdHeader = trim((string) ($payload['message_id'] ?? ''));
        if ($messageIdHeader === '' || InboundEmail::query()->where('message_id_header', $messageIdHeader)->exists()) {
            return $this->record($payload, null, null, InboundEmailStatus::Rejected, 'Duplicate or missing Message-ID header.');
        }

        $authPass = ($payload['spf_pass'] ?? false) || ($payload['dkim_pass'] ?? false) || ($payload['dmarc_pass'] ?? false);
        if (! $authPass) {
            return $this->record($payload, null, null, InboundEmailStatus::Quarantined, 'Sender authentication (SPF/DKIM/DMARC) failed.');
        }

        $fromAddress = strtolower(trim((string) ($payload['from'] ?? '')));
        $user = User::query()
            ->where('email', $fromAddress)
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->first();

        if ($user === null) {
            return $this->record($payload, null, null, InboundEmailStatus::Rejected, 'Unknown or inactive sender address.');
        }

        $thread = MessageThread::query()->where('public_id', trim((string) ($payload['thread_token'] ?? '')))->first();
        if ($thread === null) {
            return $this->record($payload, $user, null, InboundEmailStatus::Quarantined, 'Invalid or missing thread token.');
        }

        $cleanBody = $this->stripQuotedText((string) ($payload['body'] ?? ''));
        $this->messageService->reply($thread, $user, $cleanBody, MessageSource::InboundEmail);

        return $this->record($payload, $user, $thread, InboundEmailStatus::Accepted, null, $cleanBody);
    }

    private function stripQuotedText(string $body): string
    {
        $lines = preg_split("/\r\n|\r|\n/", $body) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '>') || preg_match('/^On .+ wrote:$/', trim($line))) {
                break;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(
        array $payload,
        ?User $user,
        ?MessageThread $thread,
        InboundEmailStatus $status,
        ?string $reason,
        ?string $cleanBody = null,
    ): InboundEmail {
        return InboundEmail::query()->create([
            'message_id_header' => trim((string) ($payload['message_id'] ?? uniqid('invalid-', true))),
            'from_address' => strtolower(trim((string) ($payload['from'] ?? 'unknown'))),
            'matched_user_id' => $user?->id,
            'thread_id' => $thread?->id,
            'status' => $status,
            'reason' => $reason,
            'body' => $cleanBody,
            'received_at' => now(),
        ]);
    }
}
