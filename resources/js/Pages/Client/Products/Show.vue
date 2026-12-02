<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { message } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    LockOutlined,
    SafetyCertificateOutlined,
    ShoppingCartOutlined,
    StarOutlined,
    WalletOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../../Layouts/AppShell.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    category: {
        type: Object,
        default: () => ({}),
    },
    products: {
        type: Array,
        default: () => [],
    },
    defaultProductId: {
        type: Number,
        default: null,
    },
    user: {
        type: Object,
        default: () => ({}),
    },
    selectedCurrency: {
        type: Object,
        default: () => ({}),
    },
    paymentPinRequired: {
        type: Boolean,
        default: false,
    },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const selectedId = ref(props.defaultProductId || props.products?.[0]?.id);
const quantity = ref(1);
const contact = ref('');
const pin = ref('');
const pinModalOpen = ref(false);
const buying = ref(false);

const product = computed(
    () => props.products?.find((x) => x.id === selectedId.value) || props.products?.[0],
);

const unitPrice = computed(() => Number(product.value?.sale_price ?? product.value?.price ?? 0));
const total = computed(() => unitPrice.value * quantity.value);

const categoryLogo = computed(
    () => props.category?.icon || product.value?.image || props.products?.[0]?.image || '',
);

const stripHtml = (html) => {
    if (!html) return '';
    return String(html)
        .replace(/<[^>]*>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
};

const getPackageTitle = (item) => {
    return item?.duration_label || item?.name || '';
};

const getPackageSubtitle = (item) => {
    if (item?.short_description) return item.short_description;
    const plainDesc = stripHtml(item?.description);
    if (plainDesc) return plainDesc;
    if (item?.duration_label && item?.name && item.duration_label !== item.name) {
        return item.name;
    }
    return tr(
        `Nâng Cấp Chính Chủ ${props.category?.name || ''} + Bảo Hành Uy Tín`,
        `Official ${props.category?.name || ''} Package + Full Warranty`,
    );
};

const checkoutPrompt = computed(() => {
    if (product.value?.input_prompt) {
        return product.value.input_prompt;
    }
    if (product.value?.show_input === false) {
        return '';
    }
    return tr(
        'Nhập Tài Khoản / Email Cần Nâng Cấp Chính Chủ Hoặc Ghi Chú Đơn Hàng',
        'Enter Account / Email Needed for Upgrade or Order Notes',
    );
});

const money = (v) => {
    let value = Number(v || 0);
    const code = props.selectedCurrency?.code || 'VND';
    if (code !== 'VND') {
        value /= Number(props.selectedCurrency?.rate_to_vnd || 25000);
    }
    const symbolLeft = props.selectedCurrency?.symbol_left || '';
    const symbolRight = props.selectedCurrency?.symbol_right || (code === 'VND' ? 'đ' : '');
    const d = code === 'VND' ? 0 : Math.max(2, Number(props.selectedCurrency?.decimal_places || 2));

    const formatted = new Intl.NumberFormat(code === 'VND' ? 'vi-VN' : 'en-US', {
        minimumFractionDigits: value % 1 === 0 ? 0 : d,
        maximumFractionDigits: d,
    }).format(value);

    if (symbolLeft) {
        return `${symbolLeft}${formatted}`;
    }
    if (symbolRight) {
        return code === 'VND' ? `${formatted}${symbolRight}` : `${formatted} ${symbolRight}`;
    }
    return `${formatted} ${code}`;
};

watch(selectedId, () => {
    quantity.value = 1;
});

const maxQty = computed(() =>
    product.value?.delivery_type === 'auto'
        ? Math.min(50, Number(product.value.available_stock || 0))
        : 50,
);

const handleCheckoutClick = () => {
    if (!product.value) return;

    if (product.value.delivery_type === 'auto' && maxQty.value < 1) {
        message.error(tr('Gói sản phẩm này hiện đang tạm hết hàng.', 'This package is currently out of stock.'));
        return;
    }

    if (product.value.delivery_type !== 'auto' && product.value.show_input !== false && !contact.value.trim()) {
        message.warning(
            tr(
                'Vui lòng nhập thông tin tài khoản / liên hệ trước khi đặt hàng!',
                'Please enter your account / contact information before ordering!',
            ),
        );
        return;
    }

    if (props.paymentPinRequired) {
        pin.value = '';
        pinModalOpen.value = true;
        return;
    }

    submitOrder();
};

const submitOrder = async () => {
    if (props.paymentPinRequired && (!pin.value || pin.value.length < 6)) {
        message.warning(tr('Vui lòng nhập đủ mã PIN 6 chữ số.', 'Please enter your 6-digit payment PIN.'));
        return;
    }

    buying.value = true;
    try {
        const payload = {
            product_id: product.value.id,
            quantity: quantity.value,
            contact_info: contact.value.trim(),
        };
        if (props.paymentPinRequired) {
            payload.payment_pin = pin.value;
        }
        const { data } = await window.axios.post('/client/products/order', payload, {
            headers: { Accept: 'application/json' },
        });
        message.success(data.message || tr('Đặt hàng thành công!', 'Order placed successfully!'));
        pinModalOpen.value = false;
        router.visit('/client/product-orders');
    } catch (e) {
        const errors = e.response?.data?.errors;
        message.error(
            e.response?.data?.message ||
                (errors ? Object.values(errors).flat()[0] : null) ||
                tr('Không thể thực hiện giao dịch.', 'Unable to complete purchase.'),
        );
    } finally {
        buying.value = false;
    }
};
</script>

<template>
    <Head :title="category?.name || tr('Chi tiết sản phẩm', 'Product Details')" />
    <AppShell>
        <main class="pkg-page">
            <!-- Back Link -->
            <div class="top-nav">
                <button type="button" class="back-link-btn" @click="router.visit('/client/products')">
                    <ArrowLeftOutlined />
                    <span>{{ tr('Quay lại cửa hàng', 'Back to store') }}</span>
                </button>
            </div>

            <div v-if="!product" class="empty-box">
                <a-empty :description="tr('Chưa có gói sản phẩm trong danh mục này', 'No packages in this category')" />
            </div>

            <div v-else class="pkg-layout">
                <!-- Left Main Column: Category Brand Header + 2-Column Package Grid -->
                <section class="pkg-main">
                    <!-- Category Brand Header (Matches Reference Image) -->
                    <header class="brand-header">
                        <div class="brand-logo-box">
                            <img v-if="categoryLogo" :src="categoryLogo" :alt="category?.name" />
                            <ShoppingCartOutlined v-else />
                        </div>
                        <div class="brand-info">
                            <h1>{{ category?.name }}</h1>
                            <p>
                                {{
                                    category?.description ||
                                    tr(
                                        `Tài Khoản ${category?.name} Pro + Ultra`,
                                        `${category?.name} Pro + Ultra Accounts`,
                                    )
                                }}
                            </p>
                            <div class="brand-stars" aria-label="5 stars">
                                <StarOutlined v-for="n in 5" :key="n" class="star-ico" />
                            </div>
                        </div>
                    </header>

                    <!-- 2-Column Package Selection Grid (Matches Reference Image) -->
                    <div class="packages-grid">
                        <div
                            v-for="item in products"
                            :key="item.id"
                            class="pkg-card"
                            :class="{ 'is-selected': selectedId === item.id }"
                            role="button"
                            tabindex="0"
                            @click="selectedId = item.id"
                        >
                            <!-- Blue top-right corner checkmark ribbon when selected -->
                            <div v-if="selectedId === item.id" class="pkg-check-ribbon" aria-hidden="true">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </div>

                            <div class="pkg-card-inner">
                                <div class="pkg-icon-box">
                                    <img
                                        v-if="item.image || category?.icon"
                                        :src="item.image || category?.icon"
                                        :alt="item.name"
                                    />
                                    <ShoppingCartOutlined v-else />
                                </div>

                                <div class="pkg-content">
                                    <div class="pkg-top-row">
                                        <span class="pkg-duration">{{ getPackageTitle(item) }}</span>
                                        <div class="pkg-price-wrap">
                                            <del v-if="item.sale_price" class="pkg-old-price">
                                                {{ money(item.price) }}
                                            </del>
                                            <strong class="pkg-price">
                                                {{ money(item.sale_price ?? item.price) }}
                                            </strong>
                                        </div>
                                    </div>

                                    <p class="pkg-desc">
                                        {{ getPackageSubtitle(item) }}
                                    </p>

                                    <div class="pkg-badges">
                                        <span class="pkg-pill pill-instant">
                                            {{ tr('Giao ngay', 'Instant') }}
                                        </span>
                                        <span v-if="item.is_featured" class="pkg-pill pill-hot">
                                            {{ tr('Bán chạy', 'Best seller') }}
                                        </span>
                                        <span class="pkg-pill pill-warranty">
                                            {{ tr('Bảo hành', 'Warranty') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rich Description & Warranty Policy below grid (if provided) -->
                    <div v-if="product.description || product.content" class="pkg-extra-sections">
                        <div v-if="product.description" class="extra-card">
                            <h3>{{ tr('Chi tiết gói sản phẩm', 'Package Details') }}</h3>
                            <div class="rich-content" v-html="product.description"></div>
                        </div>

                        <div v-if="product.content" class="extra-card warranty-card">
                            <h3>
                                <SafetyCertificateOutlined />
                                <span>{{ tr('Chính sách bảo hành', 'Warranty Policy') }}</span>
                            </h3>
                            <div class="rich-content" v-html="product.content"></div>
                        </div>
                    </div>
                </section>

                <!-- Right Sticky Checkout Sidebar (Matches Reference Image) -->
                <aside class="checkout-sidebar">
                    <div class="checkout-card">
                        <div class="checkout-title">
                            <span class="title-bar"></span>
                            <h2>{{ tr('THANH TOÁN ĐƠN HÀNG', 'ORDER CHECKOUT') }}</h2>
                        </div>

                        <template v-if="product.delivery_type !== 'auto'">
                            <div v-if="checkoutPrompt" class="prompt-banner">
                                {{ checkoutPrompt }}
                            </div>

                            <template v-if="product.show_input !== false">
                                <p class="prompt-note">
                                    {{
                                        tr(
                                            'Thông tin này sẽ được admin tiếp nhận và xử lý.',
                                            'This information will be received and processed by admin.',
                                        )
                                    }}
                                </p>

                                <textarea
                                    v-model="contact"
                                    class="contact-textarea"
                                    rows="3"
                                    :placeholder="tr('Nhập thông tin', 'Enter information')"
                                ></textarea>
                            </template>
                        </template>

                        <template v-else>
                            <div class="prompt-banner">
                                {{
                                    tr(
                                        `Hệ thống giao tài khoản tự động ngay sau khi thanh toán (Tồn kho: ${product.available_stock})`,
                                        `Automated instant account delivery after payment (In stock: ${product.available_stock})`,
                                    )
                                }}
                            </div>

                            <div class="qty-row">
                                <span>{{ tr('Số lượng mua', 'Quantity') }}</span>
                                <a-input-number
                                    v-model:value="quantity"
                                    :min="1"
                                    :max="Math.max(1, maxQty)"
                                    size="middle"
                                />
                            </div>
                        </template>

                        <div class="total-bar">
                            <div class="total-bar-left">
                                <span class="wallet-badge">
                                    <WalletOutlined />
                                </span>
                                <span class="total-label">{{ tr('TỔNG THANH TOÁN', 'TOTAL PAYMENT') }}</span>
                            </div>
                            <strong class="total-value">{{ money(total) }}</strong>
                        </div>

                        <button
                            type="button"
                            class="order-submit-btn"
                            :disabled="buying || (product.delivery_type === 'auto' && maxQty < 1)"
                            @click="handleCheckoutClick"
                        >
                            <ShoppingCartOutlined />
                            <span>
                                {{
                                    buying
                                        ? tr('Đang xử lý...', 'Processing...')
                                        : tr('Đặt hàng ngay', 'Order Now')
                                }}
                            </span>
                        </button>
                    </div>
                </aside>
            </div>

            <!-- PIN Verification Modal (Only shown if site requires 6-digit Payment PIN) -->
            <a-modal
                v-model:open="pinModalOpen"
                :title="tr('Xác nhận mã PIN thanh toán', 'Confirm Payment PIN')"
                :confirm-loading="buying"
                :ok-text="tr('Xác nhận đặt hàng', 'Confirm Order')"
                :cancel-text="tr('Đóng', 'Cancel')"
                @ok="submitOrder"
            >
                <div class="pin-modal-body">
                    <div class="pin-summary">
                        <div>
                            <span>{{ tr('Gói đã chọn:', 'Selected package:') }}</span>
                            <b>{{ category?.name }} — {{ getPackageTitle(product) }}</b>
                        </div>
                        <div>
                            <span>{{ tr('Tổng thanh toán:', 'Total amount:') }}</span>
                            <strong class="pin-total">{{ money(total) }}</strong>
                        </div>
                    </div>
                    <a-form layout="vertical">
                        <a-form-item :label="tr('Mã PIN thanh toán (6 chữ số)', 'Payment PIN (6 digits)')">
                            <a-input-password
                                v-model:value="pin"
                                :maxlength="6"
                                size="large"
                                :placeholder="tr('Nhập mã PIN 6 số...', 'Enter 6-digit PIN...')"
                                @pressEnter="submitOrder"
                            >
                                <template #prefix>
                                    <LockOutlined />
                                </template>
                            </a-input-password>
                        </a-form-item>
                    </a-form>
                </div>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.pkg-page {
    min-height: calc(100vh - 64px);
    padding: 24px 30px 48px;
    background: #f5f7fb;
    max-width: 1380px;
    margin: 0 auto;
}

.top-nav {
    margin-bottom: 18px;
}

.back-link-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.18s ease;
}

.back-link-btn:hover {
    border-color: #3b82f6;
    color: #2563eb;
}

.empty-box {
    padding: 48px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
}

/* ── Main 2-Column Layout ── */
.pkg-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 390px;
    gap: 28px;
    align-items: start;
}

/* ── Brand Header ── */
.brand-header {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 24px;
}

.brand-logo-box {
    width: 84px;
    height: 84px;
    border-radius: 16px;
    background: #0b0e14;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    color: #94a3b8;
    font-size: 34px;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
}

.brand-logo-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.brand-info h1 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.25;
}

.brand-info p {
    margin: 0 0 8px;
    font-size: 13.5px;
    color: #64748b;
}

.brand-stars {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #64748b;
    font-size: 15px;
}

/* ── 2-Column Package Grid (Matches Reference Image) ── */
.packages-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.pkg-card {
    position: relative;
    border-radius: 14px;
    background: #ffffff;
    border: 1.5px solid #eef2f6;
    padding: 16px 18px;
    cursor: pointer;
    overflow: hidden;
    transition: all 0.18s ease;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
}

.pkg-card:hover {
    border-color: #93c5fd;
    box-shadow: 0 8px 22px rgba(59, 130, 246, 0.08);
}

.pkg-card.is-selected {
    border: 2px solid #4f7cff;
    padding: 15.5px 17.5px;
    box-shadow: 0 8px 24px rgba(79, 124, 255, 0.14);
}

/* Blue Corner Checkmark Ribbon */
.pkg-check-ribbon {
    position: absolute;
    top: 0;
    right: 0;
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, transparent 50%, #4f7cff 50%);
    background: #4f7cff;
    clip-path: polygon(0 0, 100% 0, 100% 100%);
    display: flex;
    align-items: flex-start;
    justify-content: flex-end;
    padding: 4px 4px 0 0;
    z-index: 2;
}

.pkg-card-inner {
    display: flex;
    align-items: center;
    gap: 14px;
}

.pkg-icon-box {
    width: 46px;
    height: 46px;
    border-radius: 11px;
    background: #0b0e14;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    font-size: 20px;
}

.pkg-icon-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pkg-content {
    flex: 1;
    min-width: 0;
}

.pkg-top-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 4px;
}

.pkg-duration {
    font-size: 13.5px;
    font-weight: 800;
    color: #1e293b;
}

.pkg-card.is-selected .pkg-duration {
    color: #3b82f6;
}

.pkg-price-wrap {
    display: inline-flex;
    align-items: baseline;
    gap: 6px;
    padding-right: 6px;
}

.pkg-old-price {
    font-size: 11px;
    color: #94a3b8;
}

.pkg-price {
    font-size: 13.5px;
    font-weight: 800;
    color: #1e293b;
}

.pkg-card.is-selected .pkg-price {
    color: #3b82f6;
}

.pkg-desc {
    margin: 0 0 10px;
    font-size: 11.5px;
    color: #475569;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pkg-badges {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.pkg-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    line-height: 1.4;
}

.pill-instant {
    background: #ccf2f4;
    color: #0e7490;
}

.pill-hot {
    background: #fecdd3;
    color: #be123c;
}

.pill-warranty {
    background: #d1fae5;
    color: #047857;
}

/* ── Extra Sections below Grid ── */
.pkg-extra-sections {
    margin-top: 24px;
    display: grid;
    gap: 16px;
}

.extra-card {
    padding: 20px 22px;
    border-radius: 14px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
}

.extra-card h3 {
    margin: 0 0 10px;
    font-size: 15px;
    font-weight: 800;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
}

.warranty-card {
    background: #fffbeb;
    border-color: #fde68a;
}

.rich-content {
    font-size: 13.5px;
    color: #334155;
    line-height: 1.65;
}

/* ── Right Checkout Sidebar (Matches Reference Image) ── */
.checkout-sidebar {
    position: sticky;
    top: 84px;
}

.checkout-card {
    padding: 22px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #eef2f6;
    box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
}

.checkout-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #f1f5f9;
}

.title-bar {
    width: 3.5px;
    height: 18px;
    border-radius: 999px;
    background: #4f7cff;
}

.checkout-title h2 {
    margin: 0;
    font-size: 13.5px;
    font-weight: 800;
    color: #1e293b;
    letter-spacing: 0.3px;
}

.prompt-banner {
    padding: 12px 14px;
    border-radius: 10px;
    background: #e6efff;
    border: 1px solid #c7dbff;
    color: #1e3a8a;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.5;
}

.prompt-note {
    margin: 12px 0 8px;
    color: #f59e0b;
    font-size: 11.5px;
    font-weight: 600;
}

.contact-textarea {
    width: 100%;
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f1f4f9;
    color: #1e293b;
    font-size: 13px;
    font-family: inherit;
    resize: vertical;
    outline: none;
    transition: border-color 0.18s ease, background 0.18s ease;
}

.contact-textarea:focus {
    background: #ffffff;
    border-color: #4f7cff;
}

.qty-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 14px;
    padding: 10px 12px;
    border-radius: 10px;
    background: #f8fafc;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}

.total-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 16px 0;
    padding: 12px 14px;
    border-radius: 12px;
    background: #f8fafd;
    border: 1px solid #edf2f9;
}

.total-bar-left {
    display: flex;
    align-items: center;
    gap: 10px;
}

.wallet-badge {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #dbeafe;
    color: #3b82f6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.total-label {
    font-size: 12px;
    font-weight: 800;
    color: #1e293b;
}

.total-value {
    font-size: 15.5px;
    font-weight: 800;
    color: #2563eb;
}

.order-submit-btn {
    width: 100%;
    height: 46px;
    border-radius: 10px;
    border: 0;
    background: #1e293b;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: background 0.18s ease, transform 0.18s ease;
}

.order-submit-btn:hover:not(:disabled) {
    background: #0f172a;
    transform: translateY(-1px);
}

.order-submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* ── PIN Modal ── */
.pin-summary {
    display: grid;
    gap: 8px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    margin-bottom: 16px;
    font-size: 13px;
}

.pin-summary > div {
    display: flex;
    justify-content: space-between;
    gap: 10px;
}

.pin-total {
    color: #2563eb;
    font-size: 15px;
}

@media (max-width: 1080px) {
    .pkg-layout {
        grid-template-columns: 1fr;
    }

    .checkout-sidebar {
        position: static;
    }
}

@media (max-width: 720px) {
    .pkg-page {
        padding: 14px 12px 32px;
    }

    .packages-grid {
        grid-template-columns: 1fr;
    }
}
</style>
