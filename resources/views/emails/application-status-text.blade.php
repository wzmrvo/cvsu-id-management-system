Cavite State University - Student ID Application & Verification Portal

Hello {{ $firstName }},

{{ $title }}

{{ $summary }}

@if (! empty($referenceNo))
Reference Number: {{ $referenceNo }}
@endif
@if (! empty($slotDate))
Claiming Date: {{ $slotDate }}
@endif
@if (! empty($slotTime) || ! empty($slotLabel))
Batch / Time: {{ trim(($slotLabel ?? '').' '.($slotTime ? "({$slotTime})" : '')) }}
@endif
@if (! empty($location))
Location: {{ $location }}
@endif
@if (! empty($deadline))
Submission Deadline: {{ $deadline }}
@endif
@if (! empty($remarks))

Registrar Remarks:
{{ $remarks }}
@endif
@if (! empty($nextStep))

Next step: {{ $nextStep }}
@endif
@if (! empty($actionUrl))

{{ $ctaLabel ?? 'Open Student Portal' }}: {{ $actionUrl }}
@endif

---
{{ $officeName ?? __('notifications.office_name') }}
@if (! empty($replyTo))
{{ __('notifications.footer_reply_to', ['reply_to' => $replyTo, 'office' => $officeContact ?? __('notifications.office_contact')]) }}
@else
{{ __('notifications.footer_automated') }} {{ $officeContact ?? __('notifications.office_contact') }}
@endif
{{ __('notifications.footer_security') }}
