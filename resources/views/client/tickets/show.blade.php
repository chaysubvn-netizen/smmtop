@extends('client.layouts.app')

@section('title', 'Phiên Chat' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">
                        <iconify-icon icon="solar:chat-round-dots-linear" class="me-2"></iconify-icon>Phiên Chat
                        #{{ $ticket->ticket_number }}
                    </h4>
                    <p class="text-muted mb-0">{{ $ticket->title }}</p>
                </div>
                <div>
                    <a href="{{ route('client.tickets.index') }}" class="btn btn-secondary">
                        <iconify-icon icon="solar:arrow-left-linear" class="me-2"></iconify-icon>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <iconify-icon icon="solar:check-circle-linear" class="me-2"></iconify-icon>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="chat-container">
                        <!-- Chat Header -->
                        <div class="chat-header">
                            <div class="chat-header-left">
                                <div class="chat-header-avatar">
                                    {{ strtoupper(substr($ticket->name, 0, 1)) }}
                                </div>
                                <div class="chat-header-info">
                                    <h5>{{ $ticket->name }}</h5>
                                    <p>{{ $ticket->department->name }}</p>
                                </div>
                            </div>
                            <div class="chat-header-badges">
                                <span class="status-badge">{{ $ticket->status_display_name }}</span>
                                <span class="status-badge">{{ $ticket->priority_display_name }}</span>
                            </div>
                        </div>

                        <!-- Chat Messages -->
                        <div class="chat-messages" id="chatMessages">
                            <!-- Replies -->
                            @foreach ($ticket->replies as $reply)
                                <div class="message-item {{ $reply->is_admin ? 'admin' : 'client' }}"
                                    data-reply-id="{{ $reply->id }}">
                                    <div class="message-avatar {{ $reply->is_admin ? 'admin' : 'client' }}">
                                        {{ $reply->user ? strtoupper(substr($reply->user->name, 0, 1)) : '?' }}
                                    </div>
                                    <div class="message-content">
                                        <div class="message-sender">
                                            {{ $reply->user ? $reply->user->name : 'Người dùng' }}
                                            @if ($reply->is_admin)
                                                <span class="badge bg-warning text-dark ms-1"
                                                    style="font-size: 0.625rem;">Admin</span>
                                            @endif
                                        </div>
                                        <div class="message-bubble">
                                            {!! nl2br(e($reply->message)) !!}
                                        </div>
                                        <div class="message-time">
                                            @if (!$reply->is_admin)
                                                @if ($reply->read_at)
                                                    <span class="text-success"><iconify-icon icon="solar:checklist-linear"
                                                            class="me-1"></iconify-icon>Đã đọc</span>
                                                @else
                                                    <span class="text-muted">Vừa gửi xong</span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <!-- Waiting for Admin Response -->
                            @php
                                $hasAdminReply = $ticket->replies->where('is_admin', true)->count() > 0;
                            @endphp
                            @if (!$hasAdminReply && $ticket->status !== 'closed')
                                <div class="waiting-for-admin" id="waitingForAdmin">
                                    <div class="waiting-icon-wrapper">
                                        <div class="waiting-icon-bg">
                                            <iconify-icon icon="solar:headphones-round-linear"
                                                class="waiting-icon"></iconify-icon>
                                        </div>
                                    </div>
                                    <div class="waiting-badge">SUPPORT</div>
                                    <h3 class="waiting-title">Đang chờ phản hồi</h3>
                                    <p class="waiting-description">
                                        Đội ngũ hỗ trợ sẽ phản hồi trong thời gian sớm nhất
                                    </p>
                                    <div class="waiting-time">
                                        <iconify-icon icon="solar:clock-circle-linear" class=""></iconify-icon>
                                        <span>Thời gian phản hồi: 2-24 giờ</span>
                                    </div>
                                    <div class="waiting-tips">
                                        <div class="waiting-tips-header">
                                            <div class="waiting-tips-icon">
                                                <iconify-icon icon="solar:lightbulb-linear" class=""></iconify-icon>
                                            </div>
                                            <h4 class="waiting-tips-title">Mẹo hữu ích</h4>
                                        </div>
                                        <p class="waiting-tips-content">
                                            Để được hỗ trợ nhanh hơn, hãy cung cấp thông tin chi tiết về vấn đề bạn đang gặp
                                            phải.
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Chat Input -->
                        @if ($ticket->status !== 'closed')
                            <div class="chat-input-area">
                                <form id="chatForm" data-reply-url="{{ route('client.tickets.reply', $ticket) }}"
                                    data-csrf-token="{{ csrf_token() }}">
                                    @csrf
                                    <div class="chat-input-wrapper">
                                        <textarea class="chat-input" id="chatMessage" name="message"
                                            placeholder="Nhập tin nhắn của bạn..." rows="1" required></textarea>
                                        <button type="submit" class="chat-send-btn" id="chatSendBtn">
                                            <iconify-icon icon="solar:send-square-linear" class=""></iconify-icon>
                                        </button>
                                    </div>
                                    <div class="chat-input-note">
                                        <small class="text-muted">
                                            <iconify-icon icon="solar:keyboard-linear" class="me-1"></iconify-icon>
                                            Phím tắt gửi nhanh: <kbd>Ctrl</kbd> + <kbd>Enter</kbd> hoặc <kbd>⌘</kbd> +
                                            <kbd>Enter</kbd>
                                        </small>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="chat-input-area">
                                <div class="text-center text-muted py-3">
                                    <iconify-icon icon="solar:lock-linear" class="me-2"></iconify-icon>Phiên chat đã được đóng
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <!-- Ticket Info -->
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <iconify-icon icon="solar:info-circle-linear" class="me-2"></iconify-icon>Thông tin phiên
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Mã phiên:</p>
                        <p class="mb-0 fw-semibold">{{ $ticket->ticket_number }}</p>
                    </div>
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Thời gian tạo:</p>
                        <p class="mb-0 fw-semibold">{{ $ticket->created_at->format('d/m/Y H:i:s') }}</p>
                    </div>
                    @if ($ticket->admin)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Người xử lý:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->admin->username }}</p>
                        </div>
                    @endif
                    @if ($ticket->resolved_at)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Thời gian giải quyết:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->resolved_at->format('d/m/Y H:i:s') }}</p>
                        </div>
                    @endif
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Trạng thái:</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="status-badge">{{ $ticket->status_display_name }}</span>
                            <span class="status-badge">{{ $ticket->priority_display_name }}</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Nội dung:</p>
                        <div class="p-3 bg-light rounded" style="font-size: 0.875rem;">
                            {!! nl2br(e($ticket->content)) !!}
                        </div>
                    </div>
                    @if ($ticket->attachments->count() > 0)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Tệp đính kèm:</p>
                            <div>
                                @foreach ($ticket->attachments as $attachment)
                                    @php
                                        $isImage = str_starts_with($attachment->mime_type ?? '', 'image/');
                                    @endphp
                                    <div class="mb-2">
                                        @if ($isImage)
                                            <img src="{{ asset($attachment->file_path) }}" class="img-thumbnail"
                                                style="max-width: 100%; height: auto; cursor: pointer;"
                                                onclick="window.open('{{ asset($attachment->file_path) }}', '_blank')"
                                                alt="{{ $attachment->file_name }}">
                                        @else
                                            <a href="{{ asset($attachment->file_path) }}" target="_blank"
                                                class="d-flex align-items-center gap-2 text-decoration-none">
                                                <iconify-icon icon="solar:file-text-linear" class=""></iconify-icon>
                                                <span>{{ Str::limit($attachment->file_name, 30) }}</span>
                                                <iconify-icon icon="solar:download-linear" class=""></iconify-icon>
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($ticket->issue)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Vấn đề:</p>
                            <span class="badge bg-light-primary text-primary px-3 py-2"
                                style="font-size: 0.8125rem; font-weight: 500;">
                                <iconify-icon icon="solar:tag-linear" class="me-1"></iconify-icon>{{ $ticket->issue->name }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection