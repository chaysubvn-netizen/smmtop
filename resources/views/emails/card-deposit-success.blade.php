<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Nạp thẻ cào thành công</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; border: 1px solid #eee; padding: 20px; border-radius: 10px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h2 { color: #2d3748; margin: 0; }
        .content { margin-bottom: 20px; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 10px; border-bottom: 1px solid #f7fafc; }
        .info-table td:first-child { font-weight: bold; width: 40%; color: #718096; }
        .footer { text-align: center; font-size: 12px; color: #a0aec0; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: bold; }
        .badge-success { background-color: #c6f6d5; color: #22543d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="color: #38a169;">Nạp thẻ cào thành công</h2>
            <p>Tuyệt vời! Thẻ của bạn đã được xử lý và cộng tiền vào tài khoản.</p>
        </div>
        <div class="content">
            <table class="info-table">
                <tr>
                    <td>Mã hóa đơn</td>
                    <td>#{{ $deposit->invoice_code }}</td>
                </tr>
                <tr>
                    <td>Người nạp</td>
                    <td>{{ $user->username }}</td>
                </tr>
                <tr>
                    <td>Loại thẻ</td>
                    <td>{{ $deposit->telco }}</td>
                </tr>
                <tr>
                    <td>Mệnh giá</td>
                    <td>{{ number_format($deposit->amount, 0, ',', '.') }}₫</td>
                </tr>
                <tr>
                    <td>Số tiền thực nhận</td>
                    <td style="color: #38a169; font-weight: bold;">{{ number_format($deposit->received_amount, 0, ',', '.') }}₫</td>
                </tr>
                <tr>
                    <td>Trạng thái</td>
                    <td><span class="badge badge-success">Thành công</span></td>
                </tr>
                <tr>
                    <td>Thời gian hoàn thành</td>
                    <td>{{ $deposit->completed_at ? $deposit->completed_at->format('d/m/Y H:i:s') : now()->format('d/m/Y H:i:s') }}</td>
                </tr>
            </table>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
