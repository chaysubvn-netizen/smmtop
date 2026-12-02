<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import {
    CheckCircleOutlined,
    ClockCircleOutlined,
    CloudServerOutlined,
    CloudSyncOutlined,
    CopyOutlined,
    ExclamationCircleOutlined,
    ExportOutlined,
    FilterOutlined,
    GlobalOutlined,
    PlusOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    SearchOutlined,
    SettingOutlined,
    TagOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../../Layouts/AppShell.vue';
import AntPagination from '../../../Components/AntPagination.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    enabled: { type: Boolean, default: false },
    monthlyPrice: { type: Number, default: 100000 },
    panels: { type: [Object, Array], default: () => ({ data: [], links: [] }) },
    search: { type: String, default: '' },
    status: { type: String, default: 'all' },
    perPage: { type: [String, Number], default: 10 },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const filters = reactive({
    search: props.search || '',
    status: props.status || 'all',
    per_page: Number(props.perPage || 10),
});

const loading = ref(false);
const nsOpen = ref(false);
const nsData = ref({});
const actionId = ref(null);

const rows = computed(() => (Array.isArray(props.panels) ? props.panels : props.panels?.data || []));

const stats = computed(() => ({
    total: Number(props.panels?.total ?? rows.value.length),
    active: rows.value.filter((x) => x.status === 'active').length,
    pending: rows.value.filter((x) => x.status === 'pending').length,
    expired: rows.value.filter((x) => x.status === 'expired').length,
}));

const money = (v) => `${Number(v || 0).toLocaleString('vi-VN')}₫`;

// Format "d/m/Y H:i" -> "H:i d/m/y"
const formatShortDateTime = (raw) => {
    if (!raw) return '-';
    const match = String(raw).match(/^(\d{2})\/(\d{2})\/\d{2}(\d{2})\s+(\d{2}:\d{2})/);
    if (match) {
        return `${match[4]} ${match[1]}/${match[2]}/${match[3]}`;
    }
    return raw;
};

const statusMeta = (v) => {
    if (v === 'active') return { label: tr('Đang hoạt động', 'Active'), tone: 'success' };
    if (v === 'pending') return { label: tr('Đang chờ', 'Pending'), tone: 'warning' };
    if (v === 'expired') return { label: tr('Hết hạn', 'Expired'), tone: 'danger' };
    if (v === 'cancelled') return { label: tr('Đã hủy', 'Cancelled'), tone: 'neutral' };
    return { label: v || '-', tone: 'neutral' };
};

const daysTone = (days) => {
    if (days === null || days === undefined) return 'neutral';
    if (Number(days) <= 3) return 'danger';
    if (Number(days) <= 7) return 'warning';
    return 'success';
};

const statCards = computed(() => [
    {
        key: 'all',
        label: tr('Tổng website', 'Total Panels'),
        value: stats.value.total,
        icon: GlobalOutlined,
        tone: 'blue',
    },
    {
        key: 'active',
        label: tr('Đang hoạt động', 'Active'),
        value: stats.value.active,
        icon: CheckCircleOutlined,
        tone: 'green',
    },
    {
        key: 'pending',
        label: tr('Chờ kích hoạt', 'Pending'),
        value: stats.value.pending,
        icon: ClockCircleOutlined,
        tone: 'amber',
    },
    {
        key: 'expired',
        label: tr('Đã hết hạn', 'Expired'),
        value: stats.value.expired,
        icon: ExclamationCircleOutlined,
        tone: 'red',
    },
]);

const quickTabs = computed(() => [
    { key: 'all', label: tr('Tất cả', 'All') },
    { key: 'active', label: tr('Đang hoạt động', 'Active') },
    { key: 'pending', label: tr('Đang chờ', 'Pending') },
    { key: 'expired', label: tr('Hết hạn', 'Expired') },
]);

const columns = computed(() => [
    { title: tr('Tên miền', 'Domain'), key: 'domain', minWidth: 240 },
    { title: tr('Trạng thái', 'Status'), key: 'status', width: 145, align: 'center' },
    { title: 'Cloudflare / DNS', key: 'cloudflare', width: 155, align: 'center' },
    { title: tr('Hạn sử dụng', 'Expiration'), key: 'expires', width: 185 },
    { title: tr('Thao tác', 'Actions'), key: 'action', width: 250, align: 'right', fixed: 'right' },
]);

const hasActiveFilters = computed(
    () => Boolean(filters.search?.trim() || (filters.status && filters.status !== 'all') || Number(filters.per_page) !== 10),
);

const apply = () => {
    const query = {};
    if (filters.search?.trim()) query.search = filters.search.trim();
    if (filters.status && filters.status !== 'all') query.status = filters.status;
    if (Number(filters.per_page) !== 10) query.per_page = Number(filters.per_page);

    loading.value = true;
    router.get('/client/child-panel', query, {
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

const resetFilters = () => {
    filters.search = '';
    filters.status = 'all';
    filters.per_page = 10;
    apply();
};

const copy = async (value) => {
    if (!value) return;
    try {
        await navigator.clipboard.writeText(value);
        message.success(tr('Đã sao chép Nameserver!', 'Nameserver copied!'));
    } catch {
        message.error(tr('Không thể sao chép tự động.', 'Unable to copy automatically.'));
    }
};

const showNs = (record) => {
    nsData.value = record;
    nsOpen.value = true;
};

const sync = async (record) => {
    actionId.value = record.id;
    try {
        const { data } = await window.axios.post(`/client/child-panel/${record.id}/sync`);
        message.success(data.message || tr('Đồng bộ trạng thái thành công!', 'Synced successfully!'));
        router.reload();
    } catch (e) {
        message.error(e.response?.data?.message || tr('Không thể đồng bộ lúc này.', 'Unable to sync right now.'));
    } finally {
        actionId.value = null;
    }
};

const renew = (record) =>
    Modal.confirm({
        title: `${tr('Gia hạn website', 'Renew panel')} ${record.domain}?`,
        content: `${tr('Hệ thống sẽ trừ phí gia hạn 1 tháng:', 'Monthly renewal fee:')} ${money(props.monthlyPrice)}`,
        okText: tr('Gia hạn ngay', 'Renew Now'),
        cancelText: tr('Hủy', 'Cancel'),
        async onOk() {
            actionId.value = record.id;
            try {
                const { data } = await window.axios.post(`/client/child-panel/${record.id}/renew`);
                message.success(data.message || tr('Gia hạn thành công!', 'Renewed successfully!'));
                router.reload();
            } catch (e) {
                message.error(e.response?.data?.message || tr('Gia hạn thất bại.', 'Renewal failed.'));
            } finally {
                actionId.value = null;
            }
        },
    });
</script>

<template>
    <Head :title="tr('Tạo Web Riêng (Child Panel)', 'Child Panel')" />
    <AppShell>
        <main class="cp-page">
            <!-- Header -->
            <section class="cp-header">
                <div class="cp-header-left">
                    <div class="cp-header-icon">
                        <CloudServerOutlined />
                    </div>
                    <div>
                        <h1 class="cp-title">{{ tr('Tạo Web Riêng (Child Panel)', 'Child Panel') }}</h1>
                        <p class="cp-subtitle">
                            {{
                                tr(
                                    'Sở hữu website dịch vụ mang thương hiệu riêng, tự động đồng bộ dịch vụ & đơn hàng 24/7.',
                                    'Launch your own branded SMM panel with automated 24/7 service & order syncing.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="cp-header-right">
                    <div v-if="enabled" class="cp-price-pill">
                        <TagOutlined />
                        <span>
                            {{ tr('Phí duy trì:', 'Monthly fee:') }}
                            <strong>{{ money(monthlyPrice) }}/{{ tr('tháng', 'mo') }}</strong>
                        </span>
                    </div>
                    <Link
                        v-if="enabled"
                        href="/client/child-panel/create"
                        class="ant-btn ant-btn-primary cp-create-btn"
                    >
                        <PlusOutlined />
                        <span>{{ tr('Tạo web mới', 'Create Panel') }}</span>
                    </Link>
                </div>
            </section>

            <!-- Disabled Alert -->
            <a-alert
                v-if="!enabled"
                type="warning"
                show-icon
                class="cp-disabled-alert"
                :message="tr('Tính năng tạo web riêng hiện chưa được kích hoạt trên hệ thống.', 'Child Panel feature is currently disabled on this site.')"
            />

            <template v-else>
                <!-- 4 Stat Cards -->
                <section class="cp-stats-grid">
                    <button
                        v-for="card in statCards"
                        :key="card.key"
                        type="button"
                        class="cp-stat-card"
                        :class="[card.tone, { active: filters.status === card.key }]"
                        @click="selectStatus(card.key)"
                    >
                        <div class="cp-stat-icon" :class="card.tone">
                            <component :is="card.icon" />
                        </div>
                        <div class="cp-stat-meta">
                            <span class="cp-stat-label">{{ card.label }}</span>
                            <strong class="cp-stat-value">{{ card.value.toLocaleString('vi-VN') }}</strong>
                        </div>
                    </button>
                </section>

                <!-- Main Table Card -->
                <section class="cp-card">
                    <!-- Toolbar -->
                    <div class="cp-toolbar">
                        <div class="cp-tabs">
                            <button
                                v-for="tab in quickTabs"
                                :key="tab.key"
                                type="button"
                                class="cp-tab-btn"
                                :class="{ active: filters.status === tab.key }"
                                @click="selectStatus(tab.key)"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <div class="cp-toolbar-controls">
                            <a-input-search
                                v-model:value="filters.search"
                                allow-clear
                                :placeholder="tr('Tìm kiếm tên miền...', 'Search domain...')"
                                class="cp-search-input"
                                @search="apply"
                                @pressEnter="apply"
                            >
                                <template #prefix><SearchOutlined class="cp-muted-ico" /></template>
                            </a-input-search>

                            <a-select v-model:value="filters.per_page" class="cp-perpage-select" @change="apply">
                                <a-select-option :value="10">10 / {{ tr('trang', 'page') }}</a-select-option>
                                <a-select-option :value="20">20 / {{ tr('trang', 'page') }}</a-select-option>
                                <a-select-option :value="50">50 / {{ tr('trang', 'page') }}</a-select-option>
                            </a-select>

                            <a-button v-if="hasActiveFilters" @click="resetFilters">
                                <FilterOutlined /> {{ tr('Xóa lọc', 'Clear') }}
                            </a-button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="cp-table-wrap">
                        <a-table
                            :columns="columns"
                            :data-source="rows"
                            :loading="loading"
                            row-key="id"
                            :pagination="false"
                            :scroll="{ x: 960 }"
                            size="middle"
                        >
                            <template #emptyText>
                                <div class="cp-empty">
                                    <a-empty :description="tr('Bạn chưa tạo website con nào', 'No child panels created yet')" />
                                    <Link href="/client/child-panel/create" class="ant-btn ant-btn-primary mt-3 cp-create-btn">
                                        <PlusOutlined />
                                        <span>{{ tr('Tạo website đầu tiên', 'Create Your First Panel') }}</span>
                                    </Link>
                                </div>
                            </template>

                            <template #bodyCell="{ column, record }">
                                <!-- Domain -->
                                <template v-if="column.key === 'domain'">
                                    <div class="cp-domain-cell">
                                        <div class="cp-domain-ico">
                                            <GlobalOutlined />
                                        </div>
                                        <div class="cp-domain-info">
                                            <a
                                                :href="'https://' + record.domain"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="cp-domain-link"
                                            >
                                                <span>{{ record.domain }}</span>
                                                <ExportOutlined class="cp-ext-ico" />
                                            </a>
                                            <span class="cp-domain-date">
                                                {{ tr('Tạo lúc:', 'Created:') }} {{ formatShortDateTime(record.created_at) }}
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <!-- Status -->
                                <template v-else-if="column.key === 'status'">
                                    <span class="cp-badge" :class="statusMeta(record.status).tone">
                                        {{ statusMeta(record.status).label }}
                                    </span>
                                </template>

                                <!-- Cloudflare -->
                                <template v-else-if="column.key === 'cloudflare'">
                                    <span
                                        class="cp-badge"
                                        :class="record.cloudflare_status === 'active' ? 'success' : 'warning'"
                                    >
                                        <SafetyCertificateOutlined v-if="record.cloudflare_status === 'active'" class="cp-badge-ico" />
                                        <CloudSyncOutlined v-else class="cp-badge-ico" />
                                        <span>
                                            {{
                                                record.cloudflare_status === 'active'
                                                    ? tr('Đã kích hoạt', 'Active')
                                                    : tr('Chờ trỏ NS', 'Pending NS')
                                            }}
                                        </span>
                                    </span>
                                </template>

                                <!-- Expires -->
                                <template v-else-if="column.key === 'expires'">
                                    <div class="cp-exp-cell">
                                        <span class="cp-time-inline">{{ formatShortDateTime(record.expires_at) }}</span>
                                        <span
                                            v-if="record.days_remaining !== null && record.days_remaining !== undefined"
                                            class="cp-days-pill"
                                            :class="daysTone(record.days_remaining)"
                                        >
                                            {{ tr('Còn', 'Left') }} {{ record.days_remaining }} {{ tr('ngày', 'd') }}
                                        </span>
                                    </div>
                                </template>

                                <!-- Actions -->
                                <template v-else-if="column.key === 'action'">
                                    <div class="cp-actions">
                                        <a-button size="small" class="cp-act-btn" @click="showNs(record)">
                                            <SettingOutlined /> NS
                                        </a-button>
                                        <a-tooltip :title="tr('Đồng bộ trạng thái DNS / Cloudflare', 'Sync DNS / Cloudflare status')">
                                            <a-button
                                                size="small"
                                                class="cp-act-btn"
                                                :loading="actionId === record.id"
                                                @click="sync(record)"
                                            >
                                                <CloudSyncOutlined />
                                            </a-button>
                                        </a-tooltip>
                                        <a-button
                                            type="primary"
                                            size="small"
                                            class="cp-act-btn"
                                            :disabled="record.status === 'cancelled'"
                                            :loading="actionId === record.id"
                                            @click="renew(record)"
                                        >
                                            <ReloadOutlined /> {{ tr('Gia hạn', 'Renew') }}
                                        </a-button>
                                    </div>
                                </template>
                            </template>
                        </a-table>
                    </div>

                    <!-- Pagination -->
                    <div v-if="panels?.links" class="cp-pagination-wrap">
                        <AntPagination
                            :links="panels?.links"
                            :from="panels?.from"
                            :to="panels?.to"
                            :total="panels?.total"
                            :current-page="panels?.current_page"
                            :per-page="panels?.per_page"
                        />
                    </div>
                </section>
            </template>

            <!-- Nameserver Modal -->
            <a-modal
                v-model:open="nsOpen"
                :footer="null"
                width="520px"
                centered
            >
                <template #title>
                    <div class="cp-modal-title">
                        <GlobalOutlined class="cp-modal-ico" />
                        <span>{{ tr('Cấu hình Nameserver', 'Nameserver Configuration') }}</span>
                    </div>
                </template>

                <div class="cp-ns-body">
                    <div class="cp-ns-domain">
                        <span>{{ tr('Tên miền:', 'Domain:') }}</span>
                        <strong>{{ nsData.domain }}</strong>
                    </div>

                    <a-alert
                        type="info"
                        show-icon
                        :message="
                            tr(
                                'Vui lòng trỏ 2 Nameserver bên dưới tại nhà cung cấp tên miền của bạn, sau đó bấm nút Đồng bộ.',
                                'Point your domain to the 2 Nameservers below at your registrar, then click Sync.',
                            )
                        "
                    />

                    <div class="cp-ns-list">
                        <div
                            v-for="(val, idx) in [nsData.nameserver1, nsData.nameserver2]"
                            :key="idx"
                            class="cp-ns-item"
                        >
                            <div>
                                <small>Nameserver {{ idx + 1 }}</small>
                                <code>{{ val || tr('Đang cập nhật...', 'Updating...') }}</code>
                            </div>
                            <a-button v-if="val" type="primary" ghost size="small" @click="copy(val)">
                                <CopyOutlined /> {{ tr('Sao chép', 'Copy') }}
                            </a-button>
                        </div>
                    </div>

                    <div class="cp-modal-footer">
                        <a-button @click="nsOpen = false">{{ tr('Đóng', 'Close') }}</a-button>
                        <a-button
                            type="primary"
                            :loading="actionId === nsData.id"
                            @click="sync(nsData)"
                        >
                            <CloudSyncOutlined /> {{ tr('Kiểm tra & Đồng bộ', 'Verify & Sync') }}
                        </a-button>
                    </div>
                </div>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.cp-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 36px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.cp-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.cp-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.cp-header-icon {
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
.cp-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.cp-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.cp-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.cp-price-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    font-size: 13px;
    color: #475569;
}
.cp-price-pill strong {
    color: #2563eb;
}
.cp-create-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
}

.cp-disabled-alert {
    border-radius: 12px;
}

/* 4 Stat Cards */
.cp-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.cp-stat-card {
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
.cp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.cp-stat-card.active.blue { border-color: #2563eb; background: #f8fbff; }
.cp-stat-card.active.green { border-color: #16a34a; background: #f6fef9; }
.cp-stat-card.active.amber { border-color: #f59e0b; background: #fffdf5; }
.cp-stat-card.active.red { border-color: #ef4444; background: #fff7f7; }

.cp-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.cp-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.cp-stat-icon.green { color: #16a34a; background: #ecfdf5; }
.cp-stat-icon.amber { color: #d97706; background: #fffbeb; }
.cp-stat-icon.red { color: #ef4444; background: #fef2f2; }

.cp-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.cp-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
}
.cp-stat-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
}

/* Main Card */
.cp-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

/* Toolbar */
.cp-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}
.cp-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.cp-tab-btn {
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
.cp-tab-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.cp-tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}

.cp-toolbar-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.cp-search-input {
    width: 240px;
}
.cp-perpage-select {
    width: 120px;
}
.cp-muted-ico {
    color: #94a3b8;
}

/* Table */
.cp-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.cp-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.cp-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

/* Domain Cell */
.cp-domain-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}
.cp-domain-ico {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    display: grid;
    place-items: center;
    font-size: 18px;
    flex-shrink: 0;
}
.cp-domain-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.cp-domain-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 14px;
    font-weight: 750;
    color: #0f172a;
    text-decoration: none;
    transition: color 0.15s ease;
}
.cp-domain-link:hover {
    color: #2563eb;
}
.cp-ext-ico {
    font-size: 11px;
    color: #94a3b8;
}
.cp-domain-date {
    font-size: 12px;
    color: #64748b;
    font-variant-numeric: tabular-nums;
}

/* Badges */
.cp-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.cp-badge-ico {
    font-size: 12px;
}
.cp-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.cp-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.cp-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.cp-badge.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

/* Expiration */
.cp-exp-cell {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
}
.cp-time-inline {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.cp-days-pill {
    padding: 1px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.cp-days-pill.success { background: #ecfdf5; color: #059669; }
.cp-days-pill.warning { background: #fffbeb; color: #d97706; }
.cp-days-pill.danger { background: #fef2f2; color: #dc2626; }
.cp-days-pill.neutral { background: #f1f5f9; color: #64748b; }

/* Actions */
.cp-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}
.cp-act-btn {
    border-radius: 7px;
    font-weight: 600;
}

.cp-empty {
    padding: 36px 0;
}
.mt-3 {
    margin-top: 12px;
}
.cp-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Modal */
.cp-modal-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #0f172a;
}
.cp-modal-ico {
    color: #2563eb;
    font-size: 17px;
}
.cp-ns-body {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 6px;
}
.cp-ns-domain {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    font-size: 13.5px;
    color: #64748b;
}
.cp-ns-domain strong {
    color: #0f172a;
}
.cp-ns-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cp-ns-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.cp-ns-item small {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
}
.cp-ns-item code {
    display: block;
    font-size: 13.5px;
    font-weight: 700;
    color: #2563eb;
    margin-top: 2px;
}
.cp-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 6px;
    border-top: 1px solid #f1f5f9;
}

/* Responsive */
@media (max-width: 1100px) {
    .cp-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 700px) {
    .cp-page {
        padding: 14px 12px 24px;
    }
    .cp-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cp-stat-card {
        padding: 12px 13px;
    }
    .cp-stat-value {
        font-size: 18px;
    }
    .cp-toolbar {
        padding: 12px 14px;
    }
    .cp-search-input,
    .cp-toolbar-controls {
        width: 100%;
    }
}
</style>
