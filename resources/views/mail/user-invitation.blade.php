<!doctype html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>Invitation to Join Nahau Africa</title>
<style type="text/css">
  body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
  img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #F3F4F6 !important; }
  a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; font-size: inherit !important; font-family: inherit !important; font-weight: inherit !important; line-height: inherit !important; }
  @media only screen and (max-width: 600px) {
    .email-shell { padding: 14px 10px !important; }
    .email-card { width: 100% !important; border-radius: 10px !important; }
    .email-body { padding: 22px 18px 20px !important; }
    .email-btn { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; padding: 15px 18px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:#F3F4F6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1F2937;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">
  You have been invited to join Nahau Africa as {{ $roleName }}. Tap to set your password and sign in.
</div>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#F3F4F6;width:100%;border-collapse:collapse;">
  <tr>
    <td align="center" class="email-shell" style="padding:28px 14px;">
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" class="email-card" style="max-width:560px;background-color:#FFFFFF;border:1px solid #E5E7EB;border-radius:14px;border-collapse:separate;overflow:hidden;">
        <!-- Header with Embedded Official Logo (renders cleanly on Gmail Android, Gmail iOS & Apple Mail) -->
        <tr>
          <td align="center" style="padding:26px 24px 20px;border-bottom:1px solid #F3F4F6;background-color:#FFFFFF;">
            @if(isset($message) && !empty($logoPath) && is_file($logoPath))
              <img src="{{ $message->embed($logoPath) }}" alt="Nahau Africa" width="176" style="display:block;margin:0 auto;max-width:176px;width:100%;height:auto;border:0;">
            @else
              <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" width="176" style="display:block;margin:0 auto;max-width:176px;width:100%;height:auto;border:0;">
            @endif
          </td>
        </tr>
        <!-- Body -->
        <tr>
          <td class="email-body" style="padding:28px 28px 24px;background-color:#FFFFFF;">
            <h2 style="margin:0 0 12px 0;font-size:21px;line-height:1.3;font-weight:800;color:#111827;">Hello, {{ $user->first_name ?: 'there' }}!</h2>
            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.6;color:#374151;">
              You have been invited by the Administrator to join <strong>Nahau Africa</strong> as part of our team.
            </p>
            <!-- Role Box -->
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#F9FAFB;border:1px solid #E5E7EB;border-radius:10px;margin-bottom:20px;">
              <tr>
                <td style="padding:14px 18px;">
                  <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#6B7280;margin-bottom:4px;">Assigned Role</div>
                  <div style="font-size:17px;font-weight:800;color:#111827;">{{ $roleName }}</div>
                </td>
              </tr>
            </table>
            <p style="margin:0 0 22px 0;font-size:15px;line-height:1.6;color:#374151;">
              Tap the button below to accept your invitation, create your password, and open your <strong>{{ $roleName }}</strong> dashboard:
            </p>
            <!-- Bulletproof CTA Button (Gmail Android, Gmail iOS, Apple Mail, Outlook) -->
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:22px 0 22px;">
              <tr>
                <td align="center">
                  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;">
                    <tr>
                      <td align="center" bgcolor="#C80000" style="background-color:#C80000;border-radius:10px;">
                        <a href="{{ $inviteUrl }}" target="_blank" class="email-btn" style="display:inline-block;padding:15px 30px;font-size:15px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:10px;border:1px solid #C80000;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                          Accept Invitation &amp; Create Password
                        </a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
            <!-- Plain link fallback for strict mobile clients -->
            <p style="margin:0 0 16px 0;font-size:12.5px;line-height:1.55;color:#6B7280;word-break:break-all;">
              If the button does not open on your phone, copy and paste this link into your browser:<br>
              <a href="{{ $inviteUrl }}" target="_blank" style="color:#C80000;text-decoration:underline;">{{ $inviteUrl }}</a>
            </p>
            <p style="margin:0;font-size:12px;line-height:1.5;color:#9CA3AF;">
              This invitation link is valid for 7 days. If you were not expecting this invitation, you can safely ignore this email.
            </p>
          </td>
        </tr>
        <!-- Footer -->
        <tr>
          <td align="center" style="padding:18px 24px;background-color:#FAFAFA;border-top:1px solid #E5E7EB;font-size:12px;line-height:1.5;color:#9CA3AF;">
            &copy; {{ date('Y') }} Nahau Africa. All rights reserved.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
