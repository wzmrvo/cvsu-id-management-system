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
        .header-table { width: 100%; border-collapse: collapse; height: 12mm; }
        .logo-cell { width: 12mm; height: 12mm; background: #D69E2E; text-align: center; vertical-align: middle; }
        .title-cell { height: 12mm; background: #154D32; color: #FFFFFF; padding: 1.5mm 2.2mm; vertical-align: middle; }
        .accent-bar { height: 1.2mm; width: 100%; background: #D69E2E; }
        .photo-box { width: 22mm; height: 22mm; margin: 3.5mm auto 1.2mm; border: 0.5mm solid #D97724; background: #F8FAFC; overflow: hidden; text-align: center; }
        .sig-box { width: 36mm; height: 8.5mm; margin: 0.5mm auto 0; text-align: center; overflow: hidden; }
        .bottom-band { position: absolute; top: 57.5mm; left: 0; width: 100%; height: {{ max(20, $hMm - 57.5) }}mm; background: #5C7A4B; text-align: center; }
        .name-bar { background: #113D28; color: #FFFFFF; font-size: 7.2pt; font-weight: bold; padding: 1.2mm 1.5mm; text-transform: uppercase; letter-spacing: 0.2pt; }
        .prog-bar { background: #DED8C8; color: #1E293B; font-size: 5.3pt; font-weight: bold; padding: 0.9mm 1.5mm; text-transform: uppercase; line-height: 1.2; }
        .num-bar { background: #5C7A4B; padding: 1.5mm 1mm 1.2mm; }
        .num-pill { display: inline-block; background: #C94D32; color: #FFFFFF; font-size: 7pt; font-weight: bold; padding: 0.7mm 3.5mm; border-radius: 3mm; }
        .motto-row { background: #5C7A4B; text-align: right; padding-top: 0.6mm; }
        .motto { display: inline-block; background: #D99B38; color: #FFFFFF; font-size: 4.5pt; font-weight: bold; padding: 0.6mm 1.8mm; letter-spacing: 0.3pt; }
        .back-pad { padding: 2.5mm 3mm 0 3mm; }
        .important { text-align: center; font-size: 8.5pt; font-weight: bold; text-decoration: underline; letter-spacing: 0.3pt; }
        .notice { text-align: center; font-size: 5pt; font-weight: bold; margin-top: 1.1mm; text-transform: uppercase; line-height: 1.25; }
        .emer-bar { background: #000000; color: #FFFFFF; text-align: center; font-size: 5.1pt; font-weight: bold; padding: 0.8mm 2mm; margin-top: 1.4mm; width: 100%; letter-spacing: 0.2pt; }
        .emer-box { border: 0.3mm solid #0F172A; padding: 1.6mm 2mm; font-size: 5pt; line-height: 1.35; margin: 1.5mm 3mm 0 3mm; }
        .emer-line { border-bottom: 0.2mm solid #64748B; padding-bottom: 0.2mm; font-weight: bold; text-transform: uppercase; }
        .signatory { position: absolute; top: 55mm; left: 3mm; right: 3mm; text-align: center; font-size: 5.3pt; }
        .footer-wrap { position: absolute; top: 74mm; left: 3mm; width: {{ $wMm - 6 }}mm; border-top: 0.25mm solid #CBD5E1; padding-top: 1.2mm; }
        .footer-table { width: 100%; border-collapse: collapse; font-size: 4.7pt; }
        .footer-left { text-align: left; font-weight: bold; vertical-align: top; text-transform: uppercase; line-height: 1.3; }
        .footer-right { text-align: right; color: #64748B; vertical-align: top; line-height: 1.3; }
    </style>
</head>
<body>
    {{-- FRONT --}}
    <div class="page">
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" style="width: 9mm; height: 9mm; display: block; margin: 0 auto;">
                    @endif
                </td>
                <td class="title-cell">
                    <div style="font-size: 4.5pt;">Republic of the Philippines</div>
                    <div style="font-size: 6.5pt; font-weight: bold;">CAVITE STATE UNIVERSITY</div>
                    <div style="font-size: 5pt; color: #F6D57E;">{{ $campus }}</div>
                </td>
            </tr>
        </table>
        <div class="accent-bar"></div>

        <div class="photo-box">
            @if ($photoDataUri)
                <img src="{{ $photoDataUri }}" style="width: 22mm; height: 22mm; display: block;">
            @endif
        </div>

        <div class="sig-box">
            @if ($signatureDataUri)
                <img src="{{ $signatureDataUri }}" style="height: 8mm; width: auto; max-width: 34mm; display: block; margin: 0 auto;">
            @endif
        </div>

        <div class="bottom-band">
            <div class="name-bar">{{ $fullName }}</div>
            <div class="prog-bar">{{ $application->program ?: 'PROGRAM' }}</div>
            <div class="num-bar">
                <span class="num-pill">{{ $application->student_number }}</span>
            </div>
            <div class="motto-row">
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
            <div>Name of Guardian: <span class="emer-line">{{ strtoupper((string) ($application->guardian_name ?? '—')) }}</span></div>
            <div style="margin-top: 0.7mm;">Contact No.: <span class="emer-line">{{ $application->guardian_contact ?? '—' }}</span></div>
            <div style="margin-top: 0.8mm;">Address:<br><span style="font-weight: bold; text-transform: uppercase; text-decoration: underline;">{{ $fullAddress !== '' ? strtoupper($fullAddress) : '—' }}</span></div>
            <div style="margin-top: 1.2mm;">
                Sex: <span class="emer-line">{{ strtoupper((string) ($application->sex ?? '—')) }}</span>
                &nbsp;&nbsp;&nbsp;&nbsp;
                Blood Type: <span class="emer-line">{{ strtoupper((string) ($application->blood_type ?? '—')) }}</span>
            </div>
        </div>

        <div class="signatory">
            @if ($signatorySignatureDataUri)
                <img src="{{ $signatorySignatureDataUri }}" style="height: 7mm; width: auto; max-width: 32mm; display: block; margin: 0 auto 0.3mm;">
            @endif
            <strong>{{ strtoupper($signatoryName) }}</strong><br>
            <span>{{ $signatoryTitle }}</span>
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
