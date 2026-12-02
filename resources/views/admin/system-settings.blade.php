@extends('admin.layouts.app')

@section('title', 'Cài đặt hệ thống - Admin')

@push('styles')
    @include('admin.system-settings._styles')
@endpush

@section('content')
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">
                        <i class="ti ti-settings me-2"></i>Cài đặt hệ thống
                    </h4>
                    <p class="text-muted mb-0">Quản lý cấu hình website và hệ thống</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session('success'))
        <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3 alert-dismissible fade show"
            role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert bg-light-danger border border-1 border-dashed border-danger text-danger rounded-3 alert-dismissible fade show"
            role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Main Form -->
    <form id="systemSettingsForm" method="POST" action="{{ route('admin.system-settings.update') }}"
        enctype="multipart/form-data">
        @csrf

        <!-- Tabs Navigation -->
        <div class="card mb-4 shadow-sm">
            <div class="card-body p-3">
                <ul class="nav nav-pills mb-0 flex-wrap" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo"
                            type="button" role="tab">
                            <i class="ti ti-search me-2"></i>SEO & Thông tin
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="images-tab" data-bs-toggle="tab" data-bs-target="#images" type="button"
                            role="tab">
                            <i class="ti ti-photo me-2"></i>Logo & Hình ảnh
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button"
                            role="tab">
                            <i class="ti ti-share me-2"></i>SEO Mạng xã hội
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact"
                            type="button" role="tab">
                            <i class="ti ti-user me-2"></i>Thông tin liên hệ
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="recaptcha-tab" data-bs-toggle="tab" data-bs-target="#recaptcha"
                            type="button" role="tab">
                            <i class="ti ti-shield-check me-2"></i>reCAPTCHA
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="smtp-tab" data-bs-toggle="tab" data-bs-target="#smtp" type="button"
                            role="tab">
                            <i class="ti ti-mail me-2"></i>SMTP Mail
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="google-tab" data-bs-toggle="tab" data-bs-target="#google" type="button"
                            role="tab">
                            <i class="ti ti-brand-google me-2"></i>Google Login
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="zalo-tab" data-bs-toggle="tab" data-bs-target="#zalo" type="button"
                            role="tab">
                            <i class="ti ti-brand-zalo me-2"></i>Zalo Login
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="connection-tab" data-bs-toggle="tab" data-bs-target="#connection"
                            type="button" role="tab">
                            <i class="ti ti-plug me-2"></i>Kết nối
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="notification-tab" data-bs-toggle="tab" data-bs-target="#notification"
                            type="button" role="tab">
                            <i class="ti ti-bell me-2"></i>Thông báo hệ thống
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="telegram-template-tab" data-bs-toggle="tab"
                            data-bs-target="#telegram-template" type="button" role="tab">
                            <i class="ti ti-brand-telegram me-2"></i>Telegram Template
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security"
                            type="button" role="tab">
                            <i class="ti ti-shield-lock me-2"></i>Bảo mật
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="widget-tab" data-bs-toggle="tab" data-bs-target="#widget" type="button"
                            role="tab">
                            <i class="ti ti-layout me-2"></i>Widget
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="usd-rate-tab" data-bs-toggle="tab" data-bs-target="#usd-rate"
                            type="button" role="tab">
                            <i class="ti ti-currency-dollar me-2"></i>Tỉ giá USD API
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="notifications-group-tab" data-bs-toggle="tab"
                            data-bs-target="#notifications-group" type="button" role="tab">
                            <i class="ti ti-bell me-2"></i>Nhóm thông báo
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="custom-theme-tab" data-bs-toggle="tab" data-bs-target="#custom-theme"
                            type="button" role="tab">
                            <i class="ti ti-palette me-2"></i>Custom Giao diện
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="terms-tab" data-bs-toggle="tab" data-bs-target="#terms" type="button"
                            role="tab">
                            <i class="ti ti-file-text me-2"></i>Điều khoản website
                        </button>
                    </li>
                    @if($site->main_site)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="update-system-tab" data-bs-toggle="tab" data-bs-target="#update-system" type="button"
                            role="tab">
                            <i class="ti ti-refresh me-2"></i>Cập nhật hệ thống
                        </button>
                    </li>
                    @endif
                </ul>
            </div>
        </div>

        <!-- Tabs Content -->
        <div class="tab-content" id="settingsTabsContent">
            @include('admin.system-settings.partials.seo')
            @include('admin.system-settings.partials.images')
            @include('admin.system-settings.partials.social')
            @include('admin.system-settings.partials.contact')
            @include('admin.system-settings.partials.recaptcha')
            @include('admin.system-settings.partials.smtp')
            @include('admin.system-settings.partials.google')
            @include('admin.system-settings.partials.zalo')
            @include('admin.system-settings.partials.connection')
            @include('admin.system-settings.partials.notification')
            @include('admin.system-settings.partials.telegram-template')
            @include('admin.system-settings.partials.security')
            @include('admin.system-settings.partials.widget')
            @include('admin.system-settings.partials.usd-rate')
            @include('admin.system-settings.partials.notifications-group')
            @include('admin.system-settings.partials.custom-theme')
            @include('admin.system-settings.partials.terms')
            @if($site->main_site)
                @include('admin.system-settings.partials.update-system')
            @endif
        </div>

        <!-- Submit Button -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" onclick="location.reload()">
                                <i class="ti ti-refresh me-2"></i>Làm mới
                            </button>
                            <button type="submit" class="btn btn-primary btn-loading">
                                <i class="ti ti-device-floppy me-2"></i>Lưu cài đặt
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

@endsection

@push('scripts')
    @include('admin.system-settings._scripts')
@endpush
