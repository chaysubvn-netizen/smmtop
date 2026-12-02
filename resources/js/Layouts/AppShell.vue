<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed, h, onBeforeUnmount, onMounted, ref } from "vue";
import ClientSidebarMenu from "@/Components/ClientSidebarMenu.vue";
import OrderSelectionModal from "@/Components/OrderSelectionModal.vue";
import ApiSelectionModal from "@/Components/ApiSelectionModal.vue";
import { message, theme as antdThemeConfig } from "ant-design-vue";
import { hasLocale, i18n, setLocale } from "../i18n";
import enUS from "ant-design-vue/es/locale/en_US";
import viVN from "ant-design-vue/es/locale/vi_VN";
import {
    AppstoreOutlined,
    ApiOutlined,
    BarChartOutlined,
    DollarOutlined,
    FileTextOutlined,
    GlobalOutlined,
    CheckOutlined,
    CustomerServiceOutlined,
    HistoryOutlined,
    MenuFoldOutlined,
    MenuUnfoldOutlined,
    CopyOutlined,
    LinkOutlined,
    NotificationOutlined,
    OrderedListOutlined,
    PlusCircleOutlined,
    ReloadOutlined,
    GiftOutlined,
    SafetyCertificateOutlined,
    SettingOutlined,
    ShoppingCartOutlined,
    TeamOutlined,
    UserOutlined,
    WalletOutlined,
    EyeOutlined,
    ExportOutlined,
    SearchOutlined,
} from "@ant-design/icons-vue";

const props = defineProps({ admin: Boolean });
const page = usePage();
const isAdminLayout = computed(() => props.admin || page.url.split('?')[0].startsWith('/admin'));
const collapsed = ref(false);
const mobileOpen = ref(false);
const headerSearch = ref("");
const headerSearchInput = ref(null);
const searchOpen = ref(false);
const searchSuggestions = computed(() => [
    ...(clientItems.value || []).flatMap(group => (group.children || []).map(item => ({ label: item.label, hint: group.label, path: item.key, icon: item.icon }))),
    { label: 'Quản lý proxy', hint: 'Proxy', path: '/proxy', icon: icon(ApiOutlined) },
    { label: 'Tài khoản cá nhân', hint: 'Cài đặt', path: '/client/account', icon: icon(UserOutlined) },
]);
const filteredSearchSuggestions = computed(() => {
    const query = headerSearch.value.trim().toLowerCase();
    return query ? searchSuggestions.value.filter(item => `${item.label} ${item.hint}`.toLowerCase().includes(query)) : searchSuggestions.value;
});
const mobileDrawerWidth = ref(310);
const preferenceOpen = ref(false);
const cronOpen = ref(false);
const cronTab = ref("run-all");
const preferenceTab = ref("language");
const preferenceSearch = ref("");
const themeMode = ref(typeof window !== "undefined" && localStorage.getItem("app-theme") === "dark" ? "dark" : "light");
const applyThemeMode = (mode) => {
    const isDark = mode === "dark";
    themeMode.value = isDark ? "dark" : "light";
    if (typeof window !== "undefined") {
        localStorage.setItem("app-theme", themeMode.value);
        localStorage.setItem("theme", themeMode.value);
        document.documentElement.classList.toggle("dark-theme", isDark);
        document.documentElement.setAttribute("data-pc-theme", themeMode.value);
        document.documentElement.style.colorScheme = themeMode.value;
        if (document.body) {
            document.body.setAttribute("data-pc-theme", themeMode.value);
            document.body.setAttribute("data-bs-theme", themeMode.value);
        }
    }
};
const antdTheme = computed(() => ({
    algorithm: themeMode.value === "dark" ? antdThemeConfig.darkAlgorithm : antdThemeConfig.defaultAlgorithm,
    token: themeMode.value === "dark"
        ? {
            colorPrimary: "#1677ff",
            colorInfo: "#1677ff",
            colorLink: "#60a5fa",
            colorBgBase: "#0f172a",
            colorBgLayout: "#0b1120",
            colorBgContainer: "#131c31",
            colorBgElevated: "#1e293b",
            colorBorder: "#26354d",
            colorBorderSecondary: "#1e293b",
            colorText: "#e2e8f0",
            colorTextSecondary: "#94a3b8",
            borderRadius: 8,
        }
        : { colorPrimary: "#1677ff", colorInfo: "#1677ff", colorLink: "#1677ff", colorBgBase: "#ffffff", colorBgLayout: "#f5f7fb", colorBgContainer: "#ffffff", colorBorder: "#d9d9d9", borderRadius: 8 },
}));
const antdLocale = computed(() => i18n.global.locale.value === "en" ? enUS : viVN);
const copyCronLink = async () => {
    try {
        await navigator.clipboard.writeText(adminCron.value.run_all_url || "");
        message.success(i18n.global.t("client.bb52c5a512d6"));
    } catch (e) {
        message.error(i18n.global.t("client.c88b2af2bd66"));
    }
};
const user = computed(() => page.props.auth?.user || {});
const site = computed(() => page.props.site || {});
const activeCurrency = computed(() => {
    const list = preferences.value.currencies || [];
    const val = preferences.value.current_currency;
    return (
        list.find((c) => Number(c.id) === Number(val) || (typeof val === "string" && c.code === val)) || {
            code: "VND",
            symbol_left: "",
            symbol_right: "₫",
            rate_to_vnd: 1,
            decimal_places: 0,
        }
    );
});
const headerBalanceFormatted = computed(() => {
    const raw = Number(user.value.balance || 0);
    const cur = activeCurrency.value;
    if (cur.code && cur.code !== "VND" && Number(cur.rate_to_vnd || 0) > 0) {
        const converted = raw / Number(cur.rate_to_vnd);
        const dec = Math.max(2, Number(cur.decimal_places ?? 2));
        const numStr = new Intl.NumberFormat("en-US", { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(converted);
        const left = cur.symbol_left || "";
        const right = cur.symbol_right || (!left ? ` ${cur.code}` : "");
        return `${left}${numStr}${right}`;
    }
    return new Intl.NumberFormat("vi-VN").format(raw) + "₫";
});
const showMobileFooter = computed(() => !isAdminLayout.value && site.value.mobile_footer_enabled !== false);
const clientPath = computed(() => page.url.split('?')[0]);
const mobileActive = (path) => clientPath.value === path || clientPath.value.startsWith(path + '/');
const preferences = computed(() => page.props.preferences || {});
const fallbackLanguages = [
    ["vi", "Tiếng Việt"], ["en", "English"], ["zh-CN", "简体中文"],
    ["zh-TW", "繁體中文"], ["ja", "日本語"], ["ko", "한국어"],
    ["th", "ไทย"], ["id", "Bahasa Indonesia"], ["ms", "Bahasa Melayu"],
    ["km", "ខ្មែរ"], ["lo", "ລາວ"], ["my", "မြန်မာ"],
    ["fil", "Filipino"], ["hi", "हिन्दी"], ["ar", "العربية"],
    ["fr", "Français"], ["de", "Deutsch"], ["es", "Español"],
    ["pt", "Português"], ["it", "Italiano"], ["nl", "Nederlands"],
    ["ru", "Русский"], ["tr", "Türkçe"], ["pl", "Polski"],
    ["uk", "Українська"],
].map(([iso_code, name]) => ({ id: `google-${iso_code}`, name, iso_code, google: true }));
const googleLanguages = ref(fallbackLanguages);
const googleTranslateReady = ref(false);
const googleCookieLanguage = () => {
    const match = document.cookie.match(/(?:^|;\s*)googtrans=\/[^/;]+\/([^;]+)/);
    return match?.[1] || "vi";
};
const currentLanguage = ref(i18n.global.locale.value || page.props.locale || "vi");
const loadGoogleTranslate = () => {
    if (typeof window === "undefined") return;
    const collectLanguages = () => {
        const select = document.querySelector(".goog-te-combo");
        if (!select || select.options.length < 2) return false;
        googleLanguages.value = [
            { id: "google-vi", name: "Vietnamese", iso_code: "vi", google: true },
            ...Array.from(select.options)
                .filter((option) => option.value && option.value !== "vi")
                .map((option) => ({
                    id: `google-${option.value}`,
                    name: option.textContent.trim(),
                    iso_code: option.value,
                    google: true,
                })),
        ];
        googleTranslateReady.value = true;
        return true;
    };
    window.googleTranslateElementInit = () => {
        new window.google.translate.TranslateElement(
            { pageLanguage: "vi", autoDisplay: false },
            "google_translate_element",
        );
        let attempts = 0;
        const timer = window.setInterval(() => {
            attempts += 1;
            if (collectLanguages() || attempts >= 50) window.clearInterval(timer);
        }, 100);
    };
    if (window.google?.translate?.TranslateElement) {
        window.googleTranslateElementInit();
        return;
    }
    if (!document.querySelector('script[data-google-translate]')) {
        const script = document.createElement("script");
        script.src = "https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit";
        script.async = true;
        script.dataset.googleTranslate = "true";
        document.head.appendChild(script);
    }
};
const adminCron = computed(() => page.props.adminCron || {});
const allCronItems = [
    { key: "run-all", title: "Cron tổng hợp", short: "1 link chạy tất cả", icon: LinkOutlined, interval: "Mỗi 1 phút", description: "Chỉ cần cấu hình một URL này. Mỗi lần chạy sẽ tự động xử lý trạng thái đơn, đơn đặt lịch/lặp lại/dripfeed, đồng bộ dịch vụ, bảo hành, nạp tiền, ETA, thông báo đăng nhập và Child Panel." },
    { key: "provider", main: true, title: "Nhà cung cấp", short: "Trạng thái đơn hàng", icon: ApiOutlined, interval: "Mỗi 2–5 phút", description: "Gọi API từng nhà cung cấp để đồng bộ trạng thái các đơn đang xử lý từ Processing sang Completed, Partial hoặc Cancelled." },
    { key: "bank", title: "Nạp tiền", short: "Kiểm tra bank tự động", icon: WalletOutlined, interval: "Mỗi 2–5 phút", description: "Đọc lịch sử giao dịch ngân hàng, đối chiếu nội dung chuyển khoản và tự động cộng tiền vào đúng tài khoản người dùng." },
    { key: "login-notify", title: "Thông báo đăng nhập", short: "Queue Email/Tele/Zalo", icon: NotificationOutlined, interval: "Mỗi 1 phút", description: "Xử lý hàng đợi thông báo đăng nhập qua Email, Telegram và Zalo để người dùng không phải chờ khi đăng nhập." },
    { key: "eta", main: true, title: "Thời gian hoàn thành", short: "Tính ETA dịch vụ", icon: HistoryOutlined, interval: "Mỗi 1–6 giờ", description: "Phân tích lịch sử đơn đã hoàn thành để cập nhật thời gian xử lý trung bình và hiển thị ETA cho khách hàng." },
    { key: "scheduled", main: true, title: "Đặt lịch chạy", short: "Scheduled orders", icon: HistoryOutlined, interval: "Mỗi 1 phút", description: "Kiểm tra và gửi các đơn đặt lịch đã đến thời điểm chạy sang nhà cung cấp." },
    { key: "dripfeed", main: true, title: "Dripfeed", short: "Chia nhỏ đơn hàng", icon: ReloadOutlined, interval: "Mỗi 1 phút", description: "Chia đơn lớn thành các đợt nhỏ và gửi tới nhà cung cấp theo số lượng, khoảng thời gian đã cấu hình." },
    { key: "service-update", main: true, title: "Cập nhật dịch vụ", short: "Đồng bộ API provider", icon: SettingOutlined, interval: "Mỗi 30–60 phút", description: "Đồng bộ dịch vụ mới nhất từ nhà cung cấp, gồm tên, giá, min/max và trạng thái hoạt động." },
    { key: "refill", main: true, title: "Bảo hành dịch vụ", short: "Refill status", icon: SafetyCertificateOutlined, interval: "Mỗi 5–15 phút", description: "Kiểm tra định kỳ trạng thái đơn bảo hành đã gửi sang nhà cung cấp, từ Pending đến Completed." },
    { key: "repeat", main: true, title: "Đặt hàng lặp lại", short: "Repeat orders", icon: ReloadOutlined, interval: "Mỗi 1 phút", description: "Kiểm tra đơn lặp đã đến hạn, xác minh số dư và tự động tạo đơn mới theo chu kỳ." },
    { key: "sync-child", main: true, title: "Đồng bộ Child Panel", short: "Đẩy dịch vụ xuống con", icon: GlobalOutlined, interval: "Mỗi 5–10 phút", description: "Đồng bộ Platforms, Categories và Services từ site mẹ xuống các Child Panel đang hoạt động." },
    { key: "pulse-child", main: true, title: "Duy trì Child Panel", short: "Ping chống ngủ đông", icon: GlobalOutlined, interval: "Mỗi 1–5 phút", description: "Gửi keep-alive pulse tới các Child Panel để tránh hosting ngủ đông và giữ website luôn sẵn sàng." },
];
const cronItems = computed(() => allCronItems.filter((item) => !item.main || adminCron.value.is_main_site));
const activeCron = computed(() => cronItems.value.find((item) => item.key === cronTab.value) || cronItems.value[0]);
const notificationModal = computed(
    () => page.props.notificationModal || { enabled: false, html: "" },
);
const notificationOpen = ref(false);
const supportOpen = ref(false);
const mobileOrderModalOpen = ref(false);
const mobileApiModalOpen = ref(false);
const support = computed(() => {
    const configured = site.value.support || page.props.support || {};
    return {
        ...configured,
        facebook_url: configured.facebook_url || configured.facebookUrl || null,
        zalo_url: configured.zalo_url || configured.zaloUrl || null,
        telegram_url: configured.telegram_url || configured.telegramUrl || null,
    };
});
const showSupportWidget = computed(() => !isAdminLayout.value);
const updateMobileDrawerWidth = () => {
    mobileDrawerWidth.value = Math.min(310, window.innerWidth);
};
onMounted(() => {
    updateMobileDrawerWidth();
    window.addEventListener("resize", updateMobileDrawerWidth);
    applyThemeMode(localStorage.getItem("app-theme") === "dark" ? "dark" : "light");
    if (!notificationModal.value.enabled) return;
    const closeUntil = Number(
        localStorage.getItem("notificationModalCloseUntil") || 0,
    );
    if (Date.now() < closeUntil) return;
    if (closeUntil) localStorage.removeItem("notificationModalCloseUntil");
    window.setTimeout(() => {
        notificationOpen.value = true;
    }, 1000);
});
onBeforeUnmount(() => window.removeEventListener("resize", updateMobileDrawerWidth));

const closeNotificationForHour = () => {
    localStorage.setItem(
        "notificationModalCloseUntil",
        String(Date.now() + 60 * 60 * 1000),
    );
    notificationOpen.value = false;
};
const languageCountryMap = {
    vi: "vn",
    en: "gb",
    uk: "ua",
    ur: "pk",
    uz: "uz",
    cy: "gb-wls",
    xh: "za",
    yi: "il",
    tr: "tr",
    ja: "jp",
    ko: "kr",
    zh: "cn",
    th: "th",
    id: "id",
    ms: "my",
    hi: "in",
    ar: "sa",
    fr: "fr",
    de: "de",
    es: "es",
    pt: "pt",
    ru: "ru",
    it: "it",
    nl: "nl",
};
const languageFlag = (item) => {
    if (item.flag) return item.flag;
    const locale = String(item.iso_code || "")
        .toLowerCase()
        .replace("_", "-");
    const parts = locale.split("-");
    const country =
        parts.length > 1
            ? parts[parts.length - 1]
            : languageCountryMap[parts[0]];
    return country ? `https://flagcdn.com/w40/${country}.png` : undefined;
};
const availableLanguages = computed(() => page.props.clientLanguages || []);
const filteredLanguages = computed(() => {
    const query = preferenceSearch.value.trim().toLocaleLowerCase("vi");
    return availableLanguages.value.filter((item) =>
        `${item.name} ${item.iso_code}`.toLocaleLowerCase("vi").includes(query),
    );
});
const filteredCurrencies = computed(() =>
    (preferences.value.currencies || []).filter((x) =>
        `${x.name} ${x.code}`
            .toLowerCase()
            .includes(preferenceSearch.value.toLowerCase()),
    ),
);
const changeLanguage = async (item) => {
    const code = String(item.iso_code || "vi");
    if (!hasLocale(code)) {
        message.warning(i18n.global.t("client.3c743806dba4"));
        return;
    }
    try {
        const { data } = await window.axios.post("/client/language", { iso_code: code });
        await setLocale(code);
        currentLanguage.value = i18n.global.locale.value;
        preferenceOpen.value = false;
        window.location.reload();
        if (data?.message) message.success(data.message);
    } catch (error) {
        message.error(error.response?.data?.message || i18n.global.t("client.c625acb6f1d0"));
    }
};
const changeCurrency = async (item) => {
    try {
        const { data } = await window.axios.post("/client/set-currency", {
            currency_id: item.id,
        });
        message.success(data.message);
        preferenceOpen.value = false;
        window.setTimeout(() => window.location.reload(), 450);
    } catch (e) {
        message.error(e.response?.data?.message || i18n.global.t("client.86bcd6040153"));
    }
};
const logoUrl = computed(
    () => site.value.logo || "/landing/images/logo-light.png",
);
const brandName = computed(() => {
    const name = site.value.name || "";
    return /^(127\.0\.0\.1|localhost|laravel)$/i.test(name)
        ? "TOP1SMM"
        : name || "TOP1SMM";
});
const selected = computed(() => {
    const path = page.url.split('?')[0];
    if (!isAdminLayout.value) return [path];
    const keys = adminItemsFull.flatMap(group => group.children || []).map(item => item.key);
    const match = keys.filter(key => path === key || path.startsWith(`${key}/`)).sort((a, b) => b.length - a.length)[0];
    return [match || path];
});
const icon = (c) => () => h(c);
const dashboardMenuIcon = () => h('svg', {
    xmlns: 'http://www.w3.org/2000/svg', width: 18, height: 18, viewBox: '0 0 24 24',
    fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
    class: 'lucide c-menu__icon lucide-layout-dashboard-icon lucide-layout-dashboard c-menu__icon',
}, [
    h('rect', { width: 7, height: 9, x: 3, y: 3, rx: 1 }),
    h('rect', { width: 7, height: 5, x: 14, y: 3, rx: 1 }),
    h('rect', { width: 7, height: 9, x: 14, y: 12, rx: 1 }),
    h('rect', { width: 7, height: 5, x: 3, y: 16, rx: 1 }),
]);
const clientItems = computed(() => [
    {
        type: "group",
        label: i18n.global.t("nav.overview"),
        children: [
            {
                key: "/client/statistics",
                icon: dashboardMenuIcon,
                label: i18n.global.t("nav.home"),
            },
            {
                key: "/client/deposit",
                icon: icon(WalletOutlined),
                label: i18n.global.t("nav.deposit"),
            },
        ],
    },
    {
        type: "group",
        label: i18n.global.t("nav.services"),
        children: [
            {
                key: "/client/order",
                icon: icon(PlusCircleOutlined),
                label: i18n.global.t("nav.order"),
            },
            {
                key: "/client/mass-order",
                icon: icon(ShoppingCartOutlined),
                label: i18n.global.t("nav.massOrder"),
            },
            {
                key: "/client/orders",
                icon: icon(HistoryOutlined),
                label: i18n.global.t("nav.orders"),
            },
            {
                key: "/client/refills",
                icon: icon(SafetyCertificateOutlined),
                label: i18n.global.t("nav.refill"),
            },
            {
                key: "/client/levels",
                icon: icon(AppstoreOutlined),
                label: i18n.global.t("nav.levels"),
            },
            {
                key: "/client/service-update",
                icon: icon(SettingOutlined),
                label: i18n.global.t("nav.serviceUpdate"),
            },
        ],
    },
    {
        type: "group",
        label: i18n.global.t("nav.other"),
        children: [
            {
                key: "/client/products",
                icon: icon(GiftOutlined),
                label: i18n.global.t("nav.products"),
            },
            {
                key: "/client/affiliate",
                icon: icon(TeamOutlined),
                label: i18n.global.t("nav.affiliate"),
            },
            {
                key: "/client/child-panel",
                icon: icon(GlobalOutlined),
                label: i18n.global.t("nav.childPanel"),
            },
            {
                key: "/client/tickets",
                icon: icon(CustomerServiceOutlined),
                label: i18n.global.t("nav.support"),
            },
            {
                key: "/terms",
                icon: icon(FileTextOutlined),
                label: i18n.global.t("nav.terms"),
            },
            {
                key: "/client/api",
                icon: icon(ApiOutlined),
                label: i18n.global.t("nav.api"),
            },
        ],
    },
]);
const adminItems = [
    {
        type: "group", label: "QUẢN TRỊ", children: [
            { key: "/admin/dashboard", icon: icon(BarChartOutlined), label: "Tổng quan" },
            { key: "/admin/orders", icon: icon(ShoppingCartOutlined), label: "Đơn hàng" },
            { key: "/admin/users", icon: icon(TeamOutlined), label: "Thành viên" },
            { key: "/admin/deposits", icon: icon(WalletOutlined), label: "Nạp tiền" },
            { key: "/admin/cashflows", icon: icon(DollarOutlined), label: "Dòng tiền" },
        ]
    },
    {
        type: "group", label: "DỊCH VỤ", children: [
            { key: "/admin/providers", icon: icon(ApiOutlined), label: "Nhà cung cấp" },
            { key: "/admin/platforms", icon: icon(GlobalOutlined), label: "Nền tảng" },
            { key: "/admin/categories", icon: icon(AppstoreOutlined), label: "Danh mục" },
            { key: "/admin/services", icon: icon(SettingOutlined), label: "Dịch vụ" },
            { key: "/admin/services/ai-checks", icon: icon(SafetyCertificateOutlined), label: "AI kiểm tra link" },
            { key: "/admin/refills", icon: icon(ReloadOutlined), label: "Bảo hành" },
            { key: "/admin/service-update", icon: icon(HistoryOutlined), label: "Cập nhật dịch vụ" },
        ]
    },
    {
        type: "group", label: "SẢN PHẨM & HỖ TRỢ", children: [
            { key: "/admin/products", icon: icon(GiftOutlined), label: "Sản phẩm" },
            { key: "/admin/proxy", icon: icon(ApiOutlined), label: "Proxy" },
            { key: "/admin/product-orders", icon: icon(OrderedListOutlined), label: "Đơn sản phẩm" },
            { key: "/admin/tickets", icon: icon(CustomerServiceOutlined), label: "Hỗ trợ" },
            { key: "/admin/affiliate", icon: icon(TeamOutlined), label: "Tiếp thị liên kết" },
            { key: "/admin/blog-posts", icon: icon(FileTextOutlined), label: "Bài viết" },
            { key: "/admin/child-panel", icon: icon(GlobalOutlined), label: "Website con" },
        ]
    },
    {
        type: "group", label: "CẤU HÌNH", children: [
            { key: "/admin/system-settings", icon: icon(SettingOutlined), label: "Cấu hình hệ thống" },
            { key: "/admin/system-update", icon: icon(ReloadOutlined), label: "Cập nhật hệ thống" },
            { key: "/admin/banks", icon: icon(WalletOutlined), label: "Ngân hàng" },
            { key: "/admin/card-sources", icon: icon(SafetyCertificateOutlined), label: "Nguồn thanh toán" },
            { key: "/admin/trc20-wallets", icon: icon(WalletOutlined), label: "Ví TRC20" },
            { key: "/admin/currencies", icon: icon(DollarOutlined), label: "Tiền tệ" },
            { key: "/admin/levels", icon: icon(AppstoreOutlined), label: "Cấp bậc" },
            { key: "/admin/menus", icon: icon(MenuUnfoldOutlined), label: "Menu" },
            { key: "/admin/activity-logs", icon: icon(HistoryOutlined), label: "Nhật ký hoạt động" },
        ]
    },
];
const adminItemsFull = [
    {
        type: 'group', label: 'QUẢN TRỊ', children: [
            { key: '/admin/dashboard', icon: icon(BarChartOutlined), label: 'Thống kê' },
            { key: '/admin/users', icon: icon(TeamOutlined), label: 'Quản lý thành viên' },
            { key: '/admin/users/add-balance', icon: icon(WalletOutlined), label: 'Cộng trừ tiền thành viên' },
        ]
    },
    {
        type: 'group', label: 'DỊCH VỤ', children: [
            { key: '/admin/providers', icon: icon(ApiOutlined), label: 'Nhà cung cấp' },
            { key: '/admin/platforms', icon: icon(GlobalOutlined), label: 'Nền tảng' },
            { key: '/admin/categories', icon: icon(AppstoreOutlined), label: 'Danh mục' },
            { key: '/admin/services', icon: icon(SettingOutlined), label: 'Dịch vụ' },
            { key: '/admin/services/ai-checks', icon: icon(SafetyCertificateOutlined), label: 'AI kiểm tra link' },
            { key: '/admin/service-update', icon: icon(ReloadOutlined), label: 'Cập nhật dịch vụ' },
            { key: '/admin/levels', icon: icon(AppstoreOutlined), label: 'Cấp bậc' },
        ]
    },
    {
        type: 'group', label: 'ĐƠN HÀNG', children: [
            { key: '/admin/orders', icon: icon(ShoppingCartOutlined), label: 'Lịch sử đơn hàng' },
            { key: '/admin/refills', icon: icon(SafetyCertificateOutlined), label: 'Bảo hành dịch vụ' },
        ]
    },
    {
        type: 'group', label: 'SẢN PHẨM', children: [
            { key: '/admin/product-categories', icon: icon(AppstoreOutlined), label: 'Danh mục sản phẩm' },
            { key: '/admin/products', icon: icon(GiftOutlined), label: 'Sản phẩm' },
            { key: '/admin/proxy', icon: icon(ApiOutlined), label: 'Proxy' },
            { key: '/admin/product-orders', icon: icon(OrderedListOutlined), label: 'Đơn hàng sản phẩm' },
        ]
    },
    {
        type: 'group', label: 'TÀI CHÍNH', children: [
            { key: '/admin/currencies', icon: icon(DollarOutlined), label: 'Tiền tệ' },
            { key: '/admin/banks', icon: icon(WalletOutlined), label: 'Ngân hàng' },
            { key: '/admin/card-sources', icon: icon(SafetyCertificateOutlined), label: 'Nạp thẻ cào' },
            { key: '/admin/trc20-wallets', icon: icon(WalletOutlined), label: 'Ví TRC20' },
            { key: '/admin/deposit-configs', icon: icon(SettingOutlined), label: 'Cấu hình nạp tiền' },
            { key: '/admin/deposit-milestones', icon: icon(DollarOutlined), label: 'Mốc nạp tiền' },
            { key: '/admin/deposits', icon: icon(WalletOutlined), label: 'Lịch sử nạp tiền' },
            { key: '/admin/deposits/cards', icon: icon(SafetyCertificateOutlined), label: 'Lịch sử nạp USDT TRC20' },
        ]
    },
    {
        type: 'group', label: 'TIẾP THỊ', children: [
            { key: '/admin/affiliate', icon: icon(TeamOutlined), label: 'Affiliate' },
            { key: '/admin/blog-posts', icon: icon(FileTextOutlined), label: 'Blog / Bài viết' },
        ]
    },
    {
        type: 'group', label: 'HỖ TRỢ', children: [
            { key: '/admin/support-departments', icon: icon(CustomerServiceOutlined), label: 'Bộ phận hỗ trợ' },
            { key: '/admin/support-issues', icon: icon(NotificationOutlined), label: 'Vấn đề hỗ trợ' },
            { key: '/admin/tickets', icon: icon(OrderedListOutlined), label: 'Quản lý Tickets' },
        ]
    },
    {
        type: 'group', label: 'CẤU HÌNH MENU', children: [
            { key: '/admin/menus', icon: icon(MenuUnfoldOutlined), label: 'Quản lý Menu' },
        ]
    },
    {
        type: 'group', label: 'NHẬT KÝ', children: [
            { key: '/admin/telegram-logs', icon: icon(NotificationOutlined), label: 'Nhật ký Bot Telegram' },
            { key: '/admin/zalo-logs', icon: icon(NotificationOutlined), label: 'Nhật ký Bot Zalo' },
            { key: '/admin/activity-logs', icon: icon(HistoryOutlined), label: 'Nhật ký hoạt động' },
            { key: '/admin/terms-acceptances', icon: icon(FileTextOutlined), label: 'Thành viên đồng ý điều khoản' },
            { key: '/admin/cashflows', icon: icon(DollarOutlined), label: 'Biến động số dư' },
        ]
    },
    {
        type: 'group', label: 'CẤU HÌNH', children: [
            { key: '/admin/child-panel', icon: icon(GlobalOutlined), label: 'Child Panel' },
        ]
    },
    {
        type: 'group', label: 'BẢO MẬT', children: [
            { key: '/admin/blocked-ips', icon: icon(SafetyCertificateOutlined), label: 'IP bị chặn' },
            { key: '/admin/system-settings', icon: icon(SettingOutlined), label: 'Cài đặt hệ thống' },
            { key: '/admin/system-update', icon: icon(ReloadOutlined), label: 'Cập nhật hệ thống' },
            { key: '/admin/languages', icon: icon(GlobalOutlined), label: 'Ngôn ngữ' },
        ]
    },
    {
        type: 'group', label: 'CÔNG CỤ', children: [
            { key: '/admin/api-tool', icon: icon(ApiOutlined), label: 'API Tool' },
        ]
    },
];
const items = computed(() => isAdminLayout.value ? adminItemsFull : clientItems.value);
const navigate = ({ key }) => {
    router.visit(key);
    mobileOpen.value = false;
};
const submitHeaderSearch = () => {
    const query = headerSearch.value.trim();
    if (!query) return;
    searchOpen.value = false;
    router.visit(`/client/order?search=${encodeURIComponent(query)}`);
};
const openSearch = () => { if (!isAdminLayout.value) searchOpen.value = true; };
const selectSearchSuggestion = (item) => { searchOpen.value = false; headerSearch.value = ''; router.visit(item.path); };
const focusHeaderSearch = (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !isAdminLayout.value) {
        event.preventDefault();
        headerSearchInput.value?.focus();
    }
};
onMounted(() => window.addEventListener('keydown', focusHeaderSearch));
onBeforeUnmount(() => window.removeEventListener('keydown', focusHeaderSearch));
const avatar = computed(() =>
    user.value.avatar
        ? user.value.avatar.startsWith("/")
            ? user.value.avatar
            : `/${user.value.avatar}`
        : "/images/avt.png",
);
const accountItems = computed(() => {
    if (isAdminLayout.value) {
        return [
            { key: "dashboard", label: i18n.global.t("account.admin") },
            { key: "client", label: i18n.global.t("account.client") },
            { type: "divider" },
            { key: "logout", danger: true, label: i18n.global.t("account.logout") },
        ];
    }
    const items = [
        { key: "account", label: i18n.global.t("account.profile") },
        { key: "deposit", label: i18n.global.t("account.deposit") },
        { key: "cashflow", label: i18n.global.t("account.cashflow") },
        { type: "divider" },
        { key: "logout", danger: true, label: i18n.global.t("account.logout") },
    ];
    if (user.value?.role === 'admin') {
        items.unshift(
            { key: "dashboard", label: i18n.global.t("account.admin") },
            { type: "divider" }
        );
    }
    return items;
});
const accountClick = ({ key }) => {
    if (key === "logout") return router.post("/logout");
    const routes = isAdminLayout.value
        ? { dashboard: "/admin/dashboard", client: "/client/statistics" }
        : { account: "/client/account", deposit: "/client/deposit", cashflow: "/client/cashflow", dashboard: "/admin/dashboard" };
    if (routes[key]) router.visit(routes[key]);
};
</script>

<template>
    <a-config-provider :virtual="false" :theme="antdTheme" :locale="antdLocale">
        <div id="google_translate_element" class="google-translate-host" aria-hidden="true"></div>
        <a-layout class="app-layout" :class="{ dark: themeMode === 'dark' }">
            <a-layout-sider :collapsed="collapsed" :collapsible="false" :trigger="null" theme="dark"
                class="desktop-sider" :width="270" :collapsed-width="isAdminLayout ? 76 : 0">
                <div v-if="isAdminLayout" class="brand brand-admin">
                    <img v-if="site.logo" :src="site.logo" :alt="brandName" class="brand-logo" /><strong v-else>{{
                        brandName }}</strong>
                </div>
                <template v-if="isAdminLayout">
                    <a-menu theme="dark" mode="inline" :selected-keys="selected" :items="items" @click="navigate" />
                </template>
                <ClientSidebarMenu v-else :items="items" @close-mobile="mobileOpen = false" />
            </a-layout-sider>
            <a-drawer v-model:open="mobileOpen" placement="left" :closable="false" :width="mobileDrawerWidth" class="mobile-drawer" :body-style="{ padding: 0 }">
                <div v-if="isAdminLayout" class="brand brand-mobile brand-admin">
                    <img v-if="site.logo" :src="site.logo" :alt="brandName" class="brand-logo" /><strong v-else>{{
                        brandName }}</strong>
                </div>
                <template v-if="isAdminLayout">
                    <a-menu mode="inline" :selected-keys="selected" :items="items" @click="navigate" />
                </template>
                <ClientSidebarMenu v-else :items="items" @close-mobile="mobileOpen = false" />
            </a-drawer>
            <a-layout class="main-layout">
                <a-layout-header class="app-header" :class="{ 'client-header': !isAdminLayout }">
                    <div class="header-left-group">
                        <a-button type="text" class="trigger header-icon-btn" @click="mobileOpen = true">
                            <MenuUnfoldOutlined />
                        </a-button>
                        <a-button type="text" class="desktop-trigger header-icon-btn" @click="collapsed = !collapsed">
                            <MenuUnfoldOutlined v-if="collapsed" />
                            <MenuFoldOutlined v-else />
                        </a-button>
                    </div>

                    <div class="header-right-group">
                        <a-tooltip v-if="isAdminLayout" :title="$t('client.9c7feb021f9e')">
                            <a-button shape="circle" :href="page.url.startsWith('/admin') ? '/' : undefined" tag="a" target="_blank" :aria-label="$t('client.a6d189939ebe')">
                                <ExportOutlined />
                            </a-button>
                        </a-tooltip>
                        <a-tooltip v-if="isAdminLayout" :title="$t('client.275be0b8d780')">
                            <a-button shape="circle" :aria-label="$t('client.275be0b8d780')" @click="cronOpen = true">
                                <LinkOutlined />
                            </a-button>
                        </a-tooltip>

                        <!-- Client Balance & Quick Deposit Pill -->
                        <Link v-if="!isAdminLayout" href="/client/deposit" class="header-balance-pill">
                            <span class="hb-icon"><WalletOutlined /></span>
                            <span class="hb-amount">{{ headerBalanceFormatted }}</span>
                            <span class="hb-plus"><PlusCircleOutlined /></span>
                        </Link>

                        <!-- Round Segmented Light / Dark Toggle -->
                        <div class="header-theme-segmented" role="radiogroup" :aria-label="currentLanguage === 'en' ? 'Theme mode' : 'Chế độ giao diện'">
                            <button
                                type="button"
                                class="hts-option"
                                :class="{ active: themeMode === 'light' }"
                                :title="currentLanguage === 'en' ? 'Light mode' : 'Giao diện sáng'"
                                @click="applyThemeMode('light')"
                            >
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="4" />
                                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="hts-option"
                                :class="{ active: themeMode === 'dark' }"
                                :title="currentLanguage === 'en' ? 'Dark mode' : 'Giao diện tối'"
                                @click="applyThemeMode('dark')"
                            >
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                                </svg>
                            </button>
                        </div>

                        <!-- Language & Currency Pill -->
                        <a-popover v-model:open="preferenceOpen" trigger="click" placement="bottomRight"
                            overlay-class-name="preference-popover">
                            <button type="button" class="header-pref-pill" :aria-label="$t('client.65074a85658a')">
                                <GlobalOutlined class="hp-ico" />
                                <span class="hp-code">{{ String(currentLanguage || 'vi').toUpperCase() }}</span>
                                <span v-if="!isAdminLayout && activeCurrency?.code" class="hp-sep">/</span>
                                <span v-if="!isAdminLayout && activeCurrency?.code" class="hp-cur">{{ activeCurrency.code }}</span>
                            </button>
                            <template #content>
                                <div class="preference-box">
                                    <a-tabs v-model:activeKey="preferenceTab" centered>
                                        <a-tab-pane key="language"><template #tab>
                                                <GlobalOutlined /> {{ $t('client.65074a85658a') }}
                                            </template></a-tab-pane>
                                        <a-tab-pane v-if="!isAdminLayout" key="currency"><template #tab>
                                                <DollarOutlined /> {{ $t('client.42d00a8fe27c') }}
                                            </template></a-tab-pane>
                                    </a-tabs>
                                    <a-input v-model:value="preferenceSearch" allow-clear :placeholder="preferenceTab === 'language'
                                            ? 'Tìm kiếm ngôn ngữ...'
                                            : 'Tìm kiếm tiền tệ...'
                                        " />
                                    <div class="preference-list" v-if="preferenceTab === 'language'">
                                        
                                        <button v-for="item in filteredLanguages" :key="item.id" :class="{
                                            active:
                                                currentLanguage ===
                                                item.iso_code,
                                        }" @click="changeLanguage(item)">
                                            <a-avatar :size="25" :src="languageFlag(item)">{{
                                                item.iso_code
                                                    .slice(0, 2)
                                                    .toUpperCase()
                                            }}</a-avatar><span>{{ item.name }}</span><small>{{
                                                    item.iso_code.toUpperCase()
                                                }}</small>
                                            <CheckOutlined v-if="
                                                currentLanguage ===
                                                item.iso_code
                                            " />
                                        </button>
                                    </div>
                                    <div class="preference-list" v-else>
                                        <button v-for="item in filteredCurrencies" :key="item.id" :class="{
                                            active:
                                                Number(
                                                    preferences.current_currency,
                                                ) === Number(item.id),
                                        }" @click="changeCurrency(item)">
                                            <a-avatar :size="25">{{
                                                item.symbol_left ||
                                                item.symbol_right ||
                                                item.code[0]
                                                }}</a-avatar><span>{{ item.name }}</span><small>{{ item.code }}</small>
                                            <CheckOutlined v-if="
                                                Number(
                                                    preferences.current_currency,
                                                ) === Number(item.id)
                                            " />
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </a-popover>

                        <span v-if="!isAdminLayout" class="header-divider"></span>

                        <!-- User Profile Pill -->
                        <a-dropdown trigger="click" placement="bottomRight">
                            <button type="button" class="header-user-pill">
                                <span class="hu-avatar-wrap">
                                    <a-avatar :size="34" :src="avatar" class="user-avatar">
                                        <template #icon><UserOutlined /></template>
                                    </a-avatar>
                                    <span class="hu-online-dot"></span>
                                </span>
                                <span class="hu-info">
                                    <strong class="hu-name">{{ user.name || user.username }}</strong>
                                    <small class="hu-sub">@{{ user.username }}</small>
                                </span>
                                <span class="hu-caret">▾</span>
                            </button>
                            <template #overlay>
                                <div class="user-dropdown-card">
                                    <div class="user-dropdown-head">
                                        <a-avatar :size="52" :src="avatar"><template #icon>
                                                <UserOutlined />
                                            </template></a-avatar>
                                        <div class="user-dropdown-identity">
                                            <strong>{{ user.name || user.username }}</strong>
                                            <span>@{{ user.username }}</span>
                                        </div>
                                    </div>
                                    <a-menu :items="accountItems" @click="accountClick" />
                                </div>
                            </template>
                        </a-dropdown>
                    </div>
                </a-layout-header>
                <a-modal v-model:open="searchOpen" :footer="null" :closable="false" width="600px" class="quick-search-modal">
                    <div class="quick-search-head"><SearchOutlined /><input ref="headerSearchInput" v-model="headerSearch" placeholder="Tìm chức năng, cài đặt (ví dụ: hoa hồng, rút tiền...)" @keydown.esc="searchOpen = false" /><kbd>ESC</kbd><button type="button" @click="searchOpen = false">×</button></div>
                    <div class="quick-search-label">GỢI Ý TRUY CẬP NHANH</div>
                    <div class="quick-search-list"><button v-for="item in filteredSearchSuggestions" :key="item.path" type="button" class="quick-search-item" @click="selectSearchSuggestion(item)"><component :is="item.icon"/><span><b>{{ item.label }}</b><small>{{ item.hint }}</small></span><span class="quick-search-arrow">›</span></button><a-empty v-if="!filteredSearchSuggestions.length" description="Không tìm thấy chức năng" /></div>
                    <div class="quick-search-foot"><kbd>↑↓</kbd> Di chuyển <kbd>Enter</kbd> Chọn <kbd>ESC</kbd> Đóng <span>Hệ thống SMM Panel Giá Rẻ</span></div>
                </a-modal>
                <a-layout-content class="app-content">
                    <slot />
                </a-layout-content>
            </a-layout>
            <nav v-if="showMobileFooter" class="mobile-bottom-nav" :aria-label="$t('client.e02a16f7ee02')">
                <Link href="/client/deposit" class="mobile-nav-item"
                    :class="{ active: mobileActive('/client/deposit') }">
                    <WalletOutlined /><span>{{ $t('client.f0b14005ac2e') }}</span>
                </Link>
                <button
                    type="button"
                    class="mobile-nav-item"
                    :class="{ active: mobileActive('/client/orders') || mobileActive('/client/product-orders') }"
                    @click="mobileOrderModalOpen = true"
                >
                    <HistoryOutlined /><span>{{ $t('client.0aba562fe097') }}</span>
                </button>
                <div class="mobile-nav-center-wrap">
                    <Link href="/client/order" class="mobile-nav-center"
                        :class="{ active: mobileActive('/client/order') }">
                        <BarChartOutlined />
                    </Link><span>{{ $t('client.a069f80b928d') }}</span>
                </div>
                <Link href="/client/levels" class="mobile-nav-item" :class="{ active: mobileActive('/client/levels') }">
                    <GiftOutlined /><span>{{ $t('client.9483ecfb20db') }}</span>
                </Link>
                <Link href="/client/account" class="mobile-nav-item"
                    :class="{ active: mobileActive('/client/account') }">
                    <UserOutlined /><span>{{ $t('client.04f5060665ec') }}</span>
                </Link>
            </nav>
            <button v-if="showSupportWidget" class="support-floating-button" :class="{ raised: showMobileFooter }"
                type="button" :aria-label="$t('client.a19a1d4f4e07')" @click="supportOpen = true">
                <CustomerServiceOutlined />
            </button>
            <a-modal v-model:open="supportOpen" centered :footer="null" :width="430"
                wrap-class-name="support-widget-modal">
                <div class="support-widget-head"><span>
                        <CustomerServiceOutlined />
                    </span>
                    <h2>{{ $t('client.1a1774b48ef6') }}</h2>
                    <p>{{ $t('client.4da4e3e2afac') }}</p>
                </div>
                <div class="support-widget-links">
                    <a v-if="support.facebook_url" :href="support.facebook_url" target="_blank"
                        rel="noopener noreferrer" class="facebook"><b>{{ $t('client.4a0a19218e08') }}</b><span><strong>{{ $t('client.82da67b21124') }}</strong><small>{{ $t('client.b1adfbc5b063') }}</small></span></a>
                    <a v-if="support.zalo_url" :href="support.zalo_url" target="_blank" rel="noopener noreferrer"
                        class="zalo"><b>{{ $t('client.909f99a779ad') }}</b><span><strong>{{ $t('client.53b71aecf7da') }}</strong><small>{{ $t('client.912cd408ca04') }}</small></span></a>
                    <a v-if="support.telegram_url" :href="support.telegram_url" target="_blank"
                        rel="noopener noreferrer" class="telegram"><b>➤</b><span><strong>{{ $t('client.edbea9ff1a78') }}</strong><small>{{ $t('client.3c378d5de5cd') }}</small></span></a>
                    <p v-if="!support.facebook_url && !support.zalo_url && !support.telegram_url" class="support-widget-empty">
                        {{ $t('client.6a5b3ee9e1c0') }}
                    </p>
                </div>
            </a-modal>
            <a-modal v-model:open="cronOpen" :title="$t('client.275be0b8d780')" :width="980" centered :footer="null">
                <p class="cron-intro">{{ $t('client.e00f0e27c161') }}</p>
                <div class="cron-layout">
                    <aside class="cron-nav">
                        <button v-for="item in cronItems" :key="item.key" :class="{ active: cronTab === item.key }"
                            @click="cronTab = item.key">
                            <component :is="item.icon" />
                            <span><b>{{ item.title }}</b><small>{{ item.short }}</small></span>
                        </button>
                    </aside>
                    <section class="cron-content">
                        <div class="cron-feature-icon">
                            <component :is="activeCron.icon" />
                        </div>
                        <h3>{{ activeCron.title }}</h3>
                        <p>{{ activeCron.description }}</p>
                        <a-tag color="blue">{{ $t('client.6cc55e14ccb9') }} {{ activeCron.interval }}</a-tag>
                        <template v-if="activeCron.key === 'run-all'">
                            <div class="cron-link-row">
                                <a-input :value="adminCron.run_all_url" readonly />
                                <a-button type="primary" @click="copyCronLink">
                                    <CopyOutlined /> {{ $t('client.2f84eea5d45d') }}
                                </a-button>
                            </div>
                        </template>
                        <a-alert v-else class="cron-included" type="info" show-icon
                            message="Tác vụ này đã được gom vào Cron tổng hợp." />
                    </section>
                </div>
            </a-modal>
            <a-modal v-model:open="notificationOpen" :width="680" centered wrap-class-name="global-notification-modal">
                <template #title><span class="notification-modal-title"><span>
                            <NotificationOutlined />
                        </span> {{ $t('client.5d6af377c23a') }}</span></template>
                <div class="notification-modal-content" v-html="notificationModal.html"></div>
                <template #footer>
                    <a-button @click="closeNotificationForHour">{{ $t('client.8e114f49e8a4') }}</a-button>
                    <a-button type="primary" @click="notificationOpen = false">{{ $t('client.f46981ba8152') }}</a-button>
                </template>
            </a-modal>
            <OrderSelectionModal v-model:open="mobileOrderModalOpen" />
            <ApiSelectionModal v-model:open="mobileApiModalOpen" />
        </a-layout>
    </a-config-provider>
</template>

<style scoped>
.mobile-bottom-nav {
    display: none;
}

@media (max-width: 991px) {
    .app-layout:has(.mobile-bottom-nav) .app-content {
        padding-bottom: 112px;
    }

    .mobile-bottom-nav {
        position: fixed;
        right: 16px;
        bottom: max(16px, env(safe-area-inset-bottom));
        left: 16px;
        z-index: 900;
        display: flex;
        align-items: center;
        justify-content: space-around;
        height: 72px;
        padding: 0 8px;
        border: 1px solid rgba(255, 255, 255, .9);
        border-radius: 24px;
        background: rgba(255, 255, 255, .96);
        box-shadow: 0 12px 40px rgba(15, 23, 42, .18);
        backdrop-filter: blur(16px);
    }

    .mobile-nav-item {
        display: flex;
        flex: 1;
        align-items: center;
        flex-direction: column;
        justify-content: center;
        gap: 4px;
        color: #94a3b8;
        font-size: 22px;
        text-decoration: none;
    }

    .mobile-nav-item span,
    .mobile-nav-center-wrap>span {
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .mobile-nav-item.active {
        color: #1677ff;
    }

    .mobile-nav-center-wrap {
        position: relative;
        display: flex;
        flex: 1;
        align-items: center;
        flex-direction: column;
        color: #64748b;
    }

    .mobile-nav-center {
        display: grid;
        width: 54px;
        height: 54px;
        margin-top: -30px;
        margin-bottom: 3px;
        place-items: center;
        border: 5px solid #f5f7fb;
        border-radius: 50%;
        background: #1677ff;
        box-shadow: 0 8px 20px rgba(22, 119, 255, .35);
        color: #fff;
        font-size: 23px;
    }

    .mobile-nav-center.active {
        background: #0958d9;
    }

    .dark .mobile-bottom-nav {
        border-color: #2a2a2a;
        background: rgba(20, 20, 20, .96);
    }

    .dark .mobile-nav-center {
        border-color: #090909;
    }
}

.app-layout {
    min-height: 100vh;
}

.main-layout,
.app-content {
    min-width: 0;
}

.desktop-sider {
    background:
        linear-gradient(180deg, rgba(1, 21, 38, 0.94), rgba(1, 21, 38, 0.98)),
        url(https://storage.perfectcdn.com/m06oqf/h63xleoiz26gc46u.webp) bottom/cover no-repeat !important;
    transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                min-width 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                max-width 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    overflow: hidden !important;
}

.desktop-sider :deep(.ant-layout-sider-children) {
    display: flex;
    flex-direction: column;
}

.desktop-sider :deep(.ant-layout-sider-trigger) {
    display: none !important;
}

.desktop-sider :deep(.ant-menu) {
    flex: 1;
    background: transparent !important;
    padding: 8px;
}

.desktop-sider :deep(.ant-menu-item-group-title) {
    padding: 18px 12px 7px !important;
    color: #607d94 !important;
    font-size: 10px !important;
    font-weight: 800;
    letter-spacing: 0.8px;
}

.desktop-sider :deep(.ant-menu-item) {
    height: 42px;
    line-height: 42px;
    margin: 3px 0;
    border-radius: 8px;
    color: #b9c8d4;
}

.desktop-sider :deep(.ant-menu-item-selected) {
    background: #1677ff !important;
    color: #fff;
}

.desktop-sider :deep(.ant-menu-item:hover) {
    background: rgba(255, 255, 255, 0.08) !important;
    color: #fff !important;
}

.brand {
    height: 90px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px 12px;
    color: #fff;
    font-size: 19px;
    font-weight: 800;
    letter-spacing: 0.3px;
    overflow: hidden;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.brand-logo {
    max-width: 240px;
    max-height: 64px;
    width: auto;
    object-fit: contain;
}

.brand-mobile {
    height: 90px;
    padding: 8px 16px;
    color: #fff;
    justify-content: flex-start;
    background: #141416;
    border-bottom: 1px solid rgba(255,255,255,0.07);
}

.brand-mobile .brand-logo {
    max-width: 240px;
    max-height: 64px;
    width: auto;
    object-fit: contain;
}

.brand-admin {
    justify-content: center;
    border-bottom-color: transparent;
    position: relative;
}

.brand-admin::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 10%;
    right: 10%;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(130, 100, 255, 0.6), rgba(80, 160, 255, 0.6), transparent);
}

.brand-admin .brand-logo {
    filter: drop-shadow(0 0 10px rgba(140, 110, 255, 0.55)) drop-shadow(0 2px 6px rgba(60, 130, 255, 0.35));
    transition: filter 0.3s;
}

.brand-admin .brand-logo:hover {
    filter: drop-shadow(0 0 18px rgba(160, 130, 255, 0.85)) drop-shadow(0 2px 12px rgba(80, 160, 255, 0.6));
}

.app-header {
    height: 64px;
    padding: 0 24px;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid #eef2f7;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    position: sticky;
    top: 0;
    z-index: 20;
    line-height: normal;
}
.header-left-group,
.header-right-group {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.header-icon-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 0;
    color: #475569;
    align-items: center;
    justify-content: center;
    transition: all 0.16s ease;
}
.header-icon-btn:hover {
    background: #f1f5f9 !important;
    color: #0f172a !important;
}
.desktop-trigger {
    display: inline-flex;
}
.trigger {
    display: none;
}
.header-search-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    width: min(310px, 32vw);
    height: 38px;
    padding: 0 10px 0 14px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: #f1f5f9;
    color: #64748b;
    cursor: pointer;
    transition: all 0.16s ease;
    text-align: left;
}
.header-search-pill:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
}
.header-search-pill .hs-ico {
    font-size: 14px;
    color: #94a3b8;
    flex-shrink: 0;
}
.header-search-pill:hover .hs-ico {
    color: #2563eb;
}
.header-search-pill .hs-placeholder {
    flex: 1;
    min-width: 0;
    font-size: 13px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.header-search-pill .hs-kbd {
    padding: 2px 6px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #ffffff;
    color: #64748b;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.3;
    white-space: nowrap;
}
.header-balance-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 36px;
    padding: 0 6px 0 12px;
    border-radius: 999px;
    background: #eff6ff;
    color: #1d4ed8;
    text-decoration: none;
    transition: all 0.16s ease;
}
.header-balance-pill:hover {
    background: #dbeafe;
    color: #1e40af;
}
.header-balance-pill .hb-icon {
    font-size: 14px;
    display: inline-flex;
    color: #2563eb;
}
.header-balance-pill .hb-amount {
    font-size: 13.5px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.header-balance-pill .hb-plus {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #2563eb;
    color: #ffffff;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.15s ease;
}
.header-balance-pill:hover .hb-plus {
    transform: scale(1.08);
}
.header-theme-segmented {
    display: inline-flex;
    align-items: center;
    padding: 3px;
    border-radius: 999px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    gap: 2px;
    height: 36px;
}
.hts-option {
    width: 30px;
    height: 28px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}
.hts-option:hover {
    color: #0f172a;
}
.hts-option.active {
    background: #ffffff;
    color: #2563eb;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.1);
}
.header-pref-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 36px;
    padding: 0 11px;
    border-radius: 10px;
    border: 0;
    background: transparent;
    color: #475569;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.16s ease;
}
.header-pref-pill:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.header-pref-pill .hp-ico {
    font-size: 15px;
    color: #64748b;
}
.header-pref-pill .hp-sep {
    color: #cbd5e1;
    font-weight: 400;
}
.header-pref-pill .hp-cur {
    color: #2563eb;
}
.header-divider {
    width: 1px;
    height: 22px;
    background: #e2e8f0;
    margin: 0 2px;
}
.header-user-pill {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    height: 42px;
    padding: 4px 10px 4px 5px;
    border-radius: 999px;
    border: 0;
    background: transparent;
    cursor: pointer;
    transition: all 0.16s ease;
    text-align: left;
}
.header-user-pill:hover {
    background: #f1f5f9;
}
.hu-avatar-wrap {
    position: relative;
    display: inline-flex;
    flex-shrink: 0;
}
.hu-online-dot {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #10b981;
    border: 2px solid #ffffff;
}
.hu-info {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
    max-width: 125px;
}
.hu-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hu-sub {
    font-size: 11px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hu-caret {
    font-size: 11px;
    color: #94a3b8;
    margin-left: 1px;
}
.quick-search-head{display:flex;align-items:center;gap:12px;padding:4px 0 18px;border-bottom:1px solid #eef2f7;color:#718096}.quick-search-head>svg{font-size:20px}.quick-search-head input{min-width:0;flex:1;border:0;outline:0;color:#253247;font-size:15px}.quick-search-head button{border:0;background:transparent;color:#94a3b8;font-size:26px;line-height:1;cursor:pointer}.quick-search-head kbd{padding:4px 7px;border-radius:5px;background:#f1f5f9;color:#64748b;font-size:10px}.quick-search-label{padding:16px 12px 8px;color:#91a0b4;font-size:10px;font-weight:800}.quick-search-list{max-height:360px;overflow:auto}.quick-search-item{display:flex;align-items:center;width:100%;gap:15px;padding:13px 14px;border:0;border-radius:9px;background:transparent;color:#64748b;text-align:left;cursor:pointer}.quick-search-item:hover{background:#f0f5fa}.quick-search-item>svg{width:18px;font-size:17px}.quick-search-item span:nth-child(2){display:grid;flex:1}.quick-search-item b{color:#273449;font-size:14px}.quick-search-item small{margin-top:3px;color:#9aa8ba;font-size:11px}.quick-search-arrow{font-size:23px;color:#9fb0c4}.quick-search-foot{display:flex;align-items:center;gap:8px;margin-top:14px;padding:12px;color:#718096;background:#f7f9fc;font-size:11px}.quick-search-foot kbd{padding:3px 6px;border:1px solid #cbd5e1;border-radius:4px;background:#fff;font-size:10px}

.desktop-trigger,
.trigger {
    font-size: 20px;
}

.trigger {
    display: none;
}

/* Mobile drawer full-width override */
@media (max-width: 400px) {
    :global(.mobile-drawer .ant-drawer-content-wrapper) {
        width: 100vw !important;
    }
}
:global(.mobile-drawer .ant-drawer-body) {
    padding: 0 !important;
    background: #141416 !important;
}
:global(.mobile-drawer .ant-drawer-content) {
    background: #141416 !important;
}

.google-translate-host {
    position: fixed;
    left: -9999px;
    width: 1px;
    height: 1px;
    overflow: hidden;
}

.preference-box {
    width: 310px;
}

.cron-link-row {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.cron-link-row :deep(.ant-input) {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

.cron-intro {
    margin: -4px 0 16px;
    color: #7c8799;
}

.cron-layout {
    display: grid;
    grid-template-columns: 245px 1fr;
    min-height: 430px;
    overflow: hidden;
    border: 1px solid #edf0f5;
    border-radius: 12px;
}

.cron-nav {
    padding: 10px;
    overflow-y: auto;
    max-height: 520px;
    background: #f7f9fc;
    border-right: 1px solid #edf0f5;
}

.cron-nav button {
    display: flex;
    align-items: center;
    gap: 11px;
    width: 100%;
    padding: 10px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: #455269;
    text-align: left;
    cursor: pointer;
}

.cron-nav button:hover {
    background: #edf3ff;
}

.cron-nav button.active {
    background: #1677ff;
    color: #fff;
}

.cron-nav button>.anticon {
    flex: 0 0 auto;
    font-size: 18px;
}

.cron-nav span {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.cron-nav b {
    font-size: 13px;
}

.cron-nav small {
    overflow: hidden;
    opacity: .72;
    font-size: 11px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.cron-content {
    display: flex;
    align-items: flex-start;
    flex-direction: column;
    padding: 38px;
}

.cron-content h3 {
    margin: 14px 0 7px;
    color: #172033;
    font-size: 21px;
}

.cron-content>p {
    max-width: 620px;
    color: #64748b;
    line-height: 1.7;
}

.cron-feature-icon {
    display: grid;
    width: 52px;
    height: 52px;
    place-items: center;
    border-radius: 14px;
    background: #eaf3ff;
    color: #1677ff;
    font-size: 25px;
}

.cron-link-row {
    width: 100%;
}

.cron-included {
    width: 100%;
    margin-top: 22px;
}

@media (max-width: 700px) {
    .cron-layout {
        grid-template-columns: 1fr;
    }

    .cron-nav {
        display: flex;
        max-height: none;
        overflow-x: auto;
        border-right: 0;
        border-bottom: 1px solid #edf0f5;
    }

    .cron-nav button {
        min-width: 180px;
    }

    .cron-content {
        padding: 24px 18px;
    }

    .cron-link-row {
        flex-direction: column;
    }
}

.preference-box :deep(.ant-tabs-nav) {
    margin-bottom: 10px;
}

.preference-list {
    max-height: 360px;
    overflow: auto;
    margin-top: 9px;
}

.language-loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 86px;
    padding: 16px;
    color: #8c8c8c;
    font-size: 12px;
    text-align: center;
}

.preference-list button {
    width: 100%;
    border: 0;
    background: transparent;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 10px;
    border-radius: 9px;
    cursor: pointer;
    text-align: left;
}

.preference-list button:hover {
    background: #f5f5f5;
}

.preference-list button.active {
    background: #e6fff3;
    color: #16a34a;
}

.preference-list button span:nth-child(2) {
    flex: 1;
    font-weight: 600;
}

.preference-list button small {
    color: #8c8c8c;
    text-transform: uppercase;
}

.preference-list button .anticon {
    color: #22c55e;
}

.user-avatar {
    cursor: pointer;
    border: 2px solid #fff;
    box-shadow: 0 0 0 1px #dbe4ef, 0 4px 12px rgba(15, 23, 42, .12);
    transition: transform .2s, box-shadow .2s;
}
.user-avatar:hover { transform: scale(1.06); box-shadow: 0 0 0 2px #b9d5ff, 0 5px 15px rgba(22,119,255,.2); }

.user-dropdown-card {
    width: 260px;
    overflow: hidden;
    padding-top: 4px;
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 12px;
    box-shadow: 0 12px 34px rgba(15, 23, 42, 0.14);
}

.user-dropdown-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 8px;
    padding: 14px 10px;
    border-bottom: 1px solid #edf0f5;
}

.user-dropdown-identity {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 3px;
}

.user-dropdown-identity strong {
    overflow: hidden;
    color: #172033;
    font-size: 15px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-dropdown-identity span {
    overflow: hidden;
    color: #8b95a5;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-dropdown-card :deep(.ant-menu) {
    padding: 6px;
    border: 0;
    box-shadow: none;
}

.mobile-drawer {
    display: none;
}

@media (max-width: 900px) {

    .desktop-sider,
    .desktop-trigger {
        display: none;
    }

    .trigger,
    .mobile-drawer {
        display: inline-flex;
    }

    .app-header {
        padding: 0 16px;
    }
    .client-header { padding: 0 12px; }
    .client-header .desktop-trigger { display: none; }
    .client-header .trigger { display: inline-flex; align-items: center; justify-content: center; }
    .header-search-pill { width: min(38vw, 220px); }
    .hu-info,
    .hu-caret,
    .header-divider { display: none; }
    .header-user-pill { padding: 3px; height: 40px; }
}
@media (max-width: 640px) {
    .header-search-pill { width: 38px; padding: 0; justify-content: center; }
    .header-search-pill .hs-placeholder,
    .header-search-pill .hs-kbd { display: none; }
    .header-pref-pill .hp-sep,
    .header-pref-pill .hp-cur { display: none; }
    .header-pref-pill { padding: 0 9px; }
    .header-balance-pill { padding: 0 9px; gap: 5px; }
    .header-balance-pill .hb-plus { display: none; }
    .header-balance-pill .hb-amount { font-size: 12.5px; }
}

.app-layout,
.app-header,
.app-content {
    transition: background-color .25s ease, color .25s ease, border-color .25s ease
}

.theme-toggle {
    display: grid;
    place-items: center
}

.app-layout.dark,
.app-layout.dark>.ant-layout,
.app-layout.dark .app-content {
    background: #090909;
    color: #dbe5f5
}

.app-layout.dark .app-header {
    background: rgba(17, 19, 24, 0.94);
    border-bottom-color: #232836;
}
.app-layout.dark .header-icon-btn {
    color: #94a3b8;
}
.app-layout.dark .header-icon-btn:hover {
    background: #1e2433 !important;
    color: #f8fafc !important;
}
.app-layout.dark .header-search-pill {
    background: #1a1f2c;
    border-color: #262c3d;
    color: #94a3b8;
}
.app-layout.dark .header-search-pill:hover {
    background: #1f2636;
    border-color: #3b82f6;
}
.app-layout.dark .header-search-pill .hs-placeholder {
    color: #94a3b8;
}
.app-layout.dark .header-search-pill .hs-kbd {
    background: #11141d;
    border-color: #2d3548;
    color: #94a3b8;
}
.app-layout.dark .header-balance-pill {
    background: rgba(37, 99, 235, 0.16);
    color: #93c5fd;
}
.app-layout.dark .header-balance-pill:hover {
    background: rgba(37, 99, 235, 0.25);
    color: #bfdbfe;
}
.app-layout.dark .header-balance-pill .hb-icon {
    color: #60a5fa;
}
.app-layout.dark .header-theme-segmented {
    background: #1a1f2c;
    border-color: #262c3d;
}
.app-layout.dark .hts-option {
    color: #94a3b8;
}
.app-layout.dark .hts-option:hover {
    color: #f8fafc;
}
.app-layout.dark .hts-option.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.4);
}
.app-layout.dark .header-pref-pill {
    color: #cbd5e1;
}
.app-layout.dark .header-pref-pill:hover {
    background: #1e2433;
    color: #ffffff;
}
.app-layout.dark .header-pref-pill .hp-cur {
    color: #60a5fa;
}
.app-layout.dark .header-divider {
    background: #262c3d;
}
.app-layout.dark .header-user-pill:hover {
    background: #1e2433;
}
.app-layout.dark .hu-name {
    color: #f1f5f9;
}
.app-layout.dark .hu-sub {
    color: #94a3b8;
}
.app-layout.dark .hu-online-dot {
    border-color: #111318;
}
.app-layout.dark .app-content :deep(.su-page),
.app-layout.dark .app-content :deep(.cf-page),
.app-layout.dark .app-content :deep(.ps-page),
.app-layout.dark .app-content :deep(.po-page),
.app-layout.dark .app-content :deep(.af-page),
.app-layout.dark .app-content :deep(.cp-page),
.app-layout.dark .app-content :deep(.tk-page),
.app-layout.dark .app-content :deep(.ac-page) {
    background: #0b0d12 !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.su-card),
.app-layout.dark .app-content :deep(.cf-card),
.app-layout.dark .app-content :deep(.ps-card),
.app-layout.dark .app-content :deep(.ps-toolbar-card),
.app-layout.dark .app-content :deep(.ps-trust-item),
.app-layout.dark .app-content :deep(.po-card),
.app-layout.dark .app-content :deep(.af-card),
.app-layout.dark .app-content :deep(.af-tabs-bar),
.app-layout.dark .app-content :deep(.cp-card),
.app-layout.dark .app-content :deep(.tk-card),
.app-layout.dark .app-content :deep(.ac-card),
.app-layout.dark .app-content :deep(.ac-profile-banner),
.app-layout.dark .app-content :deep(.ac-tabs-bar),
.app-layout.dark .app-content :deep(.su-stat-card),
.app-layout.dark .app-content :deep(.cf-stat-card),
.app-layout.dark .app-content :deep(.po-stat-card),
.app-layout.dark .app-content :deep(.af-stat-card),
.app-layout.dark .app-content :deep(.cp-stat-card),
.app-layout.dark .app-content :deep(.tk-stat-card) {
    background: #141720 !important;
    border-color: #232836 !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.su-toolbar),
.app-layout.dark .app-content :deep(.cf-toolbar),
.app-layout.dark .app-content :deep(.cf-filter-bar),
.app-layout.dark .app-content :deep(.po-toolbar),
.app-layout.dark .app-content :deep(.cp-toolbar),
.app-layout.dark .app-content :deep(.tk-toolbar),
.app-layout.dark .app-content :deep(.su-pagination-wrap),
.app-layout.dark .app-content :deep(.cf-pagination-wrap),
.app-layout.dark .app-content :deep(.po-pagination-wrap),
.app-layout.dark .app-content :deep(.af-pagination-wrap),
.app-layout.dark .app-content :deep(.cp-pagination-wrap),
.app-layout.dark .app-content :deep(.tk-pagination-wrap) {
    background: #141720 !important;
    border-color: #232836 !important;
}

.app-layout.dark .app-header :deep(.ant-btn) {
    color: #dbe5f5;
    border-color: #383838;
    background: #172033
}

.app-layout.dark .app-header :deep(.ant-btn:hover) {
    color: #fb923c;
    border-color: #f97316
}

.app-layout.dark .app-content :deep(.create-page),
.app-layout.dark .app-content :deep(.page),
.app-layout.dark .app-content :deep(.page-shell) {
    background: #090909 !important;
    color: #dbe5f5
}

.app-layout.dark .app-content :deep(.form-card),
.app-layout.dark .app-content :deep(.card),
.app-layout.dark .app-content :deep(.panel),
.app-layout.dark .app-content :deep(.stat-card) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #dbe5f5 !important
}

.app-layout.dark .app-content :deep(h1),
.app-layout.dark .app-content :deep(h2),
.app-layout.dark .app-content :deep(h3),
.app-layout.dark .app-content :deep(strong) {
    color: #f8fafc
}

.app-layout.dark .app-content :deep(p),
.app-layout.dark .app-content :deep(.muted) {
    color: #94a3b8
}

:global(html.dark-theme body) {
    background: #090909;
    color: #dbe5f5
}

:global(html.dark-theme .user-dropdown-card) {
    background: #141414;
    border-color: #2a2a2a
}

:global(html.dark-theme .user-dropdown-head) {
    border-color: #2a2a2a
}

:global(html.dark-theme .user-dropdown-identity strong) {
    color: #f8fafc
}

:global(html.dark-theme .preference-box) {
    color: #dbe5f5
}

:global(html.dark-theme .preference-list button) {
    color: #dbe5f5
}

:global(html.dark-theme .preference-list button:hover) {
    background: #1e293b
}

:global(html.dark-theme .preference-list button.active) {
    background: #12352c
}

:global(html.dark-theme .global-notification-modal .ant-modal-footer) {
    border-color: #2a2a2a
}

.support-floating-button {
    position: fixed;
    right: 22px;
    bottom: 24px;
    z-index: 890;
    display: grid;
    width: 58px;
    height: 58px;
    place-items: center;
    border: 0;
    border-radius: 50%;
    background: linear-gradient(135deg, #1677ff, #06b6d4);
    box-shadow: 0 12px 28px rgba(22, 119, 255, .38);
    color: #fff;
    font-size: 25px;
    cursor: pointer;
    transition: transform .2s, box-shadow .2s;
}

.support-floating-button:hover {
    transform: translateY(-3px) scale(1.04);
    box-shadow: 0 16px 34px rgba(22, 119, 255, .46);
}

.support-widget-head {
    padding: 8px 8px 18px;
    text-align: center;
}

.support-widget-head>span {
    display: grid;
    width: 62px;
    height: 62px;
    margin: 0 auto 12px;
    place-items: center;
    border-radius: 18px;
    background: #eaf3ff;
    color: #1677ff;
    font-size: 29px;
}

.support-widget-head h2 {
    margin: 0;
    color: #172033;
    font-size: 23px;
}

.support-widget-head p {
    margin: 5px 0 0;
    color: #8190a3;
}

.support-widget-links {
    display: grid;
    gap: 10px;
}
.support-widget-empty {
    margin: 0;
    padding: 14px;
    border: 1px dashed #d9e1ec;
    border-radius: 10px;
    color: #8190a3;
    text-align: center;
}

.support-widget-links a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 15px;
    border: 1px solid #e7ebf1;
    border-radius: 12px;
    color: #25324a;
    text-decoration: none;
    transition: transform .18s, border-color .18s, background .18s;
}

.support-widget-links a:hover {
    transform: translateX(3px);
    background: #f8fafc;
}

.support-widget-links b {
    display: grid;
    width: 42px;
    height: 42px;
    place-items: center;
    border-radius: 11px;
    color: #fff;
    font-size: 20px;
}

.support-widget-links span {
    display: flex;
    flex-direction: column;
}

.support-widget-links strong {
    font-size: 15px;
}

.support-widget-links small {
    color: #8190a3;
}

.support-widget-links .facebook b {
    background: #1877f2;
}

.support-widget-links .zalo b {
    background: #0068ff;
}

.support-widget-links .telegram b {
    background: #229ed9;
}

@media(max-width:991px) {
    .support-floating-button.raised {
        bottom: 110px
    }

    .support-floating-button {
        right: 18px;
        width: 52px;
        height: 52px
    }
}
</style>

<style scoped>
/* Clean dark sidebar layout for client & admin */
.desktop-sider {
    background-color: #0f172a !important;
    background-image: none !important;
}

.desktop-sider :deep(.ant-menu-item-group-title) {
    color: #64748b !important;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.desktop-sider :deep(.ant-menu-item) {
    color: #cbd5e1 !important;
    font-weight: 500;
}

.desktop-sider :deep(.ant-menu-item-selected) {
    background: #1677ff !important;
    color: #ffffff !important;
    text-shadow: none !important;
}

.desktop-sider :deep(.ant-menu-item-selected .anticon) {
    color: #ffffff !important;
    filter: none !important;
}

.desktop-sider :deep(.ant-menu-item:hover) {
    background: rgba(255, 255, 255, 0.06) !important;
    color: #ffffff !important;
}

.mobile-drawer :deep(.ant-drawer-body) {
    background-color: #0f172a !important;
    background-image: none !important;
    padding: 0 !important;
}

.mobile-drawer :deep(.ant-menu) {
    background: transparent !important;
    color: #cbd5e1 !important;
}

.mobile-drawer :deep(.ant-menu-item-group-title) {
    color: #64748b !important;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.05em;
}

.mobile-drawer :deep(.ant-menu-item) {
    color: #cbd5e1 !important;
    font-weight: 500;
}

.mobile-drawer :deep(.ant-menu-item-selected) {
    background: #1677ff !important;
    color: #ffffff !important;
    text-shadow: none !important;
}

.mobile-drawer :deep(.ant-menu-item-selected .anticon) {
    color: #ffffff !important;
    filter: none !important;
}

.mobile-drawer :deep(.ant-menu-item:hover) {
    background: rgba(255, 255, 255, 0.06) !important;
    color: #ffffff !important;
}

.mobile-drawer .brand-mobile {
    color: #ffffff;
    border-bottom-color: rgba(255, 255, 255, 0.08);
}
</style>

<style scoped>
/* Keep the desktop navigation pinned while long pages scroll. */
.desktop-sider {
    position: sticky !important;
    top: 0;
    height: 100vh;
    max-height: 100vh;
    align-self: flex-start;
    overflow: hidden;
}

.desktop-sider :deep(.ant-layout-sider-children) {
    height: 100vh;
    min-height: 0;
    overflow: hidden;
}

.desktop-sider :deep(.ant-menu) {
    min-height: 0;
    overflow-x: hidden;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(196, 181, 253, 0.5) transparent;
}

.desktop-sider :deep(.ant-menu::-webkit-scrollbar) {
    width: 5px;
}

.desktop-sider :deep(.ant-menu::-webkit-scrollbar-track) {
    background: transparent;
}

.desktop-sider :deep(.ant-menu::-webkit-scrollbar-thumb) {
    background: rgba(196, 181, 253, 0.5);
    border-radius: 999px;
}

:global(.global-notification-modal .ant-modal-content) {
    overflow: hidden;
    padding: 0;
    border-radius: 16px;
    box-shadow: 0 22px 65px rgba(15, 30, 65, 0.24);
}

:global(.global-notification-modal .ant-modal-header) {
    margin: 0;
    padding: 18px 22px;
    background: linear-gradient(120deg, #17264f, #2769ca);
}

:global(.global-notification-modal .ant-modal-title) {
    color: #fff;
}

:global(.global-notification-modal .ant-modal-close) {
    color: #fff;
}

:global(.global-notification-modal .ant-modal-body) {
    padding: 22px;
}

:global(.global-notification-modal .ant-modal-footer) {
    margin: 0;
    padding: 14px 22px;
    border-top: 1px solid #edf0f4;
}

.notification-modal-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.notification-modal-title>span {
    display: grid;
    width: 31px;
    height: 31px;
    place-items: center;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.15);
}

.notification-modal-content {
    overflow: auto;
    max-height: 60vh;
    color: #455269;
    line-height: 1.75;
}

.notification-modal-content :deep(img) {
    max-width: 100%;
    height: auto;
}

.notification-modal-content :deep(p:last-child) {
    margin-bottom: 0;
}
</style>
<style scoped>
/* Neutral black palette for the complete client dark theme. */
.app-layout.dark .app-header :deep(.theme-toggle),
.app-layout.dark .app-header :deep(.ant-btn) {
    background: #181818;
    border-color: #343434;
    color: #e5e7eb
}

.app-layout.dark .app-content :deep(a) {
    color: #fb923c
}

.app-layout.dark .app-content :deep(.ant-btn-primary) {
    border-color: #f97316 !important;
    background: #f97316 !important;
    color: #fff !important;
    box-shadow: none !important
}

.app-layout.dark .app-content :deep(.ant-btn-primary:hover) {
    border-color: #fb923c !important;
    background: #fb923c !important
}

.app-layout.dark .app-content :deep(.ant-card),
.app-layout.dark .app-content :deep(.ant-table-wrapper),
.app-layout.dark .app-content :deep(.ant-table),
.app-layout.dark .app-content :deep(.ant-table-container),
.app-layout.dark .app-content :deep(.ant-table-thead > tr > th),
.app-layout.dark .app-content :deep(.ant-table-tbody > tr > td),
.app-layout.dark .app-content :deep(.ant-collapse),
.app-layout.dark .app-content :deep(.ant-modal-content) {
    background: #141414 !important;
    border-color: #292929 !important
}

.app-layout.dark .app-content :deep(.ant-table-thead > tr > th) {
    background: #1b1b1b !important;
    color: #f5f5f5 !important
}

.app-layout.dark .app-content :deep(.ant-table-tbody > tr:hover > td) {
    background: #1d1d1d !important
}

.app-layout.dark .app-content :deep(.ant-input),
.app-layout.dark .app-content :deep(.ant-input-affix-wrapper),
.app-layout.dark .app-content :deep(.ant-select-selector),
.app-layout.dark .app-content :deep(.ant-input-number),
.app-layout.dark .app-content :deep(textarea) {
    background: #101010 !important;
    border-color: #343434 !important;
    color: #f5f5f5 !important
}

.app-layout.dark .app-content :deep(.ant-input:focus),
.app-layout.dark .app-content :deep(.ant-input-affix-wrapper-focused),
.app-layout.dark .app-content :deep(.ant-select-focused .ant-select-selector) {
    border-color: #f97316 !important;
    box-shadow: 0 0 0 2px rgba(249, 115, 22, .16) !important
}

.app-layout.dark .app-content :deep(.ant-radio-button-wrapper-checked),
.app-layout.dark .app-content :deep(.ant-tabs-tab-active .ant-tabs-tab-btn),
.app-layout.dark .app-content :deep(.ant-pagination-item-active a) {
    color: #fb923c !important
}

.app-layout.dark .app-content :deep(.ant-radio-button-wrapper-checked),
.app-layout.dark .app-content :deep(.ant-pagination-item-active) {
    border-color: #f97316 !important;
    background: #21140d !important
}

.app-layout.dark .app-content :deep(.ant-tabs-ink-bar),
.app-layout.dark .app-content :deep(.ant-switch-checked) {
    background: #f97316 !important
}

:global(html.dark-theme .ant-dropdown),
:global(html.dark-theme .ant-popover-inner),
:global(html.dark-theme .ant-select-dropdown) {
    background: #141414 !important;
    border-color: #292929 !important
}
</style>
<style scoped>
/* Cover page-level backgrounds and custom blocks that use hard-coded light colors. */
.app-layout.dark .app-content :deep(.account-page),
.app-layout.dark .app-content :deep(.api-page),
.app-layout.dark .app-content :deep(.affiliate-page),
.app-layout.dark .app-content :deep(.cashflow-page),
.app-layout.dark .app-content :deep(.create-page),
.app-layout.dark .app-content :deep(.panel-page),
.app-layout.dark .app-content :deep(.levels-page),
.app-layout.dark .app-content :deep(.mass-page),
.app-layout.dark .app-content :deep(.orders-page),
.app-layout.dark .app-content :deep(.refill-page),
.app-layout.dark .app-content :deep(.service-update-page),
.app-layout.dark .app-content :deep(.terms-page),
.app-layout.dark .app-content :deep(.products-page),
.app-layout.dark .app-content :deep(.detail-page),
.app-layout.dark .app-content :deep(.show-page),
.app-layout.dark .app-content :deep(.ticket-page) {
    min-height: calc(100vh - 64px);
    background: #090909 !important;
    color: #e5e7eb !important
}

.app-layout.dark .app-content :deep(.total-box),
.app-layout.dark .app-content :deep(.summary),
.app-layout.dark .app-content :deep(.balance-box),
.app-layout.dark .app-content :deep(.filter),
.app-layout.dark .app-content :deep(.activity-item),
.app-layout.dark .app-content :deep(.two-factor-setup),
.app-layout.dark .app-content :deep(.secret),
.app-layout.dark .app-content :deep(.contact),
.app-layout.dark .app-content :deep(.document),
.app-layout.dark .app-content :deep(.side-card),
.app-layout.dark .app-content :deep(.order-card),
.app-layout.dark .app-content :deep(.main-card),
.app-layout.dark .app-content :deep(.history-card),
.app-layout.dark .app-content :deep(.price-card),
.app-layout.dark .app-content :deep(.deposit-card),
.app-layout.dark .app-content :deep(.guide-card),
.app-layout.dark .app-content :deep(.chat-card),
.app-layout.dark .app-content :deep(.info-card) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #e5e7eb !important;
    box-shadow: none !important
}

.app-layout.dark .app-content :deep(.detail-page aside),
.app-layout.dark .app-content :deep(.detail-page article),
.app-layout.dark .app-content :deep(.show-page > header) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #e5e7eb !important
}

.app-layout.dark .app-content :deep(.detail-page aside button),
.app-layout.dark .app-content :deep(.image),
.app-layout.dark .app-content :deep(.qr-wrap),
.app-layout.dark .app-content :deep(.usdt-summary) {
    background: #1a1a1a !important;
    border-color: #333 !important;
    color: #b5b5b5 !important
}

.app-layout.dark .app-content :deep(.detail-page aside button.active) {
    background: #26170e !important;
    border-color: #f97316 !important
}

.app-layout.dark .app-content :deep(.ant-card-head),
.app-layout.dark .app-content :deep(.ant-card-body),
.app-layout.dark .app-content :deep(.ant-table-cell),
.app-layout.dark .app-content :deep(.ant-list-item) {
    border-color: #2a2a2a !important
}

.app-layout.dark .app-content :deep(.ant-divider) {
    border-color: #333 !important
}

.app-layout.dark .app-content :deep(.ant-upload-drag) {
    background: #101010 !important;
    border-color: #3a3a3a !important
}

.app-layout.dark .app-content :deep(.ant-empty-description),
.app-layout.dark .app-content :deep(.ant-form-item-label > label),
.app-layout.dark .app-content :deep(.ant-statistic-title),
.app-layout.dark .app-content :deep(.ant-statistic-content),
.app-layout.dark .app-content :deep(.ant-card-head-title) {
    color: #e5e7eb !important
}

.app-layout.dark .app-content :deep(.ant-select-selection-placeholder),
.app-layout.dark .app-content :deep(input::placeholder),
.app-layout.dark .app-content :deep(textarea::placeholder) {
    color: #666 !important
}

:global(html.dark-theme .ant-modal-content),
:global(html.dark-theme .ant-modal-header),
:global(html.dark-theme .ant-modal-footer),
:global(html.dark-theme .ant-drawer-content),
:global(html.dark-theme .ant-drawer-header),
:global(html.dark-theme .ant-drawer-body) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #e5e7eb !important
}
</style>
<style scoped>
/* API documentation and advanced order options. */
.app-layout.dark .app-content :deep(.docs-shell),
.app-layout.dark .app-content :deep(.method-nav),
.app-layout.dark .app-content :deep(.method-content),
.app-layout.dark .app-content :deep(.endpoint-line),
.app-layout.dark .app-content :deep(.param-table),
.app-layout.dark .app-content :deep(.param-head),
.app-layout.dark .app-content :deep(.param-row),
.app-layout.dark .app-content :deep(.option-panel) {
    background: #141414 !important;
    border-color: #303030 !important;
    color: #e5e7eb !important;
    box-shadow: none !important
}

.app-layout.dark .app-content :deep(.method-nav) {
    background: #101010 !important;
    border-right-color: #303030 !important
}

.app-layout.dark .app-content :deep(.param-head) {
    background: #1b1b1b !important
}

.app-layout.dark .app-content :deep(.method-nav button) {
    color: #d4d4d4 !important
}

.app-layout.dark .app-content :deep(.method-nav button:hover) {
    background: #1d1d1d !important;
    color: #fb923c !important
}

.app-layout.dark .app-content :deep(.method-nav button.active) {
    background: #26170e !important;
    color: #fb923c !important;
    box-shadow: inset 3px 0 #f97316 !important
}

.app-layout.dark .app-content :deep(.nav-title span),
.app-layout.dark .app-content :deep(.connection-meta span) {
    background: #202020 !important;
    color: #b5b5b5 !important
}

.app-layout.dark .app-content :deep(.connection-meta b),
.app-layout.dark .app-content :deep(.endpoint-line code),
.app-layout.dark .app-content :deep(.param-row code),
.app-layout.dark .app-content :deep(.blue-text),
.app-layout.dark .app-content :deep(.switch-row b .anticon) {
    color: #fb923c !important
}

.app-layout.dark .app-content :deep(.method-content h2),
.app-layout.dark .app-content :deep(.method-content h3),
.app-layout.dark .app-content :deep(.switch-row b) {
    color: #f5f5f5 !important
}

.app-layout.dark .app-content :deep(.method-content header p),
.app-layout.dark .app-content :deep(.param-row > span),
.app-layout.dark .app-content :deep(.helper),
.app-layout.dark .app-content :deep(.field-head span) {
    color: #a3a3a3 !important
}

.app-layout.dark .app-content :deep(.switch-row) {
    border-bottom-color: #333 !important
}

.app-layout.dark .app-content :deep(.option-panel .ant-form-item),
.app-layout.dark .app-content :deep(.option-panel .ant-row) {
    background: transparent !important
}

.app-layout.dark .app-content :deep(.option-panel .ant-alert) {
    border-color: #5b3a12 !important;
    background: #2b1d0b !important
}

.app-layout.dark .app-content :deep(.option-panel .ant-alert-message),
.app-layout.dark .app-content :deep(.option-panel .ant-alert-description) {
    color: #f5d49b !important
}

.app-layout.dark .app-content :deep(.method-badge) {
    background: #112a21 !important;
    color: #4ade80 !important
}

.app-layout.dark .app-content :deep(.endpoint-line) {
    background: #101010 !important
}

.app-layout.dark .app-content :deep(.docs-shell .ant-btn-text) {
    color: #d4d4d4 !important
}
</style>
<style scoped>
/* Affiliate page tabs and custom panels. */
.app-layout.dark .app-content :deep(.affiliate-tabs) {
    background: #141414 !important;
    border: 1px solid #2a2a2a !important;
    box-shadow: none !important
}

.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-nav),
.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-nav-wrap),
.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-content-holder) {
    background: transparent !important
}

.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-tab),
.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-tab-btn) {
    color: #a3a3a3 !important
}

.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-tab-active .ant-tabs-tab-btn) {
    color: #fb923c !important
}

.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-ink-bar) {
    background: #f97316 !important
}

.app-layout.dark .app-content :deep(.affiliate-tabs .ant-tabs-nav::before) {
    border-bottom-color: #2a2a2a !important
}

.app-layout.dark .app-content :deep(.invite-card),
.app-layout.dark .app-content :deep(.policy-card),
.app-layout.dark .app-content :deep(.withdraw-card) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #e5e7eb !important
}
</style>
<style scoped>
/* Level cards: keep benefit text readable in dark mode. */
.app-layout.dark .app-content :deep(.level-card) {
    background: #141414 !important;
    border-color: #2a2a2a !important;
    color: #e5e7eb !important
}

.app-layout.dark .app-content :deep(.level-card.current) {
    border-color: #f97316 !important;
    box-shadow: 0 8px 28px rgba(249, 115, 22, .13) !important
}

.app-layout.dark .app-content :deep(.level-card h2),
.app-layout.dark .app-content :deep(.benefit b) {
    color: #f5f5f5 !important
}

.app-layout.dark .app-content :deep(.level-card .description),
.app-layout.dark .app-content :deep(.benefit small) {
    color: #a3a3a3 !important
}

.app-layout.dark .app-content :deep(.benefit) {
    background: #1d1d1d !important;
    border: 1px solid #303030 !important;
    color: #e5e7eb !important
}

.app-layout.dark .app-content :deep(.benefit > .anticon) {
    color: #fb923c !important
}

.app-layout.dark .app-content :deep(.service-platform-image) {
    background: #1a1a1a !important;
    border-color: #333 !important;
    color: #d4d4d4 !important
}

.app-layout.dark .app-content :deep(.level-card .ant-btn-background-ghost) {
    color: #60a5fa !important;
    border-color: #3b82f6 !important
}

/* ==========================================================================
   Unified Slate Navy Dark Theme (matches ClientSidebarMenu #0f172a + #1677ff)
   ========================================================================== */
:global(html.dark-theme),
:global(html.dark-theme body) {
    background: #0b1120 !important;
    color: #e2e8f0 !important;
}

.app-layout.dark,
.app-layout.dark > .ant-layout,
.app-layout.dark .main-layout,
.app-layout.dark .app-content {
    background: #0b1120 !important;
    color: #e2e8f0 !important;
}

.app-layout.dark .app-header {
    background: rgba(15, 23, 42, 0.94) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
}
.app-layout.dark .header-icon-btn {
    color: #94a3b8 !important;
    background: transparent !important;
    border-color: transparent !important;
}
.app-layout.dark .header-icon-btn:hover {
    background: rgba(255, 255, 255, 0.07) !important;
    color: #ffffff !important;
}
.app-layout.dark .header-search-pill {
    background: #1e293b !important;
    border-color: rgba(255, 255, 255, 0.08) !important;
    color: #94a3b8 !important;
}
.app-layout.dark .header-search-pill:hover {
    background: #243247 !important;
    border-color: #3b82f6 !important;
}
.app-layout.dark .header-search-pill .hs-placeholder {
    color: #94a3b8 !important;
}
.app-layout.dark .header-search-pill .hs-kbd {
    background: #0f172a !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
    color: #94a3b8 !important;
}
.app-layout.dark .header-balance-pill {
    background: rgba(22, 119, 255, 0.14) !important;
    border: 1px solid rgba(59, 130, 246, 0.25) !important;
    color: #93c5fd !important;
}
.app-layout.dark .header-balance-pill:hover {
    background: rgba(22, 119, 255, 0.22) !important;
    color: #ffffff !important;
}
.app-layout.dark .header-balance-pill .hb-plus {
    background: #1677ff !important;
    color: #ffffff !important;
}
.app-layout.dark .header-theme-segmented {
    background: #1e293b !important;
    border-color: rgba(255, 255, 255, 0.08) !important;
}
.app-layout.dark .hts-option {
    color: #94a3b8 !important;
}
.app-layout.dark .hts-option:hover {
    color: #ffffff !important;
}
.app-layout.dark .hts-option.active {
    background: #1677ff !important;
    color: #ffffff !important;
    box-shadow: 0 2px 8px rgba(22, 119, 255, 0.35) !important;
}
.app-layout.dark .header-pref-pill {
    color: #cbd5e1 !important;
}
.app-layout.dark .header-pref-pill:hover {
    background: rgba(255, 255, 255, 0.07) !important;
    color: #ffffff !important;
}
.app-layout.dark .header-pref-pill .hp-cur {
    color: #60a5fa !important;
}
.app-layout.dark .header-divider {
    background: rgba(255, 255, 255, 0.1) !important;
}
.app-layout.dark .header-user-pill:hover {
    background: rgba(255, 255, 255, 0.07) !important;
}
.app-layout.dark .hu-name {
    color: #f8fafc !important;
}
.app-layout.dark .hu-sub {
    color: #94a3b8 !important;
}
.app-layout.dark .hu-online-dot {
    border-color: #0f172a !important;
}
.app-layout.dark .mobile-bottom-nav {
    background: rgba(15, 23, 42, 0.96) !important;
    border-top-color: rgba(255, 255, 255, 0.08) !important;
}
.app-layout.dark .mobile-nav-center {
    border-color: #0b1120 !important;
}

/* Global Page Wrappers */
.app-layout.dark .app-content :deep(main),
.app-layout.dark .app-content :deep(.su-page),
.app-layout.dark .app-content :deep(.cf-page),
.app-layout.dark .app-content :deep(.ps-page),
.app-layout.dark .app-content :deep(.po-page),
.app-layout.dark .app-content :deep(.af-page),
.app-layout.dark .app-content :deep(.cp-page),
.app-layout.dark .app-content :deep(.tk-page),
.app-layout.dark .app-content :deep(.ac-page),
.app-layout.dark .app-content :deep(.levels-page),
.app-layout.dark .app-content :deep(.orders-page),
.app-layout.dark .app-content :deep(.refills-page),
.app-layout.dark .app-content :deep(.deposit-page),
.app-layout.dark .app-content :deep(.dashboard-page),
.app-layout.dark .app-content :deep(.new-order-page),
.app-layout.dark .app-content :deep(.mass-order-page),
.app-layout.dark .app-content :deep(.api-page),
.app-layout.dark .app-content :deep(.create-page),
.app-layout.dark .app-content :deep(.page),
.app-layout.dark .app-content :deep(.page-shell) {
    background: #0b1120 !important;
    color: #e2e8f0 !important;
}

/* Cards & Panels */
.app-layout.dark .app-content :deep(.ant-card),
.app-layout.dark .app-content :deep(.card),
.app-layout.dark .app-content :deep(.panel),
.app-layout.dark .app-content :deep(.form-card),
.app-layout.dark .app-content :deep(.stat-card),
.app-layout.dark .app-content :deep(.level-card),
.app-layout.dark .app-content :deep(.su-card),
.app-layout.dark .app-content :deep(.cf-card),
.app-layout.dark .app-content :deep(.ps-card),
.app-layout.dark .app-content :deep(.ps-toolbar-card),
.app-layout.dark .app-content :deep(.ps-trust-item),
.app-layout.dark .app-content :deep(.ps-empty-card),
.app-layout.dark .app-content :deep(.po-card),
.app-layout.dark .app-content :deep(.af-card),
.app-layout.dark .app-content :deep(.af-tabs-bar),
.app-layout.dark .app-content :deep(.cp-card),
.app-layout.dark .app-content :deep(.tk-card),
.app-layout.dark .app-content :deep(.ac-card),
.app-layout.dark .app-content :deep(.ac-profile-banner),
.app-layout.dark .app-content :deep(.ac-tabs-bar),
.app-layout.dark .app-content :deep(.su-stat-card),
.app-layout.dark .app-content :deep(.cf-stat-card),
.app-layout.dark .app-content :deep(.po-stat-card),
.app-layout.dark .app-content :deep(.af-stat-card),
.app-layout.dark .app-content :deep(.cp-stat-card),
.app-layout.dark .app-content :deep(.tk-stat-card) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.14) !important;
    color: #e2e8f0 !important;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25) !important;
}

.app-layout.dark .app-content :deep(.level-card.current) {
    border-color: #3b82f6 !important;
    box-shadow: 0 8px 28px rgba(22, 119, 255, 0.2) !important;
}

.app-layout.dark .app-content :deep(.card-header),
.app-layout.dark .app-content :deep(.ant-card-head),
.app-layout.dark .app-content :deep(.su-toolbar),
.app-layout.dark .app-content :deep(.cf-toolbar),
.app-layout.dark .app-content :deep(.po-toolbar),
.app-layout.dark .app-content :deep(.cp-toolbar),
.app-layout.dark .app-content :deep(.tk-toolbar),
.app-layout.dark .app-content :deep(.af-card-head),
.app-layout.dark .app-content :deep(.ac-card-head),
.app-layout.dark .app-content :deep(.su-pagination-wrap),
.app-layout.dark .app-content :deep(.cf-pagination-wrap),
.app-layout.dark .app-content :deep(.po-pagination-wrap),
.app-layout.dark .app-content :deep(.af-pagination-wrap),
.app-layout.dark .app-content :deep(.cp-pagination-wrap),
.app-layout.dark .app-content :deep(.tk-pagination-wrap) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.12) !important;
    color: #f1f5f9 !important;
}

/* Inner Elevated Surfaces (filter strips, info boxes, steps, benefit boxes, server cards) */
.app-layout.dark .app-content :deep(.cf-filter-bar),
.app-layout.dark .app-content :deep(.benefit),
.app-layout.dark .app-content :deep(.admin-benefits),
.app-layout.dark .app-content :deep(.af-step),
.app-layout.dark .app-content :deep(.af-balance-banner),
.app-layout.dark .app-content :deep(.ac-balance-box),
.app-layout.dark .app-content :deep(.ac-passkey-item),
.app-layout.dark .app-content :deep(.ps-logo-wrap),
.app-layout.dark .app-content :deep(.po-prod-thumb),
.app-layout.dark .app-content :deep(.ps-view-toggle),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .server-label-wrap),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .bg-light),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .bg-white) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}

.app-layout.dark .app-content :deep(.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap) {
    background: rgba(22, 119, 255, 0.14) !important;
    border-color: #3b82f6 !important;
}

/* Pills & Tab Buttons */
.app-layout.dark .app-content :deep(.su-tab-btn),
.app-layout.dark .app-content :deep(.cf-tab-btn),
.app-layout.dark .app-content :deep(.ps-cat-pill),
.app-layout.dark .app-content :deep(.po-tab-btn),
.app-layout.dark .app-content :deep(.cp-tab-btn),
.app-layout.dark .app-content :deep(.tk-tab-btn),
.app-layout.dark .app-content :deep(.af-tab-btn),
.app-layout.dark .app-content :deep(.ac-tab-btn),
.app-layout.dark .app-content :deep(.su-currency-pill),
.app-layout.dark .app-content :deep(.ps-counter-pill),
.app-layout.dark .app-content :deep(.cp-price-pill),
.app-layout.dark .app-content :deep(.ps-dur-tag),
.app-layout.dark .app-content :deep(.tk-dept-pill),
.app-layout.dark .app-content :deep(.ac-device-pill),
.app-layout.dark .app-content :deep(.af-count-pill) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #cbd5e1 !important;
}

.app-layout.dark .app-content :deep(.su-tab-btn.active),
.app-layout.dark .app-content :deep(.cf-tab-btn.active),
.app-layout.dark .app-content :deep(.ps-cat-pill.active),
.app-layout.dark .app-content :deep(.po-tab-btn.active),
.app-layout.dark .app-content :deep(.cp-tab-btn.active),
.app-layout.dark .app-content :deep(.tk-tab-btn.active),
.app-layout.dark .app-content :deep(.af-tab-btn.active),
.app-layout.dark .app-content :deep(.ac-tab-btn.active),
.app-layout.dark .app-content :deep(.ps-toggle-btn.active) {
    background: #1677ff !important;
    border-color: #1677ff !important;
    color: #ffffff !important;
}

/* Tables */
.app-layout.dark .app-content :deep(.ant-table),
.app-layout.dark .app-content :deep(.ant-table-container),
.app-layout.dark .app-content :deep(.ant-table-content),
.app-layout.dark .app-content :deep(.ant-table-tbody > tr > td) {
    background: #131c31 !important;
    color: #e2e8f0 !important;
    border-bottom-color: rgba(148, 163, 184, 0.1) !important;
}
.app-layout.dark .app-content :deep(.ant-table-thead > tr > th) {
    background: #0f172a !important;
    color: #94a3b8 !important;
    border-bottom-color: rgba(148, 163, 184, 0.14) !important;
}
.app-layout.dark .app-content :deep(.ant-table-tbody > tr:hover > td) {
    background: #1e293b !important;
}

/* Typography in Dark Mode */
.app-layout.dark .app-content :deep(h1),
.app-layout.dark .app-content :deep(h2),
.app-layout.dark .app-content :deep(h3),
.app-layout.dark .app-content :deep(h4),
.app-layout.dark .app-content :deep(h5),
.app-layout.dark .app-content :deep(.su-title),
.app-layout.dark .app-content :deep(.cf-title),
.app-layout.dark .app-content :deep(.ps-title),
.app-layout.dark .app-content :deep(.po-title),
.app-layout.dark .app-content :deep(.af-title),
.app-layout.dark .app-content :deep(.cp-title),
.app-layout.dark .app-content :deep(.tk-title),
.app-layout.dark .app-content :deep(.su-stat-value),
.app-layout.dark .app-content :deep(.cf-stat-value),
.app-layout.dark .app-content :deep(.po-stat-value),
.app-layout.dark .app-content :deep(.af-stat-value),
.app-layout.dark .app-content :deep(.cp-stat-value),
.app-layout.dark .app-content :deep(.tk-stat-value),
.app-layout.dark .app-content :deep(.ps-card-title),
.app-layout.dark .app-content :deep(.po-prod-title),
.app-layout.dark .app-content :deep(.cp-domain-link),
.app-layout.dark .app-content :deep(.tk-subject-title),
.app-layout.dark .app-content :deep(.su-svc-name),
.app-layout.dark .app-content :deep(.cf-num-strong),
.app-layout.dark .app-content :deep(.af-card-title),
.app-layout.dark .app-content :deep(.ac-card-title),
.app-layout.dark .app-content :deep(.af-policy-val),
.app-layout.dark .app-content :deep(.af-money-dark),
.app-layout.dark .app-content :deep(.af-member-info strong),
.app-layout.dark .app-content :deep(.ac-act-title),
.app-layout.dark .app-content :deep(.ac-pk-left strong),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .text-dark) {
    color: #f8fafc !important;
}

.app-layout.dark .app-content :deep(.su-time-inline),
.app-layout.dark .app-content :deep(.cf-time-inline),
.app-layout.dark .app-content :deep(.po-time-inline),
.app-layout.dark .app-content :deep(.af-time-inline),
.app-layout.dark .app-content :deep(.cp-time-inline),
.app-layout.dark .app-content :deep(.tk-time-inline),
.app-layout.dark .app-content :deep(.ac-time-inline),
.app-layout.dark .app-content :deep(.cf-desc),
.app-layout.dark .app-content :deep(.admin-benefits-list),
.app-layout.dark .app-content :deep(.po-qty) {
    color: #cbd5e1 !important;
}

.app-layout.dark .app-content :deep(.su-subtitle),
.app-layout.dark .app-content :deep(.cf-subtitle),
.app-layout.dark .app-content :deep(.ps-subtitle),
.app-layout.dark .app-content :deep(.po-subtitle),
.app-layout.dark .app-content :deep(.af-subtitle),
.app-layout.dark .app-content :deep(.cp-subtitle),
.app-layout.dark .app-content :deep(.tk-subtitle),
.app-layout.dark .app-content :deep(.ac-handle),
.app-layout.dark .app-content :deep(.su-stat-label),
.app-layout.dark .app-content :deep(.cf-stat-label),
.app-layout.dark .app-content :deep(.po-stat-label),
.app-layout.dark .app-content :deep(.af-stat-label),
.app-layout.dark .app-content :deep(.cp-stat-label),
.app-layout.dark .app-content :deep(.tk-stat-label),
.app-layout.dark .app-content :deep(.cf-num-muted),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .text-muted) {
    color: #94a3b8 !important;
}

/* Native HTML form controls in V1/Bootstrap sections */
.app-layout.dark .app-content :deep(.form-control),
.app-layout.dark .app-content :deep(.form-select) {
    background-color: #0f172a !important;
    border-color: #334155 !important;
    color: #f1f5f9 !important;
}

/* Dropdown & Popover menus */
:global(html.dark-theme .user-dropdown-card),
:global(html.dark-theme .preference-popover .ant-popover-inner) {
    background: #131c31 !important;
    border: 1px solid rgba(148, 163, 184, 0.16) !important;
}
:global(html.dark-theme .user-dropdown-head) {
    border-bottom-color: rgba(148, 163, 184, 0.14) !important;
}
:global(html.dark-theme .user-dropdown-identity strong) {
    color: #f8fafc !important;
}
:global(html.dark-theme .user-dropdown-identity span) {
    color: #94a3b8 !important;
}

/* ==========================================================================
   Deep Dark Mode Coverage: Dashboard, Orders, NewOrder, Deposit, Refills, API
   ========================================================================== */
/* Dashboard (.client-dashboard) */
.app-layout.dark .app-content :deep(.client-dashboard) {
    background: #0b1120 !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .date-pill),
.app-layout.dark .app-content :deep(.client-dashboard .rank-chip),
.app-layout.dark .app-content :deep(.client-dashboard .pct-pill),
.app-layout.dark .app-content :deep(.client-dashboard .section-badge),
.app-layout.dark .app-content :deep(.client-dashboard .order-id-pill),
.app-layout.dark .app-content :deep(.client-dashboard .deposit-method-tag) {
    background: #1e293b !important;
    border: 1px solid rgba(148, 163, 184, 0.18) !important;
    color: #93c5fd !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .wallet-box),
.app-layout.dark .app-content :deep(.client-dashboard .mini-stats-grid),
.app-layout.dark .app-content :deep(.client-dashboard .status-item),
.app-layout.dark .app-content :deep(.client-dashboard .kpi-card),
.app-layout.dark .app-content :deep(.client-dashboard .platform-tile),
.app-layout.dark .app-content :deep(.client-dashboard .legend-box),
.app-layout.dark .app-content :deep(.client-dashboard .chart-mode-toggle),
.app-layout.dark .app-content :deep(.client-dashboard .telegram-banner) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .mini-stat-item) {
    border-color: rgba(148, 163, 184, 0.12) !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .platform-tile:hover),
.app-layout.dark .app-content :deep(.client-dashboard .kpi-card:hover),
.app-layout.dark .app-content :deep(.client-dashboard .status-item:hover),
.app-layout.dark .app-content :deep(.client-dashboard .recent-deposit-row:hover) {
    background: #243247 !important;
    border-color: #3b82f6 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .platform-icon-wrap),
.app-layout.dark .app-content :deep(.client-dashboard .kpi-icon),
.app-layout.dark .app-content :deep(.client-dashboard .section-icon),
.app-layout.dark .app-content :deep(.client-dashboard .empty-icon-circle) {
    background: rgba(22, 119, 255, 0.14) !important;
    border-color: rgba(59, 130, 246, 0.25) !important;
    color: #60a5fa !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .btn-outline) {
    background: #0f172a !important;
    border-color: #334155 !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .btn-outline:hover) {
    background: #1e293b !important;
    border-color: #3b82f6 !important;
    color: #ffffff !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .btn-primary-main),
.app-layout.dark .app-content :deep(.client-dashboard .ant-btn-primary) {
    background: #1677ff !important;
    border-color: #1677ff !important;
    color: #ffffff !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .head-link) {
    color: #60a5fa !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .wallet-main strong),
.app-layout.dark .app-content :deep(.client-dashboard .mini-stat-item b),
.app-layout.dark .app-content :deep(.client-dashboard .donut-center b),
.app-layout.dark .app-content :deep(.client-dashboard .status-item b),
.app-layout.dark .app-content :deep(.client-dashboard .status-name),
.app-layout.dark .app-content :deep(.client-dashboard .kpi-info b),
.app-layout.dark .app-content :deep(.client-dashboard .platform-name),
.app-layout.dark .app-content :deep(.client-dashboard .legend-box b),
.app-layout.dark .app-content :deep(.client-dashboard .order-service-name),
.app-layout.dark .app-content :deep(.client-dashboard .order-charge),
.app-layout.dark .app-content :deep(.client-dashboard .empty-orders-box b),
.app-layout.dark .app-content :deep(.client-dashboard .deposit-user-line b),
.app-layout.dark .app-content :deep(.client-dashboard .usage-head b),
.app-layout.dark .app-content :deep(.client-dashboard .text-dark) {
    color: #f8fafc !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .wallet-main small),
.app-layout.dark .app-content :deep(.client-dashboard .mini-stat-item span),
.app-layout.dark .app-content :deep(.client-dashboard .donut-center small),
.app-layout.dark .app-content :deep(.client-dashboard .status-pct),
.app-layout.dark .app-content :deep(.client-dashboard .kpi-info span),
.app-layout.dark .app-content :deep(.client-dashboard .platform-count),
.app-layout.dark .app-content :deep(.client-dashboard .legend-label),
.app-layout.dark .app-content :deep(.client-dashboard .order-time),
.app-layout.dark .app-content :deep(.client-dashboard .deposit-time-line),
.app-layout.dark .app-content :deep(.client-dashboard .deposit-action-text),
.app-layout.dark .app-content :deep(.client-dashboard .chart-mode-toggle button) {
    color: #94a3b8 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .chart-mode-toggle button.active) {
    background: #1677ff !important;
    color: #ffffff !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .usage-track),
.app-layout.dark .app-content :deep(.client-dashboard .status-progress-bar),
.app-layout.dark .app-content :deep(.client-dashboard .status-mini-bar) {
    background: #0f172a !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .recent-order-row),
.app-layout.dark .app-content :deep(.client-dashboard .recent-deposit-row),
.app-layout.dark .app-content :deep(.client-dashboard .user-meta-footer) {
    border-color: rgba(148, 163, 184, 0.12) !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .badge-success) {
    background: rgba(16, 185, 129, 0.16) !important;
    color: #34d399 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .badge-info) {
    background: rgba(59, 130, 246, 0.18) !important;
    color: #60a5fa !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .badge-warning) {
    background: rgba(245, 158, 11, 0.18) !important;
    color: #fbbf24 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .badge-danger) {
    background: rgba(239, 68, 68, 0.18) !important;
    color: #f87171 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .badge-purple),
.app-layout.dark .app-content :deep(.client-dashboard .badge-default) {
    background: rgba(148, 163, 184, 0.16) !important;
    color: #cbd5e1 !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .data-table th) {
    background: #0f172a !important;
    color: #94a3b8 !important;
    border-color: rgba(148, 163, 184, 0.14) !important;
}
.app-layout.dark .app-content :deep(.client-dashboard .data-table td) {
    color: #e2e8f0 !important;
    border-color: rgba(148, 163, 184, 0.1) !important;
}

/* Orders Page (.exact-*) */
.app-layout.dark .app-content :deep(.exact-stat-card),
.app-layout.dark .app-content :deep(.exact-advanced-filter-panel),
.app-layout.dark .app-content :deep(.exact-table-wrapper),
.app-layout.dark .app-content :deep(.btn-hdr-action),
.app-layout.dark .app-content :deep(.btn-adv-reset),
.app-layout.dark .app-content :deep(.exact-search-box),
.app-layout.dark .app-content :deep(.cmt-modal-list),
.app-layout.dark .app-content :deep(.modal-comments-container) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.exact-stat-card.card-active) {
    background: rgba(22, 119, 255, 0.14) !important;
    border-color: #3b82f6 !important;
}
.app-layout.dark .app-content :deep(.exact-data-table th) {
    background: #0f172a !important;
    color: #94a3b8 !important;
    border-color: rgba(148, 163, 184, 0.14) !important;
}
.app-layout.dark .app-content :deep(.exact-data-table td) {
    background: #131c31 !important;
    color: #e2e8f0 !important;
    border-color: rgba(148, 163, 184, 0.1) !important;
}
.app-layout.dark .app-content :deep(.exact-data-table tbody tr:hover td) {
    background: #1e293b !important;
}
.app-layout.dark .app-content :deep(.exact-data-table tbody tr.row-selected td) {
    background: rgba(22, 119, 255, 0.16) !important;
}
.app-layout.dark .app-content :deep(.exact-advanced-filter-panel .ant-input),
.app-layout.dark .app-content :deep(.exact-advanced-filter-panel .ant-select-selector),
.app-layout.dark .app-content :deep(.exact-advanced-filter-panel .ant-input-affix-wrapper) {
    background: #0f172a !important;
    border-color: #334155 !important;
    color: #f1f5f9 !important;
}

/* NewOrder V2 (/client/order), Deposit, MassOrder, Refills, API Docs, Products/Show, Tickets, ChildPanel/Create */
.app-layout.dark .app-content :deep(.order-page),
.app-layout.dark .app-content :deep(.pkg-page),
.app-layout.dark .app-content :deep(.mass-page),
.app-layout.dark .app-content :deep(.terms-page),
.app-layout.dark .app-content :deep(.show-page) {
    background: #0b1120 !important;
    color: #e2e8f0 !important;
}

.app-layout.dark .app-content :deep(.order-card),
.app-layout.dark .app-content :deep(.side-card),
.app-layout.dark .app-content :deep(.prod-config-card),
.app-layout.dark .app-content :deep(.docs-shell),
.app-layout.dark .app-content :deep(.payment-card),
.app-layout.dark .app-content :deep(.pkg-card),
.app-layout.dark .app-content :deep(.extra-card),
.app-layout.dark .app-content :deep(.warranty-card),
.app-layout.dark .app-content :deep(.checkout-card),
.app-layout.dark .app-content :deep(.empty-box),
.app-layout.dark .app-content :deep(.api-top-switcher),
.app-layout.dark .app-content :deep(.method-nav),
.app-layout.dark .app-content :deep(.prod-block) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}

.app-layout.dark .app-content :deep(.order-notification),
.app-layout.dark .app-content :deep(.notice-guide-btn),
.app-layout.dark .app-content :deep(.order-quick-nav),
.app-layout.dark .app-content :deep(.status-grid > div),
.app-layout.dark .app-content :deep(.service-description),
.app-layout.dark .app-content :deep(.option-panel),
.app-layout.dark .app-content :deep(.total-box),
.app-layout.dark .app-content :deep(.service-average),
.app-layout.dark .app-content :deep(.service-spec),
.app-layout.dark .app-content :deep(.service-description-panel .service-description),
.app-layout.dark .app-content :deep(.service-spec-card),
.app-layout.dark .app-content :deep(.service-detail-box),
.app-layout.dark .app-content :deep(.service-description-box),
.app-layout.dark .app-content :deep(.order-summary-box),
.app-layout.dark .app-content :deep(.bank-item),
.app-layout.dark .app-content :deep(.milestones),
.app-layout.dark .app-content :deep(.view-deposit),
.app-layout.dark .app-content :deep(.order-demo),
.app-layout.dark .app-content :deep(.binance-instructions),
.app-layout.dark .app-content :deep(.log),
.app-layout.dark .app-content :deep(.back-link-btn),
.app-layout.dark .app-content :deep(.prompt-banner),
.app-layout.dark .app-content :deep(.contact-textarea),
.app-layout.dark .app-content :deep(.qty-row),
.app-layout.dark .app-content :deep(.total-bar),
.app-layout.dark .app-content :deep(.wallet-badge),
.app-layout.dark .app-content :deep(.prod-card-action-btn),
.app-layout.dark .app-content :deep(.prod-pill-btn),
.app-layout.dark .app-content :deep(.prod-icon-sq-btn),
.app-layout.dark .app-content :deep(.prod-sidebar-btn),
.app-layout.dark .app-content :deep(.prod-copy-resp-btn),
.app-layout.dark .app-content :deep(.prod-param-code),
.app-layout.dark .app-content :deep(.endpoint-line),
.app-layout.dark .app-content :deep(.param-head),
.app-layout.dark .app-content :deep(.connection-meta span),
.app-layout.dark .app-content :deep(.create-page .price),
.app-layout.dark .app-content :deep(.create-page .valid),
.app-layout.dark .app-content :deep(.create-page .ns-grid > div),
.app-layout.dark .app-content :deep(.create-page .install),
.app-layout.dark .app-content :deep(.show-page .message p),
.app-layout.dark .app-content :deep(.show-page .file),
.app-layout.dark .app-content :deep(.terms-page .side-card div),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .btn-light),
.app-layout.dark .app-content :deep(.dvmxh-v1-container .table-light),
.app-layout.dark .app-content :deep(.dvmxh-v1-container #serverInfoMenu .bg-light) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}

.app-layout.dark .app-content :deep(.order-card .status-icon),
.app-layout.dark .app-content :deep(.side-card .service-details-icon),
.app-layout.dark .app-content :deep(.side-card .service-spec-icon),
.app-layout.dark .app-content :deep(.order-notification .notification-icon),
.app-layout.dark .app-content :deep(.service-id-tag),
.app-layout.dark .app-content :deep(.service-price-pill) {
    background: rgba(22, 119, 255, 0.16) !important;
    border-color: rgba(59, 130, 246, 0.25) !important;
    color: #93c5fd !important;
}

.app-layout.dark .app-content :deep(.bank-item:hover),
.app-layout.dark .app-content :deep(.bank-item.active),
.app-layout.dark .app-content :deep(.pkg-card:hover),
.app-layout.dark .app-content :deep(.method-nav button:hover),
.app-layout.dark .app-content :deep(.method-nav button.active),
.app-layout.dark .app-content :deep(.prod-sidebar-btn:hover) {
    background: rgba(22, 119, 255, 0.16) !important;
    border-color: #3b82f6 !important;
    color: #ffffff !important;
}

.app-layout.dark .app-content :deep(.order-card label),
.app-layout.dark .app-content :deep(.order-card .ant-form-item-label > label),
.app-layout.dark .app-content :deep(.total-box strong),
.app-layout.dark .app-content :deep(.total-box b),
.app-layout.dark .app-content :deep(.service-spec b),
.app-layout.dark .app-content :deep(.service-average b),
.app-layout.dark .app-content :deep(.status-grid b),
.app-layout.dark .app-content :deep(.pkg-card h3),
.app-layout.dark .app-content :deep(.checkout-card strong),
.app-layout.dark .app-content :deep(.total-bar strong),
.app-layout.dark .app-content :deep(.spec-tile__value),
.app-layout.dark .app-content :deep(.order-card .ant-select-selection-item),
.app-layout.dark .app-content :deep(.order-card .ant-select-selection-item span) {
    color: #f8fafc !important;
}

.app-layout.dark .app-content :deep(.spec-tile),
.app-layout.dark .app-content :deep(.spec-desc-box) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}
.app-layout.dark .app-content :deep(.spec-desc-box) {
    border-left-color: #1677ff !important;
}
.app-layout.dark .app-content :deep(.spec-tile:hover) {
    border-color: #3b82f6 !important;
    background: #1a2640 !important;
}
.app-layout.dark .app-content :deep(.spec-tile__label) {
    color: #94a3b8 !important;
}
.app-layout.dark .app-content :deep(.spec-tile__icon--purple) { background: rgba(139, 92, 246, 0.18) !important; color: #c4b5fd !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--amber) { background: rgba(245, 158, 11, 0.18) !important; color: #fcd34d !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--sky) { background: rgba(14, 165, 233, 0.18) !important; color: #7dd3fc !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--slate) { background: rgba(148, 163, 184, 0.16) !important; color: #cbd5e1 !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--cyan) { background: rgba(6, 182, 212, 0.18) !important; color: #67e8f9 !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--rose) { background: rgba(244, 63, 94, 0.18) !important; color: #fda4af !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--orange) { background: rgba(249, 115, 22, 0.18) !important; color: #fdba74 !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--emerald) { background: rgba(16, 185, 129, 0.18) !important; color: #6ee7b7 !important; }
.app-layout.dark .app-content :deep(.spec-tile__icon--blue) { background: rgba(59, 130, 246, 0.18) !important; color: #93c5fd !important; }

.app-layout.dark .app-content :deep(.spec-desc-box__content),
.app-layout.dark .app-content :deep(.notice-list),
.app-layout.dark .app-content :deep(.notice-list li),
.app-layout.dark .app-content :deep(.notice-list span),
.app-layout.dark .app-content :deep(.total-box),
.app-layout.dark .app-content :deep(.total-box span) {
    color: #cbd5e1 !important;
}
.app-layout.dark .app-content :deep(.danger-notice .notice-icon) {
    background: rgba(239, 68, 68, 0.18) !important;
    color: #f87171 !important;
}
.app-layout.dark .app-content :deep(.guide-notice .notice-icon) {
    background: rgba(22, 119, 255, 0.18) !important;
    color: #60a5fa !important;
}

/* Override any legacy orange primary button in dark mode -> Primary Blue (#1677ff) */
.app-layout.dark .app-content :deep(.ant-btn-primary) {
    background: #1677ff !important;
    border-color: #1677ff !important;
    color: #ffffff !important;
}
.app-layout.dark .app-content :deep(.ant-btn-primary:hover) {
    background: #2563eb !important;
    border-color: #2563eb !important;
}
.app-layout.dark .app-content :deep(.ant-input),
.app-layout.dark .app-content :deep(.ant-input-affix-wrapper),
.app-layout.dark .app-content :deep(.ant-input-number),
.app-layout.dark .app-content :deep(.ant-select-selector) {
    background-color: #0f172a !important;
    border-color: #26354d !important;
    color: #f1f5f9 !important;
}

/* Global Popups, Select Dropdowns & Custom Modals in Dark Mode */
:global(html.dark-theme .order-searchable-select-popup),
:global(html.dark-theme .order-searchable-select-popup .select-dropdown-search),
:global(html.dark-theme .order-searchable-select-popup .ant-select-item) {
    background: #131c31 !important;
    color: #e2e8f0 !important;
    border-color: rgba(148, 163, 184, 0.14) !important;
}
:global(html.dark-theme .order-searchable-select-popup .ant-select-item-option-content),
:global(html.dark-theme .order-searchable-select-popup .ant-select-item-option-content *),
:global(html.dark-theme .order-searchable-select-popup .service-option-name),
:global(html.dark-theme .order-searchable-select-popup .service-name) {
    color: #e2e8f0 !important;
}
:global(html.dark-theme .order-searchable-select-popup .service-id-tag) {
    background: #1677ff !important;
    border-color: #1677ff !important;
    color: #ffffff !important;
}
:global(html.dark-theme .order-searchable-select-popup .service-price-pill) {
    background: rgba(16, 185, 129, 0.16) !important;
    border-color: rgba(16, 185, 129, 0.35) !important;
    color: #6ee7b7 !important;
}
:global(html.dark-theme .order-searchable-select-popup .ant-input),
:global(html.dark-theme .order-searchable-select-popup .ant-input-affix-wrapper) {
    background: #0f172a !important;
    border-color: #26354d !important;
    color: #f1f5f9 !important;
}
:global(html.dark-theme .order-searchable-select-popup .ant-select-item-option-selected),
:global(html.dark-theme .order-searchable-select-popup .ant-select-item-option-active) {
    background: #1e293b !important;
}
:global(html.dark-theme .multi-order-modal-dialog),
:global(html.dark-theme .multi-order-modal-header),
:global(html.dark-theme .multi-order-modal-footer) {
    background: #131c31 !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}
:global(html.dark-theme .multi-order-modal-body) {
    background: #0b1120 !important;
}
:global(html.dark-theme .su-modal-info-box),
:global(html.dark-theme .su-detail-item.modal-item),
:global(html.dark-theme .cf-modal-amount-box),
:global(html.dark-theme .cf-flow-box),
:global(html.dark-theme .cf-modal-info),
:global(html.dark-theme .cp-ns-domain),
:global(html.dark-theme .cp-ns-item),
:global(html.dark-theme .pin-summary) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    color: #e2e8f0 !important;
}

/* Order Notice Modal (teleported to body) */
:global(html.dark-theme .order-notice-modal .ant-modal-content) {
    background: #131c31 !important;
    border: 1px solid rgba(148, 163, 184, 0.16) !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head) {
    background: #0f172a !important;
    border-bottom: 1px solid rgba(148, 163, 184, 0.12) !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head h2) {
    color: #f8fafc !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head p) {
    color: #94a3b8 !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head__icon) {
    background: rgba(22, 119, 255, 0.16) !important;
    color: #60a5fa !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head .ant-btn) {
    background: #1e293b !important;
    color: #94a3b8 !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-head .ant-btn:hover) {
    background: #334155 !important;
    color: #ffffff !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-body) {
    background: #131c31 !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule) {
    background: #1e293b !important;
    border-color: rgba(148, 163, 184, 0.16) !important;
    border-left-color: #1677ff !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule:hover) {
    background: #243247 !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule__icon) {
    background: rgba(22, 119, 255, 0.16) !important;
    color: #60a5fa !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule b),
:global(html.dark-theme .order-notice-modal .notice-rule strong) {
    color: #f8fafc !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule p) {
    color: #cbd5e1 !important;
}
:global(html.dark-theme .order-notice-modal .notice-rule em) {
    background: rgba(22, 119, 255, 0.16) !important;
    border-color: rgba(59, 130, 246, 0.3) !important;
    color: #93c5fd !important;
}
:global(html.dark-theme .order-notice-modal .notice-modal-foot) {
    background: #0f172a !important;
    border-top: 1px solid rgba(148, 163, 184, 0.12) !important;
}
.app-layout.dark .app-content :deep(.order-notification strong),
.app-layout.dark .app-content :deep(.order-notification b),
.app-layout.dark .app-content :deep(.order-notification .notification-title) {
    color: #60a5fa !important;
}
.app-layout.dark .app-content :deep(.order-head),
.app-layout.dark .app-content :deep(.order-page-head),
.app-layout.dark .app-content :deep(.page-header) {
    border-bottom-color: rgba(148, 163, 184, 0.14) !important;
}




/* Let the admin logo sit directly on the sidebar artwork. */
.brand{background:#161618;border-bottom-color:rgba(255,255,255,.07);box-shadow:none}.brand-logo{filter:drop-shadow(0 3px 7px rgba(0,0,0,.3))}
.desktop-sider .brand-admin,.mobile-drawer .brand-admin{background:transparent!important;border-bottom-color:transparent!important}</style>
