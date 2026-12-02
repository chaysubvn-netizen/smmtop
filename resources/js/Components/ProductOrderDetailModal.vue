<script setup>
import { computed } from 'vue';
import { message } from 'ant-design-vue';
import {
    CloseOutlined,
    CustomerServiceOutlined,
    InfoCircleOutlined,
    UserOutlined,
} from '@ant-design/icons-vue';
import { i18n } from '../i18n';

const props = defineProps({
    order: {
        type: Object,
        default: () => ({}),
    },
    visible: {
        type: Boolean,
        default: true,
    },
    isStandalone: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const deliveryContent = computed(() => {
    if (props.order?.delivery_note) {
        return props.order.delivery_note;
    }
    if (props.order?.account_display_text) {
        return props.order.account_display_text;
    }
    if (props.order?.tut_content_plain) {
        return props.order.tut_content_plain;
    }
    return '';
});

const copyText = async (text, msg) => {
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
        message.success(msg || tr('Đã sao chép!', 'Copied!'));
    } catch {
        message.error(tr('Không thể sao chép!', 'Failed to copy!'));
    }
};

const handleClose = () => {
    emit('close');
};
</script>

<template>
    <Teleport to="body" :disabled="isStandalone">
        <div v-if="visible" class="detail-overlay" :class="{ 'is-standalone': isStandalone }" @click.self="handleClose">
            <div class="detail-card">
            <!-- Modal Header -->
            <header class="detail-header">
                <h2 class="header-title">{{ tr('CHI TIẾT ĐƠN HÀNG', 'ORDER DETAILS') }} #{{ order?.id }}</h2>
                <button type="button" class="btn-close" @click="handleClose" aria-label="Close">
                    <CloseOutlined />
                </button>
            </header>

            <div class="detail-body">
                <!-- Product info row -->
                <div class="product-banner">
                    <img
                        v-if="order?.product_image"
                        :src="order.product_image"
                        :alt="order.product_name"
                        class="product-icon"
                    />
                    <div v-else class="product-icon-fallback">
                        <span>{{ (order?.product_name || 'P').charAt(0) }}</span>
                    </div>

                    <div class="product-meta">
                        <h3 class="product-title">{{ order?.display_title || order?.product_name }}</h3>
                        <p v-if="order?.short_description" class="product-sub">
                            {{ order.short_description }}
                        </p>
                    </div>
                </div>

                <!-- Status pill -->
                <div class="status-row">
                    <span
                        class="status-pill"
                        :class="{
                            'is-completed': order?.status === 'completed',
                            'is-pending': order?.status === 'pending',
                            'is-cancelled': order?.status === 'cancelled',
                        }"
                    >
                        <span class="status-dot">●</span>
                        <span>
                            {{
                                order?.status === 'completed'
                                    ? tr('Đã hoàn thành', 'Completed')
                                    : order?.status === 'cancelled'
                                      ? tr('Đã hủy', 'Cancelled')
                                      : tr('Đang xử lý', 'Processing')
                            }}
                        </span>
                    </span>
                </div>

                <!-- Timeline stepper -->
                <div class="timeline-block">
                    <!-- Step 1: Created -->
                    <div class="timeline-step">
                        <div class="step-indicator">
                            <span class="step-dot dot-orange"></span>
                            <span class="step-line"></span>
                        </div>
                        <div class="step-content">
                            <h4 class="step-title">{{ tr('Đơn hàng đã được tạo', 'Order created') }}</h4>
                            <span class="step-time">{{ order?.created_at }}</span>
                        </div>
                    </div>

                    <!-- Step 2: Processing -->
                    <div class="timeline-step">
                        <div class="step-indicator">
                            <span class="step-dot dot-blue"></span>
                            <span v-if="order?.status === 'completed'" class="step-line"></span>
                        </div>
                        <div class="step-content">
                            <h4 class="step-title">{{ tr('Đang xử lý đơn hàng', 'Processing order') }}</h4>
                            <span class="step-time">{{ order?.processing_at || order?.created_at }}</span>
                        </div>
                    </div>

                    <!-- Step 3: Delivered (if completed) -->
                    <div v-if="order?.status === 'completed'" class="timeline-step">
                        <div class="step-indicator">
                            <span class="step-dot dot-green"></span>
                        </div>
                        <div class="step-content">
                            <h4 class="step-title">{{ tr('Đã giao hàng', 'Delivered') }}</h4>
                            <span class="step-time">{{ order?.completed_at || order?.processing_at }}</span>
                        </div>
                    </div>
                </div>

                <!-- Price row -->
                <div class="price-section">
                    <span class="price-label">{{ tr('Giá thanh toán', 'Payment amount') }}</span>
                    <strong class="price-val">{{ order?.total_price_formatted }}</strong>
                </div>

                <!-- Box 1: Thông tin bạn đã cung cấp (Image style) -->
                <div v-if="order?.contact_info" class="card-box provided-box">
                    <div class="card-box-header">
                        <UserOutlined class="box-icon icon-blue" />
                        <span class="box-title">{{ tr('Thông tin bạn đã cung cấp', 'Information you provided') }}</span>
                    </div>
                    <div class="provided-content">
                        <span class="provided-lead">{{ tr('Ghi chú', 'Note') }}:</span>
                        <strong class="provided-val">{{ order.contact_info }}</strong>
                    </div>
                </div>

                <!-- Box 2: Thông tin tài khoản (Image style with Copy button) -->
                <div class="card-box delivery-box">
                    <div class="card-box-header space-between">
                        <div class="box-header-left">
                            <InfoCircleOutlined class="box-icon icon-blue" />
                            <span class="box-title">{{ tr('Thông tin tài khoản:', 'Account information:') }}</span>
                        </div>
                        <button
                            v-if="deliveryContent"
                            type="button"
                            class="btn-copy-blue"
                            @click="copyText(deliveryContent, tr('Đã sao chép thông tin tài khoản!', 'Copied account information!'))"
                        >
                            Copy
                        </button>
                    </div>

                    <div v-if="deliveryContent" class="delivery-textarea-wrap">
                        <textarea
                            class="delivery-textarea"
                            readonly
                            :value="deliveryContent"
                            rows="6"
                        ></textarea>
                    </div>

                    <div v-else-if="order?.status === 'pending'" class="pending-info-box">
                        <p>
                            {{
                                tr(
                                    'Admin đang xử lý đơn hàng của bạn. Thông tin bàn giao sẽ xuất hiện tại đây khi hoàn tất.',
                                    'Admin is processing your order. Delivery details will appear here once ready.',
                                )
                            }}
                        </p>
                    </div>

                    <div v-else class="empty-info-box">
                        <p>{{ tr('Không có thông tin bàn giao cho đơn hàng này.', 'No delivery details available.') }}</p>
                    </div>
                </div>

                <!-- Box 3: HỖ TRỢ NHANH (Support Channels) -->
                <div class="support-section">
                    <div class="support-header">
                        <div class="support-icon-badge">
                            <CustomerServiceOutlined />
                        </div>
                        <span class="support-title">{{ tr('HỖ TRỢ NHANH', 'FAST SUPPORT') }}</span>
                    </div>

                    <div class="support-grid">
                        <!-- Telegram -->
                        <a
                            v-if="order?.support?.telegram_url"
                            :href="order.support.telegram_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="support-pill"
                        >
                            <div class="support-circle bg-tg">
                                <svg viewBox="0 0 24 24" class="svg-icon" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.75-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .37z"/>
                                </svg>
                            </div>
                            <div class="support-meta">
                                <strong class="support-name">Telegram</strong>
                                <span class="support-sub">{{ order.support.telegram_handle || '@quyetcoder2k3' }}</span>
                            </div>
                        </a>

                        <!-- Zalo -->
                        <a
                            v-if="order?.support?.zalo_url"
                            :href="order.support.zalo_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="support-pill"
                        >
                            <div class="support-circle bg-zalo">
                                <span class="zalo-text">Zalo</span>
                            </div>
                            <div class="support-meta">
                                <strong class="support-name">Zalo</strong>
                                <span class="support-sub">{{ order.support.zalo_sub || tr('Nhắn tin', 'Chat') }}</span>
                            </div>
                        </a>

                        <!-- Fanpage Messenger / Hotline -->
                        <a
                            v-if="order?.support?.facebook_url"
                            :href="order.support.facebook_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="support-pill"
                        >
                            <div class="support-circle bg-fb">
                                <svg viewBox="0 0 24 24" class="svg-icon" fill="currentColor">
                                    <path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.43 3.16 7.15V22l3.03-1.66c1.19.33 2.47.52 3.81.52 5.64 0 10-4.13 10-9.7S17.64 2 12 2zm1.05 13.06l-2.61-2.79-5.1 2.79 5.61-5.96 2.68 2.79 5.03-2.79-5.61 5.96z"/>
                                </svg>
                            </div>
                            <div class="support-meta">
                                <strong class="support-name">{{ order.support.facebook_title || 'Fanpage' }}</strong>
                                <span class="support-sub">{{ order.support.facebook_sub || 'Messenger' }}</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</Teleport>
</template>

<style scoped>
/* Overlay Backdrop */
.detail-overlay {
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px 14px;
    overflow-y: auto;
}

.detail-overlay.is-standalone {
    position: static;
    z-index: auto;
    background: transparent;
    backdrop-filter: none;
    padding: 0;
    display: block;
}

/* Modal Card */
.detail-card {
    width: 100%;
    max-width: 530px;
    background: #ffffff;
    border-radius: 24px;
    box-shadow: 0 25px 70px rgba(15, 23, 42, 0.22);
    overflow: hidden;
    margin: auto;
    position: relative;
    border: 1px solid rgba(226, 232, 240, 0.8);
    animation: popIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes popIn {
    from {
        opacity: 0;
        transform: scale(0.96) translateY(8px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Header */
.detail-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px 16px;
}

.header-title {
    margin: 0;
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: 0.3px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.btn-close {
    border: 0;
    background: transparent;
    color: #94a3b8;
    font-size: 15px;
    cursor: pointer;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.15s ease;
}

.btn-close:hover {
    background: #f1f5f9;
    color: #0f172a;
}

/* Body */
.detail-body {
    padding: 0 24px 26px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

/* Product banner */
.product-banner {
    display: flex;
    align-items: center;
    gap: 14px;
}

.product-icon {
    width: 60px;
    height: 60px;
    border-radius: 14px;
    object-fit: cover;
    background: #0f172a;
    flex-shrink: 0;
}

.product-icon-fallback {
    width: 60px;
    height: 60px;
    border-radius: 14px;
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 800;
    flex-shrink: 0;
}

.product-meta {
    flex: 1;
    min-width: 0;
}

.product-title {
    margin: 0 0 3px;
    font-size: 16.5px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.35;
}

.product-sub {
    margin: 0;
    font-size: 12.5px;
    color: #64748b;
    line-height: 1.45;
}

/* Status row */
.status-row {
    margin-top: -2px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 13px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
}

.status-pill.is-completed {
    background: #10b981;
    color: #ffffff;
}

.status-pill.is-pending {
    background: #2563eb;
    color: #ffffff;
}

.status-pill.is-cancelled {
    background: #ef4444;
    color: #ffffff;
}

.status-dot {
    font-size: 10px;
}

/* Timeline */
.timeline-block {
    display: flex;
    flex-direction: column;
    padding-left: 2px;
    margin: 4px 0 2px;
}

.timeline-step {
    display: flex;
    gap: 12px;
    min-height: 48px;
}

.timeline-step:last-child {
    min-height: auto;
}

.step-indicator {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 14px;
    flex-shrink: 0;
    padding-top: 3px;
}

.step-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
}

.step-dot.dot-orange {
    background: #f59e0b;
}

.step-dot.dot-blue {
    background: #3b82f6;
}

.step-dot.dot-green {
    background: #10b981;
}

.step-line {
    width: 2px;
    flex: 1;
    background: #e2e8f0;
    margin: 3px 0;
}

.step-content {
    display: flex;
    flex-direction: column;
    padding-bottom: 12px;
}

.step-title {
    margin: 0 0 2px;
    font-size: 13.5px;
    font-weight: 800;
    color: #0f172a;
}

.step-time {
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
}

/* Price */
.price-section {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.price-label {
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
}

.price-val {
    font-size: 19px;
    font-weight: 900;
    color: #2563eb;
    letter-spacing: -0.2px;
}

/* Card Boxes */
.card-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 14px 16px;
}

.card-box-header {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 8px;
}

.card-box-header.space-between {
    justify-content: space-between;
}

.box-header-left {
    display: flex;
    align-items: center;
    gap: 7px;
}

.box-icon {
    font-size: 14px;
}

.icon-blue {
    color: #3b82f6;
}

.box-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
}

/* Provided content */
.provided-content {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #334155;
}

.provided-lead {
    color: #64748b;
}

.provided-val {
    color: #0f172a;
    font-weight: 700;
}

/* Delivery Text Box */
.btn-copy-blue {
    border: 0;
    background: transparent;
    color: #2563eb;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
    transition: all 0.15s ease;
}

.btn-copy-blue:hover {
    background: #eff6ff;
    color: #1d4ed8;
}

.delivery-textarea-wrap {
    margin-top: 6px;
}

.delivery-textarea {
    width: 100%;
    min-height: 120px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    font-family: inherit;
    font-size: 13px;
    line-height: 1.6;
    color: #334155;
    resize: vertical;
    outline: none;
    box-sizing: border-box;
}

.delivery-textarea:focus {
    border-color: #93c5fd;
    background: #ffffff;
}

.pending-info-box,
.empty-info-box {
    padding: 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    color: #64748b;
    font-size: 12.5px;
    line-height: 1.5;
    margin-top: 4px;
}

.pending-info-box p,
.empty-info-box p {
    margin: 0;
}

/* Fast support */
.support-section {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 4px;
}

.support-header {
    display: flex;
    align-items: center;
    gap: 9px;
}

.support-icon-badge {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.support-title {
    font-size: 13.5px;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: #0f172a;
}

.support-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.support-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    transition: all 0.18s ease;
}

.support-pill:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
}

.support-circle {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #ffffff;
}

.bg-tg {
    background: #229ed9;
}

.bg-zalo {
    background: #0068ff;
}

.bg-fb {
    background: #0084ff;
}

.svg-icon {
    width: 18px;
    height: 18px;
}

.zalo-text {
    font-size: 10px;
    font-weight: 900;
    letter-spacing: -0.3px;
    font-family: sans-serif;
}

.support-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.support-name {
    color: #0f172a;
    font-size: 12.5px;
    font-weight: 800;
    line-height: 1.25;
}

.support-sub {
    color: #2563eb;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 500px) {
    .support-grid {
        grid-template-columns: 1fr;
    }

    .detail-card {
        border-radius: 18px;
    }

    .detail-header {
        padding: 16px 18px 12px;
    }

    .detail-body {
        padding: 0 18px 20px;
    }
}
</style>

