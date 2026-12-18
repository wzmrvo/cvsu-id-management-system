@php
    $wMm = (float) ($template->width_mm ?: 53.98);
    $hMm = (float) ($template->height_mm ?: 85.60);
    $campus = (string) ($layout['campus'] ?? 'Indang, Cavite');
    $motto = (string) ($layout['motto'] ?? 'TRUTH · EXCELLENCE · SERVICE');
    $semesterText = (string) ($semesterLabel ?? 'FIRST SEMESTER');
    $ayText = 'AY '.str_replace('-', ' - ', (string) ($academicYear ?? ($application->academic_year ?: '2026-2027')));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CvSU ID Card {{ $application->student_number }}</title>
    <style>
        @page { size: {{ $wMm }}mm {{ $hMm }}mm; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; width: {{ $wMm }}mm; color: #0F172A; }
        .page { width: {{ $wMm }}mm; height: {{ $hMm }}mm; position: relative; overflow: hidden; page-break-after: always; background: #FFFFFF; }
        .page:last-child { page-break-after: auto; }

        /* Front */
        .header-table { width: 100%; border-collapse: collapse; height: 12mm; }
        .logo-cell { width: 12mm; height: 12mm; background: #D69E2E; text-align: center; vertical-align: middle; }
        .logo-badge { width: 9mm; height: 9mm; margin: 0 auto; border-radius: 50%; background: #F8FAFC; padding: 0.5mm; text-align: center; }
        .title-cell { height: 12mm; background: #154D32; color: #FFFFFF; padding: 1.5mm 2.2mm; vertical-align: middle; }
        .top-ribbon { position: absolute; top: 12mm; right: 0; width: 17.5mm; height: 6mm; display: block; }
        .photo-box { width: 24mm; height: 24mm; margin: 6.5mm auto 0; border: 0.45mm solid #D97724; background: #F8FAFC; overflow: hidden; text-align: center; }
        .sig-box { width: 36mm; height: 9.5mm; margin: 2mm auto 0; text-align: center; overflow: hidden; }
        .sig-img { display: inline-block; max-height: 9mm; max-width: 34mm; width: auto; height: auto; vertical-align: middle; }
        .bottom-band { position: absolute; bottom: 0; left: 0; width: 100%; background: #5C7A4B; text-align: center; }
        .name-bar { background: #113D28; color: #FFFFFF; font-size: 6.8pt; font-weight: bold; padding: 1.4mm 1.8mm; text-transform: uppercase; letter-spacing: 0.2pt; }
        .prog-bar { background: #DED8C8; color: #1E293B; font-size: 5pt; font-weight: bold; padding: 1mm 1.8mm; text-transform: uppercase; line-height: 1.25; }
        .num-bar { position: relative; background: #5C7A4B; padding: 1.6mm 1.5mm 4.8mm; text-align: center; }
        .num-pill { display: inline-block; background: #C94D32; color: #FFFFFF; font-size: 6.4pt; font-weight: bold; padding: 0.65mm 3.8mm; border-radius: 3mm; letter-spacing: 0.3pt; }
        .motto { position: absolute; bottom: 0; right: 0; background: #D99B38; color: #FFFFFF; font-size: 4.3pt; font-weight: bold; padding: 0.55mm 2.2mm; letter-spacing: 0.25pt; }

        /* Back */
        .back-pad { padding: 3mm 3mm 0 3mm; }
        .important { text-align: center; font-size: 8.4pt; font-weight: bold; text-decoration: underline; letter-spacing: 0.3pt; color: #0F172A; }
        .notice { text-align: center; font-size: 4.7pt; font-weight: normal; margin-top: 1.6mm; text-transform: uppercase; line-height: 1.3; color: #0F172A; }
        .emer-bar { background: #000000; color: #FFFFFF; text-align: center; font-size: 4.8pt; font-weight: bold; padding: 0.9mm 2mm; margin-top: 2mm; width: 100%; letter-spacing: 0.2pt; }
        .emer-box { border: 0.28mm solid #1E293B; padding: 1.8mm 2.2mm; font-size: 4.5pt; line-height: 1.35; margin: 2mm 3mm 0 3mm; color: #0F172A; }
        .emer-table { width: 100%; border-collapse: collapse; }
        .emer-label { white-space: nowrap; width: 1%; padding-right: 1mm; color: #1F2937; vertical-align: bottom; padding-bottom: 0.35mm; }
        .emer-val { border-bottom: 0.22mm solid #4B5563; font-weight: bold; text-transform: uppercase; vertical-align: bottom; padding-bottom: 0.35mm; }
        .emer-addr { margin-top: 0.5mm; min-height: 9.5mm; font-size: 4.4pt; font-weight: bold; text-transform: uppercase; line-height: 1.65; text-decoration: underline; }
        .signatory { position: absolute; bottom: 13.5mm; left: 3mm; right: 3mm; text-align: center; color: #0F172A; }
        .signatory-img { display: inline-block; max-height: 7.5mm; max-width: 30mm; width: auto; height: auto; margin-bottom: -0.6mm; }
        .signatory-name { font-size: 5.3pt; font-weight: bold; text-transform: uppercase; line-height: 1.25; }
        .signatory-title { font-size: 4.6pt; color: #1F2937; }
        .footer-wrap { position: absolute; bottom: 2.8mm; left: 3mm; width: {{ $wMm - 6 }}mm; border-top: 0.2mm solid #E5E7EB; padding-top: 1.3mm; }
        .footer-table { width: 100%; border-collapse: collapse; font-size: 4.5pt; }
        .footer-left { text-align: left; font-weight: bold; vertical-align: top; text-transform: uppercase; line-height: 1.3; }
        .footer-right { text-align: right; color: #4B5563; vertical-align: top; line-height: 1.3; }
    </style>
</head>
<body>
    {{-- FRONT --}}
    <div class="page">
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    @if ($logoDataUri)
                        <div class="logo-badge">
                            <img src="{{ $logoDataUri }}" style="width: 8mm; height: 8mm; display: block; margin: 0 auto;">
                        </div>
                    @endif
                </td>
                <td class="title-cell">
                    <div style="font-size: 4.3pt; color: #FFFFFF;">Republic of the Philippines</div>
                    <div style="font-size: 6.3pt; font-weight: bold; color: #FFFFFF;">CAVITE STATE UNIVERSITY</div>
                    <div style="font-size: 4.8pt; color: #F6D57E;">{{ $campus }}</div>
                </td>
            </tr>
        </table>
        @if (! empty($ribbonDataUri))
            <img src="{{ $ribbonDataUri }}" alt="" class="top-ribbon">
        @endif

        <div class="photo-box">
            @if ($photoDataUri)
                <img src="{{ $photoDataUri }}" style="width: 24mm; height: 24mm; display: block;">
            @endif
        </div>

        <div class="sig-box">
            @if ($signatureDataUri)
                <img src="{{ $signatureDataUri }}" class="sig-img">
            @endif
        </div>

        <div class="bottom-band">
            <div class="name-bar">{{ $fullName }}</div>
            <div class="prog-bar">{{ $application->program ?: 'PROGRAM' }}</div>
            <div class="num-bar">
                <span class="num-pill">{{ $application->student_number }}</span>
                <span class="motto">{{ $motto }}</span>
            </div>
        </div>
    </div>

    {{-- BACK --}}
    <div class="page">
        <div class="back-pad">
            <div class="important">IMPORTANT</div>
            <div class="notice">REPORT LOSS OF THIS CARD IMMEDIATELY TO<br>THE OFFICE OF THE UNIVERSITY REGISTRAR</div>
        </div>
        <div class="emer-bar">IN CASE OF EMERGENCY PLEASE CONTACT:</div>

        <div class="emer-box">
            <table class="emer-table">
                <tr>
                    <td class="emer-label">Name of Guardian:</td>
                    <td class="emer-val">{{ strtoupper((string) ($application->guardian_name ?? '—')) }}</td>
                </tr>
            </table>
            <table class="emer-table" style="margin-top: 1.5mm;">
                <tr>
                    <td class="emer-label">Contact No.:</td>
                    <td class="emer-val">{{ $application->guardian_contact ?? '—' }}</td>
                </tr>
            </table>
            <div style="margin-top: 1.5mm;">
                <div style="color: #1F2937;">Address:</div>
                <div class="emer-addr">{{ $fullAddress !== '' ? strtoupper($fullAddress) : '—' }}</div>
            </div>
            <table class="emer-table" style="margin-top: 1.6mm;">
                <tr>
                    <td class="emer-label">Sex:</td>
                    <td class="emer-val">{{ strtoupper((string) ($application->sex ?? '—')) }}</td>
                    <td class="emer-label" style="padding-left: 2.5mm;">Blood Type:</td>
                    <td class="emer-val" style="width: 10mm; text-align: center;">{{ strtoupper((string) ($application->blood_type ?? '—')) }}</td>
                </tr>
            </table>
        </div>

        <div class="signatory">
            @if ($signatorySignatureDataUri)
                <img src="{{ $signatorySignatureDataUri }}" class="signatory-img">
            @endif
            <div class="signatory-name">{{ strtoupper($signatoryName) }}</div>
            <div class="signatory-title">{{ $signatoryTitle }}</div>
        </div>

        <div class="footer-wrap">
            <table class="footer-table">
                <tr>
                    <td class="footer-left"><strong>{{ $semesterText }}</strong><br><strong>{{ $ayText }}</strong></td>
                    <td class="footer-right">VALIDATION PERIOD<br>(Library Sticker)</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
