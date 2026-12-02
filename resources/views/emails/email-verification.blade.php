<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh email</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h2 style="color: #4680ff; margin-top: 0;">Xác minh địa chỉ email</h2>
        <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
        <p>Cảm ơn bạn đã đăng ký tài khoản tại <strong>{{ $siteName }}</strong>.</p>
        <p>Vui lòng xác minh địa chỉ email của bạn để hoàn tất đăng ký.</p>
    </div>

    <div style="background-color: #ffffff; border: 1px solid #dee2e6; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
        <p>Nhấn vào nút bên dưới để xác minh email của bạn:</p>
        <a href="{{ $verificationUrl }}" style="display: inline-block; padding: 12px 30px; background-color: #25b865; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 10px 0;">
            Xác minh email
        </a>
        <p style="margin-top: 20px; color: #6c757d; font-size: 14px;">
            Hoặc copy và dán link sau vào trình duyệt:<br>
            <a href="{{ $verificationUrl }}" style="color: #4680ff; word-break: break-all;">{{ $verificationUrl }}</a>
        </p>
    </div>

    <div style="background-color: #d1e7dd; border: 1px solid #25b865; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <p style="margin: 0; color: #155724;">
            <strong>ℹ️ Lưu ý:</strong> Link xác minh sẽ hết hạn sau 24 giờ. Nếu bạn không đăng ký tài khoản này, vui lòng bỏ qua email này.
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

