<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    CheckCircleOutlined,
    ClockCircleOutlined,
    CloseCircleOutlined,
    CopyOutlined,
    EyeOutlined,
    FileTextOutlined,
    FilterOutlined,
    KeyOutlined,
    OrderedListOutlined,
    ReloadOutlined,
    SearchOutlined,
    ShoppingCartOutlined,
    ShoppingOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../../Layouts/AppShell.vue';
import AntPagination from '../../../Components/AntPagination.vue';
import ProductOrderDetailModal from '../../../Components/ProductOrderDetailModal.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    orders: { type: Object, default: () => ({ data: [], links: [] }) },
    stats: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const form = reactive({
    status: props.filters?.status || '',
    search: props.filters?.search || '',
    per_page: Number(props.filters?.per_page || 20),
});

const loading = ref(false);
const isModalOpen = ref(false);
const activeOrder = ref(null);

const rows = computed(() => props.orders?.data || []);

const statCards = computed(() => [
    {
        key: '',
        label: tr('Tổng đơn hàng', 'Total Orders'),
        value: Number(props.stats?.total || 0),
        icon: OrderedListOutlined,
        tone: 'blue',
    },
    {
        key: 'completed',
        label: tr('Hoàn thành', 'Completed'),
        value: Number(props.stats?.completed || 0),
        icon: CheckCircleOutlined,
        tone: 'green',
    },
    {
        key: 'pending',
        label: tr('Đang chờ', 'Pending'),
        value: Number(props.stats?.pending || 0),
        icon: ClockCircleOutlined,
        tone: 'amber',
    },
    {
        key: 'cancelled',
        label: tr('Đã hủy', 'Cancelled'),
        value: Number(props.stats?.cancelled || 0),
        icon: CloseCircleOutlined,
        tone: 'red',
    },
]);

const quickTabs = computed(() => [
    { key: '', label: tr('Tất cả', 'All'), count: props.stats?.total || 0 },
    { key: 'completed', label: tr('Hoàn thành', 'Completed'), count: props.stats?.completed || 0 },
    { key: 'pending', label: tr('Đang chờ', 'Pending'), count: props.stats?.pending || 0 },
    { key: 'cancelled', label: tr('Đã hủy', 'Cancelled'), count: props.stats?.cancelled || 0 },
]);

const statusMeta = (status) => {
    if (status === 'completed') return { label: tr('Hoàn thành', 'Completed'), tone: 'success' };
    if (status === 'pending') return { label: tr('Đang chờ', 'Pending'), tone: 'warning' };
    if (status === 'cancelled') return { label: tr('Đã hủy', 'Cancelled'), tone: 'danger' };
    return { label: status || '-', tone: 'neutral' };
};

const columns = computed(() => [
    { title: tr('Mã đơn', 'Order ID'), key: 'id', width: 105 },
    { title: tr('Sản phẩm', 'Product'), key: 'product', minWidth: 280 },
    { title: tr('SL', 'Qty'), key: 'quantity', width: 75, align: 'center' },
    { title: tr('Tổng tiền', 'Total'), key: 'total', width: 145, align: 'right' },
    { title: tr('Trạng thái', 'Status'), key: 'status', width: 135, align: 'center' },
    { title: tr('Thời gian', 'Time'), key: 'time', width: 145 },
    { title: tr('Thao tác', 'Actions'), key: 'action', width: 110, align: 'right', fixed: 'right' },
]);

const hasActiveFilters = computed(() => Boolean(form.status || form.search?.trim() || Number(form.per_page) !== 20));

const apply = () => {
    const query = {};
    if (form.status) query.status = form.status;
    if (form.search?.trim()) query.search = form.search.trim();
    if (Number(form.per_page) !== 20) query.per_page = Number(form.per_page);

    loading.value = true;
    router.get('/client/product-orders', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const selectStatus = (statusKey) => {
    form.status = statusKey;
    apply();
};

const reset = () => {
    form.status = '';
    form.search = '';
    form.per_page = 20;
    loading.value = true;
    router.get('/client/product-orders', {}, {
        preserveState: false,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const openDetailModal = (order) => {
    activeOrder.value = order;
    isModalOpen.value = true;
};

const closeDetailModal = () => {
    isModalOpen.value = false;
};

const copyAccount = async (text) => {
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
        message.success(tr('Đã sao chép thông tin tài khoản!', 'Account credentials copied!'));
    } catch {
        message.error(tr('Không thể sao chép tự động.', 'Unable to copy automatically.'));
    }
};
</script>

<template>
    <Head :title="tr('Lịch sử mua sản phẩm', 'Product Order History')" />
    <AppShell>
        <main class="po-page">
            <!-- Header -->
            <section class="po-header">
                <div class="po-header-left">
                    <div class="po-header-icon">
                        <OrderedListOutlined />
                    </div>
                    <div>
                        <h1 class="po-title">{{ tr('Lịch sử mua sản phẩm', 'Product Order History') }}</h1>
                        <p class="po-subtitle">
                            {{
                                tr(
                                    'Quản lý đơn hàng sản phẩm số, lấy thông tin tài khoản & liên hệ bảo hành nhanh.',
                                    'Track digital product orders, copy credentials & access instant support.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="po-header-right">
                    <a-button class="po-btn" :loading="loading" @click="apply">
                        <template #icon><ReloadOutlined /></template>
                        {{ tr('Làm mới', 'Refresh') }}
                    </a-button>
                    <Link href="/client/products" class="ant-btn ant-btn-primary po-shop-btn">
                        <ShoppingOutlined />
                        <span>{{ tr('Mua thêm sản phẩm', 'Browse Store') }}</span>
                    </Link>
                </div>
            </section>

            <!-- 4 Stat Cards -->
            <section class="po-stats-grid">
                <button
                    v-for="card in statCards"
                    :key="card.key || 'all'"
                    type="button"
                    class="po-stat-card"
                    :class="[card.tone, { active: form.status === card.key }]"
                    @click="selectStatus(card.key)"
                >
                    <div class="po-stat-icon" :class="card.tone">
                        <component :is="card.icon" />
                    </div>
                    <div class="po-stat-meta">
                        <span class="po-stat-label">{{ card.label }}</span>
                        <strong class="po-stat-value">{{ card.value.toLocaleString('vi-VN') }}</strong>
                    </div>
                </button>
            </section>

            <!-- Main Table Card -->
            <section class="po-card">
                <!-- Toolbar -->
                <div class="po-toolbar">
                    <div class="po-tabs">
                        <button
                            v-for="tab in quickTabs"
                            :key="tab.key || 'all'"
                            type="button"
                            class="po-tab-btn"
                            :class="{ active: form.status === tab.key }"
                            @click="selectStatus(tab.key)"
                        >
                            <span>{{ tab.label }}</span>
                            <span class="po-tab-count">{{ Number(tab.count || 0).toLocaleString('vi-VN') }}</span>
                        </button>
                    </div>

                    <div class="po-toolbar-controls">
                        <a-input-search
                            v-model:value="form.search"
                            allow-clear
                            :placeholder="tr('Tìm mã đơn, tên sản phẩm...', 'Search order ID, product...')"
                            class="po-search-input"
                            @search="apply"
                            @pressEnter="apply"
                        >
                            <template #prefix><SearchOutlined class="po-muted-ico" /></template>
                        </a-input-search>

                        <a-select v-model:value="form.per_page" class="po-perpage-select" @change="apply">
                            <a-select-option :value="10">10 / {{ tr('trang', 'page') }}</a-select-option>
                            <a-select-option :value="20">20 / {{ tr('trang', 'page') }}</a-select-option>
                            <a-select-option :value="50">50 / {{ tr('trang', 'page') }}</a-select-option>
                            <a-select-option :value="100">100 / {{ tr('trang', 'page') }}</a-select-option>
                        </a-select>

                        <a-button v-if="hasActiveFilters" @click="reset">
                            <FilterOutlined /> {{ tr('Xóa lọc', 'Clear') }}
                        </a-button>
                    </div>
                </div>

                <!-- Table -->
                <div class="po-table-wrap">
                    <a-table
                        :columns="columns"
                        :data-source="rows"
                        :loading="loading"
                        row-key="id"
                        :pagination="false"
                        :scroll="{ x: 920 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="po-empty">
                                <a-empty :description="tr('Bạn chưa có đơn hàng sản phẩm nào', 'No product orders yet')" />
                                <Link href="/client/products" class="ant-btn ant-btn-primary mt-3 po-shop-btn">
                                    <ShoppingOutlined />
                                    <span>{{ tr('Khám phá cửa hàng', 'Explore Store') }}</span>
                                </Link>
                            </div>
                        </template>

                        <template #bodyCell="{ column, record }">
                            <!-- Order ID -->
                            <template v-if="column.key === 'id'">
                                <button type="button" class="po-id-badge" @click="openDetailModal(record)">
                                    #{{ record.id }}
                                </button>
                            </template>

                            <!-- Product -->
                            <template v-else-if="column.key === 'product'">
                                <div class="po-product-cell" @click="openDetailModal(record)">
                                    <div class="po-prod-thumb">
                                        <img
                                            v-if="record.product_image"
                                            :src="record.product_image"
                                            :alt="record.display_title"
                                            loading="lazy"
                                        />
                                        <ShoppingCartOutlined v-else class="po-thumb-fallback" />
                                    </div>
                                    <div class="po-prod-info">
                                        <div class="po-prod-title" :title="record.display_title || record.product_name">
                                            {{ record.display_title || record.product_name }}
                                        </div>
                                        <div class="po-prod-meta">
                                            <span v-if="record.category_name" class="po-cat-text">{{ record.category_name }}</span>
                                            <span v-if="record.has_product_item" class="po-mini-tag key">
                                                <KeyOutlined /> {{ tr('Tài khoản', 'Account') }}
                                            </span>
                                            <span v-if="record.has_tut" class="po-mini-tag tut">
                                                <FileTextOutlined /> TUT
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Quantity -->
                            <template v-else-if="column.key === 'quantity'">
                                <span class="po-qty">{{ record.quantity }}</span>
                            </template>

                            <!-- Total Price -->
                            <template v-else-if="column.key === 'total'">
                                <strong class="po-price">{{ record.total_price_formatted }}</strong>
                            </template>

                            <!-- Status -->
                            <template v-else-if="column.key === 'status'">
                                <span class="po-status-badge" :class="statusMeta(record.status).tone">
                                    {{ statusMeta(record.status).label }}
                                </span>
                            </template>

                            <!-- Time -->
                            <template v-else-if="column.key === 'time'">
                                <a-tooltip :title="record.created_at">
                                    <span class="po-time-inline">
                                        {{ record.created_at_short || record.created_at }}
                                    </span>
                                </a-tooltip>
                            </template>

                            <!-- Actions -->
                            <template v-else-if="column.key === 'action'">
                                <div class="po-actions">
                                    <a-tooltip
                                        v-if="record.has_product_item && record.account_display_text"
                                        :title="tr('Sao chép tài khoản', 'Copy credentials')"
                                    >
                                        <a-button
                                            type="text"
                                            shape="circle"
                                            class="po-icon-btn copy"
                                            @click.stop="copyAccount(record.account_display_text)"
                                        >
                                            <template #icon><CopyOutlined /></template>
                                        </a-button>
                                    </a-tooltip>
                                    <a-tooltip :title="tr('Xem chi tiết', 'View details')">
                                        <a-button
                                            type="text"
                                            shape="circle"
                                            class="po-icon-btn eye"
                                            @click="openDetailModal(record)"
                                        >
                                            <template #icon><EyeOutlined /></template>
                                        </a-button>
                                    </a-tooltip>
                                </div>
                            </template>
                        </template>
                    </a-table>
                </div>

                <!-- Pagination -->
                <div class="po-pagination-wrap">
                    <AntPagination
                        :links="orders?.links"
                        :from="orders?.from"
                        :to="orders?.to"
                        :total="orders?.total"
                        :current-page="orders?.current_page"
                        :per-page="orders?.per_page"
                    />
                </div>
            </section>

            <!-- Product Order Detail Modal -->
            <ProductOrderDetailModal
                v-if="activeOrder"
                :order="activeOrder"
                :visible="isModalOpen"
                @close="closeDetailModal"
            />
        </main>
    </AppShell>
</template>

<style scoped>
.po-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 32px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.po-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.po-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.po-header-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 21px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.po-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.po-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.po-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.po-btn {
    border-radius: 9px;
    font-weight: 600;
}
.po-shop-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 9px;
    font-weight: 600;
    text-decoration: none;
}

/* 4 Stat Cards */
.po-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.po-stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    background: #ffffff;
    border: 1.5px solid #e8edf5;
    border-radius: 14px;
    text-align: left;
    cursor: pointer;
    transition: all 0.18s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.po-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.po-stat-card.active.blue { border-color: #2563eb; background: #f8fbff; }
.po-stat-card.active.green { border-color: #16a34a; background: #f6fef9; }
.po-stat-card.active.amber { border-color: #f59e0b; background: #fffdf5; }
.po-stat-card.active.red { border-color: #ef4444; background: #fff7f7; }

.po-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.po-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.po-stat-icon.green { color: #16a34a; background: #ecfdf5; }
.po-stat-icon.amber { color: #d97706; background: #fffbeb; }
.po-stat-icon.red { color: #ef4444; background: #fef2f2; }

.po-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.po-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
}
.po-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
}

/* Main Card */
.po-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

/* Toolbar */
.po-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}
.po-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.po-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.16s ease;
}
.po-tab-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.po-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}
.po-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.07);
    color: inherit;
}
.po-tab-btn.active .po-tab-count {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.po-toolbar-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.po-search-input {
    width: 250px;
}
.po-perpage-select {
    width: 120px;
}
.po-muted-ico {
    color: #94a3b8;
}

/* Table */
.po-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.po-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.po-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

.po-id-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 10px;
    border-radius: 7px;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
    font-variant-numeric: tabular-nums;
}
.po-id-badge:hover {
    background: #2563eb;
    color: #ffffff;
}

/* Product Cell */
.po-product-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
}
.po-prod-thumb {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: grid;
    place-items: center;
    padding: 4px;
    flex-shrink: 0;
    overflow: hidden;
}
.po-prod-thumb img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.po-thumb-fallback {
    font-size: 18px;
    color: #2563eb;
}
.po-prod-info {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.po-prod-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
    transition: color 0.15s ease;
}
.po-product-cell:hover .po-prod-title {
    color: #2563eb;
}
.po-prod-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.po-cat-text {
    font-size: 12px;
    color: #64748b;
}
.po-mini-tag {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 1px 6px;
    border-radius: 5px;
    font-size: 10.5px;
    font-weight: 700;
}
.po-mini-tag.key {
    background: #ecfdf5;
    color: #059669;
}
.po-mini-tag.tut {
    background: #f5f3ff;
    color: #7c3aed;
}

.po-qty {
    font-weight: 700;
    color: #334155;
    font-variant-numeric: tabular-nums;
}
.po-price {
    font-size: 13.5px;
    font-weight: 800;
    color: #2563eb;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

/* Status Badges */
.po-status-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.po-status-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.po-status-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.po-status-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.po-status-badge.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

/* Time */
.po-time-inline {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

/* Actions */
.po-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
}
.po-icon-btn {
    color: #64748b;
}
.po-icon-btn.copy:hover {
    color: #059669 !important;
    background: #ecfdf5 !important;
}
.po-icon-btn.eye:hover {
    color: #2563eb !important;
    background: #eff6ff !important;
}

.po-empty {
    padding: 36px 0;
}
.mt-3 {
    margin-top: 12px;
}
.po-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Responsive */
@media (max-width: 1100px) {
    .po-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 700px) {
    .po-page {
        padding: 14px 12px 24px;
    }
    .po-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .po-stat-card {
        padding: 12px 13px;
    }
    .po-stat-value {
        font-size: 18px;
    }
    .po-toolbar {
        padding: 12px 14px;
    }
    .po-search-input,
    .po-toolbar-controls {
        width: 100%;
    }
}
</style>
