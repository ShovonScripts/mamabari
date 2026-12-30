<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family:Arial,sans-serif;color:#1C1917;line-height:1.6;">
    <p>Hello {{ $contactMessage->name }},</p>

    <div style="white-space:pre-line;">{{ $replyBody }}</div>

    <hr style="border:none;border-top:1px solid #E3D5BE;margin:24px 0;">
    <p style="font-size:12px;color:#575049;">
        <strong>Your original enquiry ({{ $contactMessage->subject }}):</strong><br>
        {{ $contactMessage->message }}
    </p>
    <p style="font-size:12px;color:#575049;">Mamabari UK Support Team</p>
</body>
</html>
