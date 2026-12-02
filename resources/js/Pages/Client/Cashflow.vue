<script setup>
import { i18n } from '../../i18n';
import { computed, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDownOutlined,
    ArrowRightOutlined,
    ArrowUpOutlined,
    CalendarOutlined,
    ClockCircleOutlined,
    EyeOutlined,
    FilterOutlined,
    PlusCircleOutlined,
    ReloadOutlined,
    SearchOutlined,
    SwapOutlined,
    WalletOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';

const props = defineProps({
    cashflows: { type: Object, default: () => ({ data: [], links: [] }) },
    summary: { type: Object, default: () => ({}) },
    currency: { type: Object, default: () => null },
    filters: { type: Object, default: () => ({}) },
    types: { type: Array, default: () => [] },
});

const form = reactive({
    type: props.filters?.type || '',
    search: props.filters?.search || '',
    date_from: props.filters?.date_from || '',
    date_to: props.filters?.date_to || '',
    per_page: Number(props.filters?.per_page || 20),
});

const loading = ref(false);
const detailOpen = ref(false);
const activeTx = ref(null);

const rows = computed(() => props.cashflows?.data || []);

const money = (value) => {
    const number = Number(value || 0);
    if (props.currency?.code && props.currency.code !== 'VND') {
        const decimals = Math.max(2, Number(props.currency.decimal_places || 2));
        return (
            new Intl.NumberFormat('vi-VN', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            }).format(number) + ` ${props.currency.symbol || props.currency.code}`
        );
    }
    return new Intl.NumberFormat('vi-VN').format(number) + '₫';
};

const typeLabel = (type, fallback) => {
    const key = {
        initial: 'fix_cashflow_initial',
        deposit: 'fix_cashflow_deposit',
        refund: 'fix_cashflow_refund',
        order: 'fix_cashflow_order',
        product_order: 'fix_cashflow_product',
        product_refund: 'fix_cashflow_product_refund',
        birthday_gift: 'fix_cashflow_birthday',
        manual: 'fix_cashflow_manual',
    }[type];
    return key ? i18n.global.t('client.' + key) : fallback || type;
};

const typeTone = (type) =>
    ({
        deposit: 'success',
        refund: 'warning',
        product_refund: 'warning',
        order: 'danger',
        product_order: 'danger',
        birthday_gift: 'purple',
        initial: 'info',
        manual: 'primary',
    })[type] || 'neutral';

const statCards = computed(() => [
    {
        key: 'balance',
        filterType: null,
        label: i18n.global.t('client.0f33e086d651'),
        value: money(props.summary?.current_balance_display),
        icon: WalletOutlined,
        tone: 'blue',
    },
    {
        key: 'deposit',
        filterType: 'deposit',
        label: i18n.global.t('client.468e5731f0df'),
        value: money(props.summary?.total_deposit_display),
        icon: ArrowDownOutlined,
        tone: 'green',
    },
    {
        key: 'order',
        filterType: 'order',
        label: i18n.global.t('client.7817b9419691'),
        value: money(props.summary?.total_order_display),
        icon: ArrowUpOutlined,
        tone: 'red',
    },
    {
        key: 'refund',
        filterType: 'refund',
        label: i18n.global.t('client.0c97a4436372'),
        value: money(props.summary?.total_refund_display),
        icon: SwapOutlined,
        tone: 'amber',
    },
]);

const quickTabs = computed(() => [
    { key: '', label: i18n.global.t('client.f7a578dcbdca') },
    { key: 'deposit', label: typeLabel('deposit', 'Nạp tiền') },
    { key: 'order', label: typeLabel('order', 'Đặt hàng') },
    { key: 'refund', label: typeLabel('refund', 'Hoàn tiền') },
    { key: 'product_order', label: typeLabel('product_order', 'Mua sản phẩm') },
]);

const hasActiveFilters = computed(
    () => Boolean(form.type || form.search?.trim() || form.date_from || form.date_to || Number(form.per_page) !== 20),
);

const columns = computed(() => [
    { title: i18n.global.t('client.83cf0944547b'), key: 'time', width: 150 },
    { title: i18n.global.t('client.3315e1da09fb'), key: 'type', width: 175 },
    { title: i18n.global.t('client.d5261b2d2127'), key: 'amount', width: 155, align: 'right' },
    { title: i18n.global.t('client.ad7951976b8d'), key: 'before', width: 145, align: 'right' },
    { title: i18n.global.t('client.ad0a3e28732b'), key: 'after', width: 145, align: 'right' },
    { title: i18n.global.t('client.abdf05335d79'), key: 'description', minWidth: 260 },
    { title: '', key: 'action', width: 64, align: 'center', fixed: 'right' },
]);

const apply = () => {
    const query = {};
    if (form.type) query.type = form.type;
    if (form.search?.trim()) query.search = form.search.trim();
    if (form.date_from) query.date_from = form.date_from;
    if (form.date_to) query.date_to = form.date_to;
    if (Number(form.per_page) !== 20) query.per_page = Number(form.per_page);

    loading.value = true;
    router.get('/client/cashflow', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const selectType = (typeKey) => {
    form.type = typeKey;
    apply();
};

const handleCardClick = (card) => {
    if (!card.filterType) return;
    form.type = form.type === card.filterType ? '' : card.filterType;
    apply();
};

const reset = () => {
    form.type = '';
    form.search = '';
    form.date_from = '';
    form.date_to = '';
    form.per_page = 20;
    loading.value = true;
    router.get('/client/cashflow', {}, {
        preserveState: false,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const openDetail = (record) => {
    activeTx.value = record;
    detailOpen.value = true;
};

const formatShortDateTime = (time, date) => {
    const t = String(time || '').slice(0, 5);
    const d = String(date || '').replace(/^(\d{2}\/\d{2})\/\d{2}(\d{2})$/, '$1/$2');
    return [t, d].filter(Boolean).join(' ') || '-';
};
</script>

<template>
    <Head :title="$t('client.f963de75d567')" />
    <AppShell>
        <main class="cf-page">
            <!-- Page Header -->
            <section class="cf-header">
                <div class="cf-header-left">
                    <div class="cf-header-icon">
                        <WalletOutlined />
                    </div>
                    <div>
                        <h1 class="cf-title">{{ $t('client.45e4b29c7d54') }}</h1>
                        <p class="cf-subtitle">{{ $t('client.5cc79032e863') }}</p>
                    </div>
                </div>
                <div class="cf-header-right">
                    <a-button class="cf-btn" :loading="loading" @click="apply">
                        <template #icon><ReloadOutlined /></template>
                        {{ $t('client.38f5bb9b4587') }}
                    </a-button>
                    <Link href="/client/deposit" class="ant-btn ant-btn-primary cf-deposit-btn">
                        <PlusCircleOutlined />
                        <span>{{ $t('client.cf_deposit_now') }}</span>
                    </Link>
                </div>
            </section>

            <!-- 4 Stat Cards -->
            <section class="cf-stats-grid">
                <div
                    v-for="card in statCards"
                    :key="card.key"
                    class="cf-stat-card"
                    :class="[
                        card.tone,
                        {
                            clickable: !!card.filterType,
                            active: card.filterType && form.type === card.filterType,
                        },
                    ]"
                    @click="handleCardClick(card)"
                >
                    <div class="cf-stat-icon" :class="card.tone">
                        <component :is="card.icon" />
                    </div>
                    <div class="cf-stat-meta">
                        <span class="cf-stat-label">{{ card.label }}</span>
                        <strong class="cf-stat-value">{{ card.value }}</strong>
                    </div>
                </div>
            </section>

            <!-- Main Table Card -->
            <section class="cf-card">
                <!-- Quick Filter Tabs + Search -->
                <div class="cf-toolbar">
                    <div class="cf-tabs">
                        <button
                            v-for="tab in quickTabs"
                            :key="tab.key || 'all'"
                            type="button"
                            class="cf-tab-btn"
                            :class="{ active: form.type === tab.key }"
                            @click="selectType(tab.key)"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <div class="cf-search-wrap">
                        <a-input-search
                            v-model:value="form.search"
                            allow-clear
                            :placeholder="$t('client.cf_search_placeholder')"
                            class="cf-search-input"
                            @search="apply"
                            @pressEnter="apply"
                        >
                            <template #prefix><SearchOutlined class="cf-muted-ico" /></template>
                        </a-input-search>
                    </div>
                </div>

                <!-- Advanced Filter Strip -->
                <div class="cf-filter-bar">
                    <div class="cf-filter-item">
                        <label>{{ $t('client.3315e1da09fb') }}</label>
                        <a-select
                            v-model:value="form.type"
                            allow-clear
                            :placeholder="$t('client.f7a578dcbdca')"
                            class="w-full"
                            @change="apply"
                        >
                            <a-select-option value="">{{ $t('client.f7a578dcbdca') }}</a-select-option>
                            <a-select-option v-for="item in types" :key="item.value" :value="item.value">
                                {{ typeLabel(item.value, item.label) }}
                            </a-select-option>
                        </a-select>
                    </div>

                    <div class="cf-filter-item">
                        <label>{{ $t('client.ea7c92c61e95') }}</label>
                        <a-input v-model:value="form.date_from" type="date" @change="apply">
                            <template #prefix><CalendarOutlined class="cf-muted-ico" /></template>
                        </a-input>
                    </div>

                    <div class="cf-filter-item">
                        <label>{{ $t('client.fe67ba88ffb9') }}</label>
                        <a-input v-model:value="form.date_to" type="date" @change="apply">
                            <template #prefix><CalendarOutlined class="cf-muted-ico" /></template>
                        </a-input>
                    </div>

                    <div class="cf-filter-item cf-perpage-item">
                        <label>{{ $t('client.3b801f21e6c4') }}</label>
                        <a-select v-model:value="form.per_page" class="w-full" @change="apply">
                            <a-select-option :value="20">{{ $t('client.7344c6b3de1b') }}</a-select-option>
                            <a-select-option :value="50">{{ $t('client.c3a5ae7306a1') }}</a-select-option>
                            <a-select-option :value="100">{{ $t('client.53c598cd849d') }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="cf-filter-actions">
                        <a-button type="primary" :loading="loading" @click="apply">
                            <FilterOutlined /> {{ $t('client.d0242d1abc66') }}
                        </a-button>
                        <a-button v-if="hasActiveFilters" @click="reset">
                            <ReloadOutlined /> {{ $t('client.cf_clear_filter') }}
                        </a-button>
                    </div>
                </div>

                <!-- Table -->
                <div class="cf-table-wrap">
                    <a-table
                        :columns="columns"
                        :data-source="rows"
                        :loading="loading"
                        row-key="id"
                        :pagination="false"
                        :scroll="{ x: 1020 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="cf-empty">
                                <a-empty :description="$t('client.3bd49857d369')" />
                            </div>
                        </template>

                        <template #bodyCell="{ column, record }">
                            <!-- Time -->
                            <template v-if="column.key === 'time'">
                                <a-tooltip :title="`${record.created_time || ''} ${record.created_date || ''}`.trim()">
                                    <span class="cf-time-inline">
                                        {{ formatShortDateTime(record.created_time, record.created_date) }}
                                    </span>
                                </a-tooltip>
                            </template>

                            <!-- Type -->
                            <template v-else-if="column.key === 'type'">
                                <span class="cf-type-badge" :class="typeTone(record.type)">
                                    <ArrowDownOutlined v-if="Number(record.amount) > 0" class="cf-dir-ico" />
                                    <ArrowUpOutlined v-else-if="Number(record.amount) < 0" class="cf-dir-ico" />
                                    <span>{{ typeLabel(record.type, record.type_text) }}</span>
                                </span>
                            </template>

                            <!-- Amount -->
                            <template v-else-if="column.key === 'amount'">
                                <span
                                    class="cf-amount-pill"
                                    :class="Number(record.amount) >= 0 ? 'income' : 'expense'"
                                >
                                    {{ record.formatted_amount_display }}
                                </span>
                            </template>

                            <!-- Balance Before -->
                            <template v-else-if="column.key === 'before'">
                                <span class="cf-num-muted">{{ record.balance_before_label }}</span>
                            </template>

                            <!-- Balance After -->
                            <template v-else-if="column.key === 'after'">
                                <strong class="cf-num-strong">{{ record.balance_after_label }}</strong>
                            </template>

                            <!-- Description -->
                            <template v-else-if="column.key === 'description'">
                                <div class="cf-desc" :title="record.description">
                                    {{ record.description || '—' }}
                                </div>
                            </template>

                            <!-- Action -->
                            <template v-else-if="column.key === 'action'">
                                <a-tooltip :title="$t('client.cf_view_detail')">
                                    <a-button
                                        type="text"
                                        shape="circle"
                                        class="cf-eye-btn"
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
                <div class="cf-pagination-wrap">
                    <AntPagination
                        :links="cashflows?.links"
                        :from="cashflows?.from"
                        :to="cashflows?.to"
                        :total="cashflows?.total"
                        :current-page="cashflows?.current_page"
                        :per-page="cashflows?.per_page"
                    />
                </div>
            </section>

            <!-- Transaction Detail Modal -->
            <a-modal
                v-model:open="detailOpen"
                :footer="null"
                width="520px"
                centered
            >
                <template #title>
                    <div class="cf-modal-title">
                        <SwapOutlined class="cf-modal-icon" />
                        <span>{{ $t('client.cf_detail_title') }}</span>
                    </div>
                </template>

                <div v-if="activeTx" class="cf-modal-body">
                    <div class="cf-modal-amount-box" :class="Number(activeTx.amount) >= 0 ? 'income' : 'expense'">
                        <span class="cf-type-badge" :class="typeTone(activeTx.type)">
                            {{ typeLabel(activeTx.type, activeTx.type_text) }}
                        </span>
                        <strong class="cf-modal-amount">{{ activeTx.formatted_amount_display }}</strong>
                        <span class="cf-modal-time">
                            <ClockCircleOutlined />
                            {{ activeTx.created_date }} • {{ activeTx.created_time }}
                        </span>
                    </div>

                    <div class="cf-balance-flow">
                        <div class="cf-flow-box">
                            <small>{{ $t('client.ad7951976b8d') }}</small>
                            <span>{{ activeTx.balance_before_label }}</span>
                        </div>
                        <ArrowRightOutlined class="cf-flow-arrow" />
                        <div class="cf-flow-box after">
                            <small>{{ $t('client.ad0a3e28732b') }}</small>
                            <strong>{{ activeTx.balance_after_label }}</strong>
                        </div>
                    </div>

                    <div class="cf-modal-info">
                        <div class="cf-info-row">
                            <span class="cf-info-key">{{ $t('client.cf_tx_id') }}:</span>
                            <span class="cf-tx-id">#{{ activeTx.id }}</span>
                        </div>
                        <div class="cf-info-row">
                            <span class="cf-info-key">{{ $t('client.abdf05335d79') }}:</span>
                            <span class="cf-info-val">{{ activeTx.description || '—' }}</span>
                        </div>
                    </div>

                    <div class="cf-modal-footer">
                        <a-button type="primary" @click="detailOpen = false">{{ $t('client.cf_close') }}</a-button>
                    </div>
                </div>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.cf-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 32px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.cf-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.cf-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.cf-header-icon {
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
.cf-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.cf-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.cf-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.cf-btn {
    border-radius: 9px;
    font-weight: 600;
}
.cf-deposit-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 9px;
    font-weight: 600;
    text-decoration: none;
}

/* 4 Equal Stat Cards */
.cf-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.cf-stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 20px;
    background: #ffffff;
    border: 1.5px solid #e8edf5;
    border-radius: 14px;
    transition: all 0.18s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.cf-stat-card.clickable {
    cursor: pointer;
}
.cf-stat-card.clickable:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.cf-stat-card.blue {
    background: linear-gradient(135deg, #ffffff 60%, #eff6ff 100%);
    border-color: #dbeafe;
}
.cf-stat-card.active.green { border-color: #16a34a; background: #f6fef9; }
.cf-stat-card.active.red { border-color: #ef4444; background: #fff7f7; }
.cf-stat-card.active.amber { border-color: #f59e0b; background: #fffdf5; }

.cf-stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.cf-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.cf-stat-icon.green { color: #16a34a; background: #ecfdf5; }
.cf-stat-icon.red { color: #ef4444; background: #fef2f2; }
.cf-stat-icon.amber { color: #d97706; background: #fffbeb; }

.cf-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.cf-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.cf-stat-value {
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Main Card */
.cf-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

/* Toolbar */
.cf-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}
.cf-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.cf-tab-btn {
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.16s ease;
}
.cf-tab-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.cf-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}
.cf-search-input {
    width: 270px;
}
.cf-muted-ico {
    color: #94a3b8;
}

/* Filter Strip */
.cf-filter-bar {
    display: grid;
    grid-template-columns: 1.2fr 1fr 1fr 130px auto;
    gap: 12px;
    align-items: end;
    padding: 14px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
}
.cf-filter-item label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 5px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.w-full {
    width: 100%;
}
.cf-filter-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Table */
.cf-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #ffffff;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.cf-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.cf-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

/* Time Cell */
.cf-time-inline {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

/* Type Badges */
.cf-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
}
.cf-dir-ico {
    font-size: 11px;
}
.cf-type-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.cf-type-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.cf-type-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.cf-type-badge.primary { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
.cf-type-badge.info { background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd; }
.cf-type-badge.purple { background: #faf5ff; color: #7c3aed; border: 1px solid #ddd6fe; }
.cf-type-badge.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

/* Amounts */
.cf-amount-pill {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.cf-amount-pill.income {
    color: #059669;
    background: #ecfdf5;
}
.cf-amount-pill.expense {
    color: #dc2626;
    background: #fef2f2;
}
.cf-num-muted {
    font-size: 13px;
    color: #64748b;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.cf-num-strong {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.cf-desc {
    font-size: 13px;
    color: #334155;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.cf-eye-btn {
    color: #64748b;
}
.cf-eye-btn:hover {
    color: #2563eb !important;
    background: #eff6ff !important;
}

.cf-empty {
    padding: 36px 0;
}
.cf-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Detail Modal */
.cf-modal-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #0f172a;
}
.cf-modal-icon {
    color: #2563eb;
    font-size: 17px;
}
.cf-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 6px;
}
.cf-modal-amount-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 18px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
}
.cf-modal-amount-box.income {
    background: #f0fdf4;
    border-color: #bbf7d0;
}
.cf-modal-amount-box.expense {
    background: #fef2f2;
    border-color: #fecaca;
}
.cf-modal-amount {
    font-size: 26px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.cf-modal-amount-box.income .cf-modal-amount { color: #059669; }
.cf-modal-amount-box.expense .cf-modal-amount { color: #dc2626; }
.cf-modal-time {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    color: #64748b;
}

.cf-balance-flow {
    display: flex;
    align-items: center;
    gap: 10px;
}
.cf-flow-box {
    flex: 1;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.cf-flow-box.after {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.cf-flow-box small {
    font-size: 11.5px;
    color: #64748b;
}
.cf-flow-box span,
.cf-flow-box strong {
    font-size: 14.5px;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.cf-flow-arrow {
    color: #94a3b8;
    flex-shrink: 0;
}

.cf-modal-info {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.cf-info-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
}
.cf-info-key {
    color: #64748b;
    min-width: 96px;
    flex-shrink: 0;
}
.cf-info-val {
    color: #0f172a;
    word-break: break-word;
    line-height: 1.5;
}
.cf-tx-id {
    font-weight: 700;
    color: #2563eb;
}
.cf-modal-footer {
    display: flex;
    justify-content: flex-end;
    padding-top: 6px;
    border-top: 1px solid #f1f5f9;
}

/* Responsive */
@media (max-width: 1150px) {
    .cf-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .cf-filter-bar {
        grid-template-columns: 1fr 1fr;
    }
    .cf-filter-actions {
        grid-column: 1 / -1;
    }
}
@media (max-width: 700px) {
    .cf-page {
        padding: 14px 12px 24px;
    }
    .cf-stats-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .cf-toolbar {
        padding: 12px 14px;
    }
    .cf-search-wrap,
    .cf-search-input {
        width: 100%;
    }
    .cf-filter-bar {
        grid-template-columns: 1fr;
        padding: 12px 14px;
    }
}
</style>
