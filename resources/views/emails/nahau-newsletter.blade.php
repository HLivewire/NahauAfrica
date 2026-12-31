<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 4px 18px rgba(15,23,42,.06)">
    <tr>
        <td style="padding:20px 28px;border-bottom:1px solid #f1f5f9;text-align:center;background:#ffffff">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" style="height:36px;width:auto;display:inline-block">
        </td>
    </tr>
    @if(!empty($coverUrl))
    <tr>
        <td style="padding:24px 28px 0;text-align:center;background:#ffffff">
            @if(!empty($storyUrl))
                <a href="{{ $storyUrl }}" style="display:inline-block;text-decoration:none">
                    <img src="{{ $coverUrl }}" alt="{{ $storyTitle ?? $subjectLine }}" style="max-width:100%;width:240px;height:auto;max-height:340px;object-fit:cover;border-radius:12px;display:block;margin:0 auto;border:1px solid #e5e7eb;box-shadow:0 8px 24px rgba(15,23,42,.12)">
                </a>
            @else
                <img src="{{ $coverUrl }}" alt="{{ $storyTitle ?? $subjectLine }}" style="max-width:100%;width:240px;height:auto;max-height:340px;object-fit:cover;border-radius:12px;display:block;margin:0 auto;border:1px solid #e5e7eb;box-shadow:0 8px 24px rgba(15,23,42,.12)">
            @endif
        </td>
    </tr>
    @endif
    <tr>
        <td style="padding:24px 30px 28px;text-align:center">
            @if(!empty($sectionLabel))
                <p style="margin:0 0 8px;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#dc2626">{{ $sectionLabel }}</p>
            @endif
            <h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;font-weight:800;color:#0f172a">{{ $storyTitle ?? $subjectLine }}</h1>
            <div style="margin:0 auto 24px;max-width:460px;font-size:15px;line-height:1.65;color:#475569;text-align:center">{!! nl2br(e($bodyText)) !!}</div>
            @if(!empty($storyUrl))
                <p style="margin:0;text-align:center">
                    <a href="{{ $storyUrl }}" style="display:inline-block;padding:13px 32px;border-radius:999px;background:#dc2626;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;letter-spacing:.01em">Start Reading &rarr;</a>
                </p>
            @endif
        </td>
    </tr>
    <tr>
        <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;font-size:12px;color:#64748b;text-align:center;line-height:1.6">
            You received this story alert because you subscribed to Nahau Africa.<br>
            <a href="{{ $preferencesUrl }}" style="color:#dc2626;font-weight:600;text-decoration:none">Manage Story Interests</a> &nbsp;&middot;&nbsp; <a href="{{ $unsubscribeUrl }}" style="color:#64748b;text-decoration:none">Unsubscribe</a>
            @if(!empty($openTrackUrl))
                <img src="{{ $openTrackUrl }}" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;opacity:0">
            @endif
        </td>
    </tr>
</table>
</body>
</html>
