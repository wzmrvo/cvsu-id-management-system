<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CvSU ID Portal Verification Code</title>
</head>
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; background: #f9fafb; padding: 24px;">
    <div style="max-width: 480px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <h2 style="margin: 0 0 8px; color: #154D32;">Cavite State University · Student ID Portal</h2>
        <p style="margin: 0 0 16px; font-size: 14px;">Hello {{ $recipientName }},</p>
        <p style="margin: 0 0 16px; font-size: 14px;">Use the 6-digit verification code below to complete your <strong>{{ $purposeLabel }}</strong> request:</p>
        <div style="margin: 16px 0; padding: 14px; text-align: center; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;">
            <span style="font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #154D32;">{{ $code }}</span>
        </div>
        <p style="margin: 0 0 8px; font-size: 12px; color: #4b5563;">This code expires in {{ $ttlMinutes }} minutes and can only be used once. Do not share it with anyone.</p>
        <p style="margin: 0; font-size: 12px; color: #6b7280;">If you did not request this, you can safely ignore this email.</p>
    </div>
</body>
</html>
