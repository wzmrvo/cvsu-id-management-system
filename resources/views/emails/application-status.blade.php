@extends('emails.layout')

@section('content')
    <p style="margin:0 0 12px 0;font-size:15px;">Hello {{ $firstName }},</p>

    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.3;color:#004D2B;">{{ $title }}</h1>

    <p style="margin:0 0 16px 0;font-size:14px;color:#1f2937;">{{ $summary }}</p>

    @if (! empty($referenceNo) || ! empty($slotDate) || ! empty($location) || ! empty($deadline))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px 0;background-color:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;">
            <tr>
                <td style="padding:14px 16px;font-size:13px;color:#14532d;">
                    @if (! empty($referenceNo))
                        <p style="margin:0 0 6px 0;"><strong>Reference Number:</strong> <span style="font-family:monospace;font-size:14px;">{{ $referenceNo }}</span></p>
                    @endif
                    @if (! empty($slotDate))
                        <p style="margin:0 0 6px 0;"><strong>Claiming Date:</strong> {{ $slotDate }}</p>
                    @endif
                    @if (! empty($slotTime) || ! empty($slotLabel))
                        <p style="margin:0 0 6px 0;"><strong>Batch / Time:</strong> {{ trim(($slotLabel ?? '').' '.($slotTime ? "({$slotTime})" : '')) }}</p>
                    @endif
                    @if (! empty($location))
                        <p style="margin:0 0 6px 0;"><strong>Location:</strong> {{ $location }}</p>
                    @endif
                    @if (! empty($deadline))
                        <p style="margin:0;"><strong>Submission Deadline:</strong> {{ $deadline }}</p>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($remarks))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px 0;background-color:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
            <tr>
                <td style="padding:14px 16px;font-size:13px;color:#78350f;">
                    <p style="margin:0 0 4px 0;font-weight:700;">Registrar Remarks</p>
                    <p style="margin:0;">{{ $remarks }}</p>
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($nextStep))
        <p style="margin:0 0 20px 0;font-size:14px;color:#374151;"><strong>Next step:</strong> {{ $nextStep }}</p>
    @endif

    @if (! empty($actionUrl))
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 12px 0;">
            <tr>
                <td style="border-radius:8px;background-color:#006B3F;">
                    <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 20px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:8px;">
                        {{ $ctaLabel ?? 'Open Student Portal' }}
                    </a>
                </td>
            </tr>
        </table>
        <p style="margin:0;font-size:12px;color:#6b7280;word-break:break-all;">
            If the button does not work, copy and paste this link:<br>
            <a href="{{ $actionUrl }}" style="color:#006B3F;">{{ $actionUrl }}</a>
        </p>
    @endif
@endsection
