<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt hàng thành công</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Responsive styles */
        @media only screen and (max-width: 600px) {
            body {
                padding: 10px !important;
            }
            .email-container {
                max-width: 100% !important;
                margin: 0 !important;
            }
            .header-section {
                padding: 20px 15px !important;
            }
            .header-section h2 {
                font-size: 20px !important;
            }
            .content-section {
                padding: 15px !important;
                margin: 10px !important;
            }
            .info-table {
                display: block !important;
            }
            .info-table tr {
                display: block !important;
                margin-bottom: 12px !important;
                border-bottom: 1px solid #f0f0f0 !important;
                padding-bottom: 12px !important;
            }
            .info-table td {
                display: block !important;
                text-align: left !important;
                padding: 6px 0 !important;
                border: none !important;
            }
            .info-table td:first-child {
                font-weight: 600 !important;
                margin-bottom: 4px !important;
                color: #333 !important;
            }
            .info-table td:last-child {
                padding-left: 0 !important;
            }
            .comments-cell {
                white-space: pre-wrap !important;
                word-wrap: break-word !important;
                max-width: 100% !important;
                display: block !important;
                background-color: #f8f9fa !important;
                padding: 12px !important;
                border-radius: 6px !important;
                margin-top: 8px !important;
                font-size: 14px !important;
                line-height: 1.6 !important;
            }
            .footer-section {
                padding: 20px 15px !important;
            }
            .footer-section p {
                font-size: 13px !important;
            }
            .footer-icons span {
                display: block !important;
                margin: 8px 0 !important;
            }
        }
    </style>
</head>
<body style="font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
    <div class="email-container" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <!-- Header -->
        <div class="header-section" style="background: linear-gradient(135deg, #4680ff 0%, #5a8fff 100%); padding: 30px 20px; text-align: center;">
            @if($site && $site->logo)
                <img src="{{ asset($site->logo) }}" alt="{{ $siteName }}" style="max-width: 200px; max-height: 75px; margin-bottom: 15px; background: #fff; padding: 10px; border-radius: 8px; width: auto; height: auto;">
            @endif
            <h2 style="color: #ffffff; margin: 0; font-weight: 500; font-size: 24px;">Đặt hàng thành công!</h2>
            <p style="color: #ffffff; margin: 10px 0 0 0; opacity: 0.9;">Xin chào <strong>{{ $user->name }}</strong></p>
        </div>

        <!-- Success Message -->
        <div class="content-section" style="background-color: #d4edda; border-left: 4px solid #28a745; padding: 20px; margin: 20px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                    <path d="M5 12l5 5l10 -10"></path>
                </svg>
                <div>
                    <p style="margin: 0; color: #155724; font-weight: 500; font-size: 16px;">Cảm ơn bạn đã đặt hàng!</p>
                    <p style="margin: 5px 0 0 0; color: #155724; font-size: 14px;">Đơn hàng của bạn đã được tiếp nhận và đang được xử lý.</p>
                </div>
            </div>
        </div>

        <!-- Order Information -->
        <div class="content-section" style="background-color: #ffffff; padding: 25px; margin: 0 20px 20px 20px; border: 1px solid #e9ecef; border-radius: 8px;">
            <h3 style="color: #333; margin: 0 0 20px 0; font-weight: 500; font-size: 18px; border-bottom: 2px solid #4680ff; padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4680ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3h2l.4 2M7 13h10l4 -8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 1 0 0 4a2 2 0 0 0 0 -4zm-8 2a2 2 0 1 1 -4 0a2 2 0 0 1 4 0z"></path>
                </svg>
                Thông tin đơn hàng
            </h3>
            <table class="info-table" style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Mã đơn hàng:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right; color: #4680ff; font-weight: 600; font-size: 16px;">#{{ $order->order_id }}</td>
                </tr>
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Dịch vụ:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right;">{{ $order->service_name_display }}</td>
                </tr>
                @if($order->service && $order->service->category)
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Loại dịch vụ:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right;">{{ $order->service->category->name ?? 'N/A' }}</td>
                </tr>
                @endif
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Số lượng:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right;">{{ number_format($order->quantity, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Giá tiền:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right; color: #28a745; font-weight: 600; font-size: 16px;">{{ number_format($order->charge, 0, ',', '.') }}₫</td>
                </tr>
                @if($order->link)
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Link:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right; word-break: break-all;">
                        <a href="{{ $order->link }}" style="color: #4680ff; text-decoration: none; word-break: break-all;">{{ $order->link }}</a>
                    </td>
                </tr>
                @endif
                @if($order->comments)
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500; vertical-align: top;">Comments:</td>
                    <td class="comments-cell" style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: left; word-break: break-word; white-space: pre-wrap; max-width: 100%;">{{ $order->comments }}</td>
                </tr>
                @endif
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Trạng thái:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right;">
                        @if($order->status === 'Processing')
                            <span style="background-color: #ffc107; color: #856404; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">Đang xử lý</span>
                        @elseif($order->status === 'Pending')
                            <span style="background-color: #17a2b8; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">Chờ xử lý</span>
                        @elseif($order->status === 'Completed')
                            <span style="background-color: #28a745; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">Hoàn thành</span>
                        @elseif($order->status === 'Partial')
                            <span style="background-color: #fd7e14; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">Một phần</span>
                        @elseif($order->status === 'Canceled')
                            <span style="background-color: #dc3545; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">Đã hủy</span>
                        @else
                            <span style="background-color: #6c757d; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block;">{{ $order->status }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; font-weight: 500;">Thời gian đặt hàng:</td>
                    <td style="padding: 12px 0; border-bottom: 1px solid #f0f0f0; text-align: right;">{{ $order->created_at->format('d/m/Y H:i:s') }}</td>
                </tr>
                @if($order->is_scheduled && $order->scheduled_time)
                <tr>
                    <td style="padding: 12px 0; font-weight: 500;">Thời gian xử lý:</td>
                    <td style="padding: 12px 0; text-align: right;">{{ $order->scheduled_time->format('d/m/Y H:i:s') }}</td>
                </tr>
                @else
                <tr>
                    <td style="padding: 12px 0; font-weight: 500;">Thời gian:</td>
                    <td style="padding: 12px 0; text-align: right;">{{ $order->created_at->format('d/m/Y H:i:s') }}</td>
                </tr>
                @endif
            </table>
        </div>

        <!-- Thank You Message -->
        <div class="content-section" style="background: linear-gradient(135deg, #e7f3ff 0%, #d6ebff 100%); border-left: 4px solid #4680ff; padding: 20px; margin: 0 20px 20px 20px; border-radius: 8px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4680ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                    <path d="M19 14c1.49 -1.46 3 -3.21 3 -5.5a5.5 5.5 0 0 0 -5.5 -5.5c-1.12 0 -2.15 .37 -3 1c-1.15 -1.63 -2.88 -1 -3 -1a5.5 5.5 0 0 0 -5.5 5.5c0 2.29 1.51 4.04 3 5.5l7 7z"></path>
                </svg>
                <div>
                    <p style="margin: 0; color: #004085; font-weight: 500; font-size: 16px;">Cảm ơn bạn đã đồng hành cùng {{ $siteName }}!</p>
                    <p style="margin: 5px 0 0 0; color: #004085; font-size: 14px;">Chúng tôi rất vui được phục vụ bạn. Nếu có bất kỳ thắc mắc nào, vui lòng liên hệ với chúng tôi.</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-section" style="background-color: #f8f9fa; padding: 25px 20px; text-align: center; border-top: 1px solid #e9ecef;">
            <p style="margin: 0 0 15px 0; color: #6c757d; font-size: 14px; line-height: 1.6;">
                Email này được gửi tự động từ hệ thống <strong style="color: #333;">{{ $siteName }}</strong><br>
                @if($site && $site->admin_email)
                    Liên hệ: <a href="mailto:{{ $site->admin_email }}" style="color: #4680ff; text-decoration: none; font-weight: 500;">{{ $site->admin_email }}</a><br>
                @endif
                Vui lòng không trả lời email này.
            </p>
            @if($site && ($site->admin_phone || $site->admin_facebook || $site->admin_zalo || $site->admin_telegram))
            <div class="footer-icons" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #dee2e6;">
                <p style="margin: 8px 0; color: #6c757d; font-size: 13px; line-height: 1.8;">
                    @if($site->admin_phone)
                        <span style="display: inline-flex; align-items: center; gap: 6px; margin: 0 10px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6c757d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;">
                                <path d="M5 4h4l2 5l-2.5 2.5a11 11 0 0 0 5 5l2.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"></path>
                            </svg>
                            <strong>Hotline:</strong> {{ $site->admin_phone }}
                        </span><br>
                    @endif
                    @if($site->admin_facebook)
                        <span style="display: inline-flex; align-items: center; gap: 6px; margin: 0 10px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6c757d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;">
                                <path d="M18 2h-3a5 5 0 0 0 -5 5v3h-3v4h3v8h4v-8h3l1 -4h-4v-3a1 1 0 0 1 1 -1h3z"></path>
                            </svg>
                            <strong>Facebook:</strong> <a href="{{ $site->admin_facebook }}" style="color: #4680ff; text-decoration: none; word-break: break-all;">{{ $site->admin_facebook }}</a>
                        </span><br>
                    @endif
                    @if($site->admin_zalo)
                        <span style="display: inline-flex; align-items: center; gap: 6px; margin: 0 10px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6c757d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;">
                                <path d="M21 15a2 2 0 0 1 -2 2H7l-4 4V5a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            <strong>Zalo:</strong> {{ $site->admin_zalo }}
                        </span><br>
                    @endif
                    @if($site->admin_telegram)
                        <span style="display: inline-flex; align-items: center; gap: 6px; margin: 0 10px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6c757d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle;">
                                <path d="M15 10l4.553 -2.276a1 1 0 0 1 1.447 .894v6.764a1 1 0 0 1 -1.447 .894L15 14M5 18h8a2 2 0 0 0 2 -2V8a2 2 0 0 0 -2 -2H5a2 2 0 0 0 -2 2v8a2 2 0 0 0 2 2z"></path>
                            </svg>
                            <strong>Telegram:</strong> <a href="{{ $site->admin_telegram }}" style="color: #4680ff; text-decoration: none; word-break: break-all;">{{ $site->admin_telegram }}</a>
                        </span>
                    @endif
                </p>
            </div>
            @endif
            <p style="margin-top: 20px; color: #adb5bd; font-size: 12px;">
                © {{ date('Y') }} {{ $siteName }}. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>
