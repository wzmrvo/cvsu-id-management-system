@extends('emails.layout')

@section('content')
    <p style="margin:0 0 12px 0;font-size:15px;">Hello {{ $firstName }},</p>

    <h1 style="margin:0 0 14px 0;font-size:20px;line-height:1.3;color:#004D2B;">{{ $subject }}</h1>

    <div style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#1f2937;">
        @foreach ($bodyLines as $line)
            @if (trim($line) === '')
                <div style="height:10px;"></div>
            @else
                <p style="margin:0 0 8px 0;">{{ $line }}</p>
            @endif
        @endforeach
    </div>

    @if (! empty($includeSignInButton))
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px 0;">
            <tr>
                <td style="border-radius:8px;background-color:#004D2B;">
                    <a href="{{ $signInUrl }}" style="display:inline-block;padding:11px 20px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">
                        Open CvSU ID Portal
                    </a>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0;font-size:12px;color:#6b7280;border-top:1px solid #e5e7eb;padding-top:12px;">
        Sent through the CvSU Student ID Portal by {{ $senderRoleLabel }}.
    </p>
@endsection
