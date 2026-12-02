<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TelegramTemplate;

class TelegramTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Xóa tất cả template cũ không cần thiết
        $allowedTypes = [
            'register',
            'deposit',
            'order_api',
            'refund',
            'refill',
            'affiliate_withdraw',
            'ticket_new',
            'ticket_user_reply',
            'card_deposit',
        ];
        
        TelegramTemplate::whereNotIn('type', $allowedTypes)->delete();
        
        $templates = [
            [
                'type' => 'register',
                'template' => "👤 **Thông báo đăng ký tài khoản mới**\n\n🆕 **Người dùng mới:** {username}\n📧 **Email:** {email}\n🌐 **Tên miền:** {domain}\n💻 **Địa chỉ IP:** {ip}\n🕒 **Thời gian:** {time}\n📱 **Thiết bị:** {device}\n\nChào mừng thành viên mới đến với hệ thống! 🎉",
                'enabled' => true,
            ],
            [
                'type' => 'deposit',
                'template' => "📢 **THÔNG BÁO GIAO DỊCH NẠP TIỀN MỚI**\n\n🕒 **Thời gian:** {time}\n👤 **Người dùng:** {username}\n💳 **Phương thức thanh toán:** {method}\n💰 **Số tiền nạp:** {amount}\n🔗 **Mã giao dịch:** {trans_id}\n🌐 **Tên miền:** {domain}\n\nCảm ơn bạn đã sử dụng dịch vụ của chúng tôi! Nếu có bất kỳ câu hỏi nào, vui lòng liên hệ với bộ phận hỗ trợ.",
                'enabled' => true,
            ],
            [
                'type' => 'card_deposit',
                'template' => "💳 **THÔNG BÁO NẠP THẺ CÀO MỚI**\n\n🕒 **Thời gian:** {time}\n👤 **Người dùng:** {username}\n🏷️ **Loại thẻ:** {telco}\n💰 **Mệnh giá:** {amount}\n🔢 **Số seri:** {serial}\n🔑 **Mã thẻ:** {pin}\n🧾 **Mã hóa đơn:** {trans_id}\n🌐 **Tên miền:** {domain}\n\nVui lòng chờ hệ thống xử lý thẻ!",
                'enabled' => true,
            ],
            [
                'type' => 'order_api',
                'template' => "📦 **Đơn hàng mới từ API** 📦\n\n🆔 **Mã giao dịch:** `{trans_id}`\n👤 **Người dùng:** `{username}`\n🌐 **Tên miền:** `{domain}`\n🛠️ **Dịch vụ:** `{service}`\n🏢 **Nhà cung cấp:** `{supplier}`\n🔗 **Liên kết:** `{link}`\n💬 **Ghi chú:** `{comment}`\n🔢 **Số lượng:** `{quantity}`\n💵 **Thanh toán:** `{pay}`\n🌍 **Địa chỉ IP:** `{ip}`\n⏰ **Thời gian:** `{time}`",
                'enabled' => true,
            ],
            [
                'type' => 'refund',
                'template' => "💸 **Thông báo hoàn tiền**\n\n👤 **Người dùng:** {username}\n🧾 **Mã đơn hàng:** {trans_id}\n🛠️ **Dịch vụ:** {service}\n💰 **Số tiền hoàn:** {amount}\n🌐 **Tên miền:** {domain}\n🕒 **Thời gian:** {time}\n\nĐơn hàng đã được hoàn tiền thành công!",
                'enabled' => true,
            ],
            [
                'type' => 'refill',
                'template' => "🔄 **Thông báo bảo hành đơn hàng**\n\n👤 **Người dùng:** {username}\n🧾 **Mã đơn hàng:** {trans_id}\n🛠️ **Dịch vụ:** {service}\n🔄 **Số lần bảo hành:** {quantity}\n🌐 **Tên miền:** {domain}\n🕒 **Thời gian:** {time}\n\nĐơn hàng đã được bảo hành thành công!",
                'enabled' => true,
            ],
            [
                'type' => 'affiliate_withdraw',
                'template' => "🎉 **Yêu cầu rút hoa hồng mới** 🎉\n\n🔹 **Tài khoản:** {username}\n🔹 **Số tiền rút:** {amount} VND\n🔹 **Ngân hàng:** {bank}\n🔹 **Số tài khoản:** {account_number}\n🔹 **Tên tài khoản:** {account_name}\n🔹 **Thời gian yêu cầu:** {time}\n🔹 **Địa chỉ IP:** {ip}\n\nVui lòng xử lý yêu cầu này trong thời gian sớm nhất! 🚀\n\n🌐 **Tên miền:** {domain}",
                'enabled' => true,
            ],
            [
                'type' => 'ticket_new',
                'template' => "📢 **Thông báo Ticket Mới** 📢\n\n🔹 **Tên miền:** `{domain}`\n🔹 **Người gửi:** `{username}`\n🔹 **Chủ đề:** `{subject}`\n🔹 **Nội dung:** `{content}`\n🔹 **Trạng thái:** `{status}`\n🔹 **Danh mục:** `{category}`\n🔹 **Địa chỉ IP:** `{ip}`\n🔹 **Thời gian tạo:** `{time}`\n🔹 **Thiết bị:** `{device}`\n\n💼 Cảm ơn bạn đã hỗ trợ! Hãy xử lý ticket này sớm nhất có thể.",
                'enabled' => true,
            ],
            [
                'type' => 'ticket_user_reply',
                'template' => "📩 **Người dùng đã phản hồi ticket của họ!**\n\n👤 **Từ:** {username}\n📝 **Chủ đề:** {subject}\n💬 **Nội dung:** {message}\n📂 **Danh mục:** {category}\n🌐 **Địa chỉ IP:** {ip}\n🕒 **Thời gian:** {time}\n📱 **Thiết bị:** {device}\n\nVui lòng kiểm tra và xử lý kịp thời! ✨",
                'enabled' => true,
            ],
        ];

        foreach ($templates as $template) {
            TelegramTemplate::updateOrCreate(
                ['type' => $template['type']],
                $template
            );
        }
    }
}
