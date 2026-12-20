<!DOCTYPE html>
<html lang="en-GB">
<body style="font-family: Arial, sans-serif; color: #1C1B1A; background: #F7F3EC; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; padding: 28px; border-radius: 10px; border: 1px solid #E7E1D7;">
        <h2 style="color: #0B5D3B; margin-top: 0;">New enquiry from {{ $contactMessage->name }}</h2>
        <p><strong>Email:</strong> {{ $contactMessage->email }}</p>
        <p><strong>Subject:</strong> {{ $contactMessage->subject }}</p>
        <p style="white-space: pre-line;">{{ $contactMessage->message }}</p>
    </div>
</body>
</html>
