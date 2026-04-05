<!DOCTYPE html>
<html>
<head>
    <title>Welcome Email</title>
</head>
<body>
    <h1>Hi, {{ $data['name'] }}!</h1>
    <p>This is a test email sent from Laravel using Hostinger SMTP.</p>
    <p>Message: {{ $data['message'] }}</p>
    
    <br>
    <p>Thank you,</p>
    <p>The Team</p>
</body>
</html>