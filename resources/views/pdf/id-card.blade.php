<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CvSU ID Card {{ $application->student_number }}</title>
    <style>
        @page { size: {{ $template->width_mm }}mm {{ $template->height_mm }}mm; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; width: {{ $template->width_mm }}mm; color: #0B0F0D; }
        .page { width: {{ $template->width_mm }}mm; height: {{ $template->height_mm }}mm; position: relative; overflow: hidden; page-break-after: always; background: #FFFFFF; }
        .page:last-child { page-break-after: auto; }
        .front-header { display: table; width: 100%; height: 12mm; }
        .logo-cell { display: table-cell; width: 12mm; background: #D69E2E; text-align: center; vertical-align: middle; }
        .title-cell { display: table-cell; background: #154D32; color: #FFFFFF; padding: 1.5mm 2mm; vertical-align: middle; }
        .photo-box { width: 22mm; height: 22mm; margin: 5mm auto 2mm; border: 0.5mm solid #D97724; overflow: hidden; }
        .sig-box { height: 8mm; text-align: center; margin: 1mm auto; }
        .bottom-band { position: absolute; bottom: 0; left: 0; right: 0; text-align: center; }
        .name-bar { background: #113D28; color: #FFFFFF; font-size: 7.5pt; font-weight: bold; padding: 1.2mm 1mm; text-transform: uppercase; }
        .prog-bar { background: #DED8C8; color: #1E293B; font-size: 5.5pt; font-weight: bold; padding: 1mm; text-transform: uppercase; }
        .num-bar { background: #5C7A4B; padding: 1.5mm 1mm 4mm; }
        .num-pill { display: inline-block; background: #C94D32; color: #FFFFFF; font-size: 7pt; font-weight: bold; padding: 0.6mm 3mm; border-radius: 3mm; }
        .motto { position: absolute; bottom: 0; right: 0; background: #D99B38; color: #FFFFFF; font-size: 4.5pt; font-weight: bold; padding: 0.6mm 1.5mm; }
        .back { padding: 3mm; }
        .important { text-align: center; font-size: 8pt; font-weight: bold; text-decoration: underline; }
        .notice { text-align: center; font-size: 5.2pt; font-weight: bold; margin-top: 1.2mm; text-transform: uppercase; }
        .emer-bar { background: #000000; color: #FFFFFF; text-align: center; font-size: 5.2pt; font-weight: bold; padding: 0.8mm; margin: 1.5mm -3mm; }
        .emer-box { border: 0.3mm solid #1E293B; padding: 1.5mm; font-size: 5.2pt; line-height: 1.4; }
        .signatory { text-align: center; margin-top: 2.5mm; font-size: 5.5pt; }
        .footer { position: absolute; bottom: 2.5mm; left: 3mm; right: 3mm; font-size: 4.8pt; }
    </style>
</head>
<body>
    {{-- FRONT --}}
    <div class="page">
        <div class="front-header">
            <div class="logo-cell">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" style="width: 9mm; height: 9mm;">
                @endif
            </div>
            <div class="title-cell">
                <div style="font-size: 4.5pt;">Republic of the Philippines</div>
                <div style="font-size: 6.5pt; font-weight: bold;">CAVITE STATE UNIVERSITY</div>
                <div style="font-size: 5pt; color: #F6D57E;">Indang, Cavite</div>
            </div>
        </div>

        <div class="photo-box">
            @if ($photoDataUri)
                <img src="{{ $photoDataUri }}" style="width: 22mm; height: 22mm;">
            @endif
        </div>

        <div class="sig-box">
            @if ($signatureDataUri)
                <img src="{{ $signatureDataUri }}" style="max-height: 7mm; max-width: 30mm;">
            @endif
        </div>

        <div class="bottom-band">
            <div class="name-bar">{{ $fullName }}</div>
            <div class="prog-bar">{{ $application->program }}</div>
            <div class="num-bar">
                <span class="num-pill">{{ $application->student_number }}</span>
            </div>
            <div class="motto">TRUTH · EXCELLENCE · SERVICE</div>
        </div>
    </div>

    {{-- BACK --}}
    <div class="page back">
        <div class="important">IMPORTANT</div>
        <div class="notice">REPORT LOSS OF THIS CARD IMMEDIATELY TO<br>THE OFFICE OF THE UNIVERSITY REGISTRAR</div>
        <div class="emer-bar">IN CASE OF EMERGENCY PLEASE CONTACT:</div>

        <div class="emer-box">
            <div>Name of Guardian: <strong>{{ strtoupper($application->guardian_name) }}</strong></div>
            <div>Contact No.: <strong>{{ $application->guardian_contact }}</strong></div>
            <div style="margin-top: 1mm;">Address:<br><strong>{{ strtoupper($fullAddress) }}</strong></div>
            <div style="margin-top: 1.5mm;">
                Sex: <strong>{{ strtoupper($application->sex) }}</strong>
                &nbsp;&nbsp;&nbsp;&nbsp;
                Blood Type: <strong>{{ strtoupper($application->blood_type) }}</strong>
            </div>
        </div>

        <div class="signatory">
            @if ($signatorySignatureDataUri)
                <img src="{{ $signatorySignatureDataUri }}" style="height: 5.5mm;"><br>
            @endif
            <strong>{{ strtoupper($signatoryName) }}</strong><br>
            <span>{{ $signatoryTitle }}</span>
        </div>

        <div class="footer">
            <span style="float: left; font-weight: bold;">FIRST SEMESTER<br>AY 2026 - 2027</span>
            <span style="float: right; text-align: right; color: #64748B;">VALIDATION PERIOD<br>(Library Sticker)</span>
        </div>
    </div>
</body>
</html>
