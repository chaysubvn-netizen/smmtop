<!-- Telegram Template Tab -->
<div class="tab-pane fade" id="telegram-template" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-brand-telegram me-2"></i>Nội dung thông báo Telegram
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-4"
                role="alert">
                <i class="ti ti-alert-triangle me-2"></i>
                <strong>Lưu ý:</strong> Để mặc định nếu bạn không có nhu cầu tùy chỉnh. Xóa toàn bộ nội dung
                trong ô nếu không muốn bật thông báo.
            </div>
            @php
                // Chỉ lấy các template mà website thực sự có
                $allowedTemplateTypes = [
                    'register',
                    'login',
                    'deposit',
                    'order_api',
                    'refund',
                    'refill',
                    'affiliate_withdraw',
                    'ticket_new',
                    'ticket_user_reply',
                ];
                $templates = \App\Models\TelegramTemplate::whereIn('type', $allowedTemplateTypes)
                    ->orderBy('type')
                    ->get();
                $templateDescriptions = [
                    'register' => 'Thông báo đăng ký tài khoản mới',
                    'login' => 'Thông báo đăng nhập',
                    'deposit' => 'Thông báo nạp tiền',
                    'order_api' => 'Thông báo đơn hàng mới',
                    'refund' => 'Thông báo hoàn tiền',
                    'refill' => 'Thông báo bảo hành đơn hàng',
                    'affiliate_withdraw' => 'Thông báo rút số dư hoa hồng',
                    'ticket_new' => 'Thông báo khi có ticket mới',
                    'ticket_user_reply' => 'Thông báo khi User trả lời ticket',
                ];
                $templateVariables = [
                    'register' => '{domain}, {username}, {email}, {ip}, {time}, {device}',
                    'login' => '{domain}, {username}, {email}, {ip}, {time}, {device}',
                    'deposit' => '{domain}, {username}, {trans_id}, {method}, {amount}, {time}',
                    'order_api' =>
                        '{domain}, {username}, {trans_id}, {supplier}, {service}, {link}, {comment}, {quantity}, {pay}, {old_balance}, {new_balance}, {ip}, {time}',
                    'refund' => '{domain}, {username}, {trans_id}, {service}, {amount}, {time}',
                    'refill' => '{domain}, {username}, {trans_id}, {service}, {quantity}, {time}',
                    'affiliate_withdraw' =>
                        '{domain}, {username}, {bank}, {account_number}, {account_name}, {amount}, {ip}, {time}',
                    'ticket_new' =>
                        '{domain}, {username}, {subject}, {content}, {status}, {category}, {ip}, {time}, {device}',
                    'ticket_user_reply' =>
                        '{domain}, {username}, {subject}, {message}, {category}, {ip}, {time}, {device}',
                ];

                // Đảm bảo tất cả template cần thiết đều tồn tại
                foreach ($allowedTemplateTypes as $type) {
                    if (!$templates->contains('type', $type)) {
                        \App\Models\TelegramTemplate::create([
                            'type' => $type,
                            'template' => '',
                            'enabled' => false,
                        ]);
                    }
                }

                // Reload để lấy các template vừa tạo
                $templates = \App\Models\TelegramTemplate::whereIn('type', $allowedTemplateTypes)
                    ->orderBy('type')
                    ->get();
            @endphp
            @foreach ($templates as $template)
                <div class="mb-4 pb-4 border-bottom">
                    <div class="mb-2">
                        <h6 class="fw-semibold mb-1">
                            {{ $templateDescriptions[$template->type] ?? $template->type }}
                        </h6>
                        <small class="text-muted">Biến sử dụng:
                            {{ $templateVariables[$template->type] ?? 'N/A' }}</small>
                    </div>
                    <textarea class="form-control font-monospace" name="telegram_template[{{ $template->type }}]" rows="8"
                        placeholder="Nhập template Telegram...">{{ old("telegram_template.{$template->type}", $template->template) }}</textarea>
                    <input type="hidden" name="telegram_template_enabled[{{ $template->type }}]"
                        value="{{ $template->enabled ? '1' : '0' }}">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox"
                            name="telegram_template_enabled_check[{{ $template->type }}]"
                            id="telegram_template_enabled_{{ $template->type }}" {{ $template->enabled ? 'checked' : '' }}>
                        <label class="form-check-label" for="telegram_template_enabled_{{ $template->type }}">Bật thông báo
                            này</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>