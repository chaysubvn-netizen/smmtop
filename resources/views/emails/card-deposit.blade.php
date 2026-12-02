<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Thông báo nạp thẻ cào</title>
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
        .badge-pending { background-color: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Thông báo nạp thẻ cào</h2>
            <p>Yêu cầu nạp thẻ của bạn đã được tiếp nhận và đang chờ xử lý.</p>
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
                    <td>Số seri</td>
                    <td>{{ $deposit->serial }}</td>
                </tr>
                <tr>
                    <td>Mã thẻ</td>
                    <td>{{ $deposit->pin }}</td>
                </tr>
                <tr>
                    <td>Trạng thái</td>
                    <td><span class="badge badge-pending">Chờ xử lý</span></td>
                </tr>
                <tr>
                    <td>Thời gian</td>
                    <td>{{ $deposit->created_at->format('d/m/Y H:i:s') }}</td>
                </tr>
            </table>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
