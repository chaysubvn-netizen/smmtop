<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h2 style="color: #4680ff; margin-top: 0;">Đặt lại mật khẩu</h2>
        <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
        <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p>
    </div>

    <div style="background-color: #ffffff; border: 1px solid #dee2e6; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
        <p>Nhấn vào nút bên dưới để đặt lại mật khẩu của bạn:</p>
        <a href="{{ $resetUrl }}" style="display: inline-block; padding: 12px 30px; background-color: #4680ff; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 10px 0;">
            Đặt lại mật khẩu
        </a>
        <p style="margin-top: 20px; color: #6c757d; font-size: 14px;">
            Hoặc copy và dán link sau vào trình duyệt:<br>
            <a href="{{ $resetUrl }}" style="color: #4680ff; word-break: break-all;">{{ $resetUrl }}</a>
        </p>
    </div>

    <div style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <p style="margin: 0; color: #856404;">
            <strong>⚠️ Lưu ý:</strong> Link này sẽ hết hạn sau 60 phút. Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.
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
