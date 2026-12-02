<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import {
    CheckCircleOutlined,
    ClockCircleOutlined,
    CustomerServiceOutlined,
    EyeOutlined,
    FilterOutlined,
    MessageOutlined,
    PlusOutlined,
    ReloadOutlined,
    SearchOutlined,
    SyncOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../../Layouts/AppShell.vue';
import AntPagination from '../../../Components/AntPagination.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    tickets: { type: Object, default: () => ({ data: [], links: [] }) },
    stats: { type: Object, default: () => ({}) },
    status: { type: String, default: 'all' },
    search: { type: String, default: '' },
    perPage: { type: [String, Number], default: 20 },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const filters = reactive({
    status: props.status || 'all',
    search: props.search || '',
    per_page: Number(props.perPage || 20),
});

const loading = ref(false);
const rows = computed(() => props.tickets?.data || []);

// Format "d/m/Y H:i" -> "H:i d/m/y"
const formatShortDateTime = (raw) => {
    if (!raw) return '-';
    const match = String(raw).match(/^(\d{2})\/(\d{2})\/\d{2}(\d{2})\s+(\d{2}:\d{2})/);
    if (match) {
        return `${match[4]} ${match[1]}/${match[2]}/${match[3]}`;
    }
    return raw;
};

const statusMeta = (value) => {
    if (value === 'open') return { label: tr('Đang mở', 'Open'), tone: 'warning' };
    if (value === 'in_progress') return { label: tr('Đang xử lý', 'In Progress'), tone: 'info' };
    if (value === 'resolved') return { label: tr('Đã giải quyết', 'Resolved'), tone: 'success' };
    if (value === 'closed') return { label: tr('Đã đóng', 'Closed'), tone: 'neutral' };
    return { label: value || '-', tone: 'neutral' };
};

const priorityMeta = (value) => {
    if (value === 'low') return { label: tr('Thấp', 'Low'), tone: 'info' };
    if (value === 'normal') return { label: tr('Bình thường', 'Normal'), tone: 'primary' };
    if (value === 'high') return { label: tr('Cao', 'High'), tone: 'warning' };
    if (value === 'urgent') return { label: tr('Khẩn cấp', 'Urgent'), tone: 'danger' };
    return { label: value || '-', tone: 'neutral' };
};

const statCards = computed(() => [
    {
        key: 'all',
        label: tr('Tổng Ticket', 'Total Tickets'),
        value: Number(props.stats?.total || 0),
        icon: CustomerServiceOutlined,
        tone: 'blue',
    },
    {
        key: 'open',
        label: tr('Đang mở', 'Open'),
        value: Number(props.stats?.open || 0),
        icon: ClockCircleOutlined,
        tone: 'amber',
    },
    {
        key: 'in_progress',
        label: tr('Đang xử lý', 'In Progress'),
        value: Number(props.stats?.in_progress || 0),
        icon: SyncOutlined,
        tone: 'cyan',
    },
    {
        key: 'resolved',
        label: tr('Đã giải quyết', 'Resolved'),
        value: Number(props.stats?.resolved || 0),
        icon: CheckCircleOutlined,
        tone: 'green',
    },
]);

const quickTabs = computed(() => [
    { key: 'all', label: tr('Tất cả', 'All'), count: props.stats?.total || 0 },
    { key: 'open', label: tr('Đang mở', 'Open'), count: props.stats?.open || 0 },
    { key: 'in_progress', label: tr('Đang xử lý', 'In Progress'), count: props.stats?.in_progress || 0 },
    { key: 'resolved', label: tr('Đã giải quyết', 'Resolved'), count: props.stats?.resolved || 0 },
    { key: 'closed', label: tr('Đã đóng', 'Closed'), count: props.stats?.closed || 0 },
]);

const columns = computed(() => [
    { title: tr('Mã Ticket', 'Ticket #'), key: 'number', width: 135 },
    { title: tr('Tiêu đề', 'Subject'), key: 'title', minWidth: 260 },
    { title: tr('Bộ phận', 'Department'), key: 'department', width: 155 },
    { title: tr('Ưu tiên', 'Priority'), key: 'priority', width: 120, align: 'center' },
    { title: tr('Trạng thái', 'Status'), key: 'status', width: 135, align: 'center' },
    { title: tr('Thời gian', 'Created'), key: 'time', width: 135 },
    { title: '', key: 'action', width: 72, align: 'right', fixed: 'right' },
]);

const hasActiveFilters = computed(
    () => Boolean((filters.status && filters.status !== 'all') || filters.search?.trim() || Number(filters.per_page) !== 20),
);

const apply = () => {
    const query = {};
    if (filters.status && filters.status !== 'all') query.status = filters.status;
    if (filters.search?.trim()) query.search = filters.search.trim();
    if (Number(filters.per_page) !== 20) query.per_page = Number(filters.per_page);

    loading.value = true;
    router.get('/client/tickets', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};

const selectStatus = (statusKey) => {
    filters.status = statusKey;
    apply();
};

const reset = () => {
    filters.status = 'all';
    filters.search = '';
    filters.per_page = 20;
    loading.value = true;
    router.get('/client/tickets', {}, {
        preserveState: false,
        replace: true,
        onFinish: () => {
            loading.value = false;
        },
    });
};
</script>

<template>
    <Head :title="tr('Hỗ trợ khách hàng (Tickets)', 'Support Tickets')" />
    <AppShell>
        <main class="tk-page">
            <!-- Header -->
            <section class="tk-header">
                <div class="tk-header-left">
                    <div class="tk-header-icon">
                        <CustomerServiceOutlined />
                    </div>
                    <div>
                        <h1 class="tk-title">{{ tr('Hỗ trợ & Khiếu nại', 'Support Tickets') }}</h1>
                        <p class="tk-subtitle">
                            {{
                                tr(
                                    'Gửi yêu cầu hỗ trợ đơn hàng, nạp tiền hoặc kỹ thuật — đội ngũ CSKH luôn sẵn sàng 24/7.',
                                    'Submit order, billing or technical requests — our support team responds 24/7.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="tk-header-right">
                    <a-button class="tk-btn" :loading="loading" @click="apply">
                        <template #icon><ReloadOutlined /></template>
                        {{ tr('Làm mới', 'Refresh') }}
                    </a-button>
                    <Link href="/client/tickets/create" class="ant-btn ant-btn-primary tk-create-btn">
                        <PlusOutlined />
                        <span>{{ tr('Tạo Ticket mới', 'New Ticket') }}</span>
                    </Link>
                </div>
            </section>

            <!-- 4 Stat Cards -->
            <section class="tk-stats-grid">
                <button
                    v-for="card in statCards"
                    :key="card.key"
                    type="button"
                    class="tk-stat-card"
                    :class="[card.tone, { active: filters.status === card.key }]"
                    @click="selectStatus(card.key)"
                >
                    <div class="tk-stat-icon" :class="card.tone">
                        <component :is="card.icon" />
                    </div>
                    <div class="tk-stat-meta">
                        <span class="tk-stat-label">{{ card.label }}</span>
                        <strong class="tk-stat-value">{{ card.value.toLocaleString('vi-VN') }}</strong>
                    </div>
                </button>
            </section>

            <!-- Main Table Card -->
            <section class="tk-card">
                <!-- Toolbar -->
                <div class="tk-toolbar">
                    <div class="tk-tabs">
                        <button
                            v-for="tab in quickTabs"
                            :key="tab.key"
                            type="button"
                            class="tk-tab-btn"
                            :class="{ active: filters.status === tab.key }"
                            @click="selectStatus(tab.key)"
                        >
                            <span>{{ tab.label }}</span>
                            <span class="tk-tab-count">{{ Number(tab.count || 0).toLocaleString('vi-VN') }}</span>
                        </button>
                    </div>

                    <div class="tk-toolbar-controls">
                        <a-input-search
                            v-model:value="filters.search"
                            allow-clear
                            :placeholder="tr('Tìm mã ticket, tiêu đề...', 'Search ticket #, subject...')"
                            class="tk-search-input"
                            @search="apply"
                            @pressEnter="apply"
                        >
                            <template #prefix><SearchOutlined class="tk-muted-ico" /></template>
                        </a-input-search>

                        <a-select v-model:value="filters.per_page" class="tk-perpage-select" @change="apply">
                            <a-select-option :value="10">10 / {{ tr('trang', 'page') }}</a-select-option>
                            <a-select-option :value="20">20 / {{ tr('trang', 'page') }}</a-select-option>
                            <a-select-option :value="50">50 / {{ tr('trang', 'page') }}</a-select-option>
                        </a-select>

                        <a-button v-if="hasActiveFilters" @click="reset">
                            <FilterOutlined /> {{ tr('Xóa lọc', 'Clear') }}
                        </a-button>
                    </div>
                </div>

                <!-- Table -->
                <div class="tk-table-wrap">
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
                            <div class="tk-empty">
                                <a-empty :description="tr('Bạn chưa có yêu cầu hỗ trợ nào', 'No support tickets yet')" />
                                <Link href="/client/tickets/create" class="ant-btn ant-btn-primary mt-3 tk-create-btn">
                                    <PlusOutlined />
                                    <span>{{ tr('Gửi yêu cầu đầu tiên', 'Create Your First Ticket') }}</span>
                                </Link>
                            </div>
                        </template>

                        <template #bodyCell="{ column, record }">
                            <!-- Ticket Number -->
                            <template v-if="column.key === 'number'">
                                <Link :href="`/client/tickets/${record.id}`" class="tk-num-badge">
                                    {{ record.ticket_number || `#${record.id}` }}
                                </Link>
                            </template>

                            <!-- Subject -->
                            <template v-else-if="column.key === 'title'">
                                <Link :href="`/client/tickets/${record.id}`" class="tk-subject-cell">
                                    <div class="tk-subject-title" :title="record.title">
                                        {{ record.title }}
                                    </div>
                                    <span v-if="record.issue" class="tk-issue-sub">
                                        <MessageOutlined /> {{ record.issue }}
                                    </span>
                                </Link>
                            </template>

                            <!-- Department -->
                            <template v-else-if="column.key === 'department'">
                                <span class="tk-dept-pill">{{ record.department || '-' }}</span>
                            </template>

                            <!-- Priority -->
                            <template v-else-if="column.key === 'priority'">
                                <span class="tk-badge" :class="priorityMeta(record.priority).tone">
                                    {{ priorityMeta(record.priority).label }}
                                </span>
                            </template>

                            <!-- Status -->
                            <template v-else-if="column.key === 'status'">
                                <span class="tk-badge" :class="statusMeta(record.status).tone">
                                    {{ statusMeta(record.status).label }}
                                </span>
                            </template>

                            <!-- Time -->
                            <template v-else-if="column.key === 'time'">
                                <a-tooltip :title="record.created_at">
                                    <span class="tk-time-inline">
                                        {{ formatShortDateTime(record.created_at) }}
                                    </span>
                                </a-tooltip>
                            </template>

                            <!-- Action -->
                            <template v-else-if="column.key === 'action'">
                                <a-tooltip :title="tr('Xem chi tiết', 'View ticket')">
                                    <a-button
                                        type="text"
                                        shape="circle"
                                        class="tk-eye-btn"
                                        @click="router.visit(`/client/tickets/${record.id}`)"
                                    >
                                        <template #icon><EyeOutlined /></template>
                                    </a-button>
                                </a-tooltip>
                            </template>
                        </template>
                    </a-table>
                </div>

                <!-- Pagination -->
                <div class="tk-pagination-wrap">
                    <AntPagination
                        :links="tickets?.links"
                        :from="tickets?.from"
                        :to="tickets?.to"
                        :total="tickets?.total"
                        :current-page="tickets?.current_page"
                        :per-page="tickets?.per_page"
                    />
                </div>
            </section>
        </main>
    </AppShell>
</template>

<style scoped>
.tk-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 36px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.tk-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.tk-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.tk-header-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 22px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.tk-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.tk-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.tk-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.tk-btn {
    border-radius: 9px;
    font-weight: 600;
}
.tk-create-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
}

/* 4 Stat Cards */
.tk-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.tk-stat-card {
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
.tk-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.tk-stat-card.active.blue { border-color: #2563eb; background: #f8fbff; }
.tk-stat-card.active.amber { border-color: #f59e0b; background: #fffdf5; }
.tk-stat-card.active.cyan { border-color: #0891b2; background: #f3fcfe; }
.tk-stat-card.active.green { border-color: #16a34a; background: #f6fef9; }

.tk-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.tk-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.tk-stat-icon.amber { color: #d97706; background: #fffbeb; }
.tk-stat-icon.cyan { color: #0891b2; background: #ecfeff; }
.tk-stat-icon.green { color: #16a34a; background: #ecfdf5; }

.tk-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.tk-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
}
.tk-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
}

/* Main Card */
.tk-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

/* Toolbar */
.tk-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}
.tk-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.tk-tab-btn {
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
.tk-tab-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.tk-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}
.tk-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.07);
    color: inherit;
}
.tk-tab-btn.active .tk-tab-count {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.tk-toolbar-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.tk-search-input {
    width: 240px;
}
.tk-perpage-select {
    width: 120px;
}
.tk-muted-ico {
    color: #94a3b8;
}

/* Table */
.tk-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.tk-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.tk-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

.tk-num-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 7px;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.tk-num-badge:hover {
    background: #2563eb;
    color: #ffffff;
}

.tk-subject-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
    text-decoration: none;
}
.tk-subject-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
    transition: color 0.15s ease;
}
.tk-subject-cell:hover .tk-subject-title {
    color: #2563eb;
}
.tk-issue-sub {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11.5px;
    color: #64748b;
}

.tk-dept-pill {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
}

/* Badges */
.tk-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.tk-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.tk-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.tk-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.tk-badge.primary { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
.tk-badge.info { background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd; }
.tk-badge.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

.tk-time-inline {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.tk-eye-btn {
    color: #64748b;
}
.tk-eye-btn:hover {
    color: #2563eb !important;
    background: #eff6ff !important;
}

.tk-empty {
    padding: 36px 0;
}
.mt-3 {
    margin-top: 12px;
}
.tk-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Responsive */
@media (max-width: 1100px) {
    .tk-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 700px) {
    .tk-page {
        padding: 14px 12px 24px;
    }
    .tk-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .tk-stat-card {
        padding: 12px 13px;
    }
    .tk-stat-value {
        font-size: 18px;
    }
    .tk-toolbar {
        padding: 12px 14px;
    }
    .tk-search-input,
    .tk-toolbar-controls {
        width: 100%;
    }
}
</style>
