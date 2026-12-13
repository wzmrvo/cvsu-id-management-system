<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Claiming Slip {{ $schedule->reference_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0B0F0D; margin: 28px; }
        .header { border-bottom: 3px solid #D6A928; padding-bottom: 10px; margin-bottom: 18px; }
        .title { font-size: 16px; font-weight: bold; color: #004D2B; margin: 0; }
        .sub { font-size: 11px; color: #52605A; margin: 2px 0 0; }
        .box { border: 1px solid #CBD5E1; border-radius: 6px; padding: 14px; margin-bottom: 16px; }
        .ref { font-size: 18px; font-weight: bold; color: #006B3F; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 0; vertical-align: top; }
        .label { width: 140px; color: #52605A; font-size: 11px; }
        .val { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">CAVITE STATE UNIVERSITY — STUDENT ID CLAIMING SLIP</p>
        <p class="sub">{{ $location }}</p>
    </div>

    <div class="box">
        <table>
            <tr>
                <td>
                    <p class="label">CLAIMING REFERENCE</p>
                    <p class="ref">{{ $schedule->reference_no }}</p>
                    <table style="margin-top: 8px;">
                        <tr><td class="label">Student Name:</td><td class="val">{{ $application->first_name }} {{ $application->middle_name }} {{ $application->last_name }}</td></tr>
                        <tr><td class="label">Student Number:</td><td class="val">{{ $application->student_number }}</td></tr>
                        <tr><td class="label">Program:</td><td class="val">{{ $application->program }}</td></tr>
                        <tr><td class="label">Claiming Date:</td><td class="val">{{ $schedule->claimingSlot->slot_date }}</td></tr>
                        <tr><td class="label">Session / Time:</td><td class="val">{{ $schedule->claimingSlot->label }} ({{ $schedule->claimingSlot->starts_at }} – {{ $schedule->claimingSlot->ends_at }})</td></tr>
                    </table>
                </td>
                <td style="width: 150px; text-align: right;">
                    {!! $qrSvg !!}
                </td>
            </tr>
        </table>
    </div>

    <div class="box">
        <p style="font-weight: bold; margin: 0 0 6px;">Reminders on Claiming Day:</p>
        <ul style="margin: 0; padding-left: 18px; line-height: 1.5;">
            <li>Bring this claiming slip (printed or digital) and a valid ID.</li>
            <li>Wear your CvSU uniform and arrive within your assigned AM/PM session.</li>
            <li>The QR code is verified at the desk; do not share it publicly.</li>
        </ul>
    </div>
</body>
</html>
