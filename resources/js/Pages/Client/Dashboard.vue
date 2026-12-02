<script setup>
import { computed, ref, onMounted } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import AppShell from "../../Layouts/AppShell.vue";
import OrderSelectionModal from "@/Components/OrderSelectionModal.vue";
import { i18n } from "../../i18n";
import {
    AppstoreOutlined,
    ArrowRightOutlined,
    ArrowUpOutlined,
    BarChartOutlined,
    CalendarOutlined,
    ClockCircleOutlined,
    CloseOutlined,
    CreditCardOutlined,
    CrownOutlined,
    DollarOutlined,
    EyeOutlined,
    FileTextOutlined,
    InboxOutlined,
    MailOutlined,
    RiseOutlined,
    SendOutlined,
    ShoppingCartOutlined,
    TableOutlined,
    WalletOutlined,
} from "@ant-design/icons-vue";

const props = defineProps({
    displayBalance: String,
    displayDeposit: String,
    displayWeekDeposit: String,
    displayTotalDeposit: String,
    displayTotalSpending: String,
    balanceUsagePercent: Number,
    displayUsage: String,
    displayRefund: String,
    displayAverageOrder: String,
    totalOrders: Number,
    ordersToday: Number,
    ordersThisWeek: Number,
    orderStatusCounts: Object,
    totalProductsPurchased: Number,
    chartData: Object,
    recentOrders: Array,
    recentDeposits: Array,
    activitySummary: Object,
});

const page = usePage();
const orderModalOpen = ref(false);
const user = computed(() => page.props.auth?.user || {});
const platforms = computed(() => page.props.sidebarPlatforms || []);
const orders = computed(() => props.recentOrders || []);
const deposits = computed(() => props.recentDeposits || []);
const isEn = computed(() => i18n.global.locale.value === "en");
const tr = (vi, en) => (isEn.value ? en : vi);

const translateRelativeTime = (text) => {
    if (!text) return "";
    if (!isEn.value) return text;
    return String(text)
        .replace(/vừa xong/gi, "just now")
        .replace(/(\d+)\s*giây trước/gi, "$1 seconds ago")
        .replace(/(\d+)\s*phút trước/gi, "$1 minutes ago")
        .replace(/(\d+)\s*giờ trước/gi, "$1 hours ago")
        .replace(/(\d+)\s*ngày trước/gi, "$1 days ago")
        .replace(/(\d+)\s*tuần trước/gi, "$1 weeks ago")
        .replace(/(\d+)\s*tháng trước/gi, "$1 months ago")
        .replace(/(\d+)\s*năm trước/gi, "$1 years ago")
        .replace(/1 giây trước/gi, "1 second ago")
        .replace(/1 phút trước/gi, "1 minute ago")
        .replace(/1 giờ trước/gi, "1 hour ago")
        .replace(/1 ngày trước/gi, "1 day ago")
        .replace(/1 tuần trước/gi, "1 week ago")
        .replace(/1 tháng trước/gi, "1 month ago")
        .replace(/1 năm trước/gi, "1 year ago");
};

const translateOrderStatus = (order) => {
    const status = order?.status || order?.status_label;
    if (isEn.value) {
        return (
            {
                Completed: "Completed",
                "Hoàn thành": "Completed",
                Processing: "In Progress",
                "In progress": "In Progress",
                "Đang chạy": "In Progress",
                Pending: "Pending",
                "Chờ xử lý": "Pending",
                Partial: "Partial",
                Canceled: "Canceled",
                Cancelled: "Canceled",
                "Đã hủy": "Canceled",
                Refunded: "Refunded",
            }[status] ||
            order?.status_label ||
            status
        );
    }
    return (
        {
            Completed: "Hoàn thành",
            Processing: "Đang chạy",
            "In progress": "Đang chạy",
            Pending: "Chờ xử lý",
            Partial: "Một phần",
            Canceled: "Đã hủy",
            Cancelled: "Đã hủy",
            Refunded: "Đã hoàn",
        }[status] ||
        order?.status_label ||
        status
    );
};

const currency = computed(() => {
    const preferences = page.props.preferences || {};
    const items = preferences.currencies || [];
    const selected = preferences.current_currency;
    return (
        (selected && typeof selected === "object"
            ? selected
            : items.find((x) => Number(x.id) === Number(selected))) ||
        items.find((x) => x.is_default) || {
            code: "VND",
            symbol_left: "",
            symbol_right: " ₫",
            decimal_places: 0,
        }
    );
});

const formatAmount = (value) => {
    const num = Number(value || 0);
    const decimals = Number(currency.value.decimal_places || 0);
    const formatted = num.toLocaleString(
        currency.value.code === "VND" ? "vi-VN" : "en-US",
        {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        },
    );
    return `${currency.value.symbol_left || ""}${formatted}${currency.value.symbol_right || " ₫"}`;
};

const zeroLabel = computed(() => formatAmount(0));

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (isEn.value) {
        if (hour < 12) return "Good morning";
        if (hour < 18) return "Good afternoon";
        return "Good evening";
    }
    if (hour < 12) return "Chào buổi sáng";
    if (hour < 18) return "Chào buổi chiều";
    return "Chào buổi tối";
});

const todayFormatted = computed(() =>
    new Date().toLocaleDateString(isEn.value ? "en-US" : "vi-VN", {
        weekday: "long",
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
    }),
);

const showTelegramBanner = ref(true);
const barReady = ref(false);
onMounted(() => {
    if (localStorage.getItem("hideClientTelegramBanner") === "1") {
        showTelegramBanner.value = false;
    }
    setTimeout(() => {
        barReady.value = true;
    }, 80);
});
const dismissTelegramBanner = () => {
    showTelegramBanner.value = false;
    localStorage.setItem("hideClientTelegramBanner", "1");
};

const count = computed(() => {
    if (props.orderStatusCounts) {
        return {
            completed: Number(props.orderStatusCounts.completed ?? props.orderStatusCounts.done ?? 0),
            in_progress: Number(props.orderStatusCounts.in_progress ?? props.orderStatusCounts.running ?? 0),
            processing: Number(props.orderStatusCounts.processing ?? 0),
            pending: Number(props.orderStatusCounts.pending ?? 0),
            partial: Number(props.orderStatusCounts.partial ?? 0),
            canceled: Number(props.orderStatusCounts.canceled ?? props.orderStatusCounts.cancel ?? 0),
        };
    }
    return {
        completed: orders.value.filter((x) => x.status === "Completed").length,
        in_progress: orders.value.filter((x) => x.status === "In progress").length,
        processing: orders.value.filter((x) => x.status === "Processing").length,
        pending: orders.value.filter((x) => x.status === "Pending").length,
        partial: orders.value.filter((x) => x.status === "Partial").length,
        canceled: orders.value.filter((x) =>
            ["Canceled", "Cancelled", "Refunded"].includes(x.status),
        ).length,
    };
});

const totalStatusOrders = computed(() => {
    const sum =
        count.value.completed +
        count.value.in_progress +
        count.value.processing +
        count.value.pending +
        count.value.partial +
        count.value.canceled;
    return Math.max(Number(props.totalOrders || 0), sum);
});

const statusPct = (key) => {
    const total = totalStatusOrders.value;
    if (!total) return 0;
    return Math.min(100, Math.round((Number(count.value[key] || 0) / total) * 100));
};

const successRate = computed(() => statusPct("completed"));

const usagePercent = computed(() =>
    Math.min(100, Math.max(0, Number(props.balanceUsagePercent || 0))),
);

const donutCircumference = 2 * Math.PI * 52;
const donutDashoffset = computed(() => {
    const pct = barReady.value ? successRate.value : 0;
    return donutCircumference - (pct / 100) * donutCircumference;
});

const statusBadgeClass = (status) =>
    ({
        Completed: "badge-success",
        Processing: "badge-info",
        "In progress": "badge-info",
        Pending: "badge-warning",
        Partial: "badge-purple",
        Canceled: "badge-danger",
        Cancelled: "badge-danger",
    })[status] || "badge-default";

const chartMode = ref("chart");
const activeIndex = ref(null);

const chartRows = computed(() => {
    const c = props.chartData || {};
    return (c.months || []).map((month, i) => ({
        month,
        deposit: Number(c.deposits?.[i] || 0),
        usage: Number(c.usage?.[i] || 0),
        refund: Number(c.refunds?.[i] || 0),
        orders: Number(c.orders?.[i] || 0),
    }));
});

const chartMax = computed(() => {
    const vals = chartRows.value.flatMap((r) => [r.deposit, r.usage, r.refund]);
    return Math.max(...vals, 1);
});

const chartGridLabels = computed(() =>
    [1, 0.75, 0.5, 0.25, 0].map((rate) => formatAmount(chartMax.value * rate)),
);

const getPointCoords = (index, key) => {
    const total = chartRows.value.length;
    const x = total < 2 ? 50 : 4 + (index / (total - 1)) * 92;
    const val = Number(chartRows.value[index]?.[key] || 0);
    const y = 90 - (val / chartMax.value) * 76;
    return { x, y };
};

const buildSmoothLine = (key) => {
    const pts = chartRows.value.map((_, i) => getPointCoords(i, key));
    if (!pts.length) return "";
    if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;
    return pts.reduce((acc, pt, i, arr) => {
        if (i === 0) return `M ${pt.x} ${pt.y}`;
        const prev = arr[i - 1];
        const cpx1 = prev.x + (pt.x - prev.x) * 0.4;
        const cpx2 = prev.x + (pt.x - prev.x) * 0.6;
        return `${acc} C ${cpx1} ${prev.y}, ${cpx2} ${pt.y}, ${pt.x} ${pt.y}`;
    }, "");
};

const buildAreaPath = (key) => {
    const pts = chartRows.value.map((_, i) => getPointCoords(i, key));
    if (!pts.length) return "";
    const line = buildSmoothLine(key);
    return `${line} L ${pts[pts.length - 1].x} 94 L ${pts[0].x} 94 Z`;
};

const depositLinePath = computed(() => buildSmoothLine("deposit"));
const depositAreaPath = computed(() => buildAreaPath("deposit"));
const usageLinePath = computed(() => buildSmoothLine("usage"));
const usageAreaPath = computed(() => buildAreaPath("usage"));

const activeRow = computed(() =>
    activeIndex.value !== null ? chartRows.value[activeIndex.value] : null,
);

const activeLeftPercent = computed(() => {
    if (activeIndex.value === null || !chartRows.value.length) return "50%";
    const { x } = getPointCoords(activeIndex.value, "deposit");
    return `${Math.min(86, Math.max(14, x))}%`;
});
</script>

<template>
    <Head :title="tr('Bảng điều khiển', 'Dashboard')" />
    <AppShell>
        <main class="client-dashboard">
            <!-- Page Header -->
            <header class="dash-header">
                <div class="dash-header-left">
                    <div class="header-icon">
                        <AppstoreOutlined />
                    </div>
                    <div>
                        <span class="header-eyebrow">CLIENT OVERVIEW</span>
                        <h1>{{ tr("Bảng điều khiển", "Dashboard") }}</h1>
                        <p>
                            {{
                                tr(
                                    "Tổng quan tài khoản, tiến độ đơn hàng và dòng tiền của bạn",
                                    "Overview of your account, order progress, and cashflow",
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="dash-header-right">
                    <div class="date-pill">
                        <CalendarOutlined />
                        <span>{{ todayFormatted }}</span>
                    </div>
                </div>
            </header>

            <!-- Telegram Notification Banner -->
            <div v-if="showTelegramBanner && !user.telegram_chat_id" class="telegram-banner">
                <div class="telegram-icon">
                    <SendOutlined />
                </div>
                <div class="telegram-text">
                    <b>
                        {{
                            tr(
                                "Liên kết Telegram để nhận thông báo tức thì",
                                "Connect Telegram for instant notifications",
                            )
                        }}
                    </b>
                    <span>
                        {{
                            tr(
                                "Nhận cập nhật trạng thái đơn hàng, biến động số dư và cảnh báo bảo mật qua Telegram",
                                "Receive order status updates, balance changes, and security alerts via Telegram",
                            )
                        }}
                    </span>
                </div>
                <div class="telegram-actions">
                    <Link href="/client/account">
                        <a-button type="primary" class="tg-btn">
                            <SendOutlined />
                            {{ tr("Liên kết ngay", "Connect now") }}
                        </a-button>
                    </Link>
                    <button
                        type="button"
                        class="tg-close"
                        :aria-label="tr('Đóng', 'Close')"
                        @click="dismissTelegramBanner"
                    >
                        <CloseOutlined />
                    </button>
                </div>
            </div>

            <!-- Hero Grid: Welcome Wallet + Order Status -->
            <section class="hero-grid">
                <!-- Left: Welcome & Wallet Card -->
                <div class="card welcome-card">
                    <div class="welcome-top">
                        <div>
                            <span class="greeting-label">{{ greeting }} 👋</span>
                            <h2 class="user-title">
                                {{ user.name || user.username || tr("Quý khách", "Guest") }}
                            </h2>
                        </div>
                        <div class="user-badges">
                            <span class="rank-chip">
                                <CrownOutlined />
                                {{ user.level_name || user.level || "Member" }}
                            </span>
                        </div>
                    </div>

                    <div class="wallet-box">
                        <div class="wallet-main">
                            <div class="wallet-icon">
                                <WalletOutlined />
                            </div>
                            <div>
                                <small>{{ tr("SỐ DƯ KHẢ DỤNG", "AVAILABLE BALANCE") }}</small>
                                <strong>{{ displayBalance || zeroLabel }}</strong>
                            </div>
                        </div>
                        <div class="wallet-actions">
                            <Link href="/client/order">
                                <a-button type="primary" class="btn-primary-main">
                                    <ShoppingCartOutlined />
                                    {{ tr("Tạo đơn mới", "New Order") }}
                                </a-button>
                            </Link>
                            <Link href="/client/deposit">
                                <a-button class="btn-outline">
                                    <WalletOutlined />
                                    {{ tr("Nạp tiền", "Deposit") }}
                                </a-button>
                            </Link>
                            <Link href="/client/order">
                                <a-button class="btn-outline">
                                    <EyeOutlined />
                                    {{ tr("Dịch vụ", "Services") }}
                                </a-button>
                            </Link>
                            <a-button class="btn-outline" @click="orderModalOpen = true">
                                <FileTextOutlined />
                                {{ tr("Đơn hàng", "Orders") }}
                            </a-button>
                        </div>
                    </div>

                    <div class="mini-stats-grid">
                        <div class="mini-stat-item">
                            <span>{{ tr("Nạp tuần này", "Deposited this week") }}</span>
                            <b>{{ displayWeekDeposit || zeroLabel }}</b>
                        </div>
                        <div class="mini-stat-item">
                            <span>{{ tr("Nạp tháng này", "Deposited this month") }}</span>
                            <b>{{ displayDeposit || zeroLabel }}</b>
                        </div>
                        <div class="mini-stat-item">
                            <span>{{ tr("Tổng đã nạp", "Total deposited") }}</span>
                            <b class="text-primary">{{ displayTotalDeposit || displayDeposit || zeroLabel }}</b>
                        </div>
                        <div class="mini-stat-item">
                            <span>{{ tr("Tổng chi tiêu", "Total spent") }}</span>
                            <b class="text-dark">{{ displayTotalSpending || displayUsage || zeroLabel }}</b>
                        </div>
                    </div>

                    <div class="usage-block">
                        <div class="usage-head">
                            <span>{{ tr("Tỷ lệ sử dụng số dư", "Balance usage rate") }}</span>
                            <span class="pct-pill primary">{{ usagePercent }}%</span>
                        </div>
                        <div class="usage-track">
                            <div
                                class="usage-fill"
                                :style="{ width: `${barReady ? Math.max(usagePercent, 4) : 0}%` }"
                            ></div>
                        </div>
                    </div>

                    <div class="user-meta-footer">
                        <span>
                            <CalendarOutlined />
                            {{ tr("Đã tham gia hệ thống", "Joined system") }}:
                            {{ activitySummary?.joined?.date?.slice(0, 10) || "—" }}
                        </span>
                        <span>
                            <MailOutlined />
                            {{ user.email || "—" }}
                        </span>
                    </div>
                </div>

                <!-- Right: Order Status Donut Card -->
                <div class="card status-card">
                    <div class="status-card-head">
                        <div>
                            <h2>{{ tr("Tình trạng đơn hàng", "Order Status") }}</h2>
                            <span>
                                {{
                                    isEn
                                        ? `Total ${(totalOrders || 0).toLocaleString("en-US")} orders`
                                        : `Tổng cộng ${(totalOrders || 0).toLocaleString("vi-VN")} đơn hàng`
                                }}
                            </span>
                        </div>
                        <Link href="/client/orders" class="head-link">
                            {{ tr("Chi tiết", "Details") }} <ArrowRightOutlined />
                        </Link>
                    </div>

                    <div class="donut-wrap">
                        <svg viewBox="0 0 128 128" class="donut-svg">
                            <circle
                                cx="64"
                                cy="64"
                                r="52"
                                fill="none"
                                stroke="#eef2f6"
                                stroke-width="11"
                            />
                            <circle
                                cx="64"
                                cy="64"
                                r="52"
                                fill="none"
                                stroke="url(#donutGrad)"
                                stroke-width="11"
                                stroke-linecap="round"
                                :stroke-dasharray="donutCircumference"
                                :stroke-dashoffset="donutDashoffset"
                                transform="rotate(-90 64 64)"
                                class="donut-progress-circle"
                            />
                            <defs>
                                <linearGradient id="donutGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#1677ff" />
                                    <stop offset="100%" stop-color="#3b82f6" />
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="donut-center">
                            <b>{{ successRate }}%</b>
                            <small>{{ tr("THÀNH CÔNG", "SUCCESS") }}</small>
                        </div>
                    </div>

                    <div class="status-progress-block">
                        <div class="status-progress-head">
                            <span>{{ tr("Tiến độ hoàn thành", "Completion rate") }}</span>
                            <span class="pct-pill primary">{{ successRate }}%</span>
                        </div>
                        <div class="status-progress-bar">
                            <template v-if="totalStatusOrders > 0">
                                <div
                                    v-if="statusPct('completed') > 0"
                                    class="seg seg-primary"
                                    :style="{ width: `${barReady ? statusPct('completed') : 0}%` }"
                                ></div>
                                <div
                                    v-if="statusPct('in_progress') > 0"
                                    class="seg seg-blue"
                                    :style="{ width: `${barReady ? statusPct('in_progress') : 0}%` }"
                                ></div>
                                <div
                                    v-if="statusPct('processing') > 0"
                                    class="seg seg-sky"
                                    :style="{ width: `${barReady ? statusPct('processing') : 0}%` }"
                                ></div>
                                <div
                                    v-if="statusPct('pending') > 0"
                                    class="seg seg-amber"
                                    :style="{ width: `${barReady ? statusPct('pending') : 0}%` }"
                                ></div>
                                <div
                                    v-if="statusPct('partial') > 0"
                                    class="seg seg-slate"
                                    :style="{ width: `${barReady ? statusPct('partial') : 0}%` }"
                                ></div>
                                <div
                                    v-if="statusPct('canceled') > 0"
                                    class="seg seg-red"
                                    :style="{ width: `${barReady ? statusPct('canceled') : 0}%` }"
                                ></div>
                            </template>
                            <div
                                v-else
                                class="seg seg-primary"
                                :style="{ width: barReady ? '6%' : '0%' }"
                            ></div>
                        </div>
                    </div>

                    <div class="status-breakdown">
                        <Link href="/client/orders?status=Completed" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-green"></span>
                                <span class="status-name">{{ tr("Hoàn thành", "Completed") }}</span>
                                <b>{{ count.completed.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct green">{{ statusPct("completed") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-green" :style="{ width: `${barReady ? Math.max(statusPct('completed'), count.completed ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                        <Link href="/client/orders?status=In%20progress" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-blue"></span>
                                <span class="status-name">{{ tr("Đang chạy", "In progress") }}</span>
                                <b>{{ count.in_progress.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct blue">{{ statusPct("in_progress") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-blue" :style="{ width: `${barReady ? Math.max(statusPct('in_progress'), count.in_progress ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                        <Link href="/client/orders?status=Processing" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-cyan"></span>
                                <span class="status-name">{{ tr("Đang xử lý", "Processing") }}</span>
                                <b>{{ count.processing.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct cyan">{{ statusPct("processing") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-cyan" :style="{ width: `${barReady ? Math.max(statusPct('processing'), count.processing ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                        <Link href="/client/orders?status=Pending" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-amber"></span>
                                <span class="status-name">{{ tr("Đang chờ", "Pending") }}</span>
                                <b>{{ count.pending.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct amber">{{ statusPct("pending") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-amber" :style="{ width: `${barReady ? Math.max(statusPct('pending'), count.pending ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                        <Link href="/client/orders?status=Partial" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-purple"></span>
                                <span class="status-name">{{ tr("Một phần", "Partial") }}</span>
                                <b>{{ count.partial.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct purple">{{ statusPct("partial") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-purple" :style="{ width: `${barReady ? Math.max(statusPct('partial'), count.partial ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                        <Link href="/client/orders?status=Canceled" class="status-item">
                            <div class="status-item-top">
                                <span class="dot dot-red"></span>
                                <span class="status-name">{{ tr("Đã hủy", "Canceled") }}</span>
                                <b>{{ count.canceled.toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                                <small class="status-pct red">{{ statusPct("canceled") }}%</small>
                            </div>
                            <div class="status-mini-bar">
                                <i class="bg-red" :style="{ width: `${barReady ? Math.max(statusPct('canceled'), count.canceled ? 8 : 0) : 0}%` }"></i>
                            </div>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 4 Quick KPI Strip -->
            <section class="kpi-strip">
                <div class="kpi-card">
                    <div class="kpi-icon">
                        <RiseOutlined />
                    </div>
                    <div class="kpi-info">
                        <span>{{ tr("ĐƠN HÔM NAY", "ORDERS TODAY") }}</span>
                        <b>{{ (ordersToday ?? 0).toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">
                        <InboxOutlined />
                    </div>
                    <div class="kpi-info">
                        <span>{{ tr("ĐƠN TUẦN NÀY", "ORDERS THIS WEEK") }}</span>
                        <b>{{ (ordersThisWeek ?? totalOrders ?? 0).toLocaleString(isEn ? "en-US" : "vi-VN") }}</b>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">
                        <DollarOutlined />
                    </div>
                    <div class="kpi-info">
                        <span>{{ tr("GIÁ TRỊ TB / ĐƠN", "AVG. ORDER VALUE") }}</span>
                        <b>{{ displayAverageOrder || zeroLabel }}</b>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">
                        <CalendarOutlined />
                    </div>
                    <div class="kpi-info">
                        <span>{{ tr("ĐƠN GẦN NHẤT", "LATEST ORDER") }}</span>
                        <b>{{ orders[0]?.display_id ? `#${orders[0].display_id}` : tr("Chưa có", "None") }}</b>
                    </div>
                </div>
            </section>

            <!-- Service Platforms Grid -->
            <section class="card section-card">
                <div class="section-head">
                    <div class="section-head-left">
                        <div class="section-icon">
                            <AppstoreOutlined />
                        </div>
                        <div>
                            <h2>{{ tr("Danh mục dịch vụ", "Service Categories") }}</h2>
                            <span>
                                {{
                                    tr(
                                        "Chọn nền tảng mạng xã hội để khởi tạo đơn hàng nhanh chóng",
                                        "Select a social platform to quickly place an order",
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                    <span class="section-badge">
                        {{
                            isEn
                                ? `${platforms.length} platforms`
                                : `${platforms.length} nền tảng`
                        }}
                    </span>
                </div>

                <div v-if="platforms.length" class="platform-grid">
                    <Link
                        v-for="p in platforms"
                        :key="p.id"
                        :href="`/client/order?platform=${p.slug}`"
                        class="platform-tile"
                    >
                        <div class="platform-icon-wrap">
                            <img v-if="p.icon" :src="p.icon" :alt="p.name" />
                            <AppstoreOutlined v-else />
                        </div>
                        <b class="platform-name">{{ p.name }}</b>
                        <span class="platform-count">
                            {{
                                isEn
                                    ? `${p.categories_count || 0} categories`
                                    : `${p.categories_count || 0} danh mục`
                            }}
                        </span>
                    </Link>
                </div>
                <div v-else class="empty-block">
                    <InboxOutlined />
                    <span>
                        {{
                            tr(
                                "Chưa có nền tảng dịch vụ nào được kích hoạt",
                                "No service platforms available yet",
                            )
                        }}
                    </span>
                </div>
            </section>

            <!-- Financial Chart Card -->
            <section class="card section-card">
                <div class="section-head">
                    <div class="section-head-left">
                        <div class="section-icon">
                            <ArrowUpOutlined />
                        </div>
                        <div>
                            <h2>{{ tr("Biểu đồ giao dịch 6 tháng", "6-Month Transaction Overview") }}</h2>
                            <span>
                                {{
                                    tr(
                                        "Theo dõi biến động nạp tiền, chi tiêu và hoàn tiền theo tháng",
                                        "Track monthly deposits, spending, and refunds",
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                    <div class="chart-mode-toggle">
                        <button
                            type="button"
                            :class="{ active: chartMode === 'chart' }"
                            @click="chartMode = 'chart'"
                        >
                            <BarChartOutlined /> {{ tr("Biểu đồ", "Chart") }}
                        </button>
                        <button
                            type="button"
                            :class="{ active: chartMode === 'table' }"
                            @click="chartMode = 'table'"
                        >
                            <TableOutlined /> {{ tr("Bảng số liệu", "Table") }}
                        </button>
                    </div>
                </div>

                <template v-if="chartMode === 'chart'">
                    <div class="chart-legend-grid">
                        <div class="legend-box">
                            <div class="legend-label">
                                <span class="dot dot-primary"></span>
                                {{ tr("Đã nạp", "Deposited") }}
                            </div>
                            <b>{{ displayTotalDeposit || displayDeposit || zeroLabel }}</b>
                        </div>
                        <div class="legend-box">
                            <div class="legend-label">
                                <span class="dot dot-dark"></span>
                                {{ tr("Sử dụng", "Spent") }}
                            </div>
                            <b>{{ displayUsage || zeroLabel }}</b>
                        </div>
                        <div class="legend-box">
                            <div class="legend-label">
                                <span class="dot dot-muted"></span>
                                {{ tr("Đã hoàn", "Refunded") }}
                            </div>
                            <b>{{ displayRefund || zeroLabel }}</b>
                        </div>
                    </div>

                    <div class="chart-container" @mouseleave="activeIndex = null">
                        <div class="chart-y-axis">
                            <span v-for="(label, idx) in chartGridLabels" :key="idx">{{ label }}</span>
                        </div>

                        <div class="chart-canvas">
                            <div class="chart-grid-lines">
                                <div v-for="n in 5" :key="n" class="chart-grid-line"></div>
                            </div>

                            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="chart-svg">
                                <defs>
                                    <linearGradient id="clientDepositFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#1677ff" stop-opacity="0.22" />
                                        <stop offset="100%" stop-color="#1677ff" stop-opacity="0.0" />
                                    </linearGradient>
                                    <linearGradient id="clientUsageFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#64748b" stop-opacity="0.12" />
                                        <stop offset="100%" stop-color="#64748b" stop-opacity="0.0" />
                                    </linearGradient>
                                </defs>
                                <path :d="depositAreaPath" fill="url(#clientDepositFill)" />
                                <path :d="usageAreaPath" fill="url(#clientUsageFill)" />
                                <path
                                    :d="usageLinePath"
                                    fill="none"
                                    stroke="#94a3b8"
                                    stroke-width="1.8"
                                    stroke-dasharray="3 2"
                                    vector-effect="non-scaling-stroke"
                                />
                                <path
                                    :d="depositLinePath"
                                    fill="none"
                                    stroke="#1677ff"
                                    stroke-width="2.6"
                                    vector-effect="non-scaling-stroke"
                                />
                            </svg>

                            <!-- HTML Overlay Points -->
                            <div
                                v-for="(row, idx) in chartRows"
                                :key="row.month"
                                class="chart-col-trigger"
                                :style="{ left: `${getPointCoords(idx, 'deposit').x}%` }"
                                @mouseenter="activeIndex = idx"
                                @click="activeIndex = idx"
                            >
                                <div
                                    class="chart-guide-line"
                                    :class="{ visible: activeIndex === idx }"
                                ></div>
                                <span
                                    class="chart-dot dot-deposit"
                                    :class="{ active: activeIndex === idx }"
                                    :style="{ top: `${getPointCoords(idx, 'deposit').y}%` }"
                                ></span>
                                <span
                                    class="chart-dot dot-usage"
                                    :class="{ active: activeIndex === idx }"
                                    :style="{ top: `${getPointCoords(idx, 'usage').y}%` }"
                                ></span>
                            </div>

                            <!-- Floating Tooltip -->
                            <div
                                v-if="activeRow"
                                class="chart-tooltip"
                                :style="{ left: activeLeftPercent }"
                            >
                                <div class="tooltip-title">{{ activeRow.month }}</div>
                                <div class="tooltip-row">
                                    <span><i class="dot dot-green"></i> {{ tr("Đã nạp", "Deposited") }}</span>
                                    <strong>{{ formatAmount(activeRow.deposit) }}</strong>
                                </div>
                                <div class="tooltip-row">
                                    <span><i class="dot dot-blue"></i> {{ tr("Sử dụng", "Spent") }}</span>
                                    <strong>{{ formatAmount(activeRow.usage) }}</strong>
                                </div>
                                <div class="tooltip-row">
                                    <span><i class="dot dot-amber"></i> {{ tr("Đã hoàn", "Refunded") }}</span>
                                    <strong>{{ formatAmount(activeRow.refund) }}</strong>
                                </div>
                                <div class="tooltip-row tooltip-orders">
                                    <span>{{ tr("Tổng đơn", "Orders") }}</span>
                                    <strong>
                                        {{
                                            isEn
                                                ? `${activeRow.orders} orders`
                                                : `${activeRow.orders} đơn`
                                        }}
                                    </strong>
                                </div>
                            </div>

                            <div class="chart-x-axis">
                                <span
                                    v-for="(row, idx) in chartRows"
                                    :key="row.month"
                                    :style="{ left: `${getPointCoords(idx, 'deposit').x}%` }"
                                    :class="{ active: activeIndex === idx }"
                                >
                                    {{ row.month }}
                                </span>
                            </div>
                        </div>
                    </div>
                </template>

                <div v-else class="chart-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ tr("Thời gian", "Time") }}</th>
                                <th>{{ tr("Đã nạp", "Deposited") }}</th>
                                <th>{{ tr("Chi tiêu", "Spent") }}</th>
                                <th>{{ tr("Hoàn tiền", "Refunded") }}</th>
                                <th class="text-right">{{ tr("Số đơn hàng", "Orders") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in chartRows" :key="row.month">
                                <td class="font-semibold">{{ row.month }}</td>
                                <td class="text-primary font-semibold">{{ formatAmount(row.deposit) }}</td>
                                <td class="text-dark">{{ formatAmount(row.usage) }}</td>
                                <td class="text-muted">{{ formatAmount(row.refund) }}</td>
                                <td class="text-right font-semibold">
                                    {{ isEn ? `${row.orders} orders` : `${row.orders} đơn` }}
                                </td>
                            </tr>
                            <tr v-if="!chartRows.length">
                                <td colspan="5" class="text-center py-6 text-muted">
                                    {{ tr("Chưa có dữ liệu giao dịch", "No transaction data available") }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Lower Grid: Recent Orders + Activity Summary -->
            <section class="lower-grid">
                <!-- Recent Orders -->
                <div class="card section-card">
                    <div class="section-head">
                        <div class="section-head-left">
                            <div class="section-icon">
                                <InboxOutlined />
                            </div>
                            <div>
                                <h2>{{ tr("Đơn hàng gần đây", "Recent Orders") }}</h2>
                                <span>
                                    {{
                                        tr(
                                            "Các đơn hàng mới nhất của bạn",
                                            "Your most recent orders",
                                        )
                                    }}
                                </span>
                            </div>
                        </div>
                        <Link href="/client/orders" class="head-link">
                            {{ tr("Xem tất cả", "View all") }} <ArrowRightOutlined />
                        </Link>
                    </div>

                    <div v-if="!orders.length" class="empty-orders-box">
                        <div class="empty-icon-circle">
                            <InboxOutlined />
                        </div>
                        <b>{{ tr("Chưa có đơn hàng nào", "No orders yet") }}</b>
                        <p>
                            {{
                                tr(
                                    "Bắt đầu tăng tương tác mạng xã hội chỉ với vài cú nhấp chuột.",
                                    "Start boosting your social media engagement in just a few clicks.",
                                )
                            }}
                        </p>
                        <Link href="/client/order">
                            <a-button type="primary" class="btn-primary-main">
                                <ShoppingCartOutlined />
                                {{ tr("Tạo đơn đầu tiên", "Create First Order") }}
                            </a-button>
                        </Link>
                    </div>

                    <div v-else class="recent-orders-list">
                        <div v-for="o in orders" :key="o.display_id" class="recent-order-row">
                            <div class="order-main">
                                <div class="order-top-line">
                                    <span class="order-id-pill">#{{ o.display_id }}</span>
                                    <span v-if="o.display_time" class="order-time">
                                        {{ translateRelativeTime(o.display_time) }}
                                    </span>
                                </div>
                                <div class="order-service-name" :title="o.service_name_display">
                                    {{ o.service_name_display }}
                                </div>
                            </div>
                            <div class="order-right">
                                <strong class="order-charge">{{ o.display_charge }}</strong>
                                <span class="order-status-badge" :class="statusBadgeClass(o.status)">
                                    {{ translateOrderStatus(o) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Deposits (All Users) -->
                <div class="card section-card recent-deposit-card">
                    <div class="deposit-banner-head">
                        <div class="deposit-banner-title">
                            <CreditCardOutlined />
                            <h2>{{ tr("NẠP TIỀN GẦN ĐÂY", "RECENT DEPOSITS") }}</h2>
                        </div>
                        <span class="live-indicator">
                            <i class="live-dot"></i>
                            Live
                        </span>
                    </div>

                    <div v-if="!deposits.length" class="empty-orders-box">
                        <div class="empty-icon-circle">
                            <WalletOutlined />
                        </div>
                        <b>{{ tr("Chưa có giao dịch nạp gần đây", "No recent deposits yet") }}</b>
                        <p>
                            {{
                                tr(
                                    "Các giao dịch nạp tiền thành công trên hệ thống sẽ hiển thị trực tiếp tại đây.",
                                    "Successful deposits across the system will appear live here.",
                                )
                            }}
                        </p>
                        <Link href="/client/deposit">
                            <a-button type="primary" class="btn-primary-main">
                                <WalletOutlined />
                                {{ tr("Nạp tiền ngay", "Deposit Now") }}
                            </a-button>
                        </Link>
                    </div>

                    <div v-else class="recent-deposits-list">
                        <div v-for="item in deposits" :key="item.id" class="recent-deposit-row">
                            <div class="deposit-avatar">
                                <img v-if="item.bank_icon" :src="item.bank_icon" :alt="item.method" />
                                <CreditCardOutlined v-else />
                            </div>
                            <div class="deposit-info">
                                <div class="deposit-user-line">
                                    <b>{{ item.username }}</b>
                                    <span class="deposit-action-text">
                                        {{ tr("vừa nạp qua", "deposited via") }}
                                    </span>
                                    <span class="deposit-method-tag">{{ item.method }}</span>
                                </div>
                                <div class="deposit-time-line">
                                    <span>{{ translateRelativeTime(item.relative_time) }}</span>
                                    <small v-if="item.date">• {{ item.date }}</small>
                                </div>
                            </div>
                            <div class="deposit-amount-pill">
                                {{ item.display_amount }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
        <OrderSelectionModal v-model:open="orderModalOpen" />
    </AppShell>
</template>

<style scoped>
.client-dashboard {
    min-height: calc(100vh - 64px);
    padding: 24px 28px 48px;
    background: #f8fafc;
    color: #0f172a;
}

/* Header */
.dash-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}
.dash-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.header-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #1677ff;
    color: #fff;
    font-size: 20px;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.28);
}
.header-eyebrow {
    display: block;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.12em;
    color: #1677ff;
}
.dash-header h1 {
    margin: 2px 0;
    font-size: 24px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
}
.dash-header p {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}
.date-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    background: #fff;
    color: #475569;
    font-size: 12px;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

/* Telegram Banner */
.telegram-banner {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 20px;
    margin-bottom: 22px;
    border: 1px solid #bfdbfe;
    border-radius: 14px;
    background: #eff6ff;
    box-shadow: 0 2px 8px rgba(22, 119, 255, 0.06);
}
.telegram-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 10px;
    background: #1677ff;
    color: #fff;
    font-size: 18px;
    box-shadow: 0 3px 10px rgba(22, 119, 255, 0.28);
}
.telegram-text {
    flex: 1;
    min-width: 0;
}
.telegram-text b {
    display: block;
    font-size: 13.5px;
    color: #1e3a8a;
}
.telegram-text span {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    color: #3b82f6;
}
.telegram-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}
.tg-btn {
    border-radius: 8px;
    background: #1677ff;
    border-color: #1677ff;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(22, 119, 255, 0.25);
}
.tg-btn:hover {
    background: #0958d9 !important;
    border-color: #0958d9 !important;
}
.tg-close {
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    border: 0;
    border-radius: 50%;
    background: rgba(22, 119, 255, 0.1);
    color: #1677ff;
    cursor: pointer;
    transition: 0.15s;
}
.tg-close:hover {
    background: rgba(22, 119, 255, 0.2);
}

/* Base Card */
.card {
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
}

/* Hero Grid */
.hero-grid {
    display: grid;
    grid-template-columns: 1.85fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}
.welcome-card {
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.welcome-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.greeting-label {
    font-size: 13px;
    color: #64748b;
    font-weight: 500;
}
.user-title {
    margin: 4px 0 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
}
.rank-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    font-size: 12px;
    font-weight: 700;
}

/* Wallet Box */
.wallet-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin: 20px 0;
    padding: 18px 20px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.wallet-main {
    display: flex;
    align-items: center;
    gap: 14px;
}
.wallet-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #1677ff;
    color: #fff;
    font-size: 22px;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.28);
}
.wallet-main small {
    display: block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    color: #64748b;
}
.wallet-main strong {
    display: block;
    margin-top: 2px;
    font-size: 28px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.15;
}
.wallet-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.btn-primary-main {
    height: 38px;
    border-radius: 8px;
    background: #1677ff;
    border-color: #1677ff;
    color: #fff;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.28);
}
.btn-primary-main:hover {
    background: #0958d9 !important;
    border-color: #0958d9 !important;
}
.btn-outline {
    height: 38px;
    border-radius: 8px;
    border-color: #cbd5e1;
    color: #334155;
    background: #fff;
    font-weight: 600;
}
.btn-outline:hover {
    border-color: #1677ff !important;
    color: #1677ff !important;
}

/* Mini stats */
.mini-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    overflow: hidden;
}
.mini-stat-item {
    padding: 12px 14px;
    border-right: 1px solid #e2e8f0;
}
.mini-stat-item:last-child {
    border-right: 0;
}
.mini-stat-item span {
    display: block;
    font-size: 11.5px;
    color: #64748b;
}
.mini-stat-item b {
    display: block;
    margin-top: 5px;
    font-size: 14.5px;
    font-weight: 700;
    color: #0f172a;
}
.text-primary {
    color: #1677ff !important;
}
.text-dark {
    color: #0f172a !important;
}
.text-secondary {
    color: #64748b !important;
}
.text-muted {
    color: #94a3b8 !important;
}

/* Usage Bar */
.usage-block {
    margin: 18px 0 14px;
}
.usage-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 12.5px;
    color: #64748b;
}
.usage-head b {
    color: #0f172a;
}
.pct-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
}
.pct-pill.primary {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1677ff;
}
.usage-track {
    height: 8px;
    border-radius: 999px;
    background: #f1f5f9;
    overflow: hidden;
}
.usage-fill {
    height: 100%;
    border-radius: 999px;
    background: #1677ff;
    transition: width 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}

.user-meta-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
    font-size: 12px;
    color: #64748b;
}
.user-meta-footer span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Status Card (Donut) */
.status-card {
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.status-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.status-card-head h2 {
    margin: 0 0 4px;
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
}
.status-card-head span {
    font-size: 12.5px;
    color: #64748b;
}
.head-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    font-weight: 600;
    color: #1677ff;
    white-space: nowrap;
}
.head-link:hover {
    color: #0958d9;
}

.donut-wrap {
    position: relative;
    width: 130px;
    height: 130px;
    margin: 16px auto;
}
.donut-svg {
    width: 100%;
    height: 100%;
}
.donut-progress-circle {
    transition: stroke-dashoffset 0.6s ease;
}
.donut-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
}
.donut-center b {
    font-size: 24px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
}
.donut-center small {
    margin-top: 3px;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #64748b;
}

.status-progress-block {
    margin-bottom: 14px;
}
.status-progress-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 7px;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}
.status-progress-bar {
    display: flex;
    height: 8px;
    border-radius: 999px;
    background: #f1f5f9;
    overflow: hidden;
}
.status-progress-bar .seg {
    height: 100%;
    transition: width 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}
.seg-primary {
    background: #1677ff;
}
.seg-blue {
    background: #2563eb;
}
.seg-sky {
    background: #0284c7;
}
.seg-amber {
    background: #f59e0b;
}
.seg-slate {
    background: #64748b;
}
.seg-red {
    background: #ef4444;
}

.status-breakdown {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.status-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #ffffff;
    font-size: 12px;
    text-decoration: none;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.status-item:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}
.status-item-top {
    display: flex;
    align-items: center;
    gap: 7px;
}
.status-name {
    color: #64748b;
    flex: 1;
    min-width: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.status-item b {
    color: #0f172a;
    font-weight: 700;
}
.status-pct {
    padding: 1px 6px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    background: #f1f5f9;
    color: #475569;
}
.status-mini-bar {
    height: 3px;
    border-radius: 999px;
    background: #f1f5f9;
    overflow: hidden;
}
.status-mini-bar i {
    display: block;
    height: 100%;
    border-radius: 999px;
    transition: width 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}
.bg-green {
    background: #10b981;
}
.bg-blue {
    background: #1677ff;
}
.bg-cyan {
    background: #0284c7;
}
.bg-amber {
    background: #f59e0b;
}
.bg-purple {
    background: #64748b;
}
.bg-red {
    background: #ef4444;
}

.dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    flex-shrink: 0;
}
.dot-green {
    background: #10b981;
}
.dot-blue {
    background: #1677ff;
}
.dot-cyan {
    background: #0284c7;
}
.dot-amber {
    background: #f59e0b;
}
.dot-purple {
    background: #64748b;
}
.dot-red {
    background: #ef4444;
}
.dot-primary {
    background: #1677ff;
}
.dot-dark {
    background: #0f172a;
}
.dot-muted {
    background: #94a3b8;
}

/* KPI Strip */
.kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}
.kpi-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
}
.kpi-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 12px;
    font-size: 19px;
    background: #eff6ff;
    color: #1677ff;
}
.kpi-info {
    min-width: 0;
}
.kpi-info span {
    display: block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #64748b;
}
.kpi-info b {
    display: block;
    margin-top: 3px;
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Section Card */
.section-card {
    margin-bottom: 20px;
    overflow: hidden;
}
.section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}
.section-head-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    border-radius: 10px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1677ff;
    font-size: 17px;
}
.section-head h2 {
    margin: 0;
    font-size: 15.5px;
    font-weight: 700;
    color: #0f172a;
}
.section-head span {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    color: #64748b;
}
.section-badge {
    padding: 4px 10px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1677ff !important;
    font-size: 11.5px !important;
    font-weight: 700;
    white-space: nowrap;
}

/* Platforms Grid */
.platform-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 12px;
    padding: 18px 20px;
}
.platform-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 14px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    color: #0f172a;
    transition: all 0.2s ease;
}
.platform-tile:hover {
    transform: translateY(-2px);
    border-color: #1677ff;
    background: #f8fafc;
    box-shadow: 0 6px 16px rgba(22, 119, 255, 0.12);
}
.platform-icon-wrap {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    margin-bottom: 8px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    font-size: 22px;
    color: #1677ff;
    transition: 0.2s;
}
.platform-tile:hover .platform-icon-wrap {
    border-color: #93c5fd;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(22, 119, 255, 0.1);
}
.platform-icon-wrap img {
    width: 32px;
    height: 32px;
    object-fit: contain;
}
.platform-name {
    display: block;
    width: 100%;
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.platform-count {
    display: block;
    margin-top: 2px;
    font-size: 11px;
    color: #64748b;
}

/* Chart Section */
.chart-mode-toggle {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
}
.chart-mode-toggle button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: #64748b;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.15s;
}
.chart-mode-toggle button.active {
    background: #1677ff;
    color: #fff;
}

.chart-legend-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    padding: 16px 20px 6px;
}
.legend-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
}
.legend-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
}
.legend-box b {
    font-size: 14.5px;
    font-weight: 800;
    color: #0f172a;
}

.chart-container {
    display: grid;
    grid-template-columns: 95px 1fr;
    gap: 10px;
    padding: 16px 20px 36px;
}
.chart-y-axis {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 200px;
    font-size: 11px;
    color: #94a3b8;
    text-align: right;
    padding-right: 8px;
}
.chart-canvas {
    position: relative;
    height: 200px;
}
.chart-grid-lines {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    pointer-events: none;
}
.chart-grid-line {
    border-bottom: 1px dashed #e2e8f0;
    height: 1px;
}
.chart-svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
}
.chart-col-trigger {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 44px;
    transform: translateX(-50%);
    cursor: pointer;
    z-index: 2;
}
.chart-guide-line {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 50%;
    width: 1px;
    border-left: 1px dashed #94a3b8;
    opacity: 0;
    transition: opacity 0.15s;
}
.chart-guide-line.visible {
    opacity: 1;
}
.chart-dot {
    position: absolute;
    left: 50%;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #fff;
    transform: translate(-50%, -50%);
    transition: transform 0.15s, box-shadow 0.15s;
}
.chart-dot.dot-deposit {
    border: 2.5px solid #1677ff;
}
.chart-dot.dot-usage {
    border: 2px solid #94a3b8;
}
.chart-dot.active {
    transform: translate(-50%, -50%) scale(1.35);
    box-shadow: 0 0 0 4px rgba(22, 119, 255, 0.18);
}

.chart-tooltip {
    position: absolute;
    top: 8px;
    transform: translateX(-50%);
    z-index: 10;
    min-width: 185px;
    padding: 10px 12px;
    border-radius: 10px;
    background: #0f172a;
    color: #f8fafc;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.25);
    font-size: 11.5px;
    pointer-events: none;
}
.tooltip-title {
    font-weight: 700;
    font-size: 12px;
    margin-bottom: 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    color: #fff;
}
.tooltip-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 4px 0;
    color: #cbd5e1;
}
.tooltip-row span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.tooltip-row strong {
    color: #fff;
    font-weight: 700;
}
.tooltip-orders {
    margin-top: 6px;
    padding-top: 4px;
    border-top: 1px dashed rgba(255, 255, 255, 0.12);
}

.chart-x-axis {
    position: absolute;
    left: 0;
    right: 0;
    bottom: -24px;
    height: 18px;
}
.chart-x-axis span {
    position: absolute;
    transform: translateX(-50%);
    font-size: 10.5px;
    color: #64748b;
    white-space: nowrap;
}
.chart-x-axis span.active {
    color: #1677ff;
    font-weight: 700;
}

/* Table View */
.chart-table-wrap {
    padding: 12px 20px 20px;
    overflow-x: auto;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.data-table th {
    text-align: left;
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #64748b;
    font-weight: 600;
    background: #f8fafc;
}
.data-table td {
    padding: 12px 12px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
}
.text-right {
    text-align: right !important;
}
.font-semibold {
    font-weight: 600;
}

/* Lower Grid */
.lower-grid {
    display: grid;
    grid-template-columns: 1.7fr 1fr;
    gap: 20px;
}
.lower-grid .section-card {
    margin-bottom: 0;
}

.empty-orders-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 40px 20px;
}
.empty-icon-circle {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    margin-bottom: 12px;
    border-radius: 50%;
    background: #eff6ff;
    color: #1677ff;
    font-size: 24px;
}
.empty-orders-box b {
    font-size: 14.5px;
    color: #0f172a;
}
.empty-orders-box p {
    margin: 4px 0 16px;
    font-size: 12.5px;
    color: #64748b;
}

.recent-orders-list {
    padding: 4px 20px 12px;
}
.recent-order-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
}
.recent-order-row:last-child {
    border-bottom: 0;
}
.order-main {
    min-width: 0;
    flex: 1;
}
.order-top-line {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}
.order-id-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 11.5px;
    font-weight: 700;
}
.order-time {
    font-size: 11.5px;
    color: #94a3b8;
}
.order-service-name {
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.order-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 5px;
    flex-shrink: 0;
}
.order-charge {
    font-size: 13.5px;
    font-weight: 700;
    color: #1677ff;
}
.order-status-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.badge-success {
    background: #ecfdf5;
    color: #059669;
}
.badge-info {
    background: #eff6ff;
    color: #1677ff;
}
.badge-warning {
    background: #fffbeb;
    color: #d97706;
}
.badge-purple {
    background: #f8fafc;
    color: #64748b;
}
.badge-danger {
    background: #fef2f2;
    color: #dc2626;
}
.badge-default {
    background: #f1f5f9;
    color: #475569;
}

/* Recent Deposits Card */
.recent-deposit-card {
    padding: 10px 10px 4px;
}
.deposit-banner-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 12px;
    background: #0f172a;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.14);
    color: #fff;
}
.deposit-banner-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    color: #fff;
}
.deposit-banner-title h2 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: #fff;
}
.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    font-size: 10.5px;
    font-weight: 700;
    color: #e2e8f0;
}
.live-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: livePulse 1.8s infinite;
}
@keyframes livePulse {
    0% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}

.recent-deposits-list {
    padding: 6px 6px 8px;
    max-height: 360px;
    overflow-y: auto;
}
.recent-deposit-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    border-radius: 8px;
    transition: background 0.15s ease;
}
.recent-deposit-row:hover {
    background: #f8fafc;
}
.recent-deposit-row:last-child {
    border-bottom: 0;
}
.deposit-avatar {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 16px;
    flex-shrink: 0;
}
.deposit-avatar img {
    width: 24px;
    height: 24px;
    object-fit: contain;
}
.deposit-info {
    flex: 1;
    min-width: 0;
}
.deposit-user-line {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
}
.deposit-user-line b {
    color: #0f172a;
    font-weight: 700;
}
.deposit-action-text {
    color: #64748b;
    font-size: 11.5px;
}
.deposit-method-tag {
    font-size: 10.5px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 4px;
    background: #eff6ff;
    color: #1677ff;
    border: 1px solid #bfdbfe;
}
.deposit-time-line {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 2px;
    font-size: 11px;
    color: #94a3b8;
}
.deposit-amount-pill {
    padding: 4px 10px;
    border-radius: 8px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1677ff;
    font-size: 12.5px;
    font-weight: 700;
    flex-shrink: 0;
}

/* Section Card */
.section-card {
    margin-bottom: 20px;
    overflow: hidden;
}
.section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 18px 22px;
    border-bottom: 1px solid #edf2f7;
}
.section-head-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #0d9488;
    font-size: 18px;
}
.section-head h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}
.section-head span {
    display: block;
    margin-top: 2px;
    font-size: 12.5px;
    color: #64748b;
}
.section-badge {
    padding: 5px 12px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #047857 !important;
    font-size: 12px !important;
    font-weight: 700;
    white-space: nowrap;
}

/* Platforms Grid */
.platform-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 14px;
    padding: 20px 22px;
}
.platform-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 16px 12px;
    border: 1px solid #e5eaf1;
    border-radius: 14px;
    background: #fff;
    color: #0f172a;
    transition: all 0.2s ease;
}
.platform-tile:hover {
    transform: translateY(-3px);
    border-color: #10b981;
    background: #f0fdf4;
    box-shadow: 0 10px 22px rgba(16, 185, 129, 0.14);
}
.platform-icon-wrap {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    margin-bottom: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #f8fafc;
    font-size: 24px;
    color: #0d9488;
    transition: 0.2s;
}
.platform-tile:hover .platform-icon-wrap {
    border-color: #34d399;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12);
}
.platform-icon-wrap img {
    width: 36px;
    height: 36px;
    object-fit: contain;
}
.platform-name {
    display: block;
    width: 100%;
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.platform-count {
    display: block;
    margin-top: 3px;
    font-size: 11.5px;
    color: #64748b;
}

/* Chart Section */
.chart-mode-toggle {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
}
.chart-mode-toggle button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.15s;
}
.chart-mode-toggle button.active {
    background: #0f172a;
    color: #fff;
}

.chart-legend-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    padding: 18px 22px 6px;
}
.legend-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    background: #fafbfd;
}
.legend-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: #64748b;
    font-weight: 500;
}
.legend-box b {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}

.chart-container {
    display: grid;
    grid-template-columns: 95px 1fr;
    gap: 10px;
    padding: 16px 22px 36px;
}
.chart-y-axis {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 210px;
    font-size: 11px;
    color: #94a3b8;
    text-align: right;
    padding-right: 8px;
}
.chart-canvas {
    position: relative;
    height: 210px;
}
.chart-grid-lines {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    pointer-events: none;
}
.chart-grid-line {
    border-bottom: 1px dashed #e2e8f0;
    height: 1px;
}
.chart-svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
}
.chart-col-trigger {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 44px;
    transform: translateX(-50%);
    cursor: pointer;
    z-index: 2;
}
.chart-guide-line {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 50%;
    width: 1px;
    border-left: 1px dashed #94a3b8;
    opacity: 0;
    transition: opacity 0.15s;
}
.chart-guide-line.visible {
    opacity: 1;
}
.chart-dot {
    position: absolute;
    left: 50%;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #fff;
    transform: translate(-50%, -50%);
    transition: transform 0.15s, box-shadow 0.15s;
}
.chart-dot.dot-deposit {
    border: 3px solid #10b981;
}
.chart-dot.dot-usage {
    border: 2.5px solid #3b82f6;
}
.chart-dot.active {
    transform: translate(-50%, -50%) scale(1.35);
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18);
}

.chart-tooltip {
    position: absolute;
    top: 8px;
    transform: translateX(-50%);
    z-index: 10;
    min-width: 185px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #0f172a;
    color: #f8fafc;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.25);
    font-size: 12px;
    pointer-events: none;
}
.tooltip-title {
    font-weight: 700;
    font-size: 12.5px;
    margin-bottom: 8px;
    padding-bottom: 6px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    color: #fff;
}
.tooltip-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 5px 0;
    color: #cbd5e1;
}
.tooltip-row span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.tooltip-row strong {
    color: #fff;
    font-weight: 700;
}
.tooltip-orders {
    margin-top: 7px;
    padding-top: 6px;
    border-top: 1px dashed rgba(255, 255, 255, 0.12);
}

.chart-x-axis {
    position: absolute;
    left: 0;
    right: 0;
    bottom: -26px;
    height: 20px;
}
.chart-x-axis span {
    position: absolute;
    transform: translateX(-50%);
    font-size: 11px;
    color: #64748b;
    white-space: nowrap;
}
.chart-x-axis span.active {
    color: #0f172a;
    font-weight: 700;
}

/* Table View */
.chart-table-wrap {
    padding: 12px 22px 22px;
    overflow-x: auto;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.data-table th {
    text-align: left;
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    color: #64748b;
    font-weight: 600;
    background: #f8fafc;
}
.data-table td {
    padding: 13px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
}
.text-right {
    text-align: right !important;
}
.font-semibold {
    font-weight: 600;
}

/* Lower Grid */
.lower-grid {
    display: grid;
    grid-template-columns: 1.7fr 1fr;
    gap: 20px;
}
.lower-grid .section-card {
    margin-bottom: 0;
}

.empty-orders-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 46px 24px;
}
.empty-icon-circle {
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    margin-bottom: 12px;
    border-radius: 50%;
    background: #f1f5f9;
    color: #64748b;
    font-size: 26px;
}
.empty-orders-box b {
    font-size: 15px;
    color: #0f172a;
}
.empty-orders-box p {
    margin: 4px 0 16px;
    font-size: 13px;
    color: #64748b;
}

.recent-orders-list {
    padding: 6px 22px 14px;
}
.recent-order-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 14px 0;
    border-bottom: 1px solid #f1f5f9;
}
.recent-order-row:last-child {
    border-bottom: 0;
}
.order-main {
    min-width: 0;
    flex: 1;
}
.order-top-line {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}
.order-id-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    background: #eff6ff;
    color: #2563eb;
    font-size: 11.5px;
    font-weight: 700;
}
.order-time {
    font-size: 11.5px;
    color: #94a3b8;
}
.order-service-name {
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.order-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 5px;
    flex-shrink: 0;
}
.order-charge {
    font-size: 13.5px;
    font-weight: 700;
    color: #0d9488;
}
.order-status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.badge-success {
    background: #ecfdf5;
    color: #059669;
}
.badge-info {
    background: #eff6ff;
    color: #2563eb;
}
.badge-warning {
    background: #fffbeb;
    color: #d97706;
}
.badge-purple {
    background: #f5f3ff;
    color: #7c3aed;
}
.badge-danger {
    background: #fef2f2;
    color: #dc2626;
}
.badge-default {
    background: #f1f5f9;
    color: #475569;
}

/* Recent Deposits Card */
.recent-deposit-card {
    padding: 12px 12px 6px;
}
.deposit-banner-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 18px;
    border-radius: 12px;
    background: linear-gradient(90deg, #0275a6 0%, #105e78 100%);
    box-shadow: 0 6px 16px rgba(2, 117, 166, 0.24);
    color: #fff;
}
.deposit-banner-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 20px;
    color: #fff;
}
.deposit-banner-title h2 {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: #fff;
}
.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    font-size: 11px;
    font-weight: 700;
    color: #e0f2fe;
}
.live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7);
    animation: livePulse 1.8s infinite;
}
@keyframes livePulse {
    0% {
        box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7);
    }
    70% {
        box-shadow: 0 0 0 7px rgba(52, 211, 153, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(52, 211, 153, 0);
    }
}

.recent-deposits-list {
    padding: 8px 8px 10px;
    max-height: 360px;
    overflow-y: auto;
}
.recent-deposit-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 10px;
    border-bottom: 1px solid #f1f5f9;
    border-radius: 10px;
    transition: background 0.15s ease;
}
.recent-deposit-row:hover {
    background: #f8fafc;
}
.recent-deposit-row:last-child {
    border-bottom: 0;
}
.deposit-avatar {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    background: #f0f9ff;
    color: #0284c7;
    font-size: 18px;
    overflow: hidden;
}
.deposit-avatar img {
    width: 28px;
    height: 28px;
    object-fit: contain;
}
.deposit-info {
    flex: 1;
    min-width: 0;
}
.deposit-user-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
    font-size: 13px;
}
.deposit-user-line b {
    color: #0f172a;
    font-weight: 700;
}
.deposit-action-text {
    color: #64748b;
    font-size: 12px;
}
.deposit-method-tag {
    display: inline-block;
    padding: 1px 7px;
    border-radius: 6px;
    background: #eff6ff;
    color: #0284c7;
    font-size: 11px;
    font-weight: 700;
}
.deposit-time-line {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 3px;
    font-size: 11.5px;
    color: #94a3b8;
}
.deposit-amount-pill {
    flex-shrink: 0;
    padding: 5px 11px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #059669;
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.empty-block {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 40px 20px;
    color: #94a3b8;
    font-size: 13px;
}
.empty-block :deep(.anticon) {
    font-size: 28px;
}

/* Responsive */
@media (max-width: 1200px) {
    .platform-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}
@media (max-width: 992px) {
    .client-dashboard {
        padding: 18px 16px 40px;
    }
    .hero-grid,
    .lower-grid {
        grid-template-columns: 1fr;
    }
    .kpi-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .mini-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .mini-stat-item:nth-child(2) {
        border-right: 0;
    }
    .mini-stat-item:nth-child(1),
    .mini-stat-item:nth-child(2) {
        border-bottom: 1px solid #e5eaf1;
    }
    .platform-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .client-dashboard {
        padding: 14px 12px 36px;
    }
    .dash-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .telegram-banner {
        flex-direction: column;
        align-items: flex-start;
    }
    .telegram-actions {
        width: 100%;
        justify-content: space-between;
    }
    .wallet-box {
        flex-direction: column;
        align-items: flex-start;
    }
    .kpi-strip,
    .chart-legend-grid {
        grid-template-columns: 1fr;
    }
    .platform-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px;
    }
    .chart-container {
        grid-template-columns: 70px 1fr;
        padding: 12px 14px 34px;
    }
    .section-head {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
