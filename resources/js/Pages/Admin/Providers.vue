<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import {
    ApiOutlined,
    CheckCircleOutlined,
    DeleteOutlined,
    DollarOutlined,
    EditOutlined,
    GlobalOutlined,
    LinkOutlined,
    PauseCircleOutlined,
    PlusOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    SettingOutlined,
    ThunderboltOutlined,
    WalletOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({
    providers: Array,
    stats: Object,
    suggested: Object,
    config: Object,
});

const rows = computed(() => props.providers || []);
const suggestedItems = computed(() => props.suggested?.items || []);
const suggestedReportUrl = computed(() => props.suggested?.report_url || '#');
const suggestedRegisterUrl = computed(() => props.suggested?.register_url || '#');
const canManageSuggested = computed(() => Boolean(props.suggested?.can_manage));

const activeSuggestedPopover = ref(null);
const modalOpen = ref(false),
    saving = ref(false),
    syncing = ref(false),
    testingId = ref(null),
    editingId = ref(null),
    activeTab = ref('api');

const form = reactive({
    name: '',
    domain: '',
    api_key: '',
    currency: 'USD',
    exchange_rate: 25000,
    pricing_type: 'per_1000',
    sync_categories: true,
    sync_services: true,
    sync_prices: true,
    update_names: false,
    sanitize_html: true,
    sync_advanced: false,
    profit_percentage: 0,
    cron_order_limit: 50,
    low_balance_threshold: null,
    is_active: true,
});

const errors = reactive({});
const money = (value) => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const number = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const url = (template, id) => template.replace('__ID__', id);
const displayBalance = (row) =>
    row.currency === 'VND'
        ? `${number(row.balance)} VND`
        : `${Number(row.balance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`;

function resetForm() {
    Object.assign(form, {
        name: '',
        domain: '',
        api_key: '',
        currency: 'USD',
        exchange_rate: 25000,
        pricing_type: 'per_1000',
        sync_categories: true,
        sync_services: true,
        sync_prices: true,
        update_names: false,
        sanitize_html: true,
        sync_advanced: false,
        profit_percentage: 0,
        cron_order_limit: 50,
        low_balance_threshold: null,
        is_active: true,
    });
    Object.keys(errors).forEach((k) => delete errors[k]);
}

function createProvider() {
    editingId.value = null;
    activeTab.value = 'api';
    resetForm();
    modalOpen.value = true;
}

function visitSuggestedWebsite(item) {
    activeSuggestedPopover.value = null;
    const target = item.website || item.domain || '#';
    window.open(target, '_blank', 'noopener,noreferrer');
}

function connectSuggestedProvider(item) {
    activeSuggestedPopover.value = null;
    editingId.value = null;
    activeTab.value = 'api';
    resetForm();
    form.name = item.name || '';
    form.domain = item.domain || item.website || '';
    form.currency = item.currency || 'VND';
    form.exchange_rate = form.currency === 'USD' ? 25000 : null;
    form.pricing_type = item.pricing_type || 'per_1000';
    modalOpen.value = true;
    message.info(`Đã điền thông tin "${item.name}". Vui lòng nhập API Key để hoàn tất kết nối!`);
}

function isProviderConnected(item) {
    const cleanTarget = (item.domain || item.website || '')
        .replace(/^https?:\/\//i, '')
        .replace(/\/api\/v2\/?$/i, '')
        .replace(/\/+$/, '')
        .toLowerCase();
    if (!cleanTarget) return false;
    return rows.value.some((r) => {
        const cleanRow = (r.domain || '')
            .replace(/^https?:\/\//i, '')
            .replace(/\/api\/v2\/?$/i, '')
            .replace(/\/+$/, '')
            .toLowerCase();
        return cleanRow === cleanTarget;
    });
}

function editProvider(row) {
    editingId.value = row.id;
    activeTab.value = 'api';
    Object.assign(form, {
        name: row.name,
        domain: row.domain,
        api_key: row.api_key,
        currency: row.currency,
        exchange_rate: row.exchange_rate,
        pricing_type: row.pricing_type,
        sync_categories: row.sync_categories,
        sync_services: row.sync_services,
        sync_prices: row.sync_prices,
        update_names: row.update_names,
        sanitize_html: row.sanitize_html,
        sync_advanced: row.sync_advanced,
        profit_percentage: row.profit_percentage,
        cron_order_limit: row.cron_order_limit,
        low_balance_threshold: row.low_balance_threshold,
        is_active: row.is_active,
    });
    Object.keys(errors).forEach((k) => delete errors[k]);
    modalOpen.value = true;
}

async function save() {
    saving.value = true;
    Object.keys(errors).forEach((k) => delete errors[k]);
    try {
        const payload = { ...form, exchange_rate: form.currency === 'VND' ? null : form.exchange_rate };
        const { data } = editingId.value
            ? await window.axios.put(url(props.config.updateUrl, editingId.value), payload)
            : await window.axios.post(props.config.storeUrl, payload);
        message.success(data.message || (editingId.value ? 'Cập nhật nhà cung cấp thành công!' : 'Thêm nhà cung cấp thành công!'));
        modalOpen.value = false;
        router.reload({ only: ['providers', 'stats'] });
    } catch (error) {
        Object.assign(errors, error.response?.data?.errors || {});
        message.error(
            error.response?.data?.message ||
                Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
                'Không thể lưu nhà cung cấp.',
        );
    } finally {
        saving.value = false;
    }
}

async function testConnection(row) {
    testingId.value = row.id;
    try {
        const { data } = await window.axios.post(url(props.config.testUrl, row.id));
        message.success(`${data.message} Số dư: ${data.balance} ${data.currency}`);
        router.reload({ only: ['providers', 'stats'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Kiểm tra kết nối thất bại.');
    } finally {
        testingId.value = null;
    }
}

async function syncAll() {
    syncing.value = true;
    try {
        const { data } = await window.axios.post(props.config.syncBalanceUrl);
        message.success(data.message || 'Đồng bộ số dư hoàn tất.');
        router.reload({ only: ['providers', 'stats'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Không thể đồng bộ số dư.');
    } finally {
        syncing.value = false;
    }
}

function remove(row) {
    Modal.confirm({
        title: 'Xóa nhà cung cấp?',
        content: `Bạn có chắc muốn xóa ${row.name}? Hành động này không thể hoàn tác.`,
        okText: 'Xóa',
        cancelText: 'Quay lại',
        okType: 'danger',
        async onOk() {
            try {
                const { data } = await window.axios.delete(url(props.config.deleteUrl, row.id));
                message.success(data.message || 'Đã xóa nhà cung cấp.');
                router.reload({ only: ['providers', 'stats'] });
            } catch (error) {
                message.error(error.response?.data?.message || 'Không thể xóa nhà cung cấp.');
            }
        },
    });
}

// ── Quản lý Nhà cung cấp gợi ý (Dành cho Admin Site Mẹ) ──
const suggestedManageOpen = ref(false);
const savingSuggested = ref(false);
const suggestedForm = reactive({
    report_url: '',
    register_url: '',
    items: [],
});

function openManageSuggested() {
    suggestedForm.report_url = suggestedReportUrl.value;
    suggestedForm.register_url = suggestedRegisterUrl.value;
    suggestedForm.items = suggestedItems.value.map((item) => ({ ...item }));
    suggestedManageOpen.value = true;
}

function addSuggestedItem() {
    suggestedForm.items.push({
        id: `sp-${Date.now()}`,
        name: 'Nhà cung cấp mới',
        website: 'https://example.com',
        domain: 'https://example.com/api/v2',
        currency: 'VND',
        pricing_type: 'per_1000',
        preset: 'custom',
        logo_url: '',
        size: 'lg',
    });
}

function removeSuggestedItem(index) {
    suggestedForm.items.splice(index, 1);
}

async function saveSuggestedConfig() {
    if (!props.config?.saveSuggestedUrl) return;
    savingSuggested.value = true;
    try {
        const { data } = await window.axios.post(props.config.saveSuggestedUrl, {
            report_url: suggestedForm.report_url,
            register_url: suggestedForm.register_url,
            items: suggestedForm.items,
        });
        message.success(data.message || 'Đã lưu danh sách nhà cung cấp gợi ý!');
        suggestedManageOpen.value = false;
        router.reload({ only: ['suggested'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Không thể lưu danh sách nhà cung cấp gợi ý.');
    } finally {
        savingSuggested.value = false;
    }
}
</script>

<template>
    <Head title="Quản lý nhà cung cấp - Admin" />
    <AppShell admin>
        <main class="providers-page">
            <header class="page-head">
                <div>
                    <span>ADMIN / NHÀ CUNG CẤP</span>
                    <h1>Quản lý nhà cung cấp</h1>
                    <p>Quản lý các nhà cung cấp dịch vụ SMM và kết nối API.</p>
                </div>
                <div class="head-actions">
                    <a-button :loading="syncing" @click="syncAll">
                        <ReloadOutlined /> Đồng bộ số dư
                    </a-button>
                    <a-button type="primary" @click="createProvider">
                        <PlusOutlined /> Thêm nhà cung cấp
                    </a-button>
                </div>
            </header>

            <section class="stats">
                <div class="stat-card blue">
                    <span class="stat-icon">
                        <ApiOutlined />
                    </span>
                    <span>
                        <small>Tổng nhà cung cấp</small>
                        <b>{{ number(stats.total) }}</b>
                    </span>
                </div>
                <div class="stat-card green">
                    <span class="stat-icon">
                        <CheckCircleOutlined />
                    </span>
                    <span>
                        <small>Đang hoạt động</small>
                        <b>{{ number(stats.active) }}</b>
                    </span>
                </div>
                <div class="stat-card red">
                    <span class="stat-icon">
                        <PauseCircleOutlined />
                    </span>
                    <span>
                        <small>Tạm dừng</small>
                        <b>{{ number(stats.inactive) }}</b>
                    </span>
                </div>
                <div class="stat-card purple">
                    <span class="stat-icon">
                        <WalletOutlined />
                    </span>
                    <span>
                        <small>Tổng số dư quy đổi</small>
                        <b>{{ money(stats.total_balance_vnd) }}</b>
                    </span>
                </div>
            </section>

            <a-card class="table-card" :bordered="false">
                <div class="table-title">
                    <div>
                        <h2>
                            <ApiOutlined /> Danh sách nhà cung cấp
                        </h2>
                        <p>{{ rows.length }} kết nối API đã cấu hình</p>
                    </div>
                </div>
                <a-table :data-source="rows" :pagination="false" row-key="id" :scroll="{ x: 1050 }">
                    <a-table-column title="Nhà cung cấp / Domain" :width="280">
                        <template #default="{ record }">
                            <div class="provider-cell">
                                <a-avatar shape="square" :src="record.favicon_url">
                                    <template #icon>
                                        <ApiOutlined />
                                    </template>
                                </a-avatar>
                                <span>
                                    <b>{{ record.name }}</b>
                                    <a :href="record.domain" target="_blank" rel="noopener" :title="record.domain">
                                        <LinkOutlined /> {{ record.domain }}
                                    </a>
                                </span>
                            </div>
                        </template>
                    </a-table-column>
                    <a-table-column title="Tiền tệ" align="center" :width="100">
                        <template #default="{ record }">
                            <a-tag :color="record.currency === 'USD' ? 'blue' : 'green'">{{ record.currency }}</a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column title="Tỷ giá" align="center" :width="180">
                        <template #default="{ record }">
                            <span v-if="record.currency === 'USD' && record.exchange_rate">
                                1 USD = <b>{{ number(record.exchange_rate) }}</b> VND
                            </span>
                            <span v-else class="muted">—</span>
                        </template>
                    </a-table-column>
                    <a-table-column title="Loại giá" align="center" :width="120">
                        <template #default="{ record }">
                            <a-tag>{{ record.pricing_type === 'per_1000' ? 'Rate/1000' : 'Rate/1' }}</a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column title="Số dư" align="right" :width="180">
                        <template #default="{ record }">
                            <div class="balance">
                                <b>{{ displayBalance(record) }}</b>
                                <small v-if="record.currency === 'USD' && record.exchange_rate">
                                    ≈ {{ money(record.balance_vnd) }}
                                </small>
                                <a-tag
                                    v-if="record.low_balance_threshold != null && Number(record.balance) < Number(record.low_balance_threshold)"
                                    color="error"
                                >
                                    Số dư thấp
                                </a-tag>
                            </div>
                        </template>
                    </a-table-column>
                    <a-table-column title="Trạng thái" align="center" :width="125">
                        <template #default="{ record }">
                            <a-tag :color="record.is_active ? 'success' : 'error'">
                                {{ record.is_active ? 'Hoạt động' : 'Tạm dừng' }}
                            </a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column title="Thao tác" fixed="right" align="right" :width="155">
                        <template #default="{ record }">
                            <a-space>
                                <a-tooltip title="Kiểm tra kết nối">
                                    <a-button
                                        type="primary"
                                        ghost
                                        size="small"
                                        :loading="testingId === record.id"
                                        @click="testConnection(record)"
                                    >
                                        <ThunderboltOutlined />
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip title="Chỉnh sửa">
                                    <a-button size="small" @click="editProvider(record)">
                                        <EditOutlined />
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip title="Xóa">
                                    <a-button danger size="small" @click="remove(record)">
                                        <DeleteOutlined />
                                    </a-button>
                                </a-tooltip>
                            </a-space>
                        </template>
                    </a-table-column>
                    <template #emptyText>
                        <a-empty description="Chưa có nhà cung cấp nào">
                            <a-button type="primary" @click="createProvider">
                                <PlusOutlined /> Thêm nhà cung cấp
                            </a-button>
                        </a-empty>
                    </template>
                </a-table>
            </a-card>

            <!-- ── Nhà cung cấp gợi ý (Dưới cùng của trang) ── -->
            <section class="suggested-section" style="margin-top: 18px; margin-bottom: 0">
                <div class="suggested-header">
                    <div class="suggested-title">
                        <svg class="suggested-title-icon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M4 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2h4a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5zm4 4H6v2h2V9zm0 4H6v2h2v-2zm8-2h-2v2h2v-2zm0 4h-2v2h2v-2z" />
                        </svg>
                        <span>Nhà cung cấp gợi ý</span>
                    </div>
                    <a-button
                        v-if="canManageSuggested"
                        size="small"
                        type="text"
                        class="suggested-manage-btn"
                        @click="openManageSuggested"
                    >
                        <SettingOutlined /> Tùy chỉnh
                    </a-button>
                </div>

                <div class="suggested-cards-row">
                    <a-popover
                        v-for="item in suggestedItems"
                        :key="item.id"
                        :open="activeSuggestedPopover === item.id"
                        trigger="click"
                        placement="top"
                        overlay-class-name="suggested-provider-popover"
                        @openChange="(val) => (activeSuggestedPopover = val ? item.id : null)"
                    >
                        <template #content>
                            <div class="sp-popover-box">
                                <div class="sp-popover-head">
                                    <div class="sp-popover-info">
                                        <div class="sp-popover-name">
                                            {{ item.name }}
                                            <a-tag v-if="isProviderConnected(item)" color="success" class="sp-connected-tag">
                                                Đã kết nối
                                            </a-tag>
                                        </div>
                                        <div class="sp-popover-domain">{{ item.website || item.domain }}</div>
                                    </div>
                                    <a-tag :color="item.currency === 'USD' ? 'blue' : 'green'">{{ item.currency || 'VND' }}</a-tag>
                                </div>

                                <div class="sp-popover-actions">
                                    <a-button class="sp-btn-web" @click="visitSuggestedWebsite(item)">
                                        <GlobalOutlined /> Xem web
                                    </a-button>
                                    <a-button type="primary" class="sp-btn-connect" @click="connectSuggestedProvider(item)">
                                        <ApiOutlined /> Kết nối
                                    </a-button>
                                </div>
                            </div>
                        </template>

                        <div
                            class="suggested-card"
                            :class="[`size-${item.size || 'lg'}`, { 'is-active': activeSuggestedPopover === item.id, 'is-connected': isProviderConnected(item) }]"
                            :title="`${item.name} - Bấm để Xem web hoặc Kết nối API`"
                        >
                            <span v-if="isProviderConnected(item)" class="suggested-connected-dot" title="Đã kết nối"></span>

                            <!-- Nếu có logo_url tùy chỉnh -->
                            <img
                                v-if="item.logo_url"
                                :src="item.logo_url"
                                :alt="item.name"
                                class="suggested-logo-img"
                            />

                            <!-- 1. Logo mặc định / Main Site -->
                            <div v-else-if="item.preset === 'logo-main'" class="sp-art sp-art--logo-main">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="3" />
                                    <circle cx="8.5" cy="8.5" r="1.5" />
                                    <path d="m21 15-5-5L5 21" />
                                </svg>
                                <span>Logo</span>
                            </div>

                            <!-- 2. The Social Market -->
                            <div v-else-if="item.preset === 'social-market'" class="sp-art sp-art--social-market">
                                <div class="sm-inner">
                                    <span class="sm-badge">🛒</span>
                                    <div class="sm-text">
                                        <small>The</small>
                                        <b>Social</b>
                                        <small>Market</small>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. SHOPCLONE77 -->
                            <div v-else-if="item.preset === 'shopclone77'" class="sp-art sp-art--shopclone77">
                                <div class="sc77-top">
                                    <span class="sc77-cube">⬢</span>
                                    <div>
                                        <b>SHOPCLONE77</b>
                                        <small>Uy Tín - Chuyên Nghiệp - Chất Lượng</small>
                                    </div>
                                </div>
                                <div class="sc77-bot">CHUYÊN VIA XMDT<br />TÍCH XANH - DATING</div>
                            </div>

                            <!-- 4. D Clone -->
                            <div v-else-if="item.preset === 'green-d'" class="sp-art sp-art--green-d">
                                <span class="green-d-letter">D</span>
                            </div>

                            <!-- 5. ZaloXMDT.Com -->
                            <div v-else-if="item.preset === 'zaloxmdt'" class="sp-art sp-art--zaloxmdt">
                                <span class="zalo-pill">Zalo</span>
                                <b>ZaloXMDT.Com</b>
                                <small>Mua Bán Tài Khoản Zalo XMDT SLL Uy Tín</small>
                            </div>

                            <!-- 6 & 7. USA DATING FACEBOOK -->
                            <div v-else-if="item.preset === 'usa-dating'" class="sp-art sp-art--usa-dating">
                                <div class="usa-text">
                                    <span>USA</span>
                                    <span>DATING</span>
                                    <span>FACEBOOK</span>
                                </div>
                                <span class="usa-hearts">💕</span>
                            </div>

                            <!-- 8. CLONE86.COM -->
                            <div v-else-if="item.preset === 'clone86'" class="sp-art sp-art--clone86">
                                <span>CLONE86.COM</span>
                            </div>

                            <!-- 9. Tổng Kho VIA 2FA -->
                            <div v-else-if="item.preset === 'via-2fa'" class="sp-art sp-art--via-2fa">
                                <div class="via2fa-shield">
                                    <span class="via2fa-fb">f</span>
                                    <span class="via2fa-code">2FA</span>
                                </div>
                                <div class="via2fa-title">Tổng Kho VIA</div>
                            </div>

                            <!-- 10. Facebook Dating Acctbank -->
                            <div v-else-if="item.preset === 'fb-dating'" class="sp-art sp-art--fb-dating">
                                <div class="fbd-heart">❤️</div>
                                <b>Facebook Dating</b>
                                <small>Acctbank</small>
                            </div>

                            <!-- Fallback cho NCC gợi ý mới thêm không có logo_url -->
                            <div v-else class="sp-art sp-art--custom">
                                <ApiOutlined class="sp-custom-icon" />
                                <b>{{ item.name }}</b>
                            </div>
                        </div>
                    </a-popover>
                </div>

                <div class="suggested-footer">
                    <div>
                        Liên hệ phản ánh nhà cung cấp tại
                        <a :href="suggestedReportUrl" target="_blank" rel="noopener noreferrer">đây</a>
                    </div>
                    <div>
                        Đăng ký tham gia nhà cung cấp gợi ý tại
                        <a :href="suggestedRegisterUrl" target="_blank" rel="noopener noreferrer">đây</a>
                    </div>
                </div>
            </section>

            <!-- Modal Thêm / Sửa Nhà cung cấp -->
            <a-modal
                v-model:open="modalOpen"
                :title="editingId ? 'Chỉnh sửa nhà cung cấp' : 'Thêm nhà cung cấp'"
                :confirm-loading="saving"
                :ok-text="editingId ? 'Cập nhật' : 'Thêm mới'"
                cancel-text="Đóng"
                width="900px"
                @ok="save"
            >
                <a-form layout="vertical">
                    <a-tabs v-model:activeKey="activeTab" class="provider-tabs">
                        <a-tab-pane key="api" tab="Cấu hình API">
                            <a-alert
                                type="info"
                                show-icon
                                class="form-alert"
                                message="API chuẩn SMM Panel"
                                description="Domain sẽ tự động bổ sung /api/v2 khi kiểm tra kết nối nếu bạn chưa nhập."
                            />
                            <div class="form-grid api-fields">
                                <a-form-item
                                    label="Tên nhà cung cấp"
                                    required
                                    :validate-status="errors.name ? 'error' : ''"
                                    :help="errors.name?.[0]"
                                >
                                    <a-input v-model:value="form.name" placeholder="Ví dụ: TuongTacSale">
                                        <template #prefix>
                                            <ApiOutlined />
                                        </template>
                                    </a-input>
                                </a-form-item>
                                <a-form-item
                                    label="Domain API"
                                    required
                                    :validate-status="errors.domain ? 'error' : ''"
                                    :help="errors.domain?.[0]"
                                >
                                    <a-input v-model:value="form.domain" placeholder="https://example.com/api/v2">
                                        <template #prefix>
                                            <LinkOutlined />
                                        </template>
                                    </a-input>
                                </a-form-item>
                                <a-form-item
                                    class="full"
                                    label="API Key"
                                    required
                                    :validate-status="errors.api_key ? 'error' : ''"
                                    :help="errors.api_key?.[0]"
                                >
                                    <a-input-password v-model:value="form.api_key" placeholder="Nhập API key">
                                        <template #prefix>
                                            <SafetyCertificateOutlined />
                                        </template>
                                    </a-input-password>
                                </a-form-item>
                                <a-form-item class="full" label="Trạng thái">
                                    <div class="status-setting">
                                        <a-switch v-model:checked="form.is_active" />
                                        <span>
                                            <b>{{ form.is_active ? 'Kích hoạt nhà cung cấp' : 'Tạm dừng nhà cung cấp' }}</b>
                                            <small>
                                                {{
                                                    form.is_active
                                                        ? 'Cho phép đặt đơn và đồng bộ dữ liệu'
                                                        : 'Ngừng sử dụng provider này trong hệ thống'
                                                }}
                                            </small>
                                        </span>
                                    </div>
                                </a-form-item>
                            </div>
                        </a-tab-pane>

                        <a-tab-pane key="sync" tab="Cài đặt Đồng bộ">
                            <div class="advanced-grid tab-content-box">
                                <section class="settings-box">
                                    <h3>
                                        <ReloadOutlined /> Đồng bộ cơ bản
                                    </h3>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Đồng bộ chuyên mục</b>
                                            <small>Tạo và cập nhật chuyên mục từ API</small>
                                        </span>
                                        <a-switch v-model:checked="form.sync_categories" />
                                    </div>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Đồng bộ dịch vụ</b>
                                            <small>Thêm các dịch vụ mới từ nhà cung cấp</small>
                                        </span>
                                        <a-switch v-model:checked="form.sync_services" />
                                    </div>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Đồng bộ giá</b>
                                            <small>Cập nhật giá vốn khi provider thay đổi</small>
                                        </span>
                                        <a-switch v-model:checked="form.sync_prices" />
                                    </div>
                                </section>
                                <section class="settings-box">
                                    <h3>
                                        <SafetyCertificateOutlined /> Xử lý nội dung
                                    </h3>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Cập nhật tên & mô tả</b>
                                            <small>Ghi đè nội dung đã chỉnh sửa bằng dữ liệu API</small>
                                        </span>
                                        <a-switch v-model:checked="form.update_names" />
                                    </div>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Lọc HTML độc hại</b>
                                            <small>Làm sạch HTML trong mô tả dịch vụ</small>
                                        </span>
                                        <a-switch v-model:checked="form.sanitize_html" />
                                    </div>
                                    <div class="switch-setting">
                                        <span>
                                            <b>Đồng bộ nâng cao (Refill/Cancel)</b>
                                            <small>Cập nhật khả năng bảo hành và hủy đơn</small>
                                        </span>
                                        <a-switch v-model:checked="form.sync_advanced" />
                                    </div>
                                </section>
                            </div>
                        </a-tab-pane>

                        <a-tab-pane key="currency" tab="Tiền tệ & Giới hạn">
                            <section class="settings-box currency-box tab-content-box">
                                <h3>
                                    <DollarOutlined /> Tiền tệ, giá và giới hạn
                                </h3>
                                <div class="currency-grid">
                                    <a-form-item label="Tiền tệ API" required>
                                        <a-select v-model:value="form.currency">
                                            <a-select-option value="USD">USD</a-select-option>
                                            <a-select-option value="VND">VND</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                    <a-form-item
                                        v-if="form.currency === 'USD'"
                                        label="Tỷ giá hối đoái"
                                        required
                                        :validate-status="errors.exchange_rate ? 'error' : ''"
                                        :help="errors.exchange_rate?.[0]"
                                    >
                                        <a-input-number
                                            v-model:value="form.exchange_rate"
                                            :min="0"
                                            :step="100"
                                            style="width: 100%"
                                        />
                                        <small>Ví dụ: 1 USD = 25.000 VND (nhập 25000)</small>
                                    </a-form-item>
                                    <div v-else class="currency-placeholder"></div>
                                    <a-form-item label="Định dạng giá API" required>
                                        <a-select v-model:value="form.pricing_type">
                                            <a-select-option value="per_1000">Giá cho 1.000 lượt</a-select-option>
                                            <a-select-option value="per_1">Giá cho 1 lượt</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                    <a-form-item
                                        label="Lợi nhuận (%)"
                                        :validate-status="errors.profit_percentage ? 'error' : ''"
                                        :help="errors.profit_percentage?.[0]"
                                    >
                                        <a-input-number
                                            v-model:value="form.profit_percentage"
                                            :min="0"
                                            :max="1000"
                                            :step="0.1"
                                            style="width: 100%"
                                        />
                                        <small>Phần trăm lợi nhuận tính trên giá vốn</small>
                                    </a-form-item>
                                    <a-form-item
                                        label="Giới hạn đồng bộ đơn (Cron)"
                                        :validate-status="errors.cron_order_limit ? 'error' : ''"
                                        :help="errors.cron_order_limit?.[0]"
                                    >
                                        <a-input-number
                                            v-model:value="form.cron_order_limit"
                                            :min="1"
                                            :max="10000"
                                            style="width: 100%"
                                        />
                                        <small>Khuyến nghị: 50–100 đơn mỗi lần</small>
                                    </a-form-item>
                                    <a-form-item
                                        label="Ngưỡng cảnh báo số dư"
                                        :validate-status="errors.low_balance_threshold ? 'error' : ''"
                                        :help="errors.low_balance_threshold?.[0]"
                                    >
                                        <a-input-number
                                            v-model:value="form.low_balance_threshold"
                                            :min="0"
                                            style="width: 100%"
                                            :placeholder="'Để trống để tắt (' + form.currency + ')'"
                                        />
                                        <small>Cảnh báo khi số dư dưới mức này</small>
                                    </a-form-item>
                                </div>
                            </section>
                        </a-tab-pane>
                    </a-tabs>
                </a-form>
            </a-modal>

            <!-- Modal Tùy chỉnh Nhà cung cấp gợi ý (Admin Site Mẹ) -->
            <a-modal
                v-model:open="suggestedManageOpen"
                title="Quản lý danh sách Nhà cung cấp gợi ý"
                :confirm-loading="savingSuggested"
                ok-text="Lưu thay đổi"
                cancel-text="Đóng"
                width="920px"
                @ok="saveSuggestedConfig"
            >
                <div class="suggested-manage-body">
                    <div class="form-grid" style="margin-bottom: 14px">
                        <a-form-item label="Link liên hệ phản ánh nhà cung cấp">
                            <a-input v-model:value="suggestedForm.report_url" placeholder="https://t.me/..." />
                        </a-form-item>
                        <a-form-item label="Link đăng ký tham gia nhà cung cấp gợi ý">
                            <a-input v-model:value="suggestedForm.register_url" placeholder="https://t.me/..." />
                        </a-form-item>
                    </div>

                    <div class="sp-manage-list-head">
                        <b>Danh sách thẻ gợi ý ({{ suggestedForm.items.length }})</b>
                        <a-button type="dashed" size="small" @click="addSuggestedItem">
                            <PlusOutlined /> Thêm nhà cung cấp gợi ý
                        </a-button>
                    </div>

                    <div class="sp-manage-list">
                        <div v-for="(sp, idx) in suggestedForm.items" :key="sp.id || idx" class="sp-manage-row">
                            <div class="sp-manage-row-grid">
                                <a-input v-model:value="sp.name" placeholder="Tên nhà cung cấp" addon-before="Tên" />
                                <a-input v-model:value="sp.website" placeholder="https://domain.com" addon-before="Web" />
                                <a-input v-model:value="sp.domain" placeholder="https://domain.com/api/v2" addon-before="API" />
                                <a-input
                                    v-model:value="sp.logo_url"
                                    placeholder="URL ảnh Logo (để trống dùng mẫu có sẵn)"
                                    addon-before="Logo"
                                />
                                <a-select v-model:value="sp.currency" style="width: 100%">
                                    <a-select-option value="VND">Tiền tệ: VND</a-select-option>
                                    <a-select-option value="USD">Tiền tệ: USD</a-select-option>
                                </a-select>
                                <div style="display: flex; gap: 8px">
                                    <a-select v-model:value="sp.size" style="flex: 1">
                                        <a-select-option value="sm">Khung nhỏ</a-select-option>
                                        <a-select-option value="md">Khung vừa</a-select-option>
                                        <a-select-option value="lg">Khung vuông lớn</a-select-option>
                                    </a-select>
                                    <a-button danger @click="removeSuggestedItem(idx)">
                                        <DeleteOutlined />
                                    </a-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.providers-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb;
}

.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}

.page-head > div > span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800;
}

.page-head h1 {
    margin: 4px 0;
    font-size: 25px;
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px;
}

.head-actions {
    display: flex;
    gap: 8px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 11px;
    margin-bottom: 16px;
}

.stat-card {
    --accent: #1677ff;
    --soft: #eaf3ff;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 82px;
    padding: 14px;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 4px 15px #17203309;
}

.stat-card.green {
    --accent: #16a34a;
    --soft: #eaf9ef;
}

.stat-card.red {
    --accent: #ef4444;
    --soft: #fff0f0;
}

.stat-card.purple {
    --accent: #8b5cf6;
    --soft: #f3edff;
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 11px;
    color: var(--accent);
    background: var(--soft);
    font-size: 19px;
}

.stat-card > span:last-child {
    display: grid;
}

.stat-card small {
    color: #7d899b;
    font-size: 9px;
}

.stat-card b {
    margin-top: 4px;
    font-size: 18px;
}

/* ── Nhà cung cấp gợi ý (Matches Screenshot) ── */
.suggested-section {
    position: relative;
    background: #eef1f6;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px 14px;
    margin-bottom: 16px;
}

.suggested-header {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
}

.suggested-title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 700;
    color: #2c3545;
}

.suggested-title-icon {
    color: #334155;
}

.suggested-manage-btn {
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    font-size: 12px;
}

.suggested-cards-row {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 16px;
    padding: 4px 4px 18px;
}

.suggested-card {
    position: relative;
    background: #ffffff;
    border-radius: 12px;
    padding: 12px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.08);
    border: 1.5px solid transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    user-select: none;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}

.suggested-card.size-sm {
    width: 96px;
    height: 68px;
    padding: 10px;
}

.suggested-card.size-md {
    width: 112px;
    height: 92px;
    padding: 11px;
}

.suggested-card.size-lg {
    width: 108px;
    height: 112px;
    padding: 12px;
}

.suggested-card:hover,
.suggested-card.is-active {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(37, 99, 235, 0.16);
    border-color: #6366f1;
}

.suggested-card.is-connected {
    border-color: rgba(22, 163, 74, 0.45);
}

.suggested-connected-dot {
    position: absolute;
    top: 6px;
    right: 6px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #16a34a;
    box-shadow: 0 0 0 2px #dcfce7;
}

.suggested-logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: 6px;
}

/* ── Artwork cho 10 nhà cung cấp gợi ý mặc định ── */
.sp-art {
    width: 100%;
    height: 100%;
    border-radius: 4px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    text-align: center;
}

.sp-art--logo-main {
    flex-direction: row;
    gap: 4px;
    color: #475569;
    font-size: 13px;
    font-weight: 500;
}

.sp-art--social-market {
    background: #35155d;
    color: #fff;
    padding: 6px;
}
.sm-inner {
    display: flex;
    align-items: center;
    gap: 5px;
}
.sm-badge {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #fff;
    color: #35155d;
    font-size: 11px;
    display: grid;
    place-items: center;
}
.sm-text {
    display: flex;
    flex-direction: column;
    text-align: left;
    line-height: 1.05;
}
.sm-text small {
    font-size: 7px;
    opacity: 0.85;
}
.sm-text b {
    font-size: 9px;
}

.sp-art--shopclone77 {
    background: #ffffff;
    justify-content: space-between;
    padding: 6px 2px;
}
.sc77-top {
    display: flex;
    align-items: center;
    gap: 4px;
    color: #15803d;
}
.sc77-cube {
    font-size: 15px;
    color: #22c55e;
}
.sc77-top b {
    display: block;
    font-size: 7.5px;
    font-weight: 800;
    color: #166534;
}
.sc77-top small {
    display: block;
    font-size: 4.5px;
    color: #64748b;
}
.sc77-bot {
    font-size: 6px;
    font-weight: 800;
    color: #15803d;
    line-height: 1.25;
}

.sp-art--green-d {
    background: #84e12e;
}
.green-d-letter {
    font-size: 46px;
    font-weight: 900;
    color: #09090b;
    line-height: 1;
    font-family: 'Arial Black', Impact, sans-serif;
}

.sp-art--zaloxmdt {
    background: linear-gradient(180deg, #2589f5 0%, #1d72d8 100%);
    color: #fff;
    padding: 4px;
    height: 42px;
}
.zalo-pill {
    background: #fff;
    color: #1d72d8;
    font-size: 6px;
    font-weight: 800;
    padding: 1px 4px;
    border-radius: 4px;
    margin-bottom: 2px;
}
.sp-art--zaloxmdt b {
    font-size: 7px;
    line-height: 1.1;
}
.sp-art--zaloxmdt small {
    font-size: 4.5px;
    opacity: 0.9;
    white-space: nowrap;
}

.sp-art--usa-dating {
    position: relative;
    background: #fff;
    padding: 4px;
}
.usa-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.05;
    color: #db1a69;
    font-weight: 900;
    font-size: 11px;
    letter-spacing: -0.3px;
}
.usa-hearts {
    position: absolute;
    top: 8px;
    right: 6px;
    font-size: 14px;
}

.sp-art--clone86 {
    background: linear-gradient(90deg, #090d26 0%, #1e295b 50%, #090d26 100%);
    height: 18px;
    padding: 2px 6px;
}
.sp-art--clone86 span {
    color: #fff;
    font-size: 8.5px;
    font-weight: 900;
    letter-spacing: 0.4px;
}

.sp-art--via-2fa {
    background: #050505;
    color: #e5b869;
    padding: 6px 4px;
    justify-content: space-between;
}
.via2fa-shield {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3px;
    border: 1.5px solid #d4a14a;
    border-radius: 8px;
    padding: 5px 6px;
    margin-top: 2px;
}
.via2fa-fb {
    font-size: 11px;
    font-weight: 800;
}
.via2fa-code {
    font-size: 12px;
    font-weight: 800;
}
.via2fa-title {
    font-size: 9px;
    font-weight: 800;
    color: #f3cf8a;
}

.sp-art--fb-dating {
    background: linear-gradient(160deg, #3b2667 0%, #2c1c51 100%);
    color: #fff;
    padding: 6px;
}
.fbd-heart {
    font-size: 22px;
    line-height: 1;
    margin-bottom: 4px;
    filter: drop-shadow(0 2px 4px rgba(244, 63, 94, 0.45));
}
.sp-art--fb-dating b {
    font-size: 8px;
    font-weight: 700;
}
.sp-art--fb-dating small {
    font-size: 6.5px;
    color: #cbd5e1;
    margin-top: 2px;
}

.sp-art--custom {
    background: #f8fafc;
    color: #334155;
    gap: 4px;
    padding: 6px;
}
.sp-custom-icon {
    font-size: 20px;
    color: #4f46e5;
}
.sp-art--custom b {
    font-size: 10px;
    line-height: 1.2;
}

.suggested-footer {
    border-top: 1px solid #e2e8f0;
    padding-top: 10px;
    text-align: center;
    font-size: 12px;
    color: #475569;
    line-height: 1.65;
}

.suggested-footer a {
    color: #6366f1;
    font-weight: 600;
    text-decoration: none;
}

.suggested-footer a:hover {
    text-decoration: underline;
}

/* ── Manage Suggested Modal ── */
.sp-manage-list-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.sp-manage-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 400px;
    overflow-y: auto;
    padding-right: 4px;
}

.sp-manage-row {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 10px;
}

.sp-manage-row-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

/* ── Table & Existing Styles ── */
.table-card {
    border-radius: 11px;
    box-shadow: none;
}

.table-card :deep(.ant-card-body) {
    padding: 0;
}

.table-title {
    padding: 14px 16px;
    border-bottom: 1px solid #edf1f5;
}

.table-title h2 {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    font-size: 14px;
}

.table-title p {
    margin: 3px 0 0;
    color: #8b96a7;
    font-size: 9px;
}

.provider-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.provider-cell > span {
    display: grid;
    min-width: 0;
}

.provider-cell b {
    font-size: 11px;
}

.provider-cell a {
    overflow: hidden;
    margin-top: 3px;
    color: #8591a3;
    font-size: 9px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.balance {
    display: grid;
}

.balance b {
    color: #16a34a;
    font-size: 11px;
}

.balance small {
    margin-top: 3px;
    color: #8a95a5;
    font-size: 9px;
}

.muted {
    color: #98a2b1;
}

.form-alert {
    margin-bottom: 17px;
}

.provider-tabs :deep(.ant-tabs-nav) {
    margin-bottom: 18px;
}

.provider-tabs :deep(.ant-tabs-tab) {
    padding: 10px 3px;
    font-size: 12px;
}

.provider-tabs :deep(.ant-tabs-tab + .ant-tabs-tab) {
    margin-left: 34px;
}

.tab-content-box {
    min-height: 250px;
}

.status-setting {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 13px;
    border: 1px solid #e6ebf2;
    border-radius: 9px;
    background: #fafcff;
}

.status-setting > span {
    display: grid;
}

.status-setting b {
    font-size: 11px;
}

.status-setting small {
    margin-top: 2px;
    color: #8995a7;
    font-size: 9px;
}

.currency-box {
    min-height: 280px;
}

.currency-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px;
    padding: 16px;
}

.currency-grid small {
    display: block;
    margin-top: 5px;
    color: #8a96a8;
    font-size: 9px;
    font-style: italic;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 13px;
}

.form-grid .full {
    grid-column: 1/-1;
}

.advanced-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 13px;
    margin-top: 4px;
}

.settings-box {
    overflow: hidden;
    border: 1px solid #e6ebf2;
    border-radius: 10px;
    background: #fafcff;
}

.settings-box h3 {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    padding: 11px 13px;
    border-bottom: 1px solid #e8edf3;
    color: #25324a;
    font-size: 12px;
}

.switch-setting {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 13px;
    border-bottom: 1px solid #edf1f5;
}

.switch-setting:last-child {
    border: 0;
}

.switch-setting > span {
    display: grid;
}

.switch-setting b {
    font-size: 11px;
}

.switch-setting small {
    margin-top: 2px;
    color: #8995a7;
    font-size: 9px;
}

:deep(.ant-table) {
    font-size: 11px;
}

:deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-size: 10px;
    text-transform: uppercase;
}

:deep(.ant-tag) {
    margin: 0;
}

@media (max-width: 900px) {
    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column;
    }

    .sp-manage-row-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .providers-page {
        padding: 12px;
    }

    .stats,
    .form-grid,
    .advanced-grid,
    .currency-grid {
        grid-template-columns: 1fr;
    }

    .form-grid .full {
        grid-column: auto;
    }

    .head-actions {
        width: 100%;
        flex-wrap: wrap;
    }
}
</style>

<style>
.suggested-provider-popover .ant-popover-inner {
    padding: 14px !important;
    border-radius: 14px !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14) !important;
    min-width: 250px;
}

.sp-popover-box {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.sp-popover-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.sp-popover-info {
    min-width: 0;
    flex: 1;
}

.sp-popover-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.sp-connected-tag {
    font-size: 10px !important;
    line-height: 16px !important;
    padding: 0 5px !important;
}

.sp-popover-domain {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
    word-break: break-all;
}

.sp-popover-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}

.sp-btn-web,
.sp-btn-connect {
    border-radius: 8px !important;
    font-weight: 600 !important;
    font-size: 12.5px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
}
</style>
