<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reset Your Password</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 20px; color: #334155; }
        .container { max-w: 600px; margin: 0 auto; background-color: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #0f172a; font-size: 24px; margin: 0; }
        .content { font-size: 16px; line-height: 1.6; }
        .button-container { text-align: center; margin: 30px 0; }
        .button { display: inline-block; padding: 12px 24px; background-color: #10b981; color: #ffffff; text-decoration: none; font-weight: bold; border-radius: 8px; }
        .button:hover { background-color: #059669; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #94a3b8; }
        .warning { color: #ef4444; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Password Reset Request</h1>
        </div>
        <div class="content">
            <p>Hello {{ $userName }},</p>
            <p>We received a request to reset the password for your account. If you made this request, please click the button below to choose a new password.</p>
            
            <div class="button-container">
                <a href="{{ $resetLink }}" class="button">Reset Password</a>
            </div>
            
            <p>This password reset link will strictly <span class="warning">expire in 10 minutes</span> for your security.</p>
            <p>If you did not request a password reset, no further action is required and you can safely ignore this email.</p>
            <p>Regards,<br>Codemy Team</p>
        </div>
        <div class="footer">
            <p>If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:</p>
            <p style="word-break: break-all;">{{ $resetLink }}</p>
        </div>
    </div>
</body>
</html>
