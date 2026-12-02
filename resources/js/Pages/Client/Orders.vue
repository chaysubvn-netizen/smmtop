<script setup>
import { i18n } from "../../i18n";
import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import dayjs from "dayjs";
import { message, Modal, Empty } from "ant-design-vue";
import {
    AppstoreOutlined,
    ClockCircleOutlined,
    SyncOutlined,
    CheckCircleOutlined,
    CheckCircleFilled,
    SwapOutlined,
    CloseCircleOutlined,
    DollarCircleOutlined,
    FilterOutlined,
    ReloadOutlined,
    DownloadOutlined,
    PlusOutlined,
    SearchOutlined,
    CopyOutlined,
    LinkOutlined,
    ExportOutlined,
    MoreOutlined,
    EyeOutlined,
    SafetyCertificateOutlined,
    ExclamationCircleOutlined,
    DownOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
import AntPagination from "../../Components/AntPagination.vue";

const props = defineProps({
    orders: Object,
    stats: Object,
    totalPaidLabel: String,
    status: String,
    platformId: [String, Number],
    serviceId: [String, Number],
    perPage: [String, Number],
    sortBy: String,
    sortOrder: String,
    platformServicesData: Object,
});

const query = new URLSearchParams(location.search);
const filters = reactive({
    id: query.get("id") || "",
    link: query.get("link") || "",
    category_id: query.get("category_id") || "",
    order_type: query.get("order_type") || "",
    has_refill: query.get("has_refill") === "1",
    can_cancel: query.get("can_cancel") === "1",
    status: props.status === "all" ? "" : (props.status || ""),
    platform_id: props.platformId || "",
    service_id: props.serviceId || "",
    per_page: Number(props.perPage || 20),
    sort_by: props.sortBy || "created_at",
    sort_order: props.sortOrder || "desc",
});

const quickSearchText = ref(query.get("id") || query.get("link") || "");
const advancedOpen = ref(false);
const dateRange = ref(
    query.get("date_from") && query.get("date_to")
        ? [dayjs(query.get("date_from")), dayjs(query.get("date_to"))]
        : [],
);

const busy = ref(null);
const selected = ref([]);
const detailOpen = ref(false);
const detail = ref(null);
const commentsModal = reactive({ open: false, order: null });

const parseCommentsList = (raw) => {
    if (!raw) return [];
    if (Array.isArray(raw)) return raw.map((s) => String(s).trim()).filter(Boolean);
    const str = String(raw).trim();
    if (!str) return [];
    if (str.startsWith("[") && str.endsWith("]")) {
        try {
            const arr = JSON.parse(str);
            if (Array.isArray(arr)) {
                return arr.map((s) => String(s).trim()).filter(Boolean);
            }
        } catch (e) {}
    }
    return str.split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
};

const hasComments = (record) => {
    return Boolean(record?.comments && parseCommentsList(record.comments).length > 0);
};

const getCommentsCount = (record) => {
    return parseCommentsList(record?.comments).length;
};

const openCommentsModal = (record) => {
    commentsModal.order = record;
    commentsModal.open = true;
};
const textModal = reactive({ open: false, title: "", content: "" });

const rows = computed(() => props.orders?.data || []);

const safeUrl = (value) => {
    const s = String(value || "").trim();
    if (!s || /^(javascript|vbscript|data):/i.test(s)) return "#";
    return /^https?:\/\//i.test(s) ? s : `https://${s}`;
};

const formatOrderDate = (dateVal) => {
    if (!dateVal) return "";
    const str = String(dateVal).trim();
    const parts = str.match(/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/);
    if (parts) {
        const yy = parts[3].slice(-2);
        return `${parts[4]}:${parts[5]} ${parts[1]}/${parts[2]}/${yy}`;
    }
    const d = dayjs(dateVal);
    if (d.isValid()) {
        return d.format("HH:mm DD/MM/YY");
    }
    return dateVal;
};

const allServices = computed(() =>
    Object.values(props.platformServicesData || {}).flatMap((item) => item.services || []),
);

const platformServices = computed(() =>
    filters.platform_id
        ? props.platformServicesData?.[filters.platform_id]?.services || []
        : allServices.value,
);

const categories = computed(() =>
    [...new Map(
        platformServices.value
            .filter((item) => item.category_id)
            .map((item) => [String(item.category_id), {
                id: item.category_id,
                name: item.category_name || `Danh mục #${item.category_id}`,
            }]),
    ).values()].sort((a, b) => a.name.localeCompare(b.name, "vi")),
);

const services = computed(() => {
    const source = platformServices.value;
    return filters.category_id
        ? source.filter((item) => String(item.category_id) === String(filters.category_id))
        : source;
});

const getOrderPlatform = (record) => {
    return record?.platform_name || record?.service?.category?.platform?.name || "Facebook";
};

const getOrderCategory = (record) => {
    return record?.service?.category?.name || "";
};

const getServiceFullName = (record) => {
    return record?.service?.name || record?.service_name_display || record?.service_name_short || `Dịch vụ #${record?.service_id}`;
};

const translatedStatus = (record) => {
    const rawStatus = record?.status || record?.status_label;
    const status = record?.is_scheduled && String(record?.status_lower || rawStatus).toLowerCase() === "pending"
        ? "Scheduled"
        : rawStatus;
    const key = ({
        Pending: "0469d7bc7ec4",
        "Đang chờ": "0469d7bc7ec4",
        Processing: "39fc93345592",
        "Đang xử lý": "39fc93345592",
        "In progress": "b091a3002a71",
        "Đang chạy": "b091a3002a71",
        Completed: "58f8d6d2c457",
        "Hoàn thành": "58f8d6d2c457",
        Partial: "e6f4d0bc8e30",
        "Một phần": "e6f4d0bc8e30",
        Canceled: "fe90dc3bca71",
        Cancelled: "fe90dc3bca71",
        "Đã hủy": "fe90dc3bca71",
        Scheduled: "f7e1c24a8071",
        "Đặt lịch": "f7e1c24a8071",
    })[status];
    return key ? i18n.global.t(`client.${key}`) : (record?.status_label || status);
};

const getStatusMeta = (record) => {
    const raw = String(record?.status_lower || record?.status || "").toLowerCase();
    if (raw.includes("cancel") || raw.includes("hủy")) {
        return { cls: "status-pill-canceled", dotColor: "#ef4444", label: i18n.global.t("client.orders_page.status_canceled") };
    }
    if (raw.includes("complete") || raw.includes("thành")) {
        return { cls: "status-pill-completed", dotColor: "#10b981", label: i18n.global.t("client.orders_page.status_completed") };
    }
    if (raw.includes("progress") || raw.includes("chạy")) {
        return { cls: "status-pill-running", dotColor: "#2563eb", label: i18n.global.t("client.orders_page.status_running") };
    }
    if (raw.includes("pending") || raw.includes("chờ") || raw.includes("process") || raw.includes("xử lý")) {
        return { cls: "status-pill-pending", dotColor: "#f97316", label: i18n.global.t("client.orders_page.status_pending") };
    }
    if (raw.includes("partial") || raw.includes("phần")) {
        return { cls: "status-pill-partial", dotColor: "#06b6d4", label: i18n.global.t("client.orders_page.status_partial") };
    }
    return { cls: "status-pill-default", dotColor: "#64748b", label: translatedStatus(record) };
};

/* Top Stat Cards (Row of 7 matching Image 1) */
const statCards = computed(() => [
    {
        id: "all",
        statusValue: "",
        title: i18n.global.t("client.orders_page.stat_all"),
        value: Number(props.stats?.all || 0).toLocaleString("vi-VN"),
        icon: AppstoreOutlined,
        iconBg: "#f1f5f9",
        iconColor: "#475569",
    },
    {
        id: "pending",
        statusValue: "Pending",
        title: i18n.global.t("client.orders_page.stat_pending"),
        value: (Number(props.stats?.pending || 0) + Number(props.stats?.processing || 0)).toLocaleString("vi-VN"),
        icon: ClockCircleOutlined,
        iconBg: "#fff7ed",
        iconColor: "#ea580c",
    },
    {
        id: "running",
        statusValue: "In progress",
        title: i18n.global.t("client.orders_page.stat_running"),
        value: Number(props.stats?.in_progress || 0).toLocaleString("vi-VN"),
        icon: SyncOutlined,
        iconBg: "#eff6ff",
        iconColor: "#2563eb",
    },
    {
        id: "completed",
        statusValue: "Completed",
        title: i18n.global.t("client.orders_page.stat_completed"),
        value: Number(props.stats?.completed || 0).toLocaleString("vi-VN"),
        icon: CheckCircleOutlined,
        iconBg: "#f0fdf4",
        iconColor: "#16a34a",
    },
    {
        id: "partial",
        statusValue: "Partial",
        title: i18n.global.t("client.orders_page.stat_partial"),
        value: Number(props.stats?.partial || 0).toLocaleString("vi-VN"),
        icon: SwapOutlined,
        iconBg: "#ecfeff",
        iconColor: "#0891b2",
    },
    {
        id: "canceled",
        statusValue: "Canceled",
        title: i18n.global.t("client.orders_page.stat_canceled"),
        value: Number(props.stats?.canceled || 0).toLocaleString("vi-VN"),
        icon: CloseCircleOutlined,
        iconBg: "#fef2f2",
        iconColor: "#dc2626",
    },
    {
        id: "spending",
        statusValue: "__spending__",
        title: i18n.global.t("client.orders_page.stat_spending"),
        value: props.totalPaidLabel || "0 đ",
        icon: DollarCircleOutlined,
        iconBg: "#fefce8",
        iconColor: "#ca8a04",
    },
]);

/* Status filter tabs matching Image 1 */
const statusTabs = computed(() => [
    { label: i18n.global.t("client.orders_page.status_all"), value: "", dot: null },
    { label: i18n.global.t("client.orders_page.status_pending"), value: "Pending", dot: "#ea580c" },
    { label: i18n.global.t("client.orders_page.status_running"), value: "In progress", dot: "#2563eb" },
    { label: i18n.global.t("client.orders_page.status_completed"), value: "Completed", dot: "#16a34a" },
    { label: i18n.global.t("client.orders_page.status_partial"), value: "Partial", dot: "#0891b2" },
    { label: i18n.global.t("client.orders_page.status_canceled"), value: "Canceled", dot: "#dc2626" },
]);

const setStatus = (value) => {
    if (value === "__spending__") return;
    filters.status = value;
    apply();
};

const handleQuickSearch = () => {
    const val = String(quickSearchText.value || "").trim();
    if (!val) {
        filters.id = "";
        filters.link = "";
    } else if (/^\d+$/.test(val) || /^#\d+$/.test(val)) {
        filters.id = val.replace("#", "");
        filters.link = "";
    } else {
        filters.link = val;
        filters.id = "";
    }
    apply();
};

const setQuickDate = (preset) => {
    const today = dayjs();
    if (preset === "today") dateRange.value = [today, today];
    else if (preset === "yesterday") {
        const yesterday = today.subtract(1, "day");
        dateRange.value = [yesterday, yesterday];
    } else if (preset === "month") {
        dateRange.value = [today.startOf("month"), today];
    } else if (preset === "all") {
        dateRange.value = [];
    } else {
        dateRange.value = [today.subtract(Number(preset) - 1, "day"), today];
    }
};

const isSelectedOrder = (id) =>
    selected.value.some((selectedId) => String(selectedId) === String(id));

const toggleSelectAll = (checked) => {
    if (checked) {
        selected.value = rows.value.map((r) => r.order_id);
    } else {
        selected.value = [];
    }
};

const isAllSelected = computed(() => {
    return rows.value.length > 0 && selected.value.length === rows.value.length;
});

const isIntermediateSelected = computed(() => {
    return selected.value.length > 0 && selected.value.length < rows.value.length;
});

const toggleSelectOrder = (id, checked) => {
    if (checked && !isSelectedOrder(id)) {
        selected.value = [...selected.value, id];
    } else if (!checked) {
        selected.value = selected.value.filter((item) => String(item) !== String(id));
    }
};

const copy = async (value) => {
    await navigator.clipboard.writeText(String(value || ""));
    message.success(i18n.global.t("client.orders_page.copied_success"));
};

const copyOrderFull = (record) => {
    const text = [
        `Mã đơn: #${record.order_id}`,
        `Dịch vụ: ${getServiceFullName(record)}`,
        `Liên kết: ${record.link}`,
        `Số lượng: ${record.quantity_label || record.quantity}`,
        `Bắt đầu: ${record.start_count_label || record.start_count}`,
        `Còn lại: ${record.remains_label || record.remains}`,
        `Chi phí: ${record.charge_label}`,
        `Trạng thái: ${getStatusMeta(record).label}`,
        `Ngày đặt: ${formatOrderDate(record.created_at || record.created_at_label)}`,
    ].join("\n");
    copy(text);
};

const copySelectedLinks = () => {
    const links = rows.value
        .filter((row) => selected.value.includes(row.order_id))
        .map((row) => row.link)
        .filter(Boolean);
    copy(links.join("\n"));
};

const copySelectedLinkAndQty = () => {
    const lines = rows.value
        .filter((row) => selected.value.includes(row.order_id))
        .map((row) => `${row.link} | SL: ${row.quantity_label || row.quantity}`);
    copy(lines.join("\n"));
};

const copySelectedFull = () => {
    const selectedRows = rows.value.filter((row) => selected.value.includes(row.order_id));
    const lines = selectedRows.map((r) =>
        `#${r.order_id} | ${getServiceFullName(r)} | ${r.link} | SL: ${r.quantity_label || r.quantity} | ${r.charge_label} | ${getStatusMeta(r).label}`
    );
    copy(lines.join("\n"));
};

const reorder = (record) =>
    router.visit(`/client/order?service_id=${record.service_id}&link=${encodeURIComponent(record.link || "")}`);

const reorderSelected = () => {
    const record = rows.value.find((item) => item.order_id === selected.value[0]);
    if (record) reorder(record);
};

const exportCsv = () => {
    const escape = (value) => `"${String(value ?? "").replaceAll('"', '""')}"`;
    const lines = [
        ["ID", "Dịch vụ", "Liên kết", "Số lượng", "Bắt đầu", "Còn lại", "Chi phí", "Trạng thái", "Ngày đặt"],
        ...rows.value.map((row) => [
            row.order_id,
            getServiceFullName(row),
            row.link,
            row.quantity_label,
            row.start_count_label,
            row.remains_label,
            row.charge_label,
            row.status_label,
            formatOrderDate(row.created_at || row.created_at_label),
        ]),
    ];
    const blob = new Blob(["\ufeff" + lines.map((line) => line.map(escape).join(",")).join("\n")], {
        type: "text/csv;charset=utf-8",
    });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.download = `orders-history-${dayjs().format("YYYYMMDD-HHmmss")}.csv`;
    anchor.click();
    URL.revokeObjectURL(url);
    message.success(i18n.global.t("client.orders_page.export_csv_success"));
};

const showDetail = (order) => {
    detail.value = order;
    detailOpen.value = true;
};

const showText = (title, content) =>
    Object.assign(textModal, {
        open: true,
        title,
        content: content || "Không có nội dung",
    });

const apply = () => {
    const params = new URLSearchParams();
    const id = String(filters.id || "").trim();

    if (id) params.set("id", id);
    if (filters.link) params.set("link", filters.link.trim());
    if (filters.category_id) params.set("category_id", String(filters.category_id));
    if (filters.order_type) params.set("order_type", filters.order_type);
    if (filters.has_refill) params.set("has_refill", "1");
    if (filters.can_cancel) params.set("can_cancel", "1");
    if (dateRange.value?.length === 2) {
        params.set("date_from", dateRange.value[0].format("YYYY-MM-DD"));
        params.set("date_to", dateRange.value[1].format("YYYY-MM-DD"));
    }
    if (filters.status) params.set("status", filters.status);
    if (filters.platform_id) params.set("platform_id", String(filters.platform_id));
    if (filters.service_id) params.set("service_id", String(filters.service_id));
    params.set("per_page", String(Number(filters.per_page || 20)));
    params.set("sort_by", filters.sort_by || "created_at");
    params.set("sort_order", filters.sort_order || "desc");

    window.location.assign(`/client/orders?${params.toString()}`);
};

const reset = () => window.location.assign("/client/orders");

const platformChange = () => {
    filters.service_id = "";
    filters.category_id = "";
};

async function sendAction(type, ids) {
    busy.value = ids[0];
    try {
        const payload =
            type === "cancel"
                ? { action: "cancel", orders: ids.join(",") }
                : { action: "refill", order: ids[0] };
        const { data } = await window.axios.post(
            "/client/order/store",
            payload,
            { headers: { Accept: "application/json" } },
        );
        if (data.status === "error") throw { response: { data } };
        if (type === "cancel" && Array.isArray(data)) {
            const failed = data.filter((item) => item.cancel !== 1);
            if (failed.length) {
                const reason = failed[0]?.cancel?.error || "Không thể hủy đơn";
                throw { response: { data: { message: reason } } };
            }
        }
        message.success(data.message || i18n.global.t("client.a3e530c98520"));
        selected.value = [];
        router.reload({ only: ["orders", "stats", "totalPaidLabel"] });
    } catch (e) {
        message.error(e.response?.data?.message || i18n.global.t("client.57e11a68b47f"));
    } finally {
        busy.value = null;
    }
}

function confirmAction(type, id) {
    Modal.confirm({
        title: type === "cancel"
            ? i18n.global.t("client.orders_page.confirm_cancel_title")
            : i18n.global.t("client.orders_page.confirm_refill_title"),
        content: type === "cancel"
            ? i18n.global.t("client.orders_page.confirm_cancel_msg", { id })
            : i18n.global.t("client.orders_page.confirm_refill_msg", { id }),
        okText: i18n.global.t("client.orders_page.confirm_btn_ok"),
        cancelText: i18n.global.t("client.orders_page.confirm_btn_cancel"),
        okType: type === "cancel" ? "danger" : "primary",
        onOk: () => sendAction(type, [id]),
    });
}

const bulkCancel = () =>
    Modal.confirm({
        title: i18n.global.t("client.orders_page.confirm_bulk_cancel_title"),
        content: i18n.global.t("client.orders_page.confirm_bulk_cancel_msg", { count: selected.value.length }),
        okText: i18n.global.t("client.orders_page.confirm_btn_agree_cancel"),
        okType: "danger",
        cancelText: i18n.global.t("client.orders_page.confirm_btn_cancel"),
        onOk: () => sendAction("cancel", selected.value),
    });
</script>

<template>
    <Head :title="$t('client.orders_page.title')" />
    <AppShell>
        <main class="exact-orders-page">
            <!-- 1. Header Row (Image 1) -->
            <header class="exact-page-head">
                <div class="head-left">
                    <h1 class="exact-title">{{ $t('client.orders_page.title') }}</h1>
                    <p class="exact-subtitle">{{ $t('client.orders_page.subtitle') }}</p>
                </div>
                <div class="head-right-actions">
                    <button
                        type="button"
                        class="btn-hdr-action"
                        :class="{ 'btn-hdr-active': advancedOpen }"
                        @click="advancedOpen = !advancedOpen"
                    >
                        <FilterOutlined />
                        <span>{{ $t('client.orders_page.advanced_filter') }}</span>
                    </button>
                    <button type="button" class="btn-hdr-action" @click="router.reload()">
                        <ReloadOutlined />
                        <span>{{ $t('client.orders_page.refresh') }}</span>
                    </button>
                    <button type="button" class="btn-hdr-action" @click="exportCsv">
                        <DownloadOutlined />
                        <span>{{ $t('client.orders_page.export_csv') }}</span>
                    </button>
                    <a href="/client/order" class="btn-hdr-primary">
                        <PlusOutlined />
                        <span>{{ $t('client.orders_page.place_order') }}</span>
                    </a>
                </div>
            </header>

            <!-- 2. Stat Cards Row (7 Cards - Image 1) -->
            <section class="exact-stat-cards-grid" aria-label="Thống kê đơn hàng">
                <div
                    v-for="card in statCards"
                    :key="card.id"
                    class="exact-stat-card"
                    :class="{ 'card-active': filters.status === card.statusValue }"
                    @click="setStatus(card.statusValue)"
                >
                    <div class="card-icon-circle" :style="{ background: card.iconBg, color: card.iconColor }">
                        <component :is="card.icon" />
                    </div>
                    <div class="card-text-block">
                        <span class="card-label">{{ card.title }}</span>
                        <span class="card-val">{{ card.value }}</span>
                    </div>
                </div>
            </section>

            <!-- 3. Advanced Filter Panel (Image 2 - Expands when 'Bộ lọc nâng cao' is toggled) -->
            <div v-show="advancedOpen" class="exact-advanced-filter-panel">
                <div class="adv-panel-header">
                    <div class="adv-title">
                        <FilterOutlined class="adv-funnel-icon" />
                        <span>{{ $t('client.orders_page.advanced_filter') }}</span>
                    </div>
                    <button type="button" class="adv-reset-link" @click="reset">
                        <ReloadOutlined />
                        <span>{{ $t('client.orders_page.btn_reset_default') }}</span>
                    </button>
                </div>

                <form class="adv-filter-form" @submit.prevent="apply">
                    <!-- Row 1 of Filters -->
                    <div class="adv-grid-row-1">
                        <div class="form-field">
                            <label>{{ $t('client.orders_page.filter_order_id') }}</label>
                            <a-input v-model:value="filters.id" allow-clear :placeholder="$t('client.orders_page.filter_order_id_placeholder')" />
                        </div>
                        <div class="form-field">
                            <label>{{ $t('client.orders_page.filter_link') }}</label>
                            <a-input v-model:value="filters.link" allow-clear :placeholder="$t('client.orders_page.filter_link_placeholder')">
                                <template #prefix><LinkOutlined style="color: #94a3b8;" /></template>
                            </a-input>
                        </div>
                        <div class="form-field">
                            <label>{{ $t('client.orders_page.filter_platform') }}</label>
                            <a-select
                                v-model:value="filters.platform_id"
                                allow-clear
                                :placeholder="$t('client.orders_page.filter_platform_all')"
                                @change="platformChange"
                            >
                                <a-select-option value="">{{ $t('client.orders_page.filter_platform_all') }}</a-select-option>
                                <a-select-option v-for="(item, id) in platformServicesData" :key="id" :value="id">
                                    {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                        <div class="form-field">
                            <label>{{ $t('client.orders_page.filter_category') }}</label>
                            <a-select
                                v-model:value="filters.category_id"
                                allow-clear
                                show-search
                                option-filter-prop="label"
                                :placeholder="$t('client.orders_page.filter_category_all')"
                                @change="filters.service_id = ''"
                            >
                                <a-select-option value="">{{ $t('client.orders_page.filter_category_all') }}</a-select-option>
                                <a-select-option v-for="item in categories" :key="item.id" :value="item.id" :label="item.name">
                                    {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                        <div class="form-field">
                            <label>{{ $t('client.orders_page.filter_service') }}</label>
                            <a-select
                                v-model:value="filters.service_id"
                                show-search
                                allow-clear
                                option-filter-prop="label"
                                :placeholder="$t('client.orders_page.filter_service_placeholder')"
                                :disabled="!filters.platform_id && !filters.category_id"
                            >
                                <a-select-option value="">{{ $t('client.orders_page.filter_service_all') }}</a-select-option>
                                <a-select-option v-for="item in services" :key="item.id" :value="item.id" :label="item.name">
                                    #{{ item.id }} — {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                        <div class="form-field date-range-field">
                            <div class="date-field-top">
                                <label>{{ $t('client.orders_page.filter_created_time') }}</label>
                                <div class="quick-date-links">
                                    <button type="button" @click="setQuickDate('today')">{{ $t('client.orders_page.quick_today') }}</button>
                                    <button type="button" @click="setQuickDate('yesterday')">{{ $t('client.orders_page.quick_yesterday') }}</button>
                                    <button type="button" @click="setQuickDate(7)">{{ $t('client.orders_page.quick_7days') }}</button>
                                    <button type="button" @click="setQuickDate(30)">{{ $t('client.orders_page.quick_30days') }}</button>
                                    <button type="button" @click="setQuickDate('month')">{{ $t('client.orders_page.quick_this_month') }}</button>
                                    <button type="button" @click="setQuickDate('all')">{{ $t('client.orders_page.quick_all') }}</button>
                                </div>
                            </div>
                            <a-range-picker
                                v-model:value="dateRange"
                                format="DD/MM/YYYY"
                                :placeholder="[$t('client.orders_page.start_date'), $t('client.orders_page.end_date')]"
                                style="width: 100%;"
                            />
                        </div>
                    </div>

                    <!-- Row 2 of Filters -->
                    <div class="adv-grid-row-2">
                        <div class="form-field row-2-field">
                            <label>{{ $t('client.orders_page.filter_order_type') }}</label>
                            <a-select v-model:value="filters.order_type" :placeholder="$t('client.orders_page.order_type_all')">
                                <a-select-option value="">{{ $t('client.orders_page.order_type_all') }}</a-select-option>
                                <a-select-option value="normal">{{ $t('client.orders_page.order_type_normal') }}</a-select-option>
                                <a-select-option value="scheduled">{{ $t('client.orders_page.order_type_scheduled') }}</a-select-option>
                            </a-select>
                        </div>
                        <div class="form-field row-2-field">
                            <label>{{ $t('client.orders_page.filter_features') }}</label>
                            <div class="feature-checks-wrap">
                                <a-checkbox v-model:checked="filters.has_refill">{{ $t('client.orders_page.feature_refill') }}</a-checkbox>
                                <a-checkbox v-model:checked="filters.can_cancel">{{ $t('client.orders_page.feature_cancel') }}</a-checkbox>
                            </div>
                        </div>
                        <div class="form-field row-2-field">
                            <label>{{ $t('client.orders_page.filter_per_page') }}</label>
                            <a-select v-model:value="filters.per_page">
                                <a-select-option :value="10">{{ $t('client.orders_page.per_page_10') }}</a-select-option>
                                <a-select-option :value="20">{{ $t('client.orders_page.per_page_20') }}</a-select-option>
                                <a-select-option :value="50">{{ $t('client.orders_page.per_page_50') }}</a-select-option>
                                <a-select-option :value="100">{{ $t('client.orders_page.per_page_100') }}</a-select-option>
                            </a-select>
                        </div>
                        <div class="adv-form-actions">
                            <button type="button" class="btn-adv-reset" @click="reset">{{ $t('client.orders_page.btn_reset') }}</button>
                            <button type="submit" class="btn-adv-submit">
                                <SearchOutlined />
                                <span>{{ $t('client.orders_page.btn_apply_filter') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 4. Status Filter Tabs & Quick Search Input (Image 1) -->
            <div class="status-search-strip">
                <div class="status-tabs-list">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.value"
                        type="button"
                        class="status-tab-btn"
                        :class="{ 'tab-active': filters.status === tab.value }"
                        @click="setStatus(tab.value)"
                    >
                        <span>{{ tab.label }}</span>
                        <span v-if="tab.dot" class="tab-dot" :style="{ background: tab.dot }" />
                    </button>
                </div>

                <div class="quick-search-box">
                    <input
                        v-model="quickSearchText"
                        type="text"
                        :placeholder="$t('client.orders_page.search_placeholder')"
                        @keyup.enter="handleQuickSearch"
                    />
                    <SearchOutlined class="quick-search-icon" @click="handleQuickSearch" />
                </div>
            </div>

            <!-- 5. Bulk Action Bar (Image 5 - Appears when rows are selected) -->
            <div v-if="selected.length" class="exact-bulk-bar">
                <div class="bulk-left">
                    <CheckCircleFilled class="bulk-green-check" />
                    <span class="bulk-count-text">{{ $t('client.orders_page.bulk_selected', { count: selected.length }) }}</span>
                    <button type="button" class="bulk-deselect-btn" @click="selected = []">{{ $t('client.orders_page.bulk_deselect') }}</button>
                </div>
                <div class="bulk-right-actions">
                    <a-dropdown :trigger="['click']">
                        <button type="button" class="btn-bulk-dropdown">
                            <CopyOutlined />
                            <span>{{ $t('client.orders_page.bulk_copy') }}</span>
                            <DownOutlined style="font-size: 10px;" />
                        </button>
                        <template #overlay>
                            <a-menu class="bulk-copy-menu">
                                <a-menu-item @click="copy(selected.join(', '))">
                                    {{ $t('client.orders_page.bulk_copy_all_id', { count: selected.length }) }}
                                </a-menu-item>
                                <a-menu-item @click="copySelectedLinks">
                                    {{ $t('client.orders_page.bulk_copy_all_link') }}
                                </a-menu-item>
                                <a-menu-item @click="copySelectedLinkAndQty">
                                    {{ $t('client.orders_page.bulk_copy_link_qty') }}
                                </a-menu-item>
                                <a-menu-item @click="copySelectedFull">
                                    {{ $t('client.orders_page.bulk_copy_full') }}
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>

                    <button type="button" class="btn-bulk-refill" @click="confirmAction('refill', selected[0])">
                        <SafetyCertificateOutlined />
                        <span>{{ $t('client.orders_page.bulk_refill') }}</span>
                    </button>

                    <button type="button" class="btn-bulk-cancel" @click="bulkCancel">
                        <ExclamationCircleOutlined />
                        <span>{{ $t('client.orders_page.bulk_cancel') }}</span>
                    </button>

                    <button type="button" class="btn-bulk-reorder" @click="reorderSelected">
                        <ReloadOutlined />
                        <span>{{ $t('client.orders_page.bulk_reorder') }}</span>
                    </button>
                </div>
            </div>

            <!-- 6. Main Data Table (Image 1, 3, 5) -->
            <div class="exact-table-wrapper">
                <table class="exact-data-table">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">
                                <input
                                    type="checkbox"
                                    class="custom-check"
                                    :checked="isAllSelected"
                                    :indeterminate="isIntermediateSelected"
                                    @change="toggleSelectAll($event.target.checked)"
                                />
                            </th>
                            <th style="width: 80px;">{{ $t('client.orders_page.col_id') }}</th>
                            <th style="min-width: 380px;">{{ $t('client.orders_page.col_service') }}</th>
                            <th style="width: 220px;">{{ $t('client.orders_page.col_link') }}</th>
                            <th style="width: 90px; text-align: center;">{{ $t('client.orders_page.col_quantity') }}</th>
                            <th style="width: 85px; text-align: center;">{{ $t('client.orders_page.col_start') }}</th>
                            <th style="width: 85px; text-align: center;">{{ $t('client.orders_page.col_remains') }}</th>
                            <th style="width: 100px; text-align: center;">{{ $t('client.orders_page.col_charge') }}</th>
                            <th style="width: 120px; text-align: center;">{{ $t('client.orders_page.col_status') }}</th>
                            <th style="width: 135px; text-align: center;">{{ $t('client.orders_page.col_date') }}</th>
                            <th style="width: 130px; text-align: center;">{{ $t('client.orders_page.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rows.length" class="empty-table-row">
                            <td colspan="11">
                                <a-empty
                                    :description="$t('client.orders_page.empty_description')"
                                >
                                    <template #extra>
                                        <a href="/client/order" class="btn-hdr-primary" style="display: inline-flex;">
                                            <PlusOutlined /> {{ $t('client.orders_page.place_order') }}
                                        </a>
                                    </template>
                                </a-empty>
                            </td>
                        </tr>

                        <tr
                            v-for="record in rows"
                            v-else
                            :key="record.order_id"
                            :class="{ 'row-selected': isSelectedOrder(record.order_id) }"
                        >
                            <!-- 1. Checkbox -->
                            <td style="text-align: center;">
                                <input
                                    type="checkbox"
                                    class="custom-check"
                                    :checked="isSelectedOrder(record.order_id)"
                                    @change="toggleSelectOrder(record.order_id, $event.target.checked)"
                                />
                            </td>

                            <!-- 2. ID -->
                            <td>
                                <div class="id-cell-wrap">
                                    <button type="button" class="btn-id-link" @click="showDetail(record)">
                                        #{{ record.order_id }}
                                    </button>
                                    <button type="button" class="btn-icon-copy" :title="$t('client.orders_page.action_copy_id', { id: record.order_id })" @click="copy(record.order_id)">
                                        <CopyOutlined />
                                    </button>
                                </div>
                            </td>

                            <!-- 3. DỊCH VỤ (Line 1: Platform badge + Category + ID; Line 2: Full title) -->
                            <td>
                                <div class="service-cell-wrap">
                                    <div class="service-meta-line">
                                        <span class="platform-tag">{{ getOrderPlatform(record) }}</span>
                                        <span v-if="getOrderCategory(record)" class="category-tag">{{ getOrderCategory(record) }}</span>
                                        <span class="service-id-tag">ID: {{ record.service_id_display || record.service_id }}</span>
                                        <button
                                            v-if="hasComments(record)"
                                            type="button"
                                            class="comments-badge-btn"
                                            :title="$t('client.orders_page.view_comments_title')"
                                            @click="openCommentsModal(record)"
                                        >
                                            <MessageOutlined />
                                            <span>{{ $t('client.orders_page.comments_badge', { count: getCommentsCount(record) }) }}</span>
                                        </button>
                                    </div>
                                    <div class="service-title-line" :title="getServiceFullName(record)">
                                        {{ getServiceFullName(record) }}
                                    </div>
                                </div>
                            </td>

                            <!-- 4. LIÊN KẾT -->
                            <td>
                                <div class="link-cell-wrap">
                                    <a
                                        :href="safeUrl(record.link)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="table-link-text"
                                        :title="record.link"
                                    >
                                        {{ record.link_short || record.link }}
                                        <ExportOutlined class="icon-open" />
                                    </a>
                                    <button type="button" class="btn-icon-copy" :title="$t('client.orders_page.action_copy_link')" @click="copy(record.link)">
                                        <CopyOutlined />
                                    </button>
                                </div>
                            </td>

                            <!-- 5. SỐ LƯỢNG -->
                            <td style="text-align: center;">
                                <span class="numeric-bold">{{ record.quantity_label || record.quantity }}</span>
                            </td>

                            <!-- 6. BẮT ĐẦU -->
                            <td style="text-align: center;">
                                <span class="numeric-plain">{{ record.start_count_label || record.start_count }}</span>
                            </td>

                            <!-- 7. CÒN LẠI -->
                            <td style="text-align: center;">
                                <span class="numeric-plain">{{ record.remains_label || record.remains }}</span>
                            </td>

                            <!-- 8. CHI PHÍ -->
                            <td style="text-align: center;">
                                <span class="charge-green">{{ record.charge_label }}</span>
                            </td>

                            <!-- 9. TRẠNG THÁI (Pill with dot matching Image 1) -->
                            <td style="text-align: center;">
                                <div class="status-cell-wrap">
                                    <span class="exact-status-pill" :class="getStatusMeta(record).cls">
                                        <span class="pill-dot" :style="{ background: getStatusMeta(record).dotColor }" />
                                        <span>{{ getStatusMeta(record).label }}</span>
                                    </span>
                                </div>
                            </td>

                            <!-- 10. NGÀY ĐẶT (e.g. 16:12 15/08/26) -->
                            <td style="text-align: center;">
                                <span class="date-text">
                                    {{ formatOrderDate(record.created_at || record.created_at_label) }}
                                </span>
                            </td>

                            <!-- 11. THAO TÁC (Đặt lại button + 3-dots dropdown menu matching Image 1 & 3) -->
                            <td style="text-align: center;">
                                <div class="row-action-btns">
                                    <button type="button" class="btn-row-reorder" @click="reorder(record)">
                                        <ReloadOutlined />
                                        <span>{{ $t('client.orders_page.action_reorder') }}</span>
                                    </button>

                                    <a-dropdown :trigger="['click']">
                                        <button type="button" class="btn-row-more">
                                            <MoreOutlined />
                                        </button>
                                        <template #overlay>
                                            <a-menu class="order-action-dropdown-menu">
                                                <a-menu-item @click="showDetail(record)">
                                                    <EyeOutlined style="margin-right: 6px;" />
                                                    <span>{{ $t('client.orders_page.action_view_detail') }}</span>
                                                </a-menu-item>
                                                <a-menu-item v-if="hasComments(record)" @click="openCommentsModal(record)">
                                                    <MessageOutlined style="margin-right: 6px; color: #1677ff;" />
                                                    <span>{{ $t('client.orders_page.action_view_comments') }} ({{ getCommentsCount(record) }})</span>
                                                </a-menu-item>
                                                <a-menu-item @click="copy(record.order_id)">
                                                    <span>{{ $t('client.orders_page.action_copy_id', { id: record.order_id }) }}</span>
                                                </a-menu-item>
                                                <a-menu-item @click="copy(record.link)">
                                                    <span>{{ $t('client.orders_page.action_copy_link') }}</span>
                                                </a-menu-item>
                                                <a-menu-item @click="copy(`${record.link} | SL: ${record.quantity_label || record.quantity}`)">
                                                    <span>{{ $t('client.orders_page.action_copy_link_qty') }}</span>
                                                </a-menu-item>
                                                <a-menu-item @click="copyOrderFull(record)">
                                                    <span>{{ $t('client.orders_page.action_copy_full') }}</span>
                                                </a-menu-item>
                                                <a-menu-divider v-if="record.service?.cancel || record.service?.refill" />
                                                <a-menu-item
                                                    v-if="record.service?.cancel && !['canceled', 'completed'].includes(record.status_lower)"
                                                    style="color: #ef4444;"
                                                    @click="confirmAction('cancel', record.order_id)"
                                                >
                                                    <CloseCircleOutlined style="margin-right: 6px;" />
                                                    <span>{{ $t('client.orders_page.action_cancel_order') }}</span>
                                                </a-menu-item>
                                                <a-menu-item
                                                    v-if="record.service?.refill && record.status_lower === 'completed'"
                                                    style="color: #10b981;"
                                                    @click="confirmAction('refill', record.order_id)"
                                                >
                                                    <SafetyCertificateOutlined style="margin-right: 6px;" />
                                                    <span>{{ $t('client.orders_page.action_refill_order') }}</span>
                                                </a-menu-item>
                                            </a-menu>
                                        </template>
                                    </a-dropdown>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Pagination footer -->
                <div class="exact-pagination-bar">
                    <AntPagination
                        :links="orders?.links"
                        :from="orders?.from"
                        :to="orders?.to"
                        :total="orders?.total"
                        :current-page="orders?.current_page"
                        :per-page="orders?.per_page"
                    />
                </div>
            </div>

            <!-- 7. Detail Modal ("Chi tiết đơn hàng" - Image 4) -->
            <Modal
                v-model:open="detailOpen"
                :title="$t('client.orders_page.modal_detail_title')"
                :footer="null"
                :width="600"
                wrap-class-name="exact-order-detail-modal"
                destroy-on-close
            >
                <div v-if="detail" class="exact-modal-body">
                    <!-- Top card with ID and status pill -->
                    <div class="modal-top-card">
                        <div class="modal-id-block">
                            <span class="modal-id-label">{{ $t('client.orders_page.modal_order_code') }}</span>
                            <div class="modal-id-row">
                                <span class="modal-id-val">#{{ detail.order_id }}</span>
                                <button type="button" class="btn-icon-copy" :title="$t('client.orders_page.modal_copy')" @click="copy(detail.order_id)">
                                    <CopyOutlined />
                                </button>
                            </div>
                        </div>
                        <div class="exact-status-pill" :class="getStatusMeta(detail).cls">
                            <span class="pill-dot" :style="{ background: getStatusMeta(detail).dotColor }" />
                            <span>{{ getStatusMeta(detail).label }}</span>
                        </div>
                    </div>

                    <!-- Service info -->
                    <div class="modal-section">
                        <span class="modal-field-title">{{ $t('client.orders_page.modal_service') }}</span>
                        <div class="modal-service-name">{{ getServiceFullName(detail) }}</div>
                        <div class="modal-service-sub">
                            {{ getOrderPlatform(detail) }} · {{ getOrderCategory(detail) }}
                        </div>
                    </div>

                    <!-- Link info with Copy & Open buttons -->
                    <div class="modal-section">
                        <span class="modal-field-title">{{ $t('client.orders_page.modal_link') }}</span>
                        <div class="modal-link-box">
                            <div class="modal-link-val">{{ detail.link }}</div>
                            <div class="modal-link-actions">
                                <button type="button" class="btn-modal-copy" @click="copy(detail.link)">
                                    <CopyOutlined /> {{ $t('client.orders_page.modal_copy') }}
                                </button>
                                <a :href="safeUrl(detail.link)" target="_blank" rel="noopener noreferrer" class="btn-modal-open">
                                    <ExportOutlined /> {{ $t('client.orders_page.modal_open_link') }}
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Comments content section if order has comments -->
                    <div v-if="hasComments(detail)" class="modal-section modal-comments-block">
                        <div class="modal-comments-hdr">
                            <span class="modal-field-title">
                                <MessageOutlined style="color: #1677ff; margin-right: 4px;" />
                                {{ $t('client.orders_page.modal_comments_title') }} ({{ getCommentsCount(detail) }})
                            </span>
                            <button
                                type="button"
                                class="btn-copy-comments-link"
                                @click="copy(parseCommentsList(detail.comments).join('\n'))"
                            >
                                <CopyOutlined /> {{ $t('client.orders_page.copy_all_comments') }}
                            </button>
                        </div>
                        <div class="modal-comments-container">
                            <div
                                v-for="(cmt, idx) in parseCommentsList(detail.comments)"
                                :key="idx"
                                class="modal-comment-row"
                            >
                                <span class="cmt-num-tag">{{ idx + 1 }}</span>
                                <span class="cmt-row-text">{{ cmt }}</span>
                                <button
                                    type="button"
                                    class="btn-icon-copy-mini"
                                    :title="$t('client.orders_page.copy_this_comment')"
                                    @click="copy(cmt)"
                                >
                                    <CopyOutlined />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 4 metrics tiles (2x2 grid) -->
                    <div class="modal-metrics-grid">
                        <div class="modal-metric-box">
                            <span class="metric-title">{{ $t('client.orders_page.modal_quantity') }}</span>
                            <span class="metric-num">{{ detail.quantity_label || detail.quantity }}</span>
                        </div>
                        <div class="modal-metric-box">
                            <span class="metric-title">{{ $t('client.orders_page.modal_start') }}</span>
                            <span class="metric-num">{{ detail.start_count_label || detail.start_count }}</span>
                        </div>
                        <div class="modal-metric-box">
                            <span class="metric-title">{{ $t('client.orders_page.modal_remains') }}</span>
                            <span class="metric-num">{{ detail.remains_label || detail.remains }}</span>
                        </div>
                        <div class="modal-metric-box">
                            <span class="metric-title">{{ $t('client.orders_page.modal_charge') }}</span>
                            <span class="metric-num-green">{{ detail.charge_label }}</span>
                        </div>
                    </div>

                    <!-- Date footer -->
                    <div class="modal-date-row">
                        <span>{{ $t('client.orders_page.modal_created_at') }} {{ formatOrderDate(detail.created_at || detail.created_at_label) }}</span>
                        <span>{{ $t('client.orders_page.modal_updated_at') }} {{ formatOrderDate(detail.updated_at || detail.updated_at_label) || $t('client.orders_page.modal_not_updated') }}</span>
                    </div>

                    <!-- Bottom Action Button -->
                    <button type="button" class="btn-modal-reorder-full" @click="reorder(detail)">
                        <ReloadOutlined />
                        <span>{{ $t('client.orders_page.modal_reorder_this') }}</span>
                    </button>
                </div>
            </Modal>

            <!-- Dedicated Comments Modal -->
            <Modal
                v-model:open="commentsModal.open"
                :title="$t('client.orders_page.comments_modal_title', { id: commentsModal.order?.order_id })"
                :footer="null"
                :width="560"
                wrap-class-name="exact-comments-modal"
                destroy-on-close
            >
                <div v-if="commentsModal.order" class="comments-modal-body">
                    <div class="cmt-modal-summary">
                        <div class="cmt-summary-info">
                            <span class="cmt-summary-title">{{ getServiceFullName(commentsModal.order) }}</span>
                            <span class="cmt-summary-sub">
                                {{ getOrderPlatform(commentsModal.order) }} · ID: #{{ commentsModal.order.order_id }} ·
                                <b>{{ getCommentsCount(commentsModal.order) }} {{ $t('client.orders_page.comments_badge', { count: '' }).trim() }}</b>
                            </span>
                        </div>
                        <button
                            type="button"
                            class="btn-copy-all-cmts"
                            @click="copy(parseCommentsList(commentsModal.order.comments).join('\n'))"
                        >
                            <CopyOutlined /> {{ $t('client.orders_page.copy_all_comments') }}
                        </button>
                    </div>

                    <div class="cmt-modal-list">
                        <div
                            v-for="(cmt, idx) in parseCommentsList(commentsModal.order.comments)"
                            :key="idx"
                            class="cmt-item-card"
                        >
                            <span class="cmt-badge-idx">{{ idx + 1 }}</span>
                            <span class="cmt-body-text">{{ cmt }}</span>
                            <button
                                type="button"
                                class="btn-icon-copy-mini"
                                :title="$t('client.orders_page.copy_this_comment')"
                                @click="copy(cmt)"
                            >
                                <CopyOutlined />
                            </button>
                        </div>
                    </div>

                    <div class="cmt-modal-footer">
                        <button type="button" class="btn-hdr-primary" @click="commentsModal.open = false">
                            {{ $t('client.orders_page.btn_understood') }}
                        </button>
                    </div>
                </div>
            </Modal>

            <!-- Text Content Modal (For long comments or cancel note) -->
            <Modal
                v-model:open="textModal.open"
                :title="textModal.title"
                :footer="null"
                wrap-class-name="exact-text-modal"
            >
                <div class="exact-text-content">
                    <pre>{{ textModal.content }}</pre>
                </div>
                <div style="text-align: right; margin-top: 16px;">
                    <button type="button" class="btn-hdr-primary" @click="textModal.open = false">{{ $t('client.orders_page.btn_understood') }}</button>
                </div>
            </Modal>
        </main>
    </AppShell>
</template>

<style scoped>
/* ==========================================================================
   EXACT REPLICA OF USER REFERENCE (Images 1, 2, 3, 4, 5)
   Clean, Crisp, Modern SaaS Interface
   ========================================================================== */

.exact-orders-page {
    padding: 24px;
    max-width: 1650px;
    margin: 0 auto;
    font-family: inherit;
    color: #0f172a;
}

/* 1. Header Row */
.exact-page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}
.exact-title {
    margin: 0;
    font-size: 24px;
    font-weight: 750;
    color: #0f172a;
    letter-spacing: -0.01em;
}
.exact-subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: #64748b;
}
.head-right-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}
.btn-hdr-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 38px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    color: #1e293b;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-hdr-action:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}
.btn-hdr-action.btn-hdr-active {
    background: #1677ff;
    border-color: #1677ff;
    color: #ffffff;
}
.btn-hdr-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 38px;
    padding: 0 16px;
    border: 1px solid #1677ff;
    border-radius: 8px;
    background: #1677ff;
    color: #ffffff;
    font-size: 13px;
    font-weight: 650;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(22, 119, 255, 0.2);
    transition: all 0.15s ease;
}
.btn-hdr-primary:hover {
    background: #0958d9;
    border-color: #0958d9;
    color: #ffffff;
}

/* 2. Stat Cards Grid (7 Cards - Image 1) */
.exact-stat-cards-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 20px;
}
.exact-stat-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.18s ease;
    user-select: none;
}
.exact-stat-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
}
.exact-stat-card.card-active {
    border: 1.5px solid #1677ff !important;
    background: #ffffff !important;
}
.card-icon-circle {
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 17px;
}
.card-text-block {
    display: flex;
    flex-direction: column;
    gap: 2px;
    overflow: hidden;
}
.card-label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
}
.card-val {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* 3. Advanced Filter Panel (Image 2) */
.exact-advanced-filter-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}
.adv-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
}
.adv-title {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
}
.adv-funnel-icon {
    color: #1677ff;
}
.adv-reset-link {
    display: flex;
    align-items: center;
    gap: 4px;
    border: none;
    background: transparent;
    color: #1677ff;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.adv-reset-link:hover {
    text-decoration: underline;
}

.adv-filter-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.adv-grid-row-1 {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
}
.form-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.form-field label {
    font-size: 11.5px;
    font-weight: 600;
    color: #374151;
    line-height: 1.2;
}
.form-field :deep(.ant-input-affix-wrapper) {
    height: 32px !important;
    border-color: #d1d5db !important;
    border-radius: 6px !important;
    padding: 0 8px !important;
    font-size: 12px !important;
    background: #ffffff !important;
    box-shadow: none !important;
    display: inline-flex !important;
    align-items: center !important;
}
.form-field :deep(.ant-input-affix-wrapper-focused) {
    border-color: #1677ff !important;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1) !important;
}
.form-field :deep(.ant-input-affix-wrapper .ant-input) {
    height: 28px !important;
    border: none !important;
    border-radius: 0 !important;
    padding: 0 4px !important;
    font-size: 12px !important;
    box-shadow: none !important;
}
.form-field :deep(.ant-input:not(.ant-input-affix-wrapper .ant-input)) {
    height: 32px !important;
    border-color: #d1d5db !important;
    border-radius: 6px !important;
    padding: 0 8px !important;
    font-size: 12px !important;
    background: #ffffff !important;
    box-shadow: none !important;
}
.form-field :deep(.ant-input:focus) {
    border-color: #1677ff !important;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1) !important;
}
.form-field :deep(.ant-select-selector) {
    height: 32px !important;
    border-color: #d1d5db !important;
    border-radius: 6px !important;
    font-size: 12px !important;
    padding: 0 8px !important;
    display: flex !important;
    align-items: center !important;
}
.form-field :deep(.ant-select-focused .ant-select-selector) {
    border-color: #1677ff !important;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1) !important;
}
.form-field :deep(.ant-picker) {
    height: 32px !important;
    border-color: #d1d5db !important;
    border-radius: 6px !important;
    font-size: 12px !important;
    padding: 0 8px !important;
}
.form-field :deep(.ant-picker-focused) {
    border-color: #1677ff !important;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1) !important;
}
.form-field :deep(input::placeholder) {
    color: #9ca3af !important;
    font-size: 12px !important;
}
.date-range-field .date-field-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.quick-date-links {
    display: flex;
    align-items: center;
    gap: 4px;
}
.quick-date-links button {
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 10px;
    padding: 0;
    cursor: pointer;
}
.quick-date-links button:hover {
    color: #1677ff;
    text-decoration: underline;
}

.adv-grid-row-2 {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    align-items: flex-end;
}
.feature-checks-wrap {
    display: flex;
    align-items: center;
    gap: 14px;
    height: 32px;
    font-size: 12px;
}
.adv-form-actions {
    grid-column: span 3;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.btn-adv-reset {
    height: 32px;
    padding: 0 14px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: #ffffff;
    color: #475569;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.btn-adv-reset:hover {
    background: #f8fafc;
}
.btn-adv-submit {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 32px;
    padding: 0 16px;
    border: 1px solid #1677ff;
    border-radius: 6px;
    background: #1677ff;
    color: #ffffff;
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
}
.btn-adv-submit:hover {
    background: #0958d9;
}

/* 4. Status Filter Tabs & Quick Search Strip (Image 1) */
.status-search-strip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}
.status-tabs-list {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
}
.status-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 34px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    color: #475569;
    font-size: 13px;
    font-weight: 550;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.status-tab-btn:hover {
    border-color: #cbd5e1;
    color: #0f172a;
}
.status-tab-btn.tab-active {
    background: #1677ff !important;
    border-color: #1677ff !important;
    color: #ffffff !important;
    font-weight: 650;
}
.tab-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

.quick-search-box {
    position: relative;
    width: 250px;
}
.quick-search-box input {
    width: 100%;
    height: 32px;
    padding: 0 30px 0 10px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: #ffffff;
    font-size: 12.5px;
    color: #0f172a;
    outline: none;
    transition: all 0.15s ease;
}
.quick-search-box input:focus {
    border-color: #1677ff;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1);
}
.quick-search-box input::placeholder {
    color: #9ca3af;
}
.quick-search-icon {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    cursor: pointer;
    font-size: 14px;
}
.quick-search-icon:hover {
    color: #1677ff;
}

/* 5. Bulk Action Bar (Image 5) */
.exact-bulk-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 8px 16px;
    background: #0f172a;
    border-radius: 8px;
    margin-bottom: 12px;
    color: #ffffff;
}
.bulk-left {
    display: flex;
    align-items: center;
    gap: 8px;
}
.bulk-green-check {
    font-size: 17px;
    color: #22c55e;
}
.bulk-count-text {
    font-size: 13px;
    font-weight: 600;
}
.bulk-deselect-btn {
    border: none;
    background: transparent;
    color: #94a3b8;
    font-size: 12px;
    text-decoration: underline;
    cursor: pointer;
    margin-left: 6px;
}
.bulk-deselect-btn:hover {
    color: #ffffff;
}
.bulk-right-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}
.btn-bulk-dropdown {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 12px;
    background: #ffffff;
    border: 1px solid #ffffff;
    border-radius: 6px;
    color: #0f172a;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-bulk-refill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 12px;
    background: #7c3aed;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-bulk-refill:hover {
    background: #6d28d9;
}
.btn-bulk-cancel {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 12px;
    background: #ea580c;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-bulk-cancel:hover {
    background: #c2410c;
}
.btn-bulk-reorder {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 12px;
    background: #1677ff;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-bulk-reorder:hover {
    background: #0958d9;
}

/* 6. Main Data Table (Image 1, 3, 5) */
.exact-table-wrapper {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}
.exact-data-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13px;
}
.exact-data-table th {
    padding: 12px 14px;
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    border-bottom: 1px solid #e2e8f0;
}
.exact-data-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #0f172a;
    vertical-align: middle;
}
.exact-data-table tbody tr:hover td {
    background: #f8fafc;
}
.exact-data-table tbody tr.row-selected td {
    background: #f0f7ff !important;
}

/* Comments Badge Button */
.comments-badge-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 7px;
    border-radius: 4px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.comments-badge-btn:hover {
    background: #dbeafe;
    border-color: #93c5fd;
    color: #1e40af;
}

/* Modal Comments Section in Detail Modal */
.modal-comments-block {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.modal-comments-hdr {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.btn-copy-comments-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: none;
    background: transparent;
    color: #1677ff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
}
.btn-copy-comments-link:hover {
    text-decoration: underline;
}
.modal-comments-container {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    max-height: 220px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}
.modal-comment-row {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 7px 10px;
    border-bottom: 1px solid #f1f5f9;
}
.modal-comment-row:last-child {
    border-bottom: none;
}
.cmt-num-tag {
    width: 20px;
    height: 20px;
    min-width: 20px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    font-size: 10.5px;
    font-weight: 700;
    display: grid;
    place-items: center;
    margin-top: 1px;
}
.cmt-row-text {
    flex: 1;
    font-size: 12.5px;
    color: #0f172a;
    line-height: 1.4;
    word-break: break-word;
}
.btn-icon-copy-mini {
    border: none;
    background: transparent;
    color: #94a3b8;
    cursor: pointer;
    font-size: 11px;
    padding: 2px 4px;
    border-radius: 4px;
    transition: all 0.15s ease;
}
.btn-icon-copy-mini:hover {
    color: #1677ff;
    background: #eff6ff;
}

/* Dedicated Comments Modal */
.comments-modal-body {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 6px;
}
.cmt-modal-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    background: #f0f7ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
}
.cmt-summary-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    overflow: hidden;
}
.cmt-summary-title {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.cmt-summary-sub {
    font-size: 11.5px;
    color: #64748b;
}
.btn-copy-all-cmts {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 30px;
    padding: 0 12px;
    border: 1px solid #1677ff;
    border-radius: 6px;
    background: #1677ff;
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s ease;
}
.btn-copy-all-cmts:hover {
    background: #0958d9;
}
.cmt-modal-list {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    max-height: 380px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}
.cmt-item-card {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s ease;
}
.cmt-item-card:hover {
    background: #f8fafc;
}
.cmt-item-card:last-child {
    border-bottom: none;
}
.cmt-badge-idx {
    width: 22px;
    height: 22px;
    min-width: 22px;
    border-radius: 50%;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 700;
    display: grid;
    place-items: center;
    margin-top: 1px;
}
.cmt-body-text {
    flex: 1;
    font-size: 13px;
    color: #0f172a;
    line-height: 1.45;
    word-break: break-word;
}
.cmt-modal-footer {
    display: flex;
    justify-content: flex-end;
    padding-top: 4px;
}

/* Checkbox */
.custom-check {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    cursor: pointer;
    accent-color: #1677ff;
}

/* ID Cell */
.id-cell-wrap {
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-id-link {
    border: none;
    background: transparent;
    padding: 0;
    color: #1677ff;
    font-weight: 750;
    font-size: 13px;
    cursor: pointer;
}
.btn-id-link:hover {
    text-decoration: underline;
}
.btn-icon-copy {
    border: none;
    background: transparent;
    padding: 0;
    color: #94a3b8;
    font-size: 12px;
    cursor: pointer;
    display: grid;
    place-items: center;
}
.btn-icon-copy:hover {
    color: #1677ff;
}

/* Service Cell (Image 1) */
.service-cell-wrap {
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.service-meta-line {
    display: flex;
    align-items: center;
    gap: 6px;
}
.platform-tag {
    display: inline-block;
    padding: 1px 6px;
    background: #eff6ff;
    color: #1877f2;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 700;
}
.category-tag {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 500;
}
.service-id-tag {
    color: #94a3b8;
    font-size: 11px;
}
.service-title-line {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
    max-width: 480px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Link Cell */
.link-cell-wrap {
    display: flex;
    align-items: center;
    gap: 6px;
}
.table-link-text {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #1677ff;
    font-size: 12.5px;
    text-decoration: none;
    max-width: 170px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.table-link-text:hover {
    text-decoration: underline;
}
.icon-open {
    font-size: 10px;
}

/* Numerics */
.numeric-bold {
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.numeric-plain {
    color: #334155;
    font-variant-numeric: tabular-nums;
}
.charge-green {
    font-weight: 750;
    color: #16a34a;
    font-variant-numeric: tabular-nums;
}

/* Status Pill (Image 1: bordered pill with colored dot) */
.status-cell-wrap {
    display: flex;
    justify-content: center;
}
.exact-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    white-space: nowrap;
}
.pill-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

.status-pill-canceled {
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #dc2626;
}
.status-pill-completed {
    border: 1px solid #bbf7d0;
    background: #f0fdf4;
    color: #16a34a;
}
.status-pill-running {
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #2563eb;
}
.status-pill-pending {
    border: 1px solid #fed7aa;
    background: #fff7ed;
    color: #ea580c;
}
.status-pill-partial {
    border: 1px solid #a5f3fc;
    background: #ecfeff;
    color: #0891b2;
}
.status-pill-default {
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
}

.date-text {
    font-size: 12px;
    color: #475569;
    white-space: nowrap;
}

/* Row Action Buttons (Image 1 & 3) */
.row-action-btns {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-row-reorder {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 28px;
    padding: 0 10px;
    border: none;
    border-radius: 6px;
    background: #1677ff;
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-row-reorder:hover {
    background: #0958d9;
}
.btn-row-more {
    width: 28px;
    height: 28px;
    display: grid;
    place-items: center;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #ffffff;
    color: #64748b;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-row-more:hover {
    border-color: #cbd5e1;
    color: #0f172a;
}

/* Pagination bar */
.exact-pagination-bar {
    display: flex;
    justify-content: flex-end;
    padding: 12px 18px;
    border-top: 1px solid #f1f5f9;
}

/* Empty State */
.empty-table-row td {
    padding: 32px 16px;
    text-align: center;
}
.empty-table-row :deep(.ant-empty) {
    margin: 8px 0;
}
.empty-table-row :deep(.ant-empty-description) {
    color: #64748b;
    font-size: 13.5px;
}

/* 7. Detail Modal (Image 4) */
.exact-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 6px;
}
.modal-top-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.modal-id-block {
    display: flex;
    flex-direction: column;
}
.modal-id-label {
    font-size: 10.5px;
    font-weight: 750;
    color: #64748b;
    letter-spacing: 0.5px;
}
.modal-id-row {
    display: flex;
    align-items: center;
    gap: 6px;
}
.modal-id-val {
    font-size: 20px;
    font-weight: 800;
    color: #1677ff;
}

.modal-section {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.modal-field-title {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
}
.modal-service-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
}
.modal-service-sub {
    font-size: 12px;
    color: #64748b;
}

.modal-link-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    background: #f0f7ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
}
.modal-link-val {
    color: #1677ff;
    font-size: 12.5px;
    word-break: break-all;
}
.modal-link-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.btn-modal-copy {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 28px;
    padding: 0 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #ffffff;
    color: #1677ff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.btn-modal-open {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 28px;
    padding: 0 10px;
    border: 1px solid #1677ff;
    border-radius: 6px;
    background: #1677ff;
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.modal-metrics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}
.modal-metric-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.metric-title {
    font-size: 11.5px;
    font-weight: 600;
    color: #64748b;
}
.metric-num {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
}
.metric-num-green {
    font-size: 16px;
    font-weight: 800;
    color: #16a34a;
}

.modal-date-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    color: #64748b;
    padding-top: 4px;
}

.btn-modal-reorder-full {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    height: 42px;
    border: none;
    border-radius: 8px;
    background: #1677ff;
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 6px;
}
.btn-modal-reorder-full:hover {
    background: #0958d9;
}

.exact-text-content pre {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px;
    font-family: inherit;
    font-size: 13px;
    color: #0f172a;
    white-space: pre-wrap;
    word-break: break-word;
    max-height: 400px;
    overflow-y: auto;
}

/* Responsive */
@media (max-width: 1380px) {
    .exact-stat-cards-grid {
        grid-template-columns: repeat(4, 1fr);
    }
    .adv-grid-row-1 {
        grid-template-columns: repeat(3, 1fr);
    }
}
@media (max-width: 900px) {
    .exact-stat-cards-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .exact-page-head {
        flex-direction: column;
        align-items: flex-start;
    }
    .head-right-actions {
        width: 100%;
        flex-wrap: wrap;
    }
    .status-search-strip {
        flex-direction: column;
        align-items: stretch;
    }
    .quick-search-box {
        width: 100%;
    }
    .adv-grid-row-1 {
        grid-template-columns: 1fr;
    }
    .adv-grid-row-2 {
        grid-template-columns: 1fr;
    }
    .exact-table-wrapper {
        overflow-x: auto;
    }
}
</style>
