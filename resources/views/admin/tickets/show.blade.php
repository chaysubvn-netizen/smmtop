@extends('admin.layouts.app')

@section('title', 'Phiên Chat - Admin')

@push('styles')
    <style>
        .chat-container {
            display: flex;
            flex-direction: column;
            height: calc(100vh - 250px);
            min-height: 600px;
            max-height: 800px;
            background: #f8f9fa;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        @media (max-width: 991.98px) {
            .chat-container {
                height: calc(100vh - 200px);
                min-height: 500px;
                max-height: 600px;
                border-radius: 12px;
            }
        }

        .chat-header {
            background: white;
            color: #1a202c;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            gap: 1rem;
        }

        @media (max-width: 991.98px) {
            .chat-header {
                padding: 1rem;
                flex-wrap: wrap;
            }
        }

        .chat-header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
            min-width: 0;
        }

        @media (max-width: 991.98px) {
            .chat-header-left {
                width: 100%;
            }
        }

        .chat-header-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4680ff 0%, #5a8fff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.25rem;
            color: white;
            border: 2px solid #e2e8f0;
        }

        .chat-header-info {
            flex: 1;
            min-width: 0;
        }

        .chat-header-info h5 {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 600;
            color: #1a202c;
            word-break: break-word;
        }

        .chat-header-info p {
            margin: 0;
            font-size: 0.875rem;
            color: #718096;
            word-break: break-word;
        }

        @media (max-width: 991.98px) {
            .chat-header-info h5 {
                font-size: 1rem;
            }

            .chat-header-info p {
                font-size: 0.8125rem;
            }
        }

        .chat-header-badges {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        @media (max-width: 991.98px) {
            .chat-header-badges {
                width: 100%;
                margin-top: 0.75rem;
            }
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 10px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        .message-item {
            display: flex;
            gap: 0.75rem;
            animation: fadeInUp 0.3s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-item.admin {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            flex-shrink: 0;
            font-size: 0.875rem;
        }

        .message-avatar.client {
            background: linear-gradient(135deg, #4680ff 0%, #5a8fff 100%);
        }

        .message-avatar.admin {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        }

        .message-content {
            max-width: 70%;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .message-item.admin .message-content {
            align-items: flex-end;
        }

        .message-bubble {
            padding: 0.875rem 1.125rem;
            border-radius: 16px;
            word-wrap: break-word;
            line-height: 1.5;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
        }

        .message-item.admin .message-bubble {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message-item.client .message-bubble {
            background: white;
            color: #1a202c;
            border-bottom-left-radius: 4px;
            border: 1px solid #e2e8f0;
        }

        .message-time {
            font-size: 0.75rem;
            color: #718096;
            padding: 0 0.5rem;
        }

        .message-item.admin .message-time {
            text-align: right;
        }

        .message-sender {
            font-size: 0.75rem;
            font-weight: 600;
            color: #4a5568;
            padding: 0 0.5rem;
            margin-bottom: 0.25rem;
        }

        .message-item.admin .message-sender {
            text-align: right;
            color: #f59e0b;
        }

        .message-item.client .message-sender {
            color: #4680ff;
        }

        .chat-input-area {
            background: white;
            border-top: 1px solid #e2e8f0;
            padding: 1.25rem 1.5rem;
            flex-shrink: 0;
            position: relative;
        }

        @media (max-width: 991.98px) {
            .chat-input-area {
                padding: 1rem;
            }
        }

        .chat-input-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .chat-input-row {
            display: flex;
            gap: 0.75rem;
            align-items: flex-end;
        }

        @media (max-width: 991.98px) {
            .chat-input-wrapper {
                gap: 0.5rem;
            }

            .chat-input-row {
                gap: 0.5rem;
            }
        }

        .chat-input {
            flex: 1;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.875rem 1.125rem;
            font-size: 0.9375rem;
            resize: none;
            transition: all 0.3s;
            min-height: 50px;
            max-height: none;
            overflow: hidden;
            line-height: 1.5;
            min-width: 0;
        }

        .chat-input:focus {
            outline: none;
            border-color: #4680ff;
            box-shadow: 0 0 0 3px rgba(70, 128, 255, 0.1);
        }

        .chat-send-btn {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, #4680ff 0%, #5a8fff 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }

        @media (max-width: 576px) {
            .chat-send-btn {
                width: 44px;
                height: 44px;
                border-radius: 10px;
            }
        }

        .chat-send-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(70, 128, 255, 0.4);
        }

        .chat-send-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .chat-send-btn i {
            font-size: 1.25rem;
        }

        .chat-input-note {
            margin-top: 0.5rem;
            padding: 0 0.5rem;
        }

        .chat-input-note kbd {
            display: inline-block;
            padding: 0.125rem 0.375rem;
            font-size: 0.75rem;
            line-height: 1.5;
            color: #4a5568;
            background-color: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace;
        }

        .initial-message {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .initial-message-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .initial-message-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4680ff 0%, #5a8fff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            font-size: 1.125rem;
        }

        .initial-message-info h6 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            color: #1a202c;
        }

        .initial-message-info p {
            margin: 0;
            font-size: 0.875rem;
            color: #718096;
        }

        .initial-message-content {
            color: #4a5568;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .attachment-item {
            display: inline-block;
            margin-top: 0.5rem;
            margin-right: 0.5rem;
        }

        .attachment-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            cursor: pointer;
            border: 1px solid #e2e8f0;
        }

        .attachment-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: #4a5568;
            font-size: 0.875rem;
            transition: all 0.3s;
        }

        .attachment-link:hover {
            background: #edf2f7;
            border-color: #4680ff;
            color: #4680ff;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            color: #4a5568;
            white-space: nowrap;
        }

        @media (max-width: 576px) {
            .status-badge {
                font-size: 0.6875rem;
                padding: 0.25rem 0.5rem;
            }
        }

        /* Quick Replies Modal Styles */
        #quickRepliesModal .form-control {
            border: 2px solid #cbd5e0;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.9375rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        #quickRepliesModal .form-control:focus {
            border-color: #4680ff;
            box-shadow: 0 0 0 3px rgba(70, 128, 255, 0.1);
            outline: none;
        }

        #quickRepliesModal .form-control::placeholder {
            color: #a0aec0;
        }

        #quickRepliesModal textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        /* Emoji Picker Styles */
        .emoji-picker-container {
            position: absolute;
            bottom: 100%;
            left: 0;
            margin-bottom: 10px;
            z-index: 1000;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            display: none;
        }

        .emoji-picker-container.show {
            display: block;
        }

        .emoji-picker {
            width: 320px;
            max-height: 400px;
            overflow-y: auto;
            padding: 1rem;
        }

        .emoji-picker::-webkit-scrollbar {
            width: 6px;
        }

        .emoji-picker::-webkit-scrollbar-track {
            background: transparent;
        }

        .emoji-picker::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 10px;
        }

        .emoji-picker::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        .emoji-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
        }

        .emoji-item {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.2s;
            user-select: none;
        }

        .emoji-item:hover {
            background: #f7fafc;
            transform: scale(1.1);
        }

        .emoji-item:active {
            transform: scale(0.95);
        }

        @media (max-width: 991.98px) {
            .message-content {
                max-width: 80%;
            }

            .chat-messages {
                padding: 1rem;
            }

            .message-item {
                gap: 0.5rem;
            }

            .message-avatar {
                width: 36px;
                height: 36px;
                font-size: 0.8125rem;
            }

            .message-bubble {
                padding: 0.75rem 1rem;
                font-size: 0.9375rem;
            }

            .chat-send-btn {
                width: 44px;
                height: 44px;
            }

            .chat-input {
                font-size: 0.875rem;
                padding: 0.75rem 1rem;
            }

            #quickRepliesBtn,
            #emojiPickerBtn {
                padding: 0.5rem;
                font-size: 0.8125rem;
            }

            #quickRepliesBtn .me-1,
            #quickRepliesBtn i {
                display: none;
            }

            #quickRepliesBtn {
                min-width: auto;
                padding: 0.5rem 0.75rem;
            }
        }

        @media (max-width: 576px) {
            .chat-container {
                height: calc(100vh - 180px);
                min-height: 400px;
                max-height: 500px;
                border-radius: 8px;
            }

            .message-content {
                max-width: 75%;
            }

            .chat-header-left {
                flex-wrap: wrap;
                gap: 0.75rem;
            }

            .chat-header-avatar {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .chat-header-info h5 {
                font-size: 1rem;
            }

            .chat-header-info p {
                font-size: 0.8125rem;
            }

            .chat-input-wrapper {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }

            /* Input và Send button cùng hàng trên mobile */
            .chat-input-row {
                display: flex;
                gap: 0.5rem;
                align-items: flex-end;
                width: 100%;
            }

            .chat-input {
                flex: 1;
                min-width: 0;
                min-height: 44px;
                padding: 0.75rem 1rem;
                font-size: 0.875rem;
                border-radius: 10px;
            }

            .chat-send-btn {
                width: 44px;
                height: 44px;
                border-radius: 10px;
                flex-shrink: 0;
            }

            .chat-send-btn i {
                font-size: 1.125rem;
            }

            /* Buttons row (Quick Replies và Emoji) */
            .chat-input-buttons-row {
                display: flex;
                gap: 0.5rem;
                align-items: center;
                width: 100%;
            }

            #quickRepliesBtn {
                padding: 0;
                font-size: 0.75rem;
                height: 36px;
                width: 36px;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                flex: 0 0 auto;
            }

            #quickRepliesBtn .d-md-inline {
                display: none !important;
            }

            #quickRepliesBtn i {
                display: block !important;
                font-size: 1rem;
                margin: 0 !important;
                padding: 0 !important;
            }

            #emojiPickerBtn {
                width: 36px;
                height: 36px;
                padding: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex: 0 0 auto;
            }

            .chat-input-note {
                width: 100%;
                margin-top: 0.25rem;
                font-size: 0.75rem;
            }

            .chat-input-note kbd {
                font-size: 0.6875rem;
                padding: 0.125rem 0.25rem;
            }
        }
    </style>
@endpush

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between gap-3">
                <div class="flex-grow-1">
                    <h4 class="mb-1">
                        <i class="ti ti-message-circle me-2"></i>Phiên Chat #{{ $ticket->ticket_number }}
                    </h4>
                    <p class="text-muted mb-0">{{ $ticket->title }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2 mt-sm-0">
                    <a href="{{ route('admin.tickets.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                    <button type="button" class="btn btn-danger delete-ticket-btn" data-ticket-id="{{ $ticket->id }}"
                        data-ticket-number="{{ $ticket->ticket_number }}">
                        <i class="ti ti-trash me-2"></i>Xóa ticket
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-9">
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
                                <span class="status-badge" id="statusBadge">{{ $ticket->status_display_name }}</span>
                                <span class="status-badge" id="priorityBadge">{{ $ticket->priority_display_name }}</span>
                            </div>
                        </div>

                        <!-- Chat Messages -->
                        <div class="chat-messages" id="chatMessages">
                            <!-- Replies -->
                            @foreach($ticket->replies as $reply)
                                <div class="message-item {{ $reply->is_admin ? 'admin' : 'client' }}"
                                    data-reply-id="{{ $reply->id }}">
                                    <div class="message-avatar {{ $reply->is_admin ? 'admin' : 'client' }}">
                                        {{ $reply->user ? strtoupper(substr($reply->user->name, 0, 1)) : '?' }}
                                    </div>
                                    <div class="message-content">
                                        <div class="message-sender">
                                            {{ $reply->user ? $reply->user->name : 'Người dùng' }}
                                            @if($reply->is_admin)
                                                <span class="badge bg-warning text-dark ms-1"
                                                    style="font-size: 0.625rem;">Admin</span>
                                            @else
                                                <span class="badge bg-info ms-1" style="font-size: 0.625rem;">Khách hàng</span>
                                            @endif
                                        </div>
                                        <div class="message-bubble">
                                            {!! nl2br(e($reply->message)) !!}
                                        </div>
                                        <div class="message-time">
                                            @if($reply->is_admin)
                                                @if($reply->read_at)
                                                    <span class="text-success"><i class="ti ti-check-double me-1"></i>Đã đọc</span>
                                                @else
                                                    <span class="text-muted">Vừa gửi xong</span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Chat Input -->
                        @if($ticket->status !== 'closed')
                            <div class="chat-input-area">
                                <!-- Emoji Picker -->
                                <div class="emoji-picker-container" id="emojiPickerContainer">
                                    <div class="emoji-picker">
                                        <div class="emoji-grid" id="emojiGrid">
                                            <!-- Emojis will be populated by JavaScript -->
                                        </div>
                                    </div>
                                </div>
                                <form id="chatForm">
                                    @csrf
                                    <div class="chat-input-wrapper">
                                        <div class="chat-input-row">
                                            <textarea class="chat-input" id="chatMessage" name="message"
                                                placeholder="Nhập tin nhắn của bạn..." rows="1" required></textarea>
                                            <button type="submit" class="chat-send-btn" id="chatSendBtn">
                                                <i class="ti ti-send"></i>
                                            </button>
                                        </div>
                                        <div class="chat-input-buttons-row">
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="quickRepliesBtn">
                                                <i class="ti ti-bolt"></i>
                                                <span class="d-none d-md-inline ms-1">Quick Replies</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" id="emojiPickerBtn">
                                                <i class="ti ti-mood-smile"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="chat-input-note">
                                        <small class="text-muted">
                                            <i class="ti ti-keyboard me-1"></i>
                                            Phím tắt gửi nhanh: <kbd>Ctrl</kbd> + <kbd>Enter</kbd> hoặc <kbd>⌘</kbd> +
                                            <kbd>Enter</kbd>
                                        </small>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="chat-input-area">
                                <div class="text-center text-muted py-3">
                                    <i class="ti ti-lock me-2"></i>Phiên chat đã được đóng
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-3">
            <!-- Ticket Info -->
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-info-circle me-2"></i>Thông tin phiên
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
                    @if($ticket->user)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Tài khoản:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->user->username }}</p>
                        </div>
                    @endif
                    @if($ticket->phone)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Số điện thoại:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->phone }}</p>
                        </div>
                    @endif
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Trạng thái:</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="status-badge" id="statusBadge">{{ $ticket->status_display_name }}</span>
                            <span class="status-badge" id="priorityBadge">{{ $ticket->priority_display_name }}</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">Nội dung:</p>
                        <div class="p-3 bg-light rounded" style="font-size: 0.875rem;">
                            {!! nl2br(e($ticket->content)) !!}
                        </div>
                    </div>
                    @if($ticket->attachments->count() > 0)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Tệp đính kèm:</p>
                            <div>
                                @foreach($ticket->attachments as $attachment)
                                    <div class="mb-2">
                                        @if(str_starts_with($attachment->mime_type ?? '', 'image/'))
                                            <img src="{{ asset($attachment->file_path) }}" class="img-thumbnail"
                                                style="max-width: 100%; height: auto; cursor: pointer;"
                                                onclick="window.open('{{ asset($attachment->file_path) }}', '_blank')"
                                                alt="{{ $attachment->file_name }}">
                                        @else
                                            <a href="{{ asset($attachment->file_path) }}" target="_blank"
                                                class="d-flex align-items-center gap-2 text-decoration-none">
                                                <i class="ti ti-file"></i>
                                                <span>{{ Str::limit($attachment->file_name, 30) }}</span>
                                                <i class="ti ti-download"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if($ticket->issue)
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Vấn đề:</p>
                            <span class="badge bg-light-primary text-primary px-3 py-2"
                                style="font-size: 0.8125rem; font-weight: 500;">
                                <i class="ti ti-tag me-1"></i>{{ $ticket->issue->name }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Update Status -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-settings me-2"></i>Cập nhật trạng thái
                    </h5>
                </div>
                <div class="card-body">
                    <form id="updateStatusForm" method="POST" action="{{ route('admin.tickets.update-status', $ticket) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Trạng thái <span class="text-danger">*</span></label>
                            <select class="form-control" name="status" id="ticket_status" required>
                                <option value="open" {{ $ticket->status == 'open' ? 'selected' : '' }}>Mở</option>
                                <option value="in_progress" {{ $ticket->status == 'in_progress' ? 'selected' : '' }}>Đang xử
                                    lý</option>
                                <option value="resolved" {{ $ticket->status == 'resolved' ? 'selected' : '' }}>Đã giải quyết
                                </option>
                                <option value="closed" {{ $ticket->status == 'closed' ? 'selected' : '' }}>Đã đóng</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mức độ</label>
                            <select class="form-control" name="priority" id="ticket_priority">
                                <option value="low" {{ $ticket->priority == 'low' ? 'selected' : '' }}>Thấp</option>
                                <option value="normal" {{ $ticket->priority == 'normal' ? 'selected' : '' }}>Bình thường
                                </option>
                                <option value="high" {{ $ticket->priority == 'high' ? 'selected' : '' }}>Cao</option>
                                <option value="urgent" {{ $ticket->priority == 'urgent' ? 'selected' : '' }}>Khẩn cấp</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Người xử lý</label>
                            <select class="form-control" name="admin_id" id="ticket_admin_id">
                                <option value="">-- Chọn admin --</option>
                                @foreach($admins as $admin)
                                    <option value="{{ $admin->id }}" {{ $ticket->admin_id == $admin->id ? 'selected' : '' }}>
                                        {{ $admin->username }} ({{ $admin->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="updateStatusBtn">
                            <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Cập nhật</span>
                            <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                        </button>
                    </form>

                    @if($ticket->admin)
                        <hr>
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Người xử lý:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->admin->username }} ({{ $ticket->admin->name }})</p>
                        </div>
                    @endif

                    @if($ticket->resolved_at)
                        <hr>
                        <div class="mb-3">
                            <p class="mb-1 text-muted small">Thời gian giải quyết:</p>
                            <p class="mb-0 fw-semibold">{{ $ticket->resolved_at->format('d/m/Y H:i:s') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Replies Modal -->
    <div class="modal fade" id="quickRepliesModal" tabindex="-1" aria-labelledby="quickRepliesModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="quickRepliesModalLabel">
                        <i class="ti ti-bolt"></i>
                        <span>Quản lý Quick Replies</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Quick Replies List -->
                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-semibold">Danh sách câu trả lời nhanh</h6>
                            <button type="button" class="btn btn-sm btn-primary" id="addQuickReplyBtn">
                                <i class="ti ti-plus me-1"></i>Thêm câu trả lời
                            </button>
                        </div>
                        <div id="quickRepliesList">
                            <div class="alert alert-info d-flex align-items-center mb-0">
                                <i class="ti ti-info-circle me-2"></i>
                                <span>Chưa có câu trả lời nhanh nào. Hãy thêm mới bên dưới.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Add/Edit Form -->
                    <div id="quickReplyFormContainer" style="display: none;">
                        <hr>
                        <h6 class="mb-3 fw-semibold" id="quickReplyFormTitle">Thêm câu trả lời nhanh</h6>
                        <form id="quickReplyForm">
                            <input type="hidden" id="quickReplyId" name="id">
                            <div class="mb-3">
                                <label for="quickReplyCommand" class="form-label fw-semibold">Lệnh (ví dụ: /gia)</label>
                                <input type="text" class="form-control" id="quickReplyCommand" name="command"
                                    placeholder="/command" required>
                                <small class="text-muted">Lệnh để gọi câu trả lời nhanh này</small>
                            </div>
                            <div class="mb-3">
                                <label for="quickReplyContent" class="form-label fw-semibold">Nội dung trả lời</label>
                                <textarea class="form-control" id="quickReplyContent" name="content" rows="5"
                                    placeholder="Nhập nội dung sẽ chèn vào khung chat" required></textarea>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-secondary" id="cancelQuickReplyBtn">
                                    <i class="ti ti-x me-1"></i>Hủy
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-device-floppy me-1"></i>Lưu câu trả lời
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function initChat() {
                if (typeof jQuery === 'undefined' || typeof $ === 'undefined') {
                    setTimeout(initChat, 100);
                    return;
                }

                $(document).ready(function () {
                    const chatMessages = $('#chatMessages');
                    const chatForm = $('#chatForm');
                    const chatMessage = $('#chatMessage');
                    const chatSendBtn = $('#chatSendBtn');
                    let lastReplyId = {{ $ticket->replies->max('id') ?? 0 }};
                    let pollInterval = null;
                    let isPolling = false;

                    // Auto resize textarea - no scrollbar, expand as needed
                    function autoResizeTextarea() {
                        chatMessage.css('height', 'auto');
                        const scrollHeight = chatMessage[0].scrollHeight;
                        chatMessage.css('height', scrollHeight + 'px');
                    }

                    chatMessage.on('input', function () {
                        autoResizeTextarea();
                    });

                    // Initial resize
                    autoResizeTextarea();

                    // Auto scroll to bottom
                    function scrollToBottom(smooth = true) {
                        if (smooth) {
                            chatMessages.animate({ scrollTop: chatMessages[0].scrollHeight }, 300);
                        } else {
                            chatMessages.scrollTop(chatMessages[0].scrollHeight);
                        }
                    }

                    // Initial scroll
                    scrollToBottom(false);

                    // Function to add reply to chat
                    function addReplyToChat(reply) {
                        // Check if reply already exists
                        if ($(`[data-reply-id="${reply.id}"]`).length > 0) {
                            return false;
                        }

                        const isAdmin = reply.is_admin;
                        const userName = reply.user ? reply.user.name : 'Người dùng';
                        const userInitial = reply.user ? reply.user.name.charAt(0).toUpperCase() : '?';
                        const isRead = reply.read_at ? true : false;

                        // Only show read status for admin messages (not client messages)
                        let timeHtml = '';
                        if (isAdmin) {
                            timeHtml = isRead ? '<span class="text-success"><i class="ti ti-check-double me-1"></i>Đã đọc</span>' : '<span class="text-muted">Vừa gửi xong</span>';
                        }

                        const messageHtml = `
                        <div class="message-item ${isAdmin ? 'admin' : 'client'}" data-reply-id="${reply.id}">
                            <div class="message-avatar ${isAdmin ? 'admin' : 'client'}">
                                ${userInitial}
                            </div>
                            <div class="message-content">
                                <div class="message-sender">
                                    ${userName}
                                    ${isAdmin ? '<span class="badge bg-warning text-dark ms-1" style="font-size: 0.625rem;">Admin</span>' : '<span class="badge bg-info ms-1" style="font-size: 0.625rem;">Khách hàng</span>'}
                                </div>
                                <div class="message-bubble">
                                    ${reply.message.replace(/\n/g, '<br>')}
                                </div>
                                <div class="message-time">
                                    ${timeHtml}
                                </div>
                            </div>
                        </div>
                    `;

                        chatMessages.append(messageHtml);

                        // Always scroll to bottom when new message is added
                        setTimeout(function () {
                            scrollToBottom();
                        }, 100);

                        return true;
                    }

                    // Function to load new replies
                    function loadNewReplies() {
                        if (isPolling) return;

                        isPolling = true;

                        $.ajax({
                            url: '{{ route("admin.tickets.get-replies", $ticket) }}',
                            method: 'GET',
                            data: {
                                last_reply_id: lastReplyId
                            },
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            success: function (response) {
                                if (response.status === 'success' && response.replies && response.replies.length > 0) {
                                    let hasNewMessages = false;

                                    response.replies.forEach(function (reply) {
                                        if (addReplyToChat(reply)) {
                                            hasNewMessages = true;
                                            if (reply.id > lastReplyId) {
                                                lastReplyId = reply.id;
                                            }
                                        }
                                    });

                                    // Auto scroll to bottom if there are new messages
                                    if (hasNewMessages) {
                                        setTimeout(function () {
                                            scrollToBottom();
                                        }, 200);
                                    }

                                    // Update read status for ALL admin messages (client may have read them)
                                    if (response.all_admin_replies) {
                                        response.all_admin_replies.forEach(function (adminReply) {
                                            const messageElement = $(`[data-reply-id="${adminReply.id}"]`);
                                            if (messageElement.length > 0) {
                                                const timeElement = messageElement.find('.message-time');
                                                if (adminReply.read_at) {
                                                    timeElement.html('<span class="text-success"><i class="ti ti-check-double me-1"></i>Đã đọc</span>');
                                                } else {
                                                    timeElement.html('<span class="text-muted">Vừa gửi xong</span>');
                                                }
                                            }
                                        });
                                    }

                                    // Update ticket status if changed
                                    if (response.ticket_status) {
                                        // Update status badge
                                        const statusMap = {
                                            'open': { name: 'Mở', color: 'primary' },
                                            'in_progress': { name: 'Đang xử lý', color: 'info' },
                                            'resolved': { name: 'Đã giải quyết', color: 'success' },
                                            'closed': { name: 'Đã đóng', color: 'secondary' }
                                        };

                                        if (statusMap[response.ticket_status]) {
                                            $('#statusBadge').removeClass().addClass('status-badge');
                                            $('#statusBadge').text(statusMap[response.ticket_status].name);
                                        }
                                    }

                                    // Update ticket priority if changed
                                    if (response.ticket_priority) {
                                        // Update priority badge
                                        const priorityMap = {
                                            'low': { name: 'Thấp', color: 'info' },
                                            'normal': { name: 'Bình thường', color: 'warning' },
                                            'high': { name: 'Cao', color: 'danger' },
                                            'urgent': { name: 'Khẩn cấp', color: 'dark' }
                                        };

                                        if (priorityMap[response.ticket_priority]) {
                                            $('#priorityBadge').removeClass().addClass('status-badge');
                                            $('#priorityBadge').text(priorityMap[response.ticket_priority].name);
                                        }
                                    }
                                }
                            },
                            error: function (xhr) {
                                // Silent fail - don't show error for polling
                                console.error('Error loading replies:', xhr);
                            },
                            complete: function () {
                                isPolling = false;
                            }
                        });
                    }

                    // Start polling every 5 seconds
                    function startPolling() {
                        if (pollInterval) {
                            clearInterval(pollInterval);
                        }
                        pollInterval = setInterval(loadNewReplies, 5000);
                    }

                    // Stop polling
                    function stopPolling() {
                        if (pollInterval) {
                            clearInterval(pollInterval);
                            pollInterval = null;
                        }
                    }

                    // Start polling when page loads
                    startPolling();

                    // Stop polling when page is hidden (tab not active)
                    document.addEventListener('visibilitychange', function () {
                        if (document.hidden) {
                            stopPolling();
                        } else {
                            startPolling();
                            // Load immediately when tab becomes visible
                            loadNewReplies();
                        }
                    });

                    // Submit form
                    chatForm.on('submit', function (e) {
                        e.preventDefault();
                        const message = chatMessage.val().trim();

                        if (!message) {
                            return;
                        }

                        chatSendBtn.prop('disabled', true);
                        chatSendBtn.html('<span class="spinner-border spinner-border-sm"></span>');

                        $.ajax({
                            url: '{{ route("admin.tickets.reply", $ticket) }}',
                            method: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                message: message
                            },
                            success: function (response) {
                                if (response.status === 'success') {
                                    const reply = response.reply;

                                    // Update lastReplyId
                                    if (reply.id > lastReplyId) {
                                        lastReplyId = reply.id;
                                    }

                                    // Add reply to chat
                                    addReplyToChat(reply);

                                    chatMessage.val('');
                                    autoResizeTextarea();
                                    scrollToBottom();

                                    quyetcoder2k3Toast.show('success', 'Thành công', response.message || 'Đã gửi tin nhắn');
                                }
                            },
                            error: function (xhr) {
                                const errorMsg = xhr.responseJSON?.message || 'Đã xảy ra lỗi';
                                quyetcoder2k3Toast.show('error', 'Lỗi', errorMsg);
                            },
                            complete: function () {
                                chatSendBtn.prop('disabled', false);
                                chatSendBtn.html('<i class="ti ti-send"></i>');
                            }
                        });
                    });

                    // Enter to send (Shift+Enter for new line, Ctrl/Cmd+Enter to send)
                    chatMessage.on('keydown', function (e) {
                        // Ctrl+Enter or Cmd+Enter to send
                        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                            e.preventDefault();
                            chatForm.submit();
                            return;
                        }
                        // Enter to send (Shift+Enter for new line)
                        if (e.key === 'Enter' && !e.shiftKey) {
                            e.preventDefault();
                            chatForm.submit();
                        }
                    });

                    // Quick Replies functionality
                    let quickReplies = [];
                    let editingQuickReplyId = null;

                    // Auto-detect and insert quick reply command
                    chatMessage.on('keydown', function (e) {
                        // Only process if Space or Enter is pressed (but not Ctrl+Enter or Shift+Enter)
                        if (e.key === ' ' || (e.key === 'Enter' && !e.ctrlKey && !e.metaKey && !e.shiftKey)) {
                            const value = $(this).val();
                            const cursorPos = this.selectionStart;

                            // Get text before cursor
                            const textBeforeCursor = value.substring(0, cursorPos);

                            // Check if there's a command pattern (starts with / and ends with space or at cursor)
                            const commandMatch = textBeforeCursor.match(/(\s|^)(\/[a-zA-Z0-9_]+)(\s|$)/);

                            if (commandMatch && quickReplies.length > 0) {
                                const command = commandMatch[2];
                                const quickReply = quickReplies.find(r => r.command === command);

                                if (quickReply) {
                                    e.preventDefault();

                                    // Get text after cursor
                                    const textAfterCursor = value.substring(cursorPos);

                                    // Replace command with quick reply content
                                    const beforeCommand = textBeforeCursor.substring(0, textBeforeCursor.lastIndexOf(command));
                                    const afterCommand = textAfterCursor;

                                    // Build final content
                                    let finalContent = quickReply.content;
                                    if (afterCommand.trim()) {
                                        finalContent = quickReply.content + (quickReply.content.endsWith('\n') ? '' : '\n') + afterCommand;
                                    }

                                    const newValue = beforeCommand + finalContent;
                                    $(this).val(newValue);

                                    // Set cursor position after inserted content
                                    const newCursorPos = beforeCommand.length + quickReply.content.length;
                                    this.setSelectionRange(newCursorPos, newCursorPos);

                                    // Trigger resize
                                    $(this).trigger('input');

                                    // Show notification
                                    if (typeof Toast !== 'undefined') {
                                        Toast.fire({ icon: 'success', title: 'Đã chèn quick reply', message: 'Lệnh: ' + command });
                                    }

                                    return false;
                                }
                            }
                        }
                    });

                    // Load quick replies
                    function loadQuickReplies() {
                        $.ajax({
                            url: '{{ route("admin.quick-replies.index") }}',
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            success: function (response) {
                                if (response.status === 'success') {
                                    quickReplies = response.quick_replies || [];
                                    renderQuickRepliesList();
                                }
                            },
                            error: function () {
                                console.error('Error loading quick replies');
                            }
                        });
                    }

                    // Render quick replies list
                    function renderQuickRepliesList() {
                        const listContainer = $('#quickRepliesList');

                        if (quickReplies.length === 0) {
                            listContainer.html(`
                            <div class="alert alert-info d-flex align-items-center mb-0">
                                <i class="ti ti-info-circle me-2"></i>
                                <span>Chưa có câu trả lời nhanh nào. Hãy thêm mới bên dưới.</span>
                            </div>
                        `);
                            return;
                        }

                        let html = '<div class="list-group">';
                        quickReplies.forEach(function (reply) {
                            html += `
                            <div class="list-group-item d-flex justify-content-between align-items-center" data-reply-id="${reply.id}">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold text-primary">${reply.command}</div>
                                    <div class="text-muted small mt-1">${reply.content.substring(0, 100)}${reply.content.length > 100 ? '...' : ''}</div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary use-quick-reply" data-command="${reply.command}" data-content="${reply.content.replace(/"/g, '&quot;')}">
                                        <i class="ti ti-cursor-text me-1"></i>Dùng
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-warning edit-quick-reply" data-id="${reply.id}">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-quick-reply" data-id="${reply.id}">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        });
                        html += '</div>';
                        listContainer.html(html);
                    }

                    // Load quick replies on page load
                    loadQuickReplies();

                    // Emoji Picker functionality
                    const emojis = [
                        // Smileys & People
                        '😀', '😃', '😄', '😁', '😆', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃',
                        '😉', '😌', '😍', '🥰', '😘', '😗', '😙', '😚', '😋', '😛', '😝', '😜',
                        '🤪', '🤨', '🧐', '🤓', '😎', '🤩', '🥳', '😏', '😒', '😞', '😔', '😟',
                        '😕', '🙁', '☹️', '😣', '😖', '😫', '😩', '🥺', '😢', '😭', '😤', '😠',
                        '😡', '🤬', '🤯', '😳', '🥵', '🥶', '😱', '😨', '😰', '😥', '😓', '🤗',
                        '🤔', '🤭', '🤫', '🤥', '😶', '😐', '😑', '😬', '🙄', '😯', '😦', '😧',
                        '😮', '😲', '🥱', '😴', '🤤', '😪', '😵', '🤐', '🥴', '🤢', '🤮', '🤧',
                        '😷', '🤒', '🤕', '🤑', '🤠', '😈', '👿', '👹', '👺', '🤡', '💩', '👻',
                        '💀', '☠️', '👽', '👾', '🤖', '🎃', '😺', '😸', '😹', '😻', '😼', '😽',
                        '🙀', '😿', '😾',
                        // Gestures
                        '👍', '👎', '👊', '✊', '🤛', '🤜', '🤞', '✌️', '🤟', '🤘', '👌', '🤏',
                        '👈', '👉', '👆', '👇', '☝️', '👋', '🤚', '🖐', '✋', '🖖', '👏', '🙌',
                        '🤲', '🤝', '🙏', '✍️', '💪', '🦾', '🦿', '🦵', '🦶', '👂', '🦻', '👃',
                        '🧠', '🦷', '🦴', '👀', '👁️', '👅', '👄', '💋',
                        // Hearts
                        '💘', '💝', '💖', '💗', '💓', '💞', '💕', '💟', '❣️', '💔', '❤️', '🧡',
                        '💛', '💚', '💙', '💜', '🖤', '🤍', '🤎', '💯', '💢', '💥', '💫', '💦',
                        '💨', '🕳️', '💣', '💬', '👁️‍🗨️', '🗨️', '🗯️', '💭', '💤',
                        // Animals & Nature
                        '🐶', '🐱', '🐭', '🐹', '🐰', '🦊', '🐻', '🐼', '🐨', '🐯', '🦁', '🐮',
                        '🐷', '🐽', '🐸', '🐵', '🙈', '🙉', '🙊', '🐒', '🐔', '🐧', '🐦', '🐤',
                        '🐣', '🐥', '🦆', '🦅', '🦉', '🦇', '🐺', '🐗', '🐴', '🦄', '🐝', '🐛',
                        '🦋', '🐌', '🐞', '🐜', '🦟', '🦗', '🕷️', '🕸️', '🦂', '🐢', '🐍', '🦎',
                        '🦖', '🦕', '🐙', '🦑', '🦐', '🦞', '🦀', '🐡', '🐠', '🐟', '🐬', '🐳',
                        '🐋', '🦈', '🐊', '🐅', '🐆', '🦓', '🦍', '🦧', '🐘', '🦛', '🦏', '🐪',
                        '🐫', '🦒', '🦘', '🦬', '🐃', '🐂', '🐄', '🐎', '🐖', '🐏', '🐑', '🦙',
                        '🐐', '🦌', '🐕', '🐩', '🦮', '🐈', '🐓', '🦃', '🦤', '🦚', '🦜', '🦢',
                        '🦩', '🕊️', '🐇', '🦝', '🦨', '🦡', '🦫', '🦦', '🦥', '🐁', '🐀', '🐿️',
                        '🌲', '🌳', '🌴', '🌵', '🌾', '🌿', '☘️', '🍀', '🍁', '🍂', '🍃', '🌺',
                        '🌻', '🌹', '🌷', '🌼', '🌸', '💐', '🌾', '🌱', '🌿', '🍃', '🍂', '🍁',
                        '🍄', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰', '🌰',
                        // Food & Drink
                        '🍎', '🍊', '🍋', '🍌', '🍉', '🍇', '🍓', '🍈', '🍒', '🍑', '🥭', '🍍',
                        '🥥', '🥝', '🍅', '🍆', '🥑', '🥦', '🥬', '🥒', '🌶️', '🌽', '🥕', '🥔',
                        '🍠', '🥐', '🥯', '🍞', '🥖', '🥨', '🧀', '🥚', '🍳', '🥞', '🥓', '🥩',
                        '🍗', '🍖', '🦴', '🌭', '🍔', '🍟', '🍕', '🥪', '🥙', '🌮', '🌯', '🥗',
                        '🥘', '🥫', '🍝', '🍜', '🍲', '🍛', '🍣', '🍱', '🥟', '🦪', '🍤', '🍙',
                        '🍚', '🍘', '🍥', '🥠', '🥮', '🍢', '🍡', '🍧', '🍨', '🍦', '🥧', '🍰',
                        '🎂', '🍮', '🍭', '🍬', '🍫', '🍿', '🍩', '🍪', '🌰', '🥜', '🍯', '🥛',
                        '🍼', '☕', '🍵', '🥤', '🍶', '🍺', '🍻', '🥂', '🍷', '🥃', '🍸', '🍹',
                        '🍾', '🧃', '🧉', '🧊',
                        // Activities
                        '⚽', '🏀', '🏈', '⚾', '🥎', '🎾', '🏐', '🏉', '🥏', '🎱', '🏓', '🏸',
                        '🥅', '🏒', '🏑', '🥍', '🏏', '🥊', '🤿', '⛳', '🏹', '🎣', '🥋', '🛹',
                        '🛷', '⛸️', '🥌', '🎿', '⛷️', '🏂', '🏋️', '🤼', '🤸', '🤺', '⛹️', '🤾',
                        '🏌️', '🏇', '🧘', '🏄', '🏊', '🤽', '🚣', '🧗', '🚵', '🚴', '🏆', '🥇',
                        '🥈', '🥉', '🏅', '🎖️', '🏵️', '🎗️', '🎫', '🎟️', '🎪', '🤹', '🎭', '🩰',
                        '🎨', '🎬', '🎤', '🎧', '🎼', '🎹', '🥁', '🎷', '🎺', '🎸', '🪕', '🎻',
                        '🎲', '♟️', '🎯', '🎳', '🎮', '🎰', '🧩',
                        // Travel & Places
                        '🚗', '🚕', '🚙', '🚌', '🚎', '🏎️', '🚓', '🚑', '🚒', '🚐', '🚚', '🚛',
                        '🚜', '🛴', '🚲', '🛵', '🏍️', '🛺', '🚨', '🚔', '🚍', '🚘', '🚖', '🚡',
                        '🚠', '🚟', '🚃', '🚋', '🚞', '🚝', '🚄', '🚅', '🚈', '🚂', '🚆', '🚇',
                        '🚊', '🚉', '✈️', '🛫', '🛬', '🛩️', '💺', '🚁', '🚟', '🚡', '🚀', '🛸',
                        '🚤', '🛥️', '🛳️', '⛴️', '🚢', '⚓', '⛽', '🚧', '🚦', '🚥', '🗺️', '🗿',
                        '🗽', '🗼', '🏰', '🏯', '🏟️', '🎡', '🎢', '🎠', '⛲', '⛱️', '🏖️', '🏝️',
                        '🏜️', '🌋', '⛰️', '🏔️', '🗻', '🏕️', '⛺', '🏠', '🏡', '🏘️', '🏚️', '🏗️',
                        '🏭', '🏢', '🏬', '🏣', '🏤', '🏥', '🏦', '🏨', '🏪', '🏫', '🏩', '💒',
                        '🏛️', '⛪', '🕌', '🕍', '🕋', '⛩️', '🛤️', '🛣️', '🗾', '🎑', '🏞️', '🌅',
                        '🌄', '🌠', '🎇', '🎆', '🌇', '🌆', '🏙️', '🌃', '🌌', '🌉', '🌁',
                        // Objects
                        '⌚', '📱', '📲', '💻', '⌨️', '🖥️', '🖨️', '🖱️', '🖲️', '🕹️', '🗜️', '💾',
                        '💿', '📀', '📼', '📷', '📸', '📹', '🎥', '📽️', '🎞️', '📞', '☎️', '📟',
                        '📠', '📺', '📻', '🎙️', '🎚️', '🎛️', '⏱️', '⏲️', '⏰', '🕰️', '⌛', '⏳',
                        '📡', '🔋', '🔌', '💡', '🔦', '🕯️', '🧯', '🛢️', '💸', '💵', '💴', '💶',
                        '💷', '💰', '💳', '💎', '⚖️', '🧰', '🔧', '🔨', '⚒️', '🛠️', '⛏️', '🔩',
                        '⚙️', '🧱', '⛓️', '🧲', '🔫', '💣', '🧨', '🔪', '🗡️', '⚔️', '🛡️', '🚬',
                        '⚰️', '⚱️', '🏺', '🔮', '📿', '🧿', '💈', '⚗️', '🔭', '🔬', '🕳️', '🩹',
                        '🩺', '💊', '💉', '🧬', '🦠', '🧫', '🧪', '🌡️', '🧹', '🧺', '🧻', '🚽',
                        '🚿', '🛁', '🛀', '🧼', '🧽', '🧴', '🛎️', '🔑', '🗝️', '🚪', '🪑', '🛋️',
                        '🛏️', '🛌', '🧸', '🖼️', '🛍️', '🛒', '🎁', '🎈', '🎏', '🎀', '🪄', '🪅',
                        '🪆', '🎊', '🎉', '🎎', '🏮', '🎐', '🧧', '✉️', '📩', '📨', '📧', '💌',
                        '📥', '📤', '📦', '🏷️', '📪', '📫', '📬', '📭', '📮', '📯', '📜', '📃',
                        '📄', '📑', '🧾', '📊', '📈', '📉', '🗒️', '🗓️', '📆', '📅', '🗑️', '📇',
                        '🗃️', '🗳️', '🗄️', '📋', '📁', '📂', '🗂️', '🗞️', '📰', '📓', '📔', '📒',
                        '📕', '📗', '📘', '📙', '📚', '📖', '🔖', '🧷', '🔗', '📎', '🖇️', '📐',
                        '📏', '🧮', '📌', '📍', '✂️', '🖊️', '🖋️', '✒️', '🖌️', '🖍️', '📝', '✏️',
                        '🔍', '🔎', '🔏', '🔐', '🔒', '🔓',
                        // Symbols
                        '❤️', '🧡', '💛', '💚', '💙', '💜', '🖤', '🤍', '🤎', '💔', '❣️', '💕',
                        '💞', '💓', '💗', '💖', '💘', '💝', '💟', '☮️', '✝️', '☪️', '🕉️', '☸️',
                        '✡️', '🔯', '🕎', '☯️', '☦️', '🛐', '⛎', '♈', '♉', '♊', '♋', '♌',
                        '♍', '♎', '♏', '♐', '♑', '♒', '♓', '🆔', '⚛️', '🉑', '☢️', '☣️',
                        '📴', '📳', '🈶', '🈚', '🈸', '🈺', '🈷️', '✴️', '🆚', '💮', '🉐', '㊙️',
                        '㊗️', '🈴', '🈵', '🈹', '🈲', '🅰️', '🅱️', '🆎', '🆑', '🅾️', '🆘', '❌',
                        '⭕', '🛑', '⛔', '📛', '🚫', '💯', '💢', '♨️', '🚷', '🚯', '🚳', '🚱',
                        '🔞', '📵', '🚭', '❗', '❓', '❕', '❔', '‼️', '⁉️', '🔅', '🔆', '〽️',
                        '⚠️', '🚸', '🔱', '⚜️', '🔰', '♻️', '✅', '🈯', '💹', '❇️', '✳️', '❎',
                        '🌐', '💠', 'Ⓜ️', '🌀', '💤', '🏧', '🚾', '♿', '🅿️', '🈳', '🈂️', '🛂',
                        '🛃', '🛄', '🛅', '🚹', '🚺', '🚼', '🚻', '🚮', '🎦', '📶', '🈁', '🔣',
                        'ℹ️', '🔤', '🔡', '🔠', '🔢', '🔟', '🔢', '🔢', '🔢', '🔢', '🔢', '🔢',
                        '#️⃣', '*️⃣', '0️⃣', '1️⃣', '2️⃣', '3️⃣', '4️⃣', '5️⃣', '6️⃣', '7️⃣', '8️⃣', '9️⃣',
                        '🔟', '🔠', '🔡', '🔤', '🔣', '🆎', '🆑', '🆒', '🆓', 'ℹ️', '🆔', 'Ⓜ️',
                        '🆕', '🆖', '🅾️', '🆗', '🅿️', '🆘', '🆙', '🆚', '🈁', '🈂️', '🈷️', '🈶',
                        '🈯', '🉐', '🈹', '🈲', '🉑', '🈸', '🈴', '🈳', '㊗️', '㊙️', '🈺', '🈵',
                        '🔴', '🟠', '🟡', '🟢', '🔵', '🟣', '⚫', '⚪', '🟤', '🔶', '🔷', '🔸',
                        '🔹', '🔺', '🔻', '💠', '🔘', '🔳', '🔲', '▪️', '▫️', '◾', '◽', '◼️',
                        '◻️', '🟥', '🟧', '🟨', '🟩', '🟦', '🟪', '⬛', '⬜', '🟫', '🔈', '🔇',
                        '🔉', '🔊', '🔔', '🔕', '📣', '📢', '💬', '💭', '🗯️', '♠️', '♥️', '♦️',
                        '♣️', '🃏', '🎴', '🀄', '🕐', '🕑', '🕒', '🕓', '🕔', '🕕', '🕖', '🕗',
                        '🕘', '🕙', '🕚', '🕛', '🕜', '🕝', '🕞', '🕟', '🕠', '🕡', '🕢', '🕣',
                        '🕤', '🕥', '🕦', '🕧'
                    ];

                    // Initialize emoji picker
                    function initEmojiPicker() {
                        const emojiGrid = $('#emojiGrid');
                        emojiGrid.empty();
                        emojis.forEach(function (emoji) {
                            const emojiItem = $('<div>').addClass('emoji-item').text(emoji);
                            emojiItem.on('click', function () {
                                const cursorPos = chatMessage[0].selectionStart;
                                const textBefore = chatMessage.val().substring(0, cursorPos);
                                const textAfter = chatMessage.val().substring(cursorPos);
                                chatMessage.val(textBefore + emoji + textAfter);
                                chatMessage[0].setSelectionRange(cursorPos + emoji.length, cursorPos + emoji.length);
                                chatMessage.focus();
                                autoResizeTextarea();
                            });
                            emojiGrid.append(emojiItem);
                        });
                    }

                    // Toggle emoji picker
                    $('#emojiPickerBtn').on('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const container = $('#emojiPickerContainer');
                        container.toggleClass('show');
                    });

                    // Close emoji picker when clicking outside
                    $(document).on('click', function (e) {
                        if (!$(e.target).closest('#emojiPickerBtn, #emojiPickerContainer').length) {
                            $('#emojiPickerContainer').removeClass('show');
                        }
                    });

                    // Initialize emoji picker on page load
                    initEmojiPicker();

                    // Open modal and load quick replies
                    $(document).on('click', '#quickRepliesBtn', function (e) {
                        e.preventDefault();
                        const modal = new bootstrap.Modal(document.getElementById('quickRepliesModal'));
                        modal.show();
                        loadQuickReplies();
                    });

                    // Show add form
                    $('#addQuickReplyBtn').on('click', function () {
                        editingQuickReplyId = null;
                        $('#quickReplyFormTitle').text('Thêm câu trả lời nhanh');
                        $('#quickReplyForm')[0].reset();
                        $('#quickReplyId').val('');
                        $('#quickReplyFormContainer').slideDown();
                    });

                    // Cancel form
                    $('#cancelQuickReplyBtn').on('click', function () {
                        $('#quickReplyFormContainer').slideUp();
                        editingQuickReplyId = null;
                    });

                    // Use quick reply
                    $(document).on('click', '.use-quick-reply', function () {
                        const content = $(this).data('content');
                        chatMessage.val(content);
                        autoResizeTextarea();
                        const modal = bootstrap.Modal.getInstance(document.getElementById('quickRepliesModal'));
                        if (modal) {
                            modal.hide();
                        }
                        chatMessage.focus();
                    });

                    // Edit quick reply
                    $(document).on('click', '.edit-quick-reply', function () {
                        const id = $(this).data('id');
                        const reply = quickReplies.find(r => r.id == id);

                        if (reply) {
                            editingQuickReplyId = id;
                            $('#quickReplyFormTitle').text('Sửa câu trả lời nhanh');
                            $('#quickReplyId').val(reply.id);
                            $('#quickReplyCommand').val(reply.command);
                            $('#quickReplyContent').val(reply.content);
                            $('#quickReplyFormContainer').slideDown();
                        }
                    });

                    // Delete quick reply
                    $(document).on('click', '.delete-quick-reply', function () {
                        const id = $(this).data('id');
                        const reply = quickReplies.find(r => r.id == id);

                        if (reply && confirm('Bạn có chắc chắn muốn xóa câu trả lời nhanh "' + reply.command + '"?')) {
                            $.ajax({
                                url: '{{ route("admin.quick-replies.destroy", ":id") }}'.replace(':id', id),
                                method: 'DELETE',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                success: function (response) {
                                    if (response.status === 'success') {
                                        loadQuickReplies();
                                        if (typeof Toast !== 'undefined') {
                                            Toast.fire({ icon: 'success', title: 'Thành công', message: 'Đã xóa câu trả lời nhanh' });
                                        }
                                    }
                                },
                                error: function () {
                                    if (typeof Toast !== 'undefined') {
                                        Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Không thể xóa câu trả lời nhanh' });
                                    }
                                }
                            });
                        }
                    });

                    // Submit quick reply form
                    $('#quickReplyForm').on('submit', function (e) {
                        e.preventDefault();

                        const formData = {
                            command: $('#quickReplyCommand').val().trim(),
                            content: $('#quickReplyContent').val().trim(),
                            _token: '{{ csrf_token() }}'
                        };

                        if (editingQuickReplyId) {
                            formData.id = editingQuickReplyId;
                            var url = '{{ route("admin.quick-replies.update", ":id") }}'.replace(':id', editingQuickReplyId);
                            var method = 'PUT';
                        } else {
                            var url = '{{ route("admin.quick-replies.store") }}';
                            var method = 'POST';
                        }

                        $.ajax({
                            url: url,
                            method: method,
                            data: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            success: function (response) {
                                if (response.status === 'success') {
                                    loadQuickReplies();
                                    $('#quickReplyFormContainer').slideUp();
                                    $('#quickReplyForm')[0].reset();
                                    editingQuickReplyId = null;
                                    if (typeof Toast !== 'undefined') {
                                        Toast.fire({ icon: 'success', title: 'Thành công', message: response.message || 'Đã lưu câu trả lời nhanh' });
                                    }
                                }
                            },
                            error: function (xhr) {
                                const errorMsg = xhr.responseJSON?.message || 'Không thể lưu câu trả lời nhanh';
                                if (typeof Toast !== 'undefined') {
                                    Toast.fire({ icon: 'error', title: 'Lỗi', message: errorMsg });
                                }
                            }
                        });
                    });

                    // Delete ticket handler
                    $('.delete-ticket-btn').on('click', function () {
                        const ticketId = $(this).data('ticket-id');
                        const ticketNumber = $(this).data('ticket-number');
                        const btn = $(this);

                        if (!window.confirm('Xác nhận xóa ticket?\nBạn có chắc chắn muốn xóa ticket #' + ticketNumber + '? Hành động này không thể hoàn tác!')) return;

                        btn.prop('disabled', true);
                        const originalHtml = btn.html();
                        btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Đang xóa...');

                        const form = $('<form>', {
                            'method': 'POST',
                            'action': '{{ route("admin.tickets.destroy", ":id") }}'.replace(':id', ticketId)
                        });
                        form.append($('<input>', { 'type': 'hidden', 'name': '_method', 'value': 'DELETE' }));
                        form.append($('<input>', { 'type': 'hidden', 'name': '_token', 'value': '{{ csrf_token() }}' }));
                        $('body').append(form);

                        $.ajax({
                            url: form.attr('action'),
                            method: 'POST',
                            data: form.serialize(),
                            success: function (response) {
                                if (response.status === 'success') {
                                    quyetcoder2k3Toast.show('success', 'Thành công!', response.message);
                                    setTimeout(() => { window.location.href = '{{ route("admin.tickets.index") }}'; }, 1200);
                                } else {
                                    quyetcoder2k3Toast.show('error', 'Lỗi', response.message || 'Đã xảy ra lỗi');
                                    btn.prop('disabled', false);
                                    btn.html(originalHtml);
                                }
                            },
                            error: function (xhr) {
                                quyetcoder2k3Toast.show('error', 'Lỗi', xhr.responseJSON?.message || 'Đã xảy ra lỗi khi xóa ticket');
                                btn.prop('disabled', false);
                                btn.html(originalHtml);
                            },
                            complete: function () { form.remove(); }
                        });
                    });

                    // Update Status Form
                    $('#updateStatusForm').on('submit', function (e) {
                        e.preventDefault();
                        const form = $(this);
                        const updateBtn = $('#updateStatusBtn');
                        const btnText = updateBtn.find('.btn-text');
                        const spinner = updateBtn.find('.spinner-border');
                        const formData = form.serialize();

                        updateBtn.prop('disabled', true);
                        btnText.text('Đang cập nhật...');
                        spinner.removeClass('d-none');

                        $.ajax({
                            url: form.attr('action'),
                            method: 'POST',
                            data: formData,
                            success: function (response) {
                                if (response.status === 'success') {
                                    quyetcoder2k3Toast.show('success', 'Thành công!', response.message);

                                    const status = $('#ticket_status').val();
                                    const priority = $('#ticket_priority').val();
                                    const statusMap = {
                                        'open': 'Mở', 'in_progress': 'Đang xử lý',
                                        'resolved': 'Đã giải quyết', 'closed': 'Đã đóng'
                                    };
                                    const priorityMap = {
                                        'low': 'Thấp', 'normal': 'Bình thường',
                                        'high': 'Cao', 'urgent': 'Khẩn cấp'
                                    };
                                    if (statusMap[status]) $('#statusBadge').text(statusMap[status]);
                                    if (priorityMap[priority]) $('#priorityBadge').text(priorityMap[priority]);
                                } else {
                                    quyetcoder2k3Toast.show('error', 'Lỗi', response.message || 'Đã xảy ra lỗi');
                                }
                            },
                            error: function (xhr) {
                                const errors = xhr.responseJSON?.errors;
                                if (errors) {
                                    let errorMessage = 'Vui lòng kiểm tra lại thông tin: ';
                                    for (const key in errors) {
                                        if (errors.hasOwnProperty(key)) errorMessage += errors[key][0] + ' ';
                                    }
                                    quyetcoder2k3Toast.show('error', 'Lỗi xác thực!', errorMessage.trim());
                                } else {
                                    quyetcoder2k3Toast.show('error', 'Lỗi!', xhr.responseJSON?.message || 'Đã xảy ra lỗi khi cập nhật trạng thái.');
                                }
                            },
                            complete: function () {
                                updateBtn.prop('disabled', false);
                                btnText.text('Cập nhật');
                                spinner.addClass('d-none');
                            }
                        });
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initChat);
            } else {
                initChat();
            }
        })();
    </script>
@endpush