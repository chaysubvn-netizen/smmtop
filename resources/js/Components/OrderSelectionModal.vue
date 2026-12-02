<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { CloseOutlined } from '@ant-design/icons-vue';
import { i18n } from '../i18n';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:open', 'close']);

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const handleClose = () => {
    emit('update:open', false);
    emit('close');
};

const goTo = (url) => {
    handleClose();
    router.visit(url);
};
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="order-modal-backdrop" @click.self="handleClose">
            <div class="order-modal-card">
                <!-- Header with blue background matching screenshot -->
                <header class="modal-header">
                    <div class="header-left">
                        <div class="box-icon-wrap">
                            <!-- 3D/Isometric Box icon matching screenshot -->
                            <svg viewBox="0 0 24 24" class="header-cube-svg" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                <path d="m3.3 7 8.7 5 8.7-5" />
                                <path d="M12 22V12" />
                            </svg>
                        </div>
                        <h3 class="header-title">{{ tr('ĐƠN HÀNG CỦA BẠN', 'YOUR ORDERS') }}</h3>
                    </div>

                    <button type="button" class="btn-close" @click="handleClose" aria-label="Close">
                        <CloseOutlined />
                    </button>
                </header>

                <!-- Body with 2 options matching screenshot -->
                <div class="modal-body">
                    <!-- Option 1: Đơn hàng tăng tương tác -->
                    <button type="button" class="order-option-btn" @click="goTo('/client/orders')">
                        <div class="option-icon-wrap">
                            <!-- Globe icon matching screenshot -->
                            <svg viewBox="0 0 24 24" class="option-svg" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="2" y1="12" x2="22" y2="12" />
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                            </svg>
                        </div>
                        <span class="option-text">{{ tr('Đơn hàng tăng tương tác', 'Social media orders') }}</span>
                    </button>

                    <!-- Option 2: Đơn hàng tài khoản Premium -->
                    <button type="button" class="order-option-btn" @click="goTo('/client/product-orders')">
                        <div class="option-icon-wrap">
                            <!-- Crown icon matching screenshot -->
                            <svg viewBox="0 0 24 24" class="option-svg" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14v2H5v-2z" />
                            </svg>
                        </div>
                        <span class="option-text">{{ tr('Đơn hàng tài khoản Premium', 'Premium account orders') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.order-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    animation: fadeIn 0.18s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.order-modal-card {
    width: 100%;
    max-width: 440px;
    background: #ffffff;
    border-radius: 22px;
    box-shadow: 0 25px 70px rgba(15, 23, 42, 0.25);
    overflow: hidden;
    animation: zoomIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes zoomIn {
    from {
        opacity: 0;
        transform: scale(0.94) translateY(8px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Header matching screenshot */
.modal-header {
    background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.box-icon-wrap {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4f46e5;
    flex-shrink: 0;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
}

.header-cube-svg {
    width: 22px;
    height: 22px;
}

.header-title {
    margin: 0;
    color: #ffffff;
    font-size: 15.5px;
    font-weight: 800;
    letter-spacing: 0.5px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.btn-close {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.22);
    border: 0;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.15s ease;
}

.btn-close:hover {
    background: rgba(255, 255, 255, 0.36);
    transform: scale(1.05);
}

/* Body matching screenshot */
.modal-body {
    padding: 18px 18px 22px;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.order-option-btn {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border-radius: 16px;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    cursor: pointer;
    text-align: left;
    transition: all 0.18s ease;
}

.order-option-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.08);
}

.option-icon-wrap {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    background: #eff6ff;
    color: #3b82f6;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.18s ease;
}

.order-option-btn:hover .option-icon-wrap {
    background: #3b82f6;
    color: #ffffff;
}

.option-svg {
    width: 20px;
    height: 20px;
}

.option-text {
    font-size: 14.5px;
    font-weight: 700;
    color: #1e293b;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.order-option-btn:hover .option-text {
    color: #1d4ed8;
}
</style>

