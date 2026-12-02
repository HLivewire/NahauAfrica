<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email - Nahau Africa</title>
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
            max-width: 520px;
            margin: 0 auto;
            background-color: #FFFFFF;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #E5E7EB;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
        }
        .header {
            background-color: #FFFFFF;
            padding: 28px 32px 22px;
            text-align: center;
            border-bottom: 1px solid #F3F4F6;
        }
        .logo-img {
            height: 42px;
            width: auto;
            display: inline-block;
            border: 0;
            vertical-align: middle;
        }
        .brand-text {
            font-size: 22px;
            font-weight: 800;
            color: #E60000;
            letter-spacing: -0.02em;
        }
        .content {
            padding: 32px 32px 28px;
        }
        .greeting {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 12px;
        }
        .lead {
            font-size: 15px;
            line-height: 1.6;
            color: #374151;
            margin: 0 0 24px;
        }
        .code-box {
            background-color: #FFF7F7;
            border: 1.5px dashed rgba(230, 0, 0, 0.35);
            border-radius: 12px;
            padding: 22px 20px;
            text-align: center;
            margin: 0 0 24px;
        }
        .code-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #6B7280;
            margin-bottom: 10px;
        }
        .code-value {
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            font-size: 36px;
            font-weight: 800;
            letter-spacing: 10px;
            color: #111827;
            padding-left: 10px;
        }
        .expiry-note {
            font-size: 13px;
            color: #4B5563;
            line-height: 1.6;
            margin: 0 0 14px;
        }
        .security-note {
            font-size: 12px;
            color: #6B7280;
            line-height: 1.55;
            margin: 20px 0 0;
            padding-top: 16px;
            border-top: 1px solid #F3F4F6;
        }
        .footer {
            background-color: #FAFAFA;
            padding: 18px 32px;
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
            <div class="header">
                @php($logoFile = public_path('adminassets/img/nahau/nahau-brand-logo.png'))
                @if(isset($message) && file_exists($logoFile))
                    <img src="{{ $message->embed($logoFile) }}" alt="Nahau Africa" class="logo-img">
                @else
                    <span class="brand-text">Nahau Africa</span>
                @endif
            </div>

            <div class="content">
                <h2 class="greeting">Hello, {{ $firstName ?: 'there' }}!</h2>
                <p class="lead">
                    Thank you for creating an account on <strong>Nahau Africa</strong>. Please enter the 6-digit verification code below to verify your email address and complete your registration:
                </p>

                <div class="code-box">
                    <div class="code-label">Verification Code</div>
                    <div class="code-value">{{ $code }}</div>
                </div>

                <p class="expiry-note">
                    This code expires in <strong>{{ $expiresInMinutes }} minutes</strong>. Enter it in the verification screen to activate your account.
                </p>

                <p class="security-note">
                    For your security, never share this code with anyone. If you did not request a Nahau Africa account, you can safely ignore this email.
                </p>
            </div>

            <div class="footer">
                &copy; {{ date('Y') }} Nahau Africa. All rights reserved.<br>
                <a href="{{ url('/') }}" style="color:#6B7280;text-decoration:underline;">nahau.africa</a>
            </div>
        </div>
    </div>
</body>
</html>
