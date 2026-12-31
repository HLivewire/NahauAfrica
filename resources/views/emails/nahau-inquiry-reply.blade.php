<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 4px 18px rgba(15,23,42,.06)">
    <tr>
        <td style="padding:22px 28px;border-bottom:1px solid #f1f5f9;text-align:center;background:#ffffff">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" style="height:38px;width:auto;display:inline-block">
        </td>
    </tr>
    <tr>
        <td style="padding:28px 30px">
            <p style="margin:0 0 6px;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#dc2626">Nahau Africa Support</p>
            <h1 style="margin:0 0 14px;font-size:20px;line-height:1.35;color:#0f172a">Hello {{ $recipientName }},</h1>
            <p style="margin:0 0 16px;font-size:14.5px;line-height:1.65;color:#475569">Thank you for contacting Nahau Africa regarding <strong>{{ $reason }}</strong>. Here is our reply:</p>

            <div style="margin:0 0 22px;padding:18px 20px;border-radius:12px;background:#f8fafc;border-left:4px solid #dc2626;font-size:15px;line-height:1.7;color:#111827">
                {!! nl2br(e($replyBody)) !!}
            </div>

            <div style="margin:0 0 22px;padding:14px 16px;border-radius:10px;background:#fafafa;border:1px solid #e5e7eb;font-size:13px;color:#64748b">
                <strong style="display:block;margin-bottom:4px;color:#334155">Your original message:</strong>
                {!! nl2br(e($originalMessage)) !!}
            </div>

            @if(!empty($helpfulUrl) && !empty($notHelpfulUrl))
            <div style="margin:0;padding-top:16px;border-top:1px solid #f1f5f9;text-align:center">
                <p style="margin:0 0 10px;font-size:13px;font-weight:600;color:#475569">Was this response helpful?</p>
                <a href="{{ $helpfulUrl }}" style="display:inline-block;padding:8px 18px;border-radius:999px;background:#16a34a;color:#ffffff;font-size:13px;font-weight:700;text-decoration:none;margin:0 4px">&#128077; Yes, Helpful</a>
                <a href="{{ $notHelpfulUrl }}" style="display:inline-block;padding:8px 18px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:13px;font-weight:700;text-decoration:none;margin:0 4px">Needs more help</a>
            </div>
            @endif
        </td>
    </tr>
    <tr>
        <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;font-size:12px;color:#64748b;text-align:center;line-height:1.6">
            Warm regards,<br>
            <strong>Nahau Africa Team</strong> &middot; <a href="{{ url('/') }}" style="color:#dc2626;text-decoration:none">{{ url('/') }}</a>
        </td>
    </tr>
</table>
</body>
</html>
