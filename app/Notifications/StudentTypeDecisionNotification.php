<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentTypeDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $decision,
        public readonly string $studentTypeCode,
        public readonly ?string $irregularReasonCode,
        public readonly ?string $remarks,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->decisionLabel();
        $msg = (new MailMessage)
            ->subject('CvSU ID Portal: '.$title)
            ->line("Your student classification status has been updated: {$title}.")
            ->line('Classification: '.ucfirst($this->studentTypeCode).($this->irregularReasonCode ? " ({$this->irregularReasonCode})" : ''));

        if ($this->remarks !== null && trim($this->remarks) !== '') {
            $msg->line('Registrar remarks: '.$this->remarks);
        }

        return $msg->action('Open Student Portal', url('/student/profile'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->decisionLabel(),
            'decision' => $this->decision,
            'student_type_code' => $this->studentTypeCode,
            'irregular_reason_code' => $this->irregularReasonCode,
            'remarks' => $this->remarks,
            'action_path' => '/student/profile',
        ];
    }

    private function decisionLabel(): string
    {
        return match ($this->decision) {
            'confirm' => 'Student type confirmed',
            'change' => 'Student type updated by Registrar',
            'request_proof' => 'Proof requested for student type',
            'reject' => 'Student type declaration rejected',
            default => 'Student type update',
        };
    }
}
