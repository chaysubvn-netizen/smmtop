@extends('client.layouts.app')

@section('title', 'Điều khoản sử dụng' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="d-sm-flex align-items-center justify-content-between">
            <div>
                <h4 class="mb-1">Điều khoản</h4>
                <p class="text-muted mb-0">Bạn sử dụng dịch vụ, nghĩa là đồng ý với điều khoản của chúng tôi</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <iconify-icon icon="solar:file-text-linear" class="me-2"></iconify-icon>Điều khoản sử dụng
                </h5>
            </div>
            <div class="card-body">
                @if($site && $site->terms_of_service)
                    @if($mustAccept)
                        <div class="alert alert-warning mb-4">
                            <div class="d-flex align-items-center">
                                <iconify-icon icon="solar:danger-circle-linear" class="me-2 f-20"></iconify-icon>
                                <div>
                                    <strong>Bạn cần đồng ý với điều khoản để tiếp tục sử dụng dịch vụ.</strong>
                                    <p class="mb-0 mt-1">Vui lòng đọc kỹ và đồng ý với các điều khoản bên dưới.</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="terms-content-scroll terms-content mb-4">
                        {!! $site->terms_of_service !!}
                    </div>

                    @if(!$hasAccepted)
                        <div class="border-top pt-4">
                            <form id="acceptTermsForm" method="POST" action="{{ route('terms.accept') }}">
                                @csrf
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="accepted" id="acceptTerms" value="1" required>
                                    <label class="form-check-label fw-semibold" for="acceptTerms">
                                        Tôi đã đọc và đồng ý với các điều khoản sử dụng trên
                                    </label>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary" id="acceptTermsBtn">
                                        <iconify-icon icon="solar:check-circle-linear" class="me-1"></iconify-icon>Đồng ý và tiếp tục
                                    </button>
                                    @if(!$mustAccept)
                                        <a href="{{ route('client.order') }}" class="btn btn-secondary">
                                            <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon>Quay lại
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3">
                            <div class="d-flex align-items-center">
                                <iconify-icon icon="solar:check-circle-linear" class="me-2"></iconify-icon>
                                <div>
                                    <strong>Bạn đã đồng ý với điều khoản sử dụng.</strong>
                                    <p class="mb-0 mt-1">Thời gian đồng ý: {{ $user->terms_accepted_at ? $user->terms_accepted_at->format('d/m/Y H:i:s') : 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="{{ route('client.order') }}" class="btn btn-primary">
                                <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon>Quay lại
                            </a>
                        </div>
                    @endif
                @else
                    <div class="text-center py-5 terms-empty-state">
                        <div class="text-muted">
                            <iconify-icon icon="solar:file-text-linear" class="f-48 mb-3 terms-empty-icon"></iconify-icon>
                            <h5 class="mb-2">Chưa có điều khoản</h5>
                            <p class="mb-0">Điều khoản sử dụng đang được cập nhật. Vui lòng quay lại sau.</p>
                            @if(Auth::check() && Auth::user()->hasAcceptedTerms())
                                <div class="mt-4">
                                    <a href="{{ route('client.order') }}" class="btn btn-primary">
                                        <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon>Về trang chủ
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
