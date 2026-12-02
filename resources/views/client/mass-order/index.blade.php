@extends('client.layouts.app')

@section('title', 'Đặt đơn số lượng lớn' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<div class="row">
    <!-- Header -->
    <div class="col-12 mb-4">
        <div class="card bg-primary bg-opacity-10 border-0">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="text-primary fw-bolder mb-2">Đặt đơn số lượng lớn</h4>
                        <p class="text-muted mb-0">Mỗi dòng = 1 đơn theo chuẩn SMM panel. Hệ thống loop POST từng dòng và hiển thị tiến trình.</p>
                    </div>
                    <button class="btn btn-primary bg-white text-primary border-0 shadow-sm rounded-pill fw-semibold px-4" disabled>
                        <i class="ti ti-rocket me-2"></i>Bulk SMM
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Form -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title fw-bold"><i class="ti ti-rocket text-primary me-2"></i> Đặt đơn hàng loạt</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Danh sách đơn hàng:</label>
                    <textarea class="form-control" id="mass-orders" rows="12" placeholder="service_id | link | quantity&#10;service_id | link | quantity | custom_comments" style="font-family: monospace; white-space: pre;"></textarea>
                </div>
                
                <div class="d-flex justify-content-between mb-3 text-muted small">
                    <span id="line-count">Số dòng: 0</span>
                    <a href="javascript:void(0)" class="text-primary text-decoration-none" id="clear-orders">Xóa hết</a>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Ghi chú chung (tùy chọn):</label>
                    <input type="text" class="form-control" id="global-note" placeholder="Ghi chú gắn vào tất cả đơn">
                </div>

                @if($paymentPinRequired)
                <div class="mb-4">
                    <label class="form-label fw-bold">Mã PIN thanh toán:</label>
                    <input type="password" class="form-control" id="payment-pin" placeholder="Nhập mã PIN 6 số của bạn" maxlength="6">
                </div>
                @endif

                <button type="button" class="btn btn-primary w-100 fw-bold py-2" id="start-mass-btn">
                    <i class="ti ti-rocket me-2"></i> Bắt đầu đặt
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom-0 pb-0">
                <h5 class="card-title fw-bold"><i class="ti ti-activity text-primary me-2"></i> Tiến trình</h5>
            </div>
            <div class="card-body">
                <div class="progress mb-3" style="height: 10px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="mass-progress" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="d-flex justify-content-between mb-3 small fw-bold">
                    <span class="text-success"><span id="success-count">0</span> thành công</span>
                    <span class="text-danger"><span id="error-count">0</span> thất bại</span>
                </div>
                
                <!-- Log container -->
                <div class="p-3 bg-light rounded" style="height: 250px; overflow-y: auto; font-family: monospace; font-size: 0.85rem;" id="mass-log">
                    <div class="text-muted text-center py-4">Kết quả sẽ hiển thị tại đây...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Tools -->
    <div class="col-lg-4">
        <!-- Facebook ID Tool -->
     <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-light-danger text-danger me-3" style="width:42px;height:42px;">
                        <i class="ti ti-alert-triangle f-22"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-1 text-danger">Lưu ý quan trọng</h5>
                        <p class="text-muted mb-0 small">Các trường hợp dễ làm đơn hỏng hoặc mất quyền khiếu nại.</p>
                    </div>
                </div>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Sai định dạng link / ID, đặt nhầm máy chủ.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Đè đơn với máy chủ không cho phép trùng đơn.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Đổi cấu trúc link / đổi tên / private khi đơn đang chạy.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Tài khoản bị khoá, ẩn công khai hoặc xoá nội dung trong lúc xử lý.</span>
                    </li>
                </ul>
            </div>
        </div>
<div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-light-primary text-primary me-3" style="width:42px;height:42px;">
                        <i class="ti ti-info-circle f-22"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-1 text-primary">Hướng dẫn sử dụng</h5>
                        <p class="text-muted mb-0 small">Quy tắc an toàn trước khi đặt đơn.</p>
                    </div>
                </div>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Cấm tuyệt đối nội dung vi phạm pháp luật, chính trị, đồi trụy. Vi phạm bị khoá tài khoản và trừ toàn bộ số dư.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Đọc kỹ mô tả máy chủ (giá, min/max, tốc độ, bảo hành) trước khi đặt.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Không mua cùng 1 link ở nhiều hệ thống cùng lúc — chênh số lượng sẽ không được xử lý.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Đơn lỗi → dùng nút "Hỗ trợ" trong lịch sử đơn để tạo ticket nhanh nhất.</span>
                    </li>
                </ul>
            </div>
        </div>
        <!-- Instructions -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded p-2 me-3">
                        <i class="ti ti-bulb fs-4"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Hướng dẫn chuẩn SMM</h6>
                </div>
                
                <div class="bg-light p-3 rounded mb-3" style="font-family: monospace; font-size: 0.85rem;">
                    <div>service_id | link | quantity <span class="text-primary">(Default)</span></div>
                    <div>service_id | link <span class="text-primary">(Package)</span></div>
                    <div>service_id | link | quantity | comment1/comment2 <span class="text-primary">(Custom Comments - phân cách bằng /)</span></div>
                </div>

                <ul class="list-unstyled small text-muted mb-0">
                    <li class="mb-2"><i class="ti ti-arrow-right text-primary me-2"></i>Tách bằng dấu <code>|</code>. Bỏ qua space xung quanh - không cần đếm chính xác.</li>
                    <li><i class="ti ti-arrow-right text-primary me-2"></i>Có thể dừng giữa chừng - đơn đã đặt vẫn ghi nhận trong lịch sử.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('mass-orders');
    const lineCount = document.getElementById('line-count');
    const clearBtn = document.getElementById('clear-orders');
    const startBtn = document.getElementById('start-mass-btn');
    const globalNote = document.getElementById('global-note');
    const progressBar = document.getElementById('mass-progress');
    const successCountEl = document.getElementById('success-count');
    const errorCountEl = document.getElementById('error-count');
    const logContainer = document.getElementById('mass-log');
    const getFbIdBtn = document.getElementById('btn-get-fb-id');

    let isProcessing = false;
    let successCount = 0;
    let errorCount = 0;
    const storeUrl = '{{ route("api.v2.orders.store") }}';
    const csrfToken = '{{ csrf_token() }}';

    // Update line count
    textarea.addEventListener('input', function() {
        const lines = this.value.split('\n').filter(line => line.trim() !== '').length;
        lineCount.textContent = 'Số dòng: ' + lines;
    });

    // Clear textarea
    clearBtn.addEventListener('click', function() {
        if (isProcessing) return;
        textarea.value = '';
        lineCount.textContent = 'Số dòng: 0';
    });

    // Helper: append log
    function appendLog(message, isError = false) {
        if (logContainer.querySelector('.text-center')) {
            logContainer.innerHTML = '';
        }
        const div = document.createElement('div');
        div.className = 'mb-1 ' + (isError ? 'text-danger' : 'text-success');
        div.innerHTML = `<span class="text-muted">[${new Date().toLocaleTimeString()}]</span> ${message}`;
        logContainer.prepend(div);
    }

    // Process orders
    startBtn.addEventListener('click', async function() {
        if (isProcessing) return;
        
        const content = textarea.value.trim();
        if (!content) {
            Swal.fire({icon: 'error', title: 'Lỗi', text: 'Vui lòng nhập danh sách đơn hàng!'});
            return;
        }

        const lines = content.split('\n').map(l => l.trim()).filter(l => l !== '');
        if (lines.length === 0) return;

        // Reset state
        isProcessing = true;
        successCount = 0;
        errorCount = 0;
        successCountEl.textContent = '0';
        errorCountEl.textContent = '0';
        progressBar.style.width = '0%';
        startBtn.disabled = true;
        startBtn.innerHTML = '<i class="ti ti-loader fa-spin me-2"></i> Đang xử lý...';
        logContainer.innerHTML = '';

        const note = globalNote.value.trim();
        let paymentPin = '';
        @if($paymentPinRequired)
        const pinInput = document.getElementById('payment-pin');
        paymentPin = pinInput ? pinInput.value.trim() : '';
        if (!paymentPin) {
            Swal.fire({icon: 'error', title: 'Lỗi', text: 'Vui lòng nhập mã PIN thanh toán!'});
            
            // Reset state
            isProcessing = false;
            startBtn.disabled = false;
            startBtn.innerHTML = '<i class="ti ti-rocket me-2"></i> Bắt đầu đặt';
            return;
        }
        @endif

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            const parts = line.split('|').map(p => p.trim());
            
            if (parts.length < 2) {
                errorCount++;
                errorCountEl.textContent = errorCount;
                appendLog(`Dòng ${i+1}: Định dạng sai (${line})`, true);
                if (typeof window.Toast !== 'undefined') {
                    window.Toast.fire({ icon: 'error', title: `Lỗi dòng ${i+1}`, message: 'Định dạng không đúng chuẩn' });
                }
            } else {
                const serviceId = parts[0];
                const link = parts[1];
                let quantity = parts.length > 2 ? parts[2] : 1; // Default quantity
                let comments = parts.length > 3 ? parts[3].replace(/\//g, '\n') : '';

                try {
                    const response = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            _token: csrfToken,
                            action: '', // Standard new order
                            service_id: serviceId,
                            link: link,
                            quantity: quantity,
                            comments: comments,
                            note: note,
                            payment_pin: paymentPin
                        })
                    });

                    const data = await response.json();
                    
                    if (response.ok && data.status !== 'error') {
                        successCount++;
                        successCountEl.textContent = successCount;
                        appendLog(`Dòng ${i+1} (ID: ${serviceId}): Thành công - ${data.message || 'Đã tạo đơn'}`);
                    } else {
                        errorCount++;
                        errorCountEl.textContent = errorCount;
                        appendLog(`Dòng ${i+1} (ID: ${serviceId}): ${data.message || 'Lỗi không xác định'}`, true);
                        if (typeof window.Toast !== 'undefined') {
                            window.Toast.fire({ icon: 'error', title: `Lỗi dòng ${i+1}`, message: data.message || 'Lỗi không xác định' });
                        }
                    }
                } catch (error) {
                    errorCount++;
                    errorCountEl.textContent = errorCount;
                    appendLog(`Dòng ${i+1} (ID: ${serviceId}): Lỗi kết nối máy chủ`, true);
                    if (typeof window.Toast !== 'undefined') {
                        window.Toast.fire({ icon: 'error', title: `Lỗi dòng ${i+1}`, message: 'Lỗi kết nối máy chủ' });
                    }
                }
            }

            // Update progress
            const progress = Math.round(((i + 1) / lines.length) * 100);
            progressBar.style.width = progress + '%';
            
            // Add a small delay so UI can render smoothly and to not overload the server
            await new Promise(r => setTimeout(r, 300));
        }

        // Finish
        isProcessing = false;
        startBtn.disabled = false;
        startBtn.innerHTML = '<i class="ti ti-rocket me-2"></i> Bắt đầu đặt';
        appendLog(`<strong>Hoàn tất! Thành công: ${successCount}, Lỗi: ${errorCount}</strong>`, errorCount > 0);
    });

    // Get FB ID placeholder
    getFbIdBtn.addEventListener('click', function() {
        Swal.fire({
            icon: 'info',
            title: 'Tính năng đang phát triển',
            text: 'Hệ thống get ID đang được bảo trì hoặc chờ tích hợp API. Vui lòng tự nhập ID cho các đơn hàng Facebook.',
        });
    });
});
</script>
@endsection
