@extends('client.layouts.app')

@section('title', 'Tạo Phiên Chat' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<div class="row ticket-create">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h1 class="card-title mb-0 ticket-create-title">
                    <iconify-icon icon="solar:chat-round-dots-linear" class="me-2"></iconify-icon>Tạo Phiên Chat
                </h1>
                <p class="text-muted mb-0">Tạo phiên chat mới để nhận hỗ trợ từ admin</p>
            </div>
            <div class="card-body">
                <form id="ticketForm" action="{{ route('client.tickets.store') }}" method="POST" enctype="multipart/form-data"
                    data-get-issues-url="{{ route('client.tickets.get-issues') }}"
                    data-index-url="{{ route('client.tickets.index') }}"
                    data-old-department-id="{{ old('support_department_id') }}">
                    @csrf

                    <div class="mb-4">
                        <h2 class="fw-bold mb-3 ticket-section-title">
                            <iconify-icon icon="solar:user-linear" class="me-2"></iconify-icon>Thông Tin Cá Nhân
                        </h2>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Họ và Tên <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" id="name" name="name"
                                       value="{{ old('name', auth()->user()->name ?? '') }}" required>
                                @error('name')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control fw-semibold" id="email" name="email"
                                       value="{{ old('email', auth()->user()->email ?? '') }}" required>
                                @error('email')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Số điện thoại (tùy chọn)</label>
                                <input type="text" class="form-control fw-semibold" id="phone" name="phone"
                                       value="{{ old('phone', auth()->user()->phone ?? '') }}">
                                @error('phone')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h2 class="fw-bold mb-3 ticket-section-title">
                            <iconify-icon icon="solar:info-circle-linear" class="me-2"></iconify-icon>Thông Tin Yêu Cầu
                        </h2>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="title" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" id="title" name="title"
                                       value="{{ old('title') }}" placeholder="Tóm tắt ngắn gọn vấn đề của bạn" required>
                                @error('title')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="support_department_id" class="form-label">Bộ phận hỗ trợ <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" id="support_department_id" name="support_department_id" required>
                                    <option value="">-- Chọn bộ phận --</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ old('support_department_id') == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('support_department_id')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="support_issue_id" class="form-label">Vấn đề cần hỗ trợ</label>
                                <select class="form-control fw-semibold" id="support_issue_id" name="support_issue_id">
                                    <option value="">-- Chọn vấn đề --</option>
                                </select>
                                @error('support_issue_id')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mức độ cần hỗ trợ <span class="text-danger">*</span></label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <div class="priority-badge">
                                        <input type="radio" name="priority" id="priority_low" value="low" {{ old('priority', 'normal') == 'low' ? 'checked' : '' }}>
                                        <label for="priority_low" class="badge bg-light-info text-info">🟢 Thấp</label>
                                    </div>
                                    <div class="priority-badge">
                                        <input type="radio" name="priority" id="priority_normal" value="normal" {{ old('priority', 'normal') == 'normal' ? 'checked' : '' }}>
                                        <label for="priority_normal" class="badge bg-light-warning text-warning">🟡 Bình thường</label>
                                    </div>
                                    <div class="priority-badge">
                                        <input type="radio" name="priority" id="priority_high" value="high" {{ old('priority', 'normal') == 'high' ? 'checked' : '' }}>
                                        <label for="priority_high" class="badge bg-light-danger text-danger">🟠 Cao</label>
                                    </div>
                                    <div class="priority-badge">
                                        <input type="radio" name="priority" id="priority_urgent" value="urgent" {{ old('priority', 'normal') == 'urgent' ? 'checked' : '' }}>
                                        <label for="priority_urgent" class="badge bg-light-dark text-dark">🔴 Khẩn cấp</label>
                                    </div>
                                </div>
                                @error('priority')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="content" class="form-label">Nội dung cần hỗ trợ <span class="text-danger">*</span></label>
                                <textarea class="form-control fw-semibold" id="content" name="content" rows="6"
                                          placeholder="Mô tả chi tiết vấn đề bạn đang gặp phải..." required>{{ old('content') }}</textarea>
                                <small class="text-muted">Cung cấp thông tin chi tiết sẽ giúp chúng tôi hỗ trợ bạn tốt hơn</small>
                                @error('content')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Tệp đính kèm (ảnh, file...)</label>
                                <label for="attachments" class="file-upload-area label-block" id="fileUploadArea">
                                    <input type="file" class="d-none" id="attachments" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                                    <iconify-icon icon="solar:upload-linear" class="fs-1 text-muted mb-2"></iconify-icon>
                                    <p class="text-muted mb-1">Kéo thả file vào đây hoặc <strong>click để chọn</strong></p>
                                    <p class="text-muted small mb-0">Chấp nhận: ảnh, tài liệu (pdf, doc, xls, txt). Tối đa 10MB/file</p>
                                </label>
                                <div id="fileList" class="mt-3"></div>
                                @error('attachments.*')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('client.tickets.index') }}" class="btn btn-secondary fw-semibold">
                            <iconify-icon icon="solar:close-circle-linear" class="me-1"></iconify-icon>Hủy
                        </a>
                        <button type="submit" class="btn btn-primary fw-semibold" id="submitBtn">
                            <iconify-icon icon="solar:chat-round-dots-linear" class="me-1"></iconify-icon><span class="btn-text">Tạo Phiên Chat</span>
                            <span class="spinner-border spinner-border-sm d-none ms-2" role="status" aria-hidden="true"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.priority-badge {
    position: relative;
}

.priority-badge input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
    overflow: hidden;
}

.priority-badge label {
    cursor: pointer;
    transition: all 0.2s ease-in-out;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 8px 12px !important;
    border-radius: 8px !important;
    font-weight: 600;
}

.priority-badge input[type="radio"]:checked + label {
    background-color: var(--bs-primary) !important;
    color: #fff !important;
    border-color: var(--bs-primary) !important;
}
</style>
@endsection
