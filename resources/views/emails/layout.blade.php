<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Cavite State University ID Portal' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f5f4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;line-height:1.55;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f5f4;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#004D2B;padding:20px 24px;border-bottom:4px solid #D6A928;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle">
                                        @if (! empty($logoPath) && file_exists($logoPath) && isset($message))
                                            <img src="{{ $message->embed($logoPath) }}" alt="Cavite State University" width="38" height="38" style="display:inline-block;vertical-align:middle;border-radius:6px;margin-right:12px;">
                                        @endif
                                        <span style="display:inline-block;vertical-align:middle;color:#ffffff;font-size:17px;font-weight:700;letter-spacing:-0.01em;">
                                            Cavite State University
                                        </span>
                                        <div style="color:#d1fae5;font-size:12px;margin-top:2px;">
                                            Student ID Application &amp; Verification Portal
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 24px;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f9fafb;padding:18px 24px;border-top:1px solid #e5e7eb;font-size:12px;color:#4b5563;line-height:1.5;">
                            <p style="margin:0 0 6px 0;font-weight:600;color:#004D2B;">{{ $officeName ?? __('notifications.office_name') }}</p>
                            <p style="margin:0 0 6px 0;">
                                @if (! empty($replyTo))
                                    {{ __('notifications.footer_reply_to', ['reply_to' => $replyTo, 'office' => $officeContact ?? __('notifications.office_contact')]) }}
                                @else
                                    {{ __('notifications.footer_automated') }} {{ $officeContact ?? __('notifications.office_contact') }}
                                @endif
                            </p>
                            <p style="margin:0;color:#6b7280;">{{ __('notifications.footer_security') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
