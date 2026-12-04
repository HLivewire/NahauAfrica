<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="x-apple-disable-message-reformatting">
<title>Invitation to Join Nahau Africa</title>
</head>
<body style="margin:0;padding:0;background-color:#F3F4F6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1F2937;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#F3F4F6;width:100%;border-collapse:collapse;">
  <tr>
    <td align="center" style="padding:28px 14px;">
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:560px;background-color:#FFFFFF;border:1px solid #E5E7EB;border-radius:12px;border-collapse:separate;overflow:hidden;">
        <!-- Header -->
        <tr>
          <td align="center" style="padding:26px 24px 20px;border-bottom:1px solid #F3F4F6;background-color:#FFFFFF;">
            <span style="display:inline-block;font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#C80000;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">Nahau Africa</span>
            <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#6B7280;margin-top:4px;">Our Stories. Our Voices.</div>
          </td>
        </tr>
        <!-- Body -->
        <tr>
          <td style="padding:28px 26px 24px;background-color:#FFFFFF;">
            <h2 style="margin:0 0 12px 0;font-size:20px;line-height:1.3;font-weight:700;color:#111827;">Hello, {{ $user->first_name ?: 'there' }}!</h2>
            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.6;color:#374151;">
              You have been invited by the Administrator to join <strong>Nahau Africa</strong> as part of our editorial team.
            </p>
            <!-- Role Box -->
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#F9FAFB;border:1px solid #E5E7EB;border-radius:8px;margin-bottom:20px;">
              <tr>
                <td style="padding:14px 18px;">
                  <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#6B7280;margin-bottom:4px;">Assigned Role</div>
                  <div style="font-size:17px;font-weight:800;color:#111827;">{{ $roleName }}</div>
                </td>
              </tr>
            </table>
            <p style="margin:0 0 22px 0;font-size:15px;line-height:1.6;color:#374151;">
              Tap the button below to accept your invitation, create your password, and access your {{ $roleName }} dashboard:
            </p>
            <!-- Bulletproof CTA Button (Gmail Android, Gmail iOS, Apple Mail, Outlook) -->
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:22px 0 24px;">
              <tr>
                <td align="center">
                  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;">
                    <tr>
                      <td align="center" bgcolor="#C80000" style="background-color:#C80000;border-radius:8px;">
                        <a href="{{ $inviteUrl }}" target="_blank" style="display:inline-block;padding:14px 30px;font-size:15px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:8px;border:1px solid #C80000;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                          Accept Invitation &amp; Create Password
                        </a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
            <p style="margin:0;font-size:12px;line-height:1.5;color:#6B7280;">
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
