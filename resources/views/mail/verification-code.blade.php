<!doctype html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $code }} is your Nahau Africa verification code</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;-webkit-font-smoothing:antialiased;-webkit-text-size-adjust:100%;">
    {{-- Hidden preheader text shown in Gmail Android & iOS inbox notifications --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
        Enter verification code {{ $code }} to activate your Nahau Africa account. Expires in {{ $expiresInMinutes }} minutes.&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#F4F5F7;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:500px;width:100%;background-color:#FFFFFF;border-radius:14px;border:1px solid #E5E7EB;overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td align="center" style="padding:26px 24px 20px;border-bottom:1px solid #F3F4F6;background-color:#FFFFFF;">
                            <span style="font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#E60000;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">Nahau<span style="color:#111827;">Africa</span></span>
                            <div style="font-size:11px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;color:#6B7280;margin-top:4px;">Our Stories. Our Voices.</div>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 24px 24px;background-color:#FFFFFF;">
                            <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;font-weight:700;color:#111827;">Hello, {{ $firstName ?: 'there' }}!</h1>
                            <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#374151;">
                                Use the 6-digit verification code below to verify your email address and finish creating your <strong>Nahau Africa</strong> account:
                            </p>

                            {{-- Tap-to-select 6-digit OTP box (Android & iOS friendly) --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
                                <tr>
                                    <td align="center" style="background-color:#FFF7F7;border:1.5px dashed #E60000;border-radius:12px;padding:20px 16px;">
                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:#6B7280;margin-bottom:8px;">Verification Code</div>
                                        <div style="font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:34px;line-height:1.2;font-weight:800;letter-spacing:8px;padding-left:8px;color:#111827;-webkit-user-select:all;user-select:all;">{{ $code }}</div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 14px;font-size:13.5px;line-height:1.6;color:#4B5563;">
                                This code expires in <strong>{{ $expiresInMinutes }} minutes</strong>. Return to Nahau Africa and enter the 6 digits to verify your account.
                            </p>

                            <p style="margin:18px 0 0;padding-top:16px;border-top:1px solid #F3F4F6;font-size:12px;line-height:1.55;color:#6B7280;">
                                Never share this code with anyone. If you did not request a Nahau Africa account, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="background-color:#FAFAFA;padding:16px 24px;border-top:1px solid #E5E7EB;font-size:12px;line-height:1.5;color:#9CA3AF;">
                            &copy; {{ date('Y') }} Nahau Africa. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
