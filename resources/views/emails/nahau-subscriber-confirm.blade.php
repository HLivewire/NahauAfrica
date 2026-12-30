<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb">
    <tr>
        <td style="padding:26px 28px 18px;border-bottom:1px solid #f1f5f9;text-align:center">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" style="height:36px;width:auto;display:inline-block">
        </td>
    </tr>
    <tr>
        <td style="padding:28px">
            <h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;color:#0f172a">Confirm your subscription</h1>
            <p style="margin:0 0 16px;font-size:15px;line-height:1.65;color:#374151">Asante for subscribing to <strong>Nahau Africa</strong>! Please confirm your email address so we can send you new stories matching your chosen interests:</p>
            <p style="margin:0 0 22px;font-size:14px;color:#b91c1c;font-weight:700">{{ implode(' · ', $interestLabels) }}</p>
            <p style="margin:0 0 24px;text-align:center">
                <a href="{{ $confirmUrl }}" style="display:inline-block;padding:13px 28px;border-radius:999px;background:#dc2626;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none">Confirm Subscription</a>
            </p>
            <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280">If you didn't request this, you can safely ignore this email. You can also <a href="{{ $preferencesUrl }}" style="color:#dc2626">update your story interests</a> anytime.</p>
        </td>
    </tr>
    <tr>
        <td style="padding:16px 28px;background:#f9fafb;border-top:1px solid #f1f5f9;font-size:12px;color:#6b7280;text-align:center">
            Nahau Africa · <a href="{{ $unsubscribeUrl }}" style="color:#6b7280">Unsubscribe</a>
        </td>
    </tr>
</table>
</body>
</html>
