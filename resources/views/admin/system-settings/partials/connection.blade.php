<!-- Kết nối Tab -->
<div class="tab-pane fade" id="connection" role="tabpanel">
    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-plug me-2"></i>Cấu hình Kết nối
            </h5>
        </div>
        <div class="card-body">
            <!-- Telegram Connection -->
            <div class="mb-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-brand-telegram me-2"></i>Telegram
                </h6>
                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3"
                    role="alert">
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>Hướng dẫn:</strong> Tạo bot Telegram qua <a href="https://t.me/BotFather"
                        target="_blank" class="alert-link">@BotFather</a>, lấy Bot Token và Chat ID để nhận
                    thông báo.
                </div>
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="telegram_enabled"
                            id="telegram_enabled"
                            {{ old('telegram_enabled', $site->telegram_enabled ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="telegram_enabled">Bật Telegram thông
                            báo</label>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Telegram Bot Token</label>
                        <input type="text" class="form-control" name="telegram_bot_token"
                            value="{{ old('telegram_bot_token', $site->telegram_bot_token ?? '') }}"
                            placeholder="123456789:ABCdefGHIjklMNOpqrsTUVwxyz">
                        <small class="text-muted">Lấy từ @BotFather</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Telegram Chat ID</label>
                        <input type="text" class="form-control" name="telegram_chat_id"
                            value="{{ old('telegram_chat_id', $site->telegram_chat_id ?? '') }}"
                            placeholder="123456789">
                        <small class="text-muted">Chat ID để nhận thông báo</small>
                    </div>
                </div>
            </div>

            <hr>

            <!-- Zalo Bot Connection -->
            <div class="mb-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-brand-messenger me-2"></i>Zalo Bot
                </h6>
                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3"
                    role="alert">
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>Hướng dẫn:</strong> Tạo bot Zalo qua <a href="https://developers.zalo.me/docs/api/official-account-api/tai-lieu/tim-hieu-ve-bot" target="_blank" class="alert-link">Zalo Developers</a>, lấy Bot Token và thiết lập webhook để nhận thông báo tự động.
                </div>
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="zalo_enabled"
                            id="zalo_enabled"
                            {{ old('zalo_enabled', $site->zalo_enabled ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="zalo_enabled">Bật Zalo Bot thông
                            báo</label>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Zalo Bot Token</label>
                        <input type="text" class="form-control" name="zalo_bot_token"
                            value="{{ old('zalo_bot_token', $site->zalo_bot_token ?? '') }}"
                            placeholder="Nhập Bot Token từ Zalo">
                        <small class="text-muted">Lấy từ Zalo Developers</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Zalo Chat ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="zalo_chat_id"
                                value="{{ old('zalo_chat_id', $site->zalo_chat_id ?? '') }}"
                                placeholder="Sẽ tự động lấy khi nhắn tin vào bot" id="zalo_chat_id_input">
                            <button type="button" class="btn btn-outline-primary" id="test-zalo-bot-btn">
                                <i class="ti ti-send me-1"></i>Test
                            </button>
                        </div>
                        <small class="text-muted">Nhắn tin vào bot để tự động lấy Chat ID</small>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Webhook URL</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="zalo_webhook_url"
                                value="{{ old('zalo_webhook_url', $site->zalo_webhook_url ?? '') }}"
                                placeholder="https://your-domain.com/webhook/zalo" id="zalo_webhook_url_input">
                            <button type="button" class="btn btn-outline-success" id="set-zalo-webhook-btn">
                                <i class="ti ti-link me-1"></i>Set Webhook
                            </button>
                        </div>
                        <small class="text-muted">URL nhận webhook từ Zalo (HTTPS required)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Webhook Secret Token</label>
                        <input type="text" class="form-control" name="zalo_webhook_secret_token"
                            value="{{ old('zalo_webhook_secret_token', $site->zalo_webhook_secret_token ?? '') }}"
                            placeholder="Tạo secret token từ 8-256 ký tự">
                        <small class="text-muted">Secret token để xác thực webhook (8-256 ký tự)</small>
                    </div>
                </div>
                <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mt-3"
                    role="alert">
                    <i class="ti ti-alert-triangle me-2"></i>
                    <strong>Lưu ý:</strong> Sau khi nhập Bot Token và Secret Token, nhấn "Set Webhook" để thiết lập. Sau đó nhắn tin vào bot Zalo để tự động lấy Chat ID.
                </div>
            </div>

            <hr>

        </div>
    </div>
</div>

