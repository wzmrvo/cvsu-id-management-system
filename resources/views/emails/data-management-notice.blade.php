<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Management Notice</title>
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <h2 style="margin-bottom: 8px;">CvSU ID Portal — Data Management Notice</h2>
    <p>A data management operation has completed:</p>
    <ul>
        <li><strong>Action:</strong> {{ $run->action }}</li>
        <li><strong>Category:</strong> {{ $run->category }}</li>
        <li><strong>Batch ID:</strong> {{ $run->batch_id }}</li>
        <li><strong>Status:</strong> {{ $run->status }}</li>
        <li><strong>Completed at:</strong> {{ $run->finished_at?->timezone('Asia/Manila')->format('M d, Y h:i A') }} (Asia/Manila)</li>
    </ul>
    <p>No sensitive personal data is included in this notice. Review full details in the Admin Data Management History.</p>
</body>
</html>
