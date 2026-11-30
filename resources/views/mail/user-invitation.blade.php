<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invitation to Join Nahau Africa</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #F3F4F6;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1F2937;
            -webkit-font-smoothing: antialiased;
        }
        .wrapper {
            width: 100%;
            background-color: #F3F4F6;
            padding: 40px 15px;
            box-sizing: border-box;
        }
        .container {
            max-width: 560px;
            margin: 0 auto;
            background-color: #FFFFFF;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #E5E7EB;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05);
        }
        .header {
            background-color: #FFFFFF;
            padding: 32px 32px 24px;
            text-align: center;
            border-bottom: 1px solid #F3F4F6;
        }
        .logo-img {
            height: 44px;
            width: auto;
            display: inline-block;
            border: 0;
            vertical-align: middle;
        }
        .content {
            padding: 32px 32px 28px;
        }
        .greeting {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 14px;
        }
        .lead {
            font-size: 15px;
            line-height: 1.6;
            color: #374151;
            margin: 0 0 22px;
        }
        .role-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 0 0 24px;
        }
        .role-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6B7280;
            margin-bottom: 4px;
        }
        .role-value {
            font-size: 17px;
            font-weight: 800;
            color: #111827;
        }
        .cta-wrap {
            text-align: center;
            margin: 28px 0;
        }
        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #C80000 0%, #E60000 100%);
            color: #FFFFFF !important;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            padding: 14px 34px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(200, 0, 0, 0.22);
        }
        .fallback {
            font-size: 12px;
            color: #6B7280;
            line-height: 1.5;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
            word-break: break-all;
        }
        .footer {
            background-color: #FAFAFA;
            padding: 20px 32px;
            text-align: center;
            border-top: 1px solid #E5E7EB;
            font-size: 12px;
            color: #9CA3AF;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <!-- Header (Clean White Background with Logo) -->
            <div class="header">
                <img src="{{ $message->embed(public_path('adminassets/img/nahau/nahau-brand-logo.png')) }}" alt="Nahau Africa" class="logo-img">
            </div>

            <!-- Content (All in English) -->
            <div class="content">
                <h2 class="greeting">Hello, {{ $user->first_name ?: 'there' }}!</h2>
                <p class="lead">
                    You have been invited by the Administrator to join the <b>Nahau Africa</b> team.
                </p>

                <div class="role-box">
                    <div class="role-label">Assigned Role</div>
                    <div class="role-value">{{ $roleName }}</div>
                </div>

                <p class="lead" style="margin-bottom: 12px;">
                    To activate your account and access your dashboard, please click the button below to set your secure password:
                </p>

                <div class="cta-wrap">
                    <a href="{{ $inviteUrl }}" class="cta-button" target="_blank">
                        Accept Invitation & Set Password ➔
                    </a>
                </div>

                <div class="fallback">
                    If you are having trouble clicking the button, copy and paste this URL into your browser:<br>
                    <a href="{{ $inviteUrl }}" style="color:#C80000;">{{ $inviteUrl }}</a>
                </div>

                <p style="font-size: 11.5px; color: #9CA3AF; margin: 18px 0 0 0;">
                    * This invitation link is valid for 7 days. If you were not expecting this invitation, you can safely ignore this email.
                </p>
            </div>

            <!-- Footer -->
            <div class="footer">
                &copy; {{ date('Y') }} Nahau Africa. All rights reserved.<br>
                <a href="{{ url('/') }}" style="color:#6B7280;text-decoration:underline;">nahau.africa</a>
            </div>
        </div>
    </div>
</body>
</html>
