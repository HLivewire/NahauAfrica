<!doctype html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>Reset Your Nahau Africa Password</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
        Click the button below to reset your Nahau Africa password. Link expires in {{ $expiresIn }} minutes.&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#F4F5F7;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:500px;width:100%;background-color:#FFFFFF;border-radius:14px;border:1px solid #E5E7EB;overflow:hidden;">
                    <tr>
                        <td align="center" style="padding:26px 24px 20px;border-bottom:1px solid #F3F4F6;background-color:#FFFFFF;">
                            <span style="font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#E60000;">Nahau<span style="color:#111827;">Africa</span></span>
                            <div style="font-size:11px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;color:#6B7280;margin-top:4px;">Our Stories. Our Voices.</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px 24px 24px;background-color:#FFFFFF;">
                            <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;font-weight:700;color:#111827;">Hello, {{ $firstName ?: 'there' }}!</h1>
                            <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#374151;">
                                We received a request to reset the password for your <strong>Nahau Africa</strong> account. Click the button below to set a new password:
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block;background-color:#E60000;color:#FFFFFF !important;font-size:15px;font-weight:700;text-decoration:none;padding:14px 32px;border-radius:8px;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:13.5px;line-height:1.6;color:#4B5563;">
                                This password reset link will expire in <strong>{{ $expiresIn }} minutes</strong>. If you did not request a password reset, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="background-color:#FAFAFA;padding:16px 24px;border-top:1px solid #E5E7EB;font-size:12px;color:#9CA3AF;">
                            &copy; {{ date('Y') }} Nahau Africa. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
