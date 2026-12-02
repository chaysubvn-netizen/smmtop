<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Không có quyền truy cập</title>
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/errors-403.css') }}">
</head>
<body>
    <div class="error-wrapper">
        <div class="card error-card">
            <div class="card-body text-center py-5">
                <div class="d-flex justify-content-center mb-4">
                    <div class="avtar avtar-xl btn-light-danger">
                        @if(isset($isIpBlocked) && $isIpBlocked)
                            <i class="ti ti-ban f-36"></i>
                        @else
                            <i class="ti ti-shield-x f-36"></i>
                        @endif
                    </div>
                </div>
                <h1 class="error-code">403</h1>
                <h2 class="mb-3">
                    @if(isset($isIpBlocked) && $isIpBlocked)
                        IP bị chặn
                    @else
                        Truy cập bị từ chối
                    @endif
                </h2>

                @if($displayMessage ?? false)
                    <div class="mb-3">
                        <p class="fw-semibold mb-2 error-message-main">{{ $mainMessage ?? '' }}</p>
                        @if(!empty($reason))
                            <p class="mb-0 error-message-reason"><strong>Lý do:</strong> {{ $reason }}</p>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-3">
                        Bạn không có quyền truy cập vào trang này. Trang này có thể yêu cầu quyền quản trị viên hoặc quyền truy cập đặc biệt.
                    </p>
                    <p class="text-muted mb-4">
                        Nếu bạn cho rằng đây là lỗi, vui lòng liên hệ với quản trị viên để được hỗ trợ.
                    </p>
                @endif

                <div class="error-actions">
                    <a href="{{ route('client.order') }}" class="btn btn-outline-secondary">
                        <i class="ti ti-shopping-cart me-2"></i>
                        Đặt hàng ngay
                    </a>
                    <a href="{{ url('/') }}" class="btn btn-outline-secondary">
                        <i class="ti ti-home me-2"></i>
                        Về trang chủ
                    </a>
                </div>
            </div>
        </div>
        <div class="error-footer">
            <p class="text-muted mb-0">
                © {{ date('Y') }}
                <a href="{{ url('/') }}" class="text-decoration-none" title="{{ request()->getHost() }}">
                    {{ request()->getHost() }}
                </a>
            </p>
        </div>
    </div>
</body>
</html>
