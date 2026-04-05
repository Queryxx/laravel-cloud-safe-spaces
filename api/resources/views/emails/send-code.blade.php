<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f4f4f4;
            line-height: 1.6;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
        }
        .email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            text-align: center;
        }
        .email-header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .email-body {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 18px;
            color: #333333;
            margin-bottom: 20px;
        }
        .message {
            font-size: 16px;
            color: #666666;
            margin-bottom: 30px;
            line-height: 1.8;
        }
        .otp-container {
            background-color: #f8f9fa;
            border: 2px dashed #667eea;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin: 30px 0;
        }
        .otp-label {
            font-size: 14px;
            color: #666666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        .otp-code {
            font-size: 42px;
            font-weight: 700;
            color: #667eea;
            letter-spacing: 8px;
            font-family: 'Courier New', monospace;
            margin: 10px 0;
        }
        .otp-expiry {
            font-size: 14px;
            color: #999999;
            margin-top: 15px;
        }
        .security-warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px 20px;
            margin: 30px 0;
            border-radius: 4px;
        }
        .security-warning p {
            margin: 0;
            font-size: 14px;
            color: #856404;
        }
        .security-warning strong {
            display: block;
            margin-bottom: 5px;
            color: #856404;
        }
        .footer {
            padding: 30px;
            background-color: #f8f9fa;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }
        .footer p {
            margin: 5px 0;
            font-size: 14px;
            color: #999999;
        }
        .footer-link {
            color: #667eea;
            text-decoration: none;
        }
        @media only screen and (max-width: 600px) {
            .email-body {
                padding: 30px 20px;
            }
            .otp-code {
                font-size: 36px;
                letter-spacing: 6px;
            }
            .email-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="email-header">
            <h1>🔐 Verification Code</h1>
        </div>

        <!-- Body -->
        <div class="email-body">
            <div class="greeting">
                Hello{{ isset($data['name']) ? ', ' . $data['name'] : '' }}!
            </div>

            <div class="message">
                You requested a verification code to complete your action. Please use the code below to verify your identity.
            </div>

            <!-- OTP Code Display -->
            <div class="otp-container">
                <div class="otp-label">Your Verification Code</div>
                <div class="otp-code">{{ $data['code'] }}</div>
                <div class="otp-expiry">
                    This code will expire in {{ $data['expiry'] ?? '5' }} minutes
                </div>
            </div>

            <!-- Security Warning -->
            <div class="security-warning">
                <strong>⚠️ Security Notice</strong>
                <p>
                    Never share this code with anyone. Our team will never ask for your verification code. 
                    If you didn't request this code, please ignore this email or contact support immediately.
                </p>
            </div>

            <div class="message" style="margin-top: 30px; margin-bottom: 0;">
                If you have any questions or concerns, please don't hesitate to contact our support team.
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Safe Space Incident Reporting System</strong></p>
            <p>This is an automated message. Please do not reply to this email.</p>
            <p style="margin-top: 15px;">
                <a href="#" class="footer-link">Privacy Policy</a> | 
                <a href="#" class="footer-link">Terms of Service</a>
            </p>
        </div>
    </div>
</body>
</html>

