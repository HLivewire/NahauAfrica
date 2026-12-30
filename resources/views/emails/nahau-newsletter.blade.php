<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb">
    <tr>
        <td style="padding:24px 28px 16px;border-bottom:1px solid #f1f5f9;text-align:center">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" style="height:36px;width:auto;display:inline-block">
        </td>
    </tr>
    <tr>
        <td style="padding:28px">
            @if(!empty($sectionLabel))
                <p style="margin:0 0 8px;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#dc2626">{{ $sectionLabel }}</p>
            @endif
            <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#0f172a">{{ $subjectLine }}</h1>
            <div style="margin:0 0 22px;font-size:15px;line-height:1.7;color:#374151">{!! nl2br(e($bodyText)) !!}</div>
            @if(!empty($storyUrl))
                <p style="margin:0 0 10px;text-align:center">
                    <a href="{{ $storyUrl }}" style="display:inline-block;padding:13px 28px;border-radius:999px;background:#dc2626;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none">Read Story on Nahau Africa</a>
                </p>
            @endif
        </td>
    </tr>
    <tr>
        <td style="padding:16px 28px;background:#f9fafb;border-top:1px solid #f1f5f9;font-size:12px;color:#6b7280;text-align:center">
            You received this because you subscribed to Nahau Africa.<br>
            <a href="{{ $preferencesUrl }}" style="color:#dc2626">Manage Story Interests</a> · <a href="{{ $unsubscribeUrl }}" style="color:#6b7280">Unsubscribe</a>
        </td>
    </tr>
</table>
</body>
</html>
