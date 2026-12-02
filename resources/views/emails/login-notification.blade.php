<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo đăng nhập</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h2 style="color: #4680ff; margin-top: 0;">Thông báo đăng nhập</h2>
        <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
        <p>Chúng tôi nhận được yêu cầu đăng nhập vào tài khoản của bạn.</p>
    </div>

    <div style="background-color: #ffffff; border: 1px solid #dee2e6; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h3 style="color: #333; margin-top: 0;">Thông tin đăng nhập:</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee;"><strong>Thời gian:</strong></td>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;">{{ $loginTime }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee;"><strong>Địa chỉ IP:</strong></td>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;">{{ $ipAddress }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee;"><strong>Trình duyệt:</strong></td>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;">{{ $deviceInfo['browser'] }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee;"><strong>Hệ điều hành:</strong></td>
                <td style="padding: 8px 0; border-bottom: 1px solid #eee; text-align: right;">{{ $deviceInfo['os'] }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0;"><strong>Thiết bị:</strong></td>
                <td style="padding: 8px 0; text-align: right;">{{ $deviceInfo['device'] }}</td>
            </tr>
        </table>
    </div>

    <div style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <p style="margin: 0; color: #856404;">
            <strong>⚠️ Lưu ý:</strong> Nếu bạn không thực hiện đăng nhập này, vui lòng đổi mật khẩu ngay lập tức và liên hệ với chúng tôi.
        </p>
    </div>

    <div style="text-align: center; padding: 20px; background-color: #f8f9fa; border-radius: 8px;">
        <p style="margin: 0; color: #6c757d; font-size: 14px;">
            Email này được gửi tự động từ hệ thống <strong>{{ $siteName }}</strong><br>
            Vui lòng không trả lời email này.
        </p>
    </div>
</body>
</html>
