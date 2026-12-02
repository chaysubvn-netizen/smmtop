<script setup>
import { i18n } from '../../i18n';
import { computed, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AppstoreOutlined,
    ArrowRightOutlined,
    CalendarOutlined,
    ClockCircleOutlined,
    DeleteOutlined,
    EditOutlined,
    EyeOutlined,
    FilterOutlined,
    PlusCircleOutlined,
    ReloadOutlined,
    SearchOutlined,
    ShoppingCartOutlined,
    SyncOutlined,
    TagOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';

const props = defineProps({
    logs: { type: Object, default: () => ({ data: [], links: [] }) },
    stats: { type: Object, default: () => ({}) },
    selectedCurrency: { type: Object, default: () => null },
    filterAction: { type: String, default: '' },
    filterSearch: { type: String, default: '' },
    filterPerPage: { type: Number, default: 20 },
});

const filters = reactive({
    action: props.filterAction || '',
    search: props.filterSearch || '',
    per_page: Number(props.filterPerPage || 20),
});

const loading = ref(false);
const detailOpen = ref(false);
const activeRecord = ref(null);

const rows = computed(() => props.logs?.data || []);

const translatedBadge = (text) => {
    const key = {
        'Dịch vụ mới': 'fix_su_new_service',
        'Xóa dịch vụ': 'fix_su_deleted_service',
        'Tăng giá': 'fix_su_price_up',
        'Giảm giá': 'fix_su_price_down',
        'Thay đổi Min': 'fix_su_min_changed',
        'Thay đổi Max': 'fix_su_max_changed',
        'Tên Dịch Vụ': 'fix_su_service_name',
        'Mô tả': 'fix_su_description',
        'Loại': 'fix_su_type',
        'Bảo Hành': 'fix_su_refill',
        'Hủy Đơn': 'fix_su_cancel',
        'Đơn Lặp Lại': 'fix_su_dripfeed',
        'Cập nhật': 'fix_su_updated',
        'Khác': 'fix_su_other',
    }[text];
    return key ? i18n.global.t(`client.${key}`) : text;
};

const translatedDetailLabel = (label) => {
    const price = String(label || '').match(/^Giá\s*(\([^)]*\))?:?$/);
    if (price) {
        return `${i18n.global.t('client.fix_su_price')}${price[1] ? ` ${price[1]}` : ''}:`;
    }
    const key = {
        'Min-Max:': 'client.fix_su_minmax',
        'Min:': 'client.fix_su_min',
        'Max:': 'client.fix_su_max',
        'Tên:': 'client.fix_su_name',
        'Mô tả:': 'client.fix_su_description',
        'Loại:': 'client.fix_su_type',
        'Refill:': 'client.fix_su_refill',
        'Cancel:': 'client.fix_su_cancel',
        'Dripfeed:': 'client.fix_su_dripfeed',
    }[label];
    return key ? i18n.global.t(key) + (String(label).endsWith(':') ? ':' : '') : label;
};

const translatedDetailHtml = (html) => {
    if (!html) return html;
    return String(html)
        .replaceAll('Đã thay đổi', i18n.global.t('client.fix_su_changed'))
        .replaceAll('Có', i18n.global.t('client.fix_yes'))
        .replaceAll('Không', i18n.global.t('client.fix_no'));
};

const statItems = computed(() => [
    {
        key: '',
        label: i18n.global.t('client.1c7ac6034789'),
        value: Number(props.stats?.total || 0),
        icon: SyncOutlined,
        tone: 'blue',
    },
    {
        key: 'added',
        label: i18n.global.t('client.f636111b8f7c'),
        value: Number(props.stats?.added || 0),
        icon: PlusCircleOutlined,
        tone: 'green',
    },
    {
        key: 'updated',
        label: i18n.global.t('client.d696b7919768'),
        value: Number(props.stats?.updated || 0),
        icon: EditOutlined,
        tone: 'cyan',
    },
    {
        key: 'deleted',
        label: i18n.global.t('client.3947afd7c08c'),
        value: Number(props.stats?.deleted || 0),
        icon: DeleteOutlined,
        tone: 'red',
    },
    {
        key: 'today',
        label: i18n.global.t('client.0048b6a408e3'),
        value: Number(props.stats?.today || 0),
        icon: CalendarOutlined,
        tone: 'amber',
    },
]);

const quickTabs = computed(() => [
    { key: '', label: i18n.global.t('client.928fa1e6f849'), count: props.stats?.total || 0 },
    { key: 'added', label: i18n.global.t('client.f636111b8f7c'), count: props.stats?.added || 0 },
    { key: 'updated', label: i18n.global.t('client.8f92d9663d1e'), count: props.stats?.updated || 0 },
    { key: 'deleted', label: i18n.global.t('client.7e6d1b1054d4'), count: props.stats?.deleted || 0 },
    { key: 'today', label: i18n.global.t('client.0048b6a408e3'), count: props.stats?.today || 0 },
]);

const columns = [
    { title: i18n.global.t('client.83cf0944547b'), key: 'time', width: 145 },
    { title: i18n.global.t('client.5401d32aca82'), key: 'type', width: 175 },
    { title: i18n.global.t('client.2c50939960ad'), key: 'service', width: 340 },
    { title: i18n.global.t('client.a13e220404d5'), key: 'detail', minWidth: 320 },
    { title: '', key: 'action', width: 72, align: 'center', fixed: 'right' },
];

const apply = () => {
    const query = {};
    if (filters.action) query.action = filters.action;
    if (filters.search && filters.search.trim()) query.search = filters.search.trim();
    if (filters.per_page && Number(filters.per_page) !== 20) query.per_page = filters.per_page;

    loading.value = true;
    router.get('/client/service-update', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const selectAction = (actionKey) => {
    filters.action = actionKey;
    apply();
};

const reset = () => {
    filters.action = '';
    filters.search = '';
    filters.per_page = 20;
    loading.value = true;
    router.get('/client/service-update', {}, {
        preserveState: false,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const openDetail = (record) => {
    activeRecord.value = record;
    detailOpen.value = true;
};

const badgeTone = (badge) => {
    const value = `${badge?.class || ''} ${badge?.text || ''}`.toLowerCase();
    if (value.includes('danger') || value.includes('tăng') || value.includes('xóa')) return 'danger';
    if (value.includes('success') || value.includes('giảm') || value.includes('mới')) return 'success';
    if (value.includes('warning') || value.includes('min') || value.includes('max')) return 'warning';
    if (value.includes('primary')) return 'primary';
    return 'info';
};

const formatIconSrc = (icon) => {
    if (!icon) return null;
    return icon.startsWith('/') || icon.startsWith('http') ? icon : `/${icon}`;
};

const formatShortDateTime = (time, date) => {
    const t = String(time || '').slice(0, 5);
    const d = String(date || '').replace(/^(\d{2}\/\d{2})\/\d{2}(\d{2})$/, '$1/$2');
    return [t, d].filter(Boolean).join(' ') || '-';
};
</script>

<template>
    <Head :title="$t('client.8b536b5fc029')" />
    <AppShell>
        <main class="su-page">
            <!-- Header -->
            <section class="su-header">
                <div class="su-header-left">
                    <div class="su-header-icon">
                        <SyncOutlined />
                    </div>
                    <div>
                        <h1 class="su-title">{{ $t('client.8b536b5fc029') }}</h1>
                        <p class="su-subtitle">{{ $t('client.235588a224cf') }}</p>
                    </div>
                </div>
                <div class="su-header-right">
                    <span v-if="selectedCurrency?.code" class="su-currency-pill">
                        <TagOutlined />
                        <span>Đơn vị: <strong>{{ selectedCurrency.code }}</strong></span>
                    </span>
                    <a-button class="su-refresh-btn" :loading="loading" @click="apply">
                        <template #icon><ReloadOutlined /></template>
                        {{ $t('client.38f5bb9b4587') }}
                    </a-button>
                </div>
            </section>

            <!-- 5 Equal Stat Cards -->
            <section class="su-stats-grid">
                <button
                    v-for="item in statItems"
                    :key="item.label"
                    type="button"
                    class="su-stat-card"
                    :class="[item.tone, { active: filters.action === item.key }]"
                    @click="selectAction(item.key)"
                >
                    <div class="su-stat-icon" :class="item.tone">
                        <component :is="item.icon" />
                    </div>
                    <div class="su-stat-meta">
                        <span class="su-stat-label">{{ item.label }}</span>
                        <strong class="su-stat-value">{{ item.value.toLocaleString('vi-VN') }}</strong>
                    </div>
                </button>
            </section>

            <!-- Main Table Card -->
            <section class="su-card">
                <!-- Toolbar -->
                <div class="su-toolbar">
                    <div class="su-tabs">
                        <button
                            v-for="tab in quickTabs"
                            :key="tab.key || 'all'"
                            type="button"
                            class="su-tab-btn"
                            :class="{ active: filters.action === tab.key }"
                            @click="selectAction(tab.key)"
                        >
                            <span>{{ tab.label }}</span>
                            <span class="su-tab-count">{{ Number(tab.count || 0).toLocaleString('vi-VN') }}</span>
                        </button>
                    </div>

                    <div class="su-toolbar-controls">
                        <a-input-search
                            v-model:value="filters.search"
                            allow-clear
                            placeholder="Tìm ID, tên dịch vụ, danh mục..."
                            class="su-search-input"
                            @search="apply"
                            @pressEnter="apply"
                        >
                            <template #prefix><SearchOutlined class="text-muted" /></template>
                        </a-input-search>

                        <a-select
                            v-model:value="filters.per_page"
                            class="su-perpage-select"
                            @change="apply"
                        >
                            <a-select-option :value="10">10 / trang</a-select-option>
                            <a-select-option :value="20">20 / trang</a-select-option>
                            <a-select-option :value="50">50 / trang</a-select-option>
                            <a-select-option :value="100">100 / trang</a-select-option>
                        </a-select>

                        <a-button
                            v-if="filters.action || filters.search || filters.per_page !== 20"
                            @click="reset"
                        >
                            <FilterOutlined /> Xóa lọc
                        </a-button>
                    </div>
                </div>

                <!-- Data Table -->
                <div class="su-table-wrap">
                    <a-table
                        :columns="columns"
                        :data-source="rows"
                        :loading="loading"
                        :row-key="(record) => record.id"
                        :pagination="false"
                        :scroll="{ x: 960 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="su-empty">
                                <a-empty :description="$t('client.5c11ff9dd091')" />
                            </div>
                        </template>

                        <template #bodyCell="{ column, record }">
                            <!-- Time -->
                            <template v-if="column.key === 'time'">
                                <a-tooltip :title="record.display?.human_time || `${record.display?.time || ''} ${record.display?.date || ''}`.trim()">
                                    <span class="su-time-inline">
                                        {{ formatShortDateTime(record.display?.time, record.display?.date) }}
                                    </span>
                                </a-tooltip>
                            </template>

                            <!-- Badges / Type -->
                            <template v-else-if="column.key === 'type'">
                                <div class="su-badges">
                                    <span
                                        v-for="badge in record.display?.badges || []"
                                        :key="badge.text"
                                        class="su-badge"
                                        :class="badgeTone(badge)"
                                    >
                                        {{ translatedBadge(badge.text) }}
                                    </span>
                                </div>
                            </template>

                            <!-- Category & Service -->
                            <template v-else-if="column.key === 'service'">
                                <div class="su-service-cell">
                                    <div class="su-cat-row">
                                        <img
                                            v-if="formatIconSrc(record.display?.platform_icon)"
                                            :src="formatIconSrc(record.display?.platform_icon)"
                                            alt=""
                                            class="su-plat-icon"
                                        />
                                        <span class="su-cat-name">{{ record.display?.category_name || '-' }}</span>
                                    </div>
                                    <div class="su-svc-row">
                                        <span class="su-svc-id">{{ record.display?.service_id || '-' }}</span>
                                        <span
                                            class="su-svc-name"
                                            :title="record.display?.service_full_name || record.display?.service_name"
                                        >
                                            {{ record.display?.service_full_name || record.display?.service_name || '-' }}
                                        </span>
                                    </div>
                                </div>
                            </template>

                            <!-- Details -->
                            <template v-else-if="column.key === 'detail'">
                                <div class="su-detail-list">
                                    <div
                                        v-for="(line, idx) in record.display?.detail_lines || []"
                                        :key="idx"
                                        class="su-detail-item"
                                    >
                                        <span class="su-detail-label">{{ translatedDetailLabel(line.label) }}</span>
                                        <span class="su-detail-val" v-html="translatedDetailHtml(line.html)"></span>
                                    </div>
                                    <span v-if="!(record.display?.detail_lines || []).length" class="su-muted">—</span>
                                </div>
                            </template>

                            <!-- Action -->
                            <template v-else-if="column.key === 'action'">
                                <a-tooltip title="Xem chi tiết">
                                    <a-button
                                        type="text"
                                        shape="circle"
                                        class="su-eye-btn"
                                        @click="openDetail(record)"
                                    >
                                        <template #icon><EyeOutlined /></template>
                                    </a-button>
                                </a-tooltip>
                            </template>
                        </template>
                    </a-table>
                </div>

                <!-- Pagination -->
                <div class="su-pagination-wrap">
                    <AntPagination
                        :links="logs?.links"
                        :from="logs?.from"
                        :to="logs?.to"
                        :total="logs?.total"
                        :current-page="logs?.current_page"
                        :per-page="logs?.per_page"
                    />
                </div>
            </section>

            <!-- Detail Modal -->
            <a-modal
                v-model:open="detailOpen"
                :footer="null"
                width="620px"
                centered
                class="su-detail-modal"
            >
                <template #title>
                    <div class="su-modal-title">
                        <AppstoreOutlined class="su-modal-icon" />
                        <span>Chi tiết cập nhật dịch vụ</span>
                    </div>
                </template>

                <div v-if="activeRecord" class="su-modal-body">
                    <div class="su-modal-top">
                        <div class="su-badges">
                            <span
                                v-for="badge in activeRecord.display?.badges || []"
                                :key="badge.text"
                                class="su-badge"
                                :class="badgeTone(badge)"
                            >
                                {{ translatedBadge(badge.text) }}
                            </span>
                        </div>
                        <span class="su-modal-time">
                            <ClockCircleOutlined />
                            {{ activeRecord.display?.date }} • {{ activeRecord.display?.time }}
                        </span>
                    </div>

                    <div class="su-modal-info-box">
                        <div class="su-info-row">
                            <span class="su-info-key">Danh mục:</span>
                            <strong class="su-info-val">{{ activeRecord.display?.category_name || '-' }}</strong>
                        </div>
                        <div class="su-info-row">
                            <span class="su-info-key">Mã dịch vụ:</span>
                            <span class="su-svc-id">{{ activeRecord.display?.service_id || '-' }}</span>
                        </div>
                        <div class="su-info-row">
                            <span class="su-info-key">Tên dịch vụ:</span>
                            <span class="su-info-val">{{ activeRecord.display?.service_full_name || activeRecord.display?.service_name || '-' }}</span>
                        </div>
                    </div>

                    <div class="su-modal-changes">
                        <div class="su-section-label">Nội dung thay đổi</div>
                        <div class="su-detail-list">
                            <div
                                v-for="(line, idx) in activeRecord.display?.detail_lines || []"
                                :key="idx"
                                class="su-detail-item modal-item"
                            >
                                <span class="su-detail-label">{{ translatedDetailLabel(line.label) }}</span>
                                <span class="su-detail-val" v-html="translatedDetailHtml(line.html)"></span>
                            </div>
                            <span v-if="!(activeRecord.display?.detail_lines || []).length" class="su-muted">
                                Không có chi tiết bổ sung.
                            </span>
                        </div>
                    </div>

                    <div class="su-modal-footer">
                        <a-button @click="detailOpen = false">Đóng</a-button>
                        <Link
                            v-if="activeRecord.display?.service_db_id && activeRecord.display?.action !== 'deleted'"
                            :href="`/client/order?service=${activeRecord.display.service_db_id}`"
                            class="ant-btn ant-btn-primary su-order-link"
                        >
                            <ShoppingCartOutlined />
                            <span>Đặt dịch vụ này</span>
                            <ArrowRightOutlined />
                        </Link>
                    </div>
                </div>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.su-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 32px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.su-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.su-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.su-header-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #fff;
    display: grid;
    place-items: center;
    font-size: 21px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.su-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.su-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.su-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.su-currency-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    font-size: 12.5px;
    color: #475569;
}
.su-currency-pill strong {
    color: #2563eb;
}
.su-refresh-btn {
    border-radius: 9px;
    font-weight: 600;
}

/* 5 Equal-Width Stat Cards */
.su-stats-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.su-stat-card {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 16px 18px;
    background: #ffffff;
    border: 1.5px solid #e8edf5;
    border-radius: 14px;
    text-align: left;
    cursor: pointer;
    transition: all 0.18s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.su-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.su-stat-card.active.blue { border-color: #2563eb; background: #f8fbff; }
.su-stat-card.active.green { border-color: #16a34a; background: #f6fef9; }
.su-stat-card.active.cyan { border-color: #0891b2; background: #f3fcfe; }
.su-stat-card.active.red { border-color: #ef4444; background: #fff7f7; }
.su-stat-card.active.amber { border-color: #f59e0b; background: #fffdf5; }

.su-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.su-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.su-stat-icon.green { color: #16a34a; background: #ecfdf5; }
.su-stat-icon.cyan { color: #0891b2; background: #ecfeff; }
.su-stat-icon.red { color: #ef4444; background: #fef2f2; }
.su-stat-icon.amber { color: #d97706; background: #fffbeb; }

.su-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.su-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.su-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
}

/* Main Card */
.su-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

/* Toolbar */
.su-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}
.su-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.su-tab-btn {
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
.su-tab-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.su-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}
.su-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.07);
    color: inherit;
}
.su-tab-btn.active .su-tab-count {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.su-toolbar-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.su-search-input {
    width: 260px;
}
.su-perpage-select {
    width: 120px;
}

/* Table */
.su-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.su-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: top;
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.su-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

/* Time Cell */
.su-time-inline {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

/* Badges */
.su-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}
.su-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 700;
    line-height: 1.3;
    white-space: nowrap;
}
.su-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.su-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.su-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.su-badge.primary { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
.su-badge.info { background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd; }

/* Service Cell */
.su-service-cell {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.su-cat-row {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.su-plat-icon {
    width: 16px;
    height: 16px;
    object-fit: contain;
    border-radius: 4px;
    flex-shrink: 0;
}
.su-cat-name {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}
.su-svc-row {
    display: flex;
    align-items: flex-start;
    gap: 7px;
}
.su-svc-id {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 1px 7px;
    border-radius: 6px;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}
.su-svc-name {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Detail Lines */
.su-detail-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.su-detail-item {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 13px;
    line-height: 1.45;
}
.su-detail-label {
    color: #64748b;
    font-weight: 600;
    font-size: 12px;
}
.su-detail-val {
    color: #1e293b;
}
.su-detail-val :deep(.text-success) { color: #059669; font-weight: 700; }
.su-detail-val :deep(.text-danger) { color: #dc2626; font-weight: 700; }
.su-detail-val :deep(.text-warning) { color: #d97706; font-weight: 700; }
.su-detail-val :deep(.text-info) { color: #0284c7; font-weight: 600; }
.su-detail-val :deep(.text-muted) { color: #94a3b8; }
.su-detail-val :deep(.text-decoration-line-through) { text-decoration: line-through; }
.su-detail-val :deep(.badge) {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
}
.su-detail-val :deep(.bg-light-success) { background: #ecfdf5; color: #059669; }
.su-detail-val :deep(.bg-light-danger) { background: #fef2f2; color: #dc2626; }
.su-detail-val :deep(.bg-light-primary) { background: #eff6ff; color: #2563eb; }
.su-detail-val :deep(.bg-light-secondary) { background: #f1f5f9; color: #475569; }
.su-muted { color: #94a3b8; }

.su-eye-btn {
    color: #64748b;
}
.su-eye-btn:hover {
    color: #2563eb !important;
    background: #eff6ff !important;
}

.su-empty {
    padding: 36px 0;
}

.su-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Modal */
.su-modal-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #0f172a;
}
.su-modal-icon {
    color: #2563eb;
    font-size: 18px;
}
.su-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 6px;
}
.su-modal-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.su-modal-time {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    color: #64748b;
}
.su-modal-info-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.su-info-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
}
.su-info-key {
    color: #64748b;
    min-width: 92px;
    flex-shrink: 0;
}
.su-info-val {
    color: #0f172a;
    word-break: break-word;
}
.su-section-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #64748b;
    margin-bottom: 8px;
}
.su-detail-item.modal-item {
    padding: 8px 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.su-modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 6px;
    border-top: 1px solid #f1f5f9;
}
.su-order-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

/* Responsive */
@media (max-width: 1200px) {
    .su-stats-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 768px) {
    .su-page {
        padding: 14px 12px 24px;
    }
    .su-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .su-stat-card {
        padding: 12px 13px;
    }
    .su-stat-value {
        font-size: 18px;
    }
    .su-toolbar {
        padding: 12px 14px;
    }
    .su-search-input {
        width: 100%;
    }
    .su-toolbar-controls {
        width: 100%;
    }
}
</style>
