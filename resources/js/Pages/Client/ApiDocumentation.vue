<script setup>
import { i18n } from '../../i18n';

import { Head } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import AppShell from "../../Layouts/AppShell.vue";
import {
    ApiOutlined,
    AppstoreOutlined,
    CheckCircleFilled,
    CopyOutlined,
    EyeInvisibleOutlined,
    EyeOutlined,
    HistoryOutlined,
    KeyOutlined,
    LockOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    ShoppingCartOutlined,
} from "@ant-design/icons-vue";
import { message, Modal } from "ant-design-vue";

const props = defineProps({
    apiUrl: String,
    productApiUrl: String,
    apiKey: String,
    apiWhitelist: String,
    currentIp: String,
    siteName: String,
    usdExchangeRate: Number,
    initialTab: {
        type: String,
        default: "smm",
    },
});

const formattedUsdExchangeRate = computed(() =>
    Number(props.usdExchangeRate || 25000).toLocaleString("vi-VN"),
);

const key = ref(props.apiKey || "");
const showKey = ref(false);
const whitelist = ref(props.apiWhitelist || "");
const savingWhitelist = ref(false);
const regenerating = ref(false);

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const activeApiTab = ref(props.initialTab || "smm"); // 'product' | 'smm'

watch(
    () => props.initialTab,
    (val) => {
        if (val) activeApiTab.value = val;
    },
);

// ── Product API Documentation Data (Matching reference design) ──
const activeProductMethod = ref("category");

const effectiveProductApiUrl = computed(() => props.productApiUrl || (window.location.origin + "/api/product"));

const productMethods = computed(() => [
    {
        key: "category",
        label: tr("Danh mục sản phẩm", "Product Category"),
        action: "category",
        icon: AppstoreOutlined,
        description: tr(
            "Lấy danh sách tất cả các danh mục và các gói tài khoản / sản phẩm đang kinh doanh trên hệ thống.",
            "Get the list of all active categories and product / account packages available in the system."
        ),
        params: [
            { name: "key", type: "string", required: true, desc: tr("API Key của bạn", "Your API Key") },
            { name: "action", type: "string", required: true, desc: tr('Đặt giá trị là "category"', 'Set value to "category"') },
        ],
        response: {
            status: "success",
            data: [
                {
                    id: 2,
                    name: "Facebook",
                    slug: "facebook",
                    price: "20",
                    image: window.location.origin + "/uploads/facebook.gif",
                    thumbnail: window.location.origin + "/uploads/facebook.gif",
                    note: tr("Tài Khoản Facebook Clone / Via", "Facebook Clone / Via Accounts"),
                    desc: tr("Tài Khoản Facebook Clone / Via", "Facebook Clone / Via Accounts"),
                    status: "selling",
                    time_data: [
                        {
                            id: 2,
                            name: "ACC VERY NGOẠI DIE 282 ZIN 100%...",
                            duration_label: "",
                            price: "20.00",
                            delivery_type: "auto",
                            stock: 6003,
                            status: "selling"
                        }
                    ]
                },
                {
                    id: 1,
                    name: "Google Antiravity",
                    slug: "google-antiravity",
                    price: "160000",
                    image: window.location.origin + "/uploads/antigravity.webp",
                    thumbnail: window.location.origin + "/uploads/antigravity.webp",
                    note: tr("Nâng cấp tài khoản Google Antigravity chính chủ", "Official Google Antigravity upgrade"),
                    desc: tr("Tài Khoản Google Antiravity Pro + Ultra", "Google Antigravity Pro + Ultra"),
                    status: "selling",
                    time_data: [
                        {
                            id: 1,
                            name: tr("Google Antigravity (6 Tháng)", "Google Antigravity (6 Months)"),
                            duration_label: tr("6 Tháng", "6 Months"),
                            price: "160000.00",
                            delivery_type: "manual",
                            stock: 999,
                            status: "selling"
                        }
                    ]
                }
            ]
        }
    },
    {
        key: "buy",
        label: tr("Mua sản phẩm", "Buy Product"),
        action: "buy",
        icon: ShoppingCartOutlined,
        description: tr(
            "Đặt mua tài khoản tự động hoặc dịch vụ nâng cấp qua API. Hệ thống tự động trừ tiền trong số dư tài khoản.",
            "Purchase accounts or manual upgrade services via API. Account balance will be deducted automatically."
        ),
        params: [
            { name: "key", type: "string", required: true, desc: tr("API Key của bạn", "Your API Key") },
            { name: "action", type: "string", required: true, desc: tr('Đặt giá trị là "buy" (hoặc "buy_product")', 'Set value to "buy" (or "buy_product")') },
            { name: "id", type: "integer", required: true, desc: tr("ID gói / sản phẩm cần mua (thuộc time_data)", "Package / Product ID to purchase (from time_data)") },
            { name: "quantity", type: "integer", required: true, desc: tr("Số lượng tài khoản cần mua (mặc định: 1)", "Quantity to purchase (default: 1)") },
            { name: "contact", type: "string", required: false, desc: tr("Thông tin nhận hàng / ghi chú (dành cho loại giao thủ công)", "Contact info / notes (for manual delivery services)") },
        ],
        response: {
            status: "success",
            order: 37852,
            order_ids: [37852, 37853],
            charge: "40",
            quantity: 2,
            data: [
                "100089281729182|Matkhau123|2FACODE|cookie...",
                "100089281729183|Matkhau123|2FACODE|cookie..."
            ],
            items: [
                {
                    username: "100089281729182",
                    password: "Matkhau123",
                    two_factor: "2FACODE"
                },
                {
                    username: "100089281729183",
                    password: "Matkhau123",
                    two_factor: "2FACODE"
                }
            ],
            message: tr("Mua tài khoản thành công", "Account purchased successfully")
        }
    },
    {
        key: "history",
        label: tr("Lịch sử đơn hàng", "Purchase History"),
        action: "history",
        icon: HistoryOutlined,
        description: tr(
            "Xem lịch sử đơn mua tài khoản hoặc tra cứu danh sách nick đã mua của một đơn hàng cụ thể.",
            "View account purchase history or retrieve purchased credentials for a specific order."
        ),
        params: [
            { name: "key", type: "string", required: true, desc: tr("API Key của bạn", "Your API Key") },
            { name: "action", type: "string", required: true, desc: tr('Đặt giá trị là "history" hoặc "orders"', 'Set value to "history" or "orders"') },
            { name: "order", type: "integer", required: false, desc: tr("ID đơn hàng cần kiểm tra chi tiết (không bắt buộc)", "Order ID to check details (optional)") },
            { name: "limit", type: "integer", required: false, desc: tr("Số lượng đơn hàng lấy về (mặc định: 20, tối đa: 100)", "Number of orders to retrieve (default: 20, max: 100)") },
        ],
        response: {
            status: "success",
            data: [
                {
                    order_id: 37852,
                    product_id: 2,
                    product_name: "ACC VERY NGOẠI DIE 282 ZIN 100%...",
                    quantity: 1,
                    total_price: "20.00",
                    status: "completed",
                    delivery_type: "auto",
                    contact_info: null,
                    accounts: [
                        "100089281729182|Matkhau123|2FACODE|cookie..."
                    ],
                    created_at: "2026-10-31 21:00:00"
                }
            ]
        }
    }
]);

const currentProductMethod = computed(
    () => productMethods.value.find((item) => item.key === activeProductMethod.value) || productMethods.value[0],
);

const currentProductResponseCode = computed(() =>
    JSON.stringify(currentProductMethod.value.response, null, 2),
);

const activeMethod = ref("services");

const methods = computed(() => [
    {
        key: "services",
        label: i18n.global.t('client.5cbd58404686'),
        title: i18n.global.t('client.fc7115982170'),
        description:
            i18n.global.t('client.d2ac0032485c'),
        action: "services",
        params: [],
        response: [
            {
                service: 1,
                name: "Facebook Likes",
                type: "Default",
                rate: "15000",
                min: "100",
                max: "10000",
                refill: true,
                cancel: false,
            },
        ],
    },
    {
        key: "add",
        label: i18n.global.t('client.29c14ca6d2eb'),
        title: i18n.global.t('client.09d43bad6df1'),
        description:
            i18n.global.t('client.a8987eb6076d'),
        action: "add",
        params: [
            ["service", tr("ID dịch vụ", "Service ID"), true],
            ["link", tr("Liên kết hoặc UID cần tăng", "Link or UID to boost"), true],
            ["quantity", tr("Số lượng cần giao", "Quantity to deliver"), true],
            ["comments", tr("Danh sách bình luận, mỗi dòng một nội dung", "Comments list, one line per comment"), false],
            ["keywords", tr("Từ khóa SEO, phân cách bằng dấu phẩy", "SEO keywords, comma-separated"), false],
        ],
        response: { order: 23501 },
    },
    {
        key: "status",
        label: i18n.global.t('client.a15b0b10d14c'),
        title: i18n.global.t('client.2288d933c6a3'),
        description: i18n.global.t('client.400e69555f64'),
        action: "status",
        params: [["order", tr("Order ID", "Order ID"), true]],
        response: {
            charge: "0.27819",
            start_count: "3572",
            status: "Completed",
            remains: "0",
        },
    },
    {
        key: "multi-status",
        label: i18n.global.t('client.c7dbfcd483c7'),
        title: i18n.global.t('client.27fe7bb1c1da'),
        description: i18n.global.t('client.4974544cbaf1'),
        action: "status",
        params: [
            ["orders", tr("Danh sách Order ID, phân cách bằng dấu phẩy", "List of Order IDs, comma-separated"), true],
        ],
        response: {
            123: { status: "Completed", remains: "0" },
            456: { status: "In progress", remains: "10" },
        },
    },
    {
        key: "cancel",
        label: i18n.global.t('client.d07adb7ae703'),
        title: i18n.global.t('client.35b776b31b95'),
        description: i18n.global.t('client.4db8fc98e14d'),
        action: "cancel",
        params: [["orders", tr("Danh sách Order ID, tối đa 100 ID", "List of Order IDs, maximum 100 IDs"), true]],
        response: [{ order: 23501, cancel: 1 }],
    },
    {
        key: "balance",
        label: i18n.global.t('client.90eef613042c'),
        title: i18n.global.t('client.03880dcad41f'),
        description: i18n.global.t('client.8c11d690cf4c'),
        action: "balance",
        params: [],
        response: { balance: "100.84292", currency: "USD" },
    },
    {
        key: "refill",
        label: i18n.global.t('client.6fdc396b8ce5'),
        title: i18n.global.t('client.b1019add86f1'),
        description: i18n.global.t('client.3da48cea3194'),
        action: "refill",
        params: [["order", tr("Order ID", "Order ID"), true]],
        response: { refill: "1" },
    },
    {
        key: "multi-refill",
        label: i18n.global.t('client.120a064aa678'),
        title: i18n.global.t('client.213693debbc7'),
        description: i18n.global.t('client.65f7e3885382'),
        action: "refill",
        params: [
            ["orders", tr("Danh sách Order ID, phân cách bằng dấu phẩy", "List of Order IDs, comma-separated"), true],
        ],
        response: [{ order: 23501, refill: 1 }],
    },
    {
        key: "refill-status",
        label: i18n.global.t('client.4bb4c8153195'),
        title: i18n.global.t('client.07c5c9faf0c2'),
        description: i18n.global.t('client.9bb7879692e3'),
        action: "refill_status",
        params: [["refill", tr("Refill ID", "Refill ID"), true]],
        response: { status: "Completed" },
    },
    {
        key: "multi-refill-status",
        label: i18n.global.t('client.8dd4a2e03b5d'),
        title: i18n.global.t('client.e47590081ca3'),
        description: i18n.global.t('client.a0ea21b854bb'),
        action: "refill_status",
        params: [
            ["refills", tr("Danh sách Refill ID, phân cách bằng dấu phẩy", "List of Refill IDs, comma-separated"), true],
        ],
        response: [{ refill: 1, status: "Completed" }],
    },
]);

const currentMethod = computed(
    () => methods.value.find((item) => item.key === activeMethod.value) || methods.value[0],
);
const allParams = computed(() => [
    ["key", tr("API key của tài khoản", "Account API Key"), true],
    ["action", tr('Giá trị "', 'Value "') + currentMethod.value.action + '"', true],
    ...currentMethod.value.params,
]);
const responseCode = computed(() =>
    JSON.stringify(currentMethod.value.response, null, 2),
);
const requestBody = computed(() => {
    const data = {
        key: key.value || "YOUR_API_KEY",
        action: currentMethod.value.action,
    };
    currentMethod.value.params.forEach(([name]) => {
        const samples = {
            service: 1,
            link: "https://example.com/post",
            quantity: 1000,
            order: 23501,
            orders: "23501,23502",
            refill: 1,
            refills: "1,2",
            comments: "Great post!",
            keywords: "marketing,social",
        };
        data[name] = samples[name] ?? "value";
    });
    return data;
});
const curlCode = computed(() => {
    const fields = Object.entries(requestBody.value)
        .map(([name, value]) => `  -d '${name}=${value}'`)
        .join(" \\\n");
    return `curl -X POST '${props.apiUrl}' \\\n${fields}`;
});
const whitelistIps = computed(() =>
    whitelist.value
        .split(/\r?\n/)
        .map((ip) => ip.trim())
        .filter(Boolean),
);
const currentIpAllowed = computed(
    () =>
        !whitelistIps.value.length ||
        whitelistIps.value.includes(props.currentIp),
);

const copy = async (value, label = tr("Nội dung", "Content")) => {
    await navigator.clipboard.writeText(value || "");
    message.success(isEn.value ? `Copied ${label}` : `Đã sao chép ${label}`);
};
const regenerateKey = () => {
    Modal.confirm({
        title: key.value ? i18n.global.t('client.6500fc8ffa6d') : i18n.global.t('client.d4c381243daa'),
        content: key.value
            ? i18n.global.t('client.1a66ded0cd38')
            : i18n.global.t('client.cb6c90a6dc0f'),
        okText: i18n.global.t('client.d53daf2f4654'),
        cancelText: i18n.global.t('client.34ca764caf22'),
        async onOk() {
            regenerating.value = true;
            try {
                const { data } = await window.axios.post(
                    i18n.global.t('client.e755c4dea6bb'),
                );
                key.value = data.api_key;
                showKey.value = true;
                message.success(data.message || i18n.global.t('client.8309a401304e'));
            } finally {
                regenerating.value = false;
            }
        },
    });
};
const saveWhitelist = async () => {
    savingWhitelist.value = true;
    try {
        const { data } = await window.axios.post("/client/api/save-whitelist", {
            api_whitelist: whitelist.value,
        });
        message.success(data.message || i18n.global.t('client.f81b8dc4290d'));
    } catch (error) {
        message.error(
            error.response?.data?.message || i18n.global.t('client.4ccf63844ff5'),
        );
    } finally {
        savingWhitelist.value = false;
    }
};
const addCurrentIp = () => {
    if (!whitelistIps.value.includes(props.currentIp))
        whitelist.value = [...whitelistIps.value, props.currentIp].join("\n");
};
</script>

<template>
    <Head :title="activeApiTab === 'product' ? tr('Tài liệu API Mua Sản Phẩm', 'Product API Documentation') : $t('client.a186ba5e76db')" />
    <AppShell>
        <main class="api-page">
            <!-- ============================================== -->
            <!-- TAB 1: PRODUCT API (Image Reference Design)   -->
            <!-- ============================================== -->
            <template v-if="activeApiTab === 'product'">
                <!-- Header -->
                <div class="prod-doc-header">
                    <span class="prod-badge-tag">PRODUCT</span>
                    <h1 class="prod-doc-title">{{ tr('TÀI LIỆU API MUA SẢN PHẨM', 'PRODUCT API DOCUMENTATION') }}</h1>
                </div>

                <!-- 4 Config Cards -->
                <section class="prod-config-grid">
                    <!-- Card 1: API Endpoint URL -->
                    <div class="prod-config-card">
                        <span class="prod-card-lbl">API ENDPOINT URL</span>
                        <div class="prod-card-val-row">
                            <span class="prod-url-val" :title="effectiveProductApiUrl">{{ effectiveProductApiUrl }}</span>
                        </div>
                        <button type="button" class="prod-card-action-btn" @click="copy(effectiveProductApiUrl, 'API Endpoint URL')">
                            <CopyOutlined />
                            <span>{{ tr('Sao chép URL', 'Copy URL') }}</span>
                        </button>
                    </div>

                    <!-- Card 2: API Token Key -->
                    <div class="prod-config-card">
                        <span class="prod-card-lbl">API TOKEN KEY</span>
                        <div class="prod-card-val-row">
                            <span class="prod-key-masked">{{ showKey ? key : (key ? '••••••••••••••••••••••••' : tr('Chưa có API key', 'No API key generated')) }}</span>
                        </div>
                        <div class="prod-key-action-bar">
                            <button type="button" class="prod-pill-btn" @click="showKey = !showKey">
                                <EyeInvisibleOutlined v-if="showKey" />
                                <EyeOutlined v-else />
                                <span>{{ showKey ? tr('Ẩn', 'Hide') : tr('Hiện', 'Show') }}</span>
                            </button>
                            <button type="button" class="prod-icon-sq-btn" :title="tr('Sao chép API key', 'Copy API Key')" @click="copy(key, 'API Key')">
                                <CopyOutlined />
                            </button>
                            <button type="button" class="prod-icon-sq-btn is-reload" :title="tr('Tạo lại API key', 'Regenerate API Key')" :disabled="regenerating" @click="regenerateKey">
                                <ReloadOutlined :spin="regenerating" />
                            </button>
                        </div>
                    </div>

                    <!-- Card 3: HTTP Request Method -->
                    <div class="prod-config-card">
                        <span class="prod-card-lbl">HTTP REQUEST METHOD</span>
                        <div class="prod-card-val-row">
                            <span class="prod-badge-method">GET / POST</span>
                        </div>
                        <span class="prod-card-sub">{{ tr('Hỗ trợ cả hai giao thức nhận tin', 'Supports both GET and POST protocols') }}</span>
                    </div>

                    <!-- Card 4: Response Format -->
                    <div class="prod-config-card">
                        <span class="prod-card-lbl">RESPONSE FORMAT</span>
                        <div class="prod-card-val-row">
                            <span class="prod-badge-format">JSON</span>
                        </div>
                        <span class="prod-card-sub">{{ tr('Mã hóa ký tự UTF-8', 'UTF-8 Character Encoding') }}</span>
                    </div>
                </section>

                <!-- Main Layout: Sidebar & Content -->
                <section class="prod-main-layout">
                    <!-- Left Sidebar Nav -->
                    <aside class="prod-sidebar">
                        <button
                            v-for="item in productMethods"
                            :key="item.key"
                            type="button"
                            class="prod-sidebar-btn"
                            :class="{ active: activeProductMethod === item.key }"
                            @click="activeProductMethod = item.key"
                        >
                            <component :is="item.icon" class="prod-btn-icon" />
                            <span>{{ item.label }}</span>
                        </button>
                    </aside>

                    <!-- Right Detail Panel -->
                    <article class="prod-detail-panel">
                        <!-- Parameters -->
                        <div class="prod-block">
                            <h3 class="prod-block-title">{{ tr('Tham số yêu cầu', 'Parameters') }}</h3>
                            <div class="prod-table-wrap">
                                <table class="prod-params-table">
                                    <thead>
                                        <tr>
                                            <th>{{ tr('THAM SỐ', 'PARAMETER') }}</th>
                                            <th>{{ tr('KIỂU', 'TYPE') }}</th>
                                            <th>{{ tr('MÔ TẢ', 'DESCRIPTION') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="param in currentProductMethod.params" :key="param.name">
                                            <td>
                                                <code class="prod-param-code">{{ param.name }}</code>
                                            </td>
                                            <td>
                                                <span class="prod-param-type">{{ param.type }}</span>
                                            </td>
                                            <td>
                                                <span class="prod-param-desc">
                                                    {{ param.desc }}
                                                    <span v-if="param.required" class="prod-required-mark">{{ tr('(bắt buộc)', '(required)') }}</span>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Example Response -->
                        <div class="prod-block">
                            <div class="prod-block-head-row">
                                <h3 class="prod-block-title">{{ tr('Ví dụ phản hồi', 'Example Response') }}</h3>
                                <button type="button" class="prod-copy-resp-btn" @click="copy(currentProductResponseCode, 'Example Response')">
                                    <CopyOutlined />
                                    <span>{{ tr('Sao chép Response', 'Copy Response') }}</span>
                                </button>
                            </div>
                            <div class="prod-terminal">
                                <div class="prod-terminal-bar">
                                    <div class="terminal-dots">
                                        <span class="tdot dot-red"></span>
                                        <span class="tdot dot-yellow"></span>
                                        <span class="tdot dot-green"></span>
                                    </div>
                                    <span class="terminal-filename">response.json</span>
                                </div>
                                <pre class="prod-terminal-pre"><code>{{ currentProductResponseCode }}</code></pre>
                            </div>
                        </div>
                    </article>
                </section>
            </template>

            <!-- ============================================== -->
            <!-- TAB 2: SMM V2 API                             -->
            <!-- ============================================== -->
            <template v-else>
            <section class="hero">
                <div class="hero-icon"><ApiOutlined /></div>
                <div>
                    <span class="eyebrow">{{ $t('client.22b420413a6e') }}</span>
                    <h1>{{ $t('client.600bb704820a') }} <em>{{ $t('client.4e6e62781b8e') }}</em></h1>
                    <p>
                        {{ $t('client.d6f06b631016') }}
                    </p>
                </div>
                <div class="hero-status"><span></span> {{ $t('client.5067d4cd3758') }}</div>
            </section>

            <section class="config-grid">
                <a-card :bordered="false" class="panel config-card">
                    <template #title
                        ><KeyOutlined /> {{ $t('client.30aae4215530') }}</template
                    >
                    <div class="config-row">
                        <span>{{ $t('client.327a1bedd384') }}</span>
                        <div>
                            <code>{{ apiUrl }}</code
                            ><a-button
                                type="text"
                                @click="copy(apiUrl, 'API URL')"
                                ><CopyOutlined
                            /></a-button>
                        </div>
                    </div>
                    <div class="config-row">
                        <span>{{ $t('client.3b811abe9b3d') }}</span>
                        <div>
                            <code>1 USD = {{ formattedUsdExchangeRate }} VNĐ</code>
                        </div>
                    </div>
                    <div class="config-row">
                        <span>{{ $t('client.cf678cab87dc') }}</span>
                        <div>
                            <code class="secret">{{
                                showKey
                                    ? key
                                    : key
                                      ? `${key.slice(0, 7)}••••••••••••••••`
                                      : tr("Chưa có API key", "No API key generated")
                            }}</code>
                            <a-button
                                v-if="key"
                                type="text"
                                @click="showKey = !showKey"
                                ><EyeInvisibleOutlined
                                    v-if="showKey" /><EyeOutlined
                                    v-else /></a-button
                            ><a-button
                                v-if="key"
                                type="text"
                                @click="copy(key, 'API key')"
                                ><CopyOutlined
                            /></a-button>
                        </div>
                    </div>
                    <div class="connection-meta">
                        <span><b>{{ $t('client.61ff81c30aa3') }}</b> {{ $t('client.337ba610aa0d') }}</span
                        ><span><b>{{ $t('client.031a4e76f0b3') }}</b> {{ $t('client.6e617e4fc9da') }}</span
                        ><span><b>{{ $t('client.49b71cfc6dba') }}</b> {{ $t('client.77d12b97ba61') }}</span>
                    </div>
                    <a-button
                        type="primary"
                        :loading="regenerating"
                        @click="regenerateKey"
                        ><ReloadOutlined />
                        {{ key ? tr("Tạo lại API key", "Regenerate API key") : tr("Tạo API key", "Generate API key") }}</a-button
                    >
                </a-card>

                <a-card :bordered="false" class="panel security-card">
                    <template #title
                        ><SafetyCertificateOutlined /> {{ $t('client.ed8207c6589c') }}</template
                    >
                    <p>
                        {{ $t('client.121d9029d1e4') }}
                    </p>
                    <a-textarea
                        v-model:value="whitelist"
                        :rows="4"
                        placeholder="192.168.1.100&#10;10.0.0.1"
                    />
                    <div class="ip-status">
                        <div>
                            <small>{{ $t('client.a9f3fc0f29fd') }}</small
                            ><code>{{ currentIp }}</code>
                        </div>
                        <a-tag :color="currentIpAllowed ? 'success' : 'warning'"
                            ><CheckCircleFilled v-if="currentIpAllowed" />
                            {{
                                currentIpAllowed
                                    ? $t('client.795bbc6a61e4')
                                    : tr("Chưa được phép", "Not permitted")
                            }}</a-tag
                        >
                    </div>
                    <div class="security-actions">
                        <a-button @click="addCurrentIp"
                            >{{ $t('client.cc9f6a407e41') }}</a-button
                        ><a-button
                            type="primary"
                            :loading="savingWhitelist"
                            @click="saveWhitelist"
                            >{{ $t('client.c05f72bd8c78') }}</a-button
                        >
                    </div>
                </a-card>
            </section>

            <section class="docs-shell">
                <aside class="method-nav">
                    <div class="nav-title">
                        {{ $t('client.97ff3f4b3848') }} <span>{{ methods.length }}</span>
                    </div>
                    <button
                        v-for="item in methods"
                        :key="item.key"
                        :class="{ active: activeMethod === item.key }"
                        @click="activeMethod = item.key"
                    >
                        <i>{{ $t('client.61ff81c30aa3') }}</i><span>{{ item.label }}</span>
                    </button>
                </aside>
                <article class="method-content">
                    <header>
                        <div>
                            <span class="method-badge">{{ $t('client.61ff81c30aa3') }}</span>
                            <h2>{{ currentMethod.title }}</h2>
                        </div>
                        <p>{{ currentMethod.description }}</p>
                    </header>
                    <div class="endpoint-line">
                        <LockOutlined /><span>{{ $t('client.61ff81c30aa3') }}</span
                        ><code>{{ apiUrl }}</code
                        ><a-button type="text" @click="copy(apiUrl, 'endpoint')"
                            ><CopyOutlined
                        /></a-button>
                    </div>
                    <div class="doc-grid">
                        <section>
                            <h3>{{ $t('client.711dbc77d7fd') }}</h3>
                            <div class="param-table">
                                <div class="param-head">
                                    <span>{{ $t('client.01c607232306') }}</span><span>{{ $t('client.ff368a7a440f') }}</span>
                                </div>
                                <div
                                    v-for="param in allParams"
                                    :key="param[0]"
                                    class="param-row"
                                >
                                    <div>
                                        <code>{{ param[0] }}</code
                                        ><a-tag v-if="param[2]" color="red"
                                            >{{ $t('client.2117c8aadada') }}</a-tag
                                        ><a-tag v-else>{{ $t('client.e301efac8539') }}</a-tag>
                                    </div>
                                    <span>{{ param[1] }}</span>
                                </div>
                            </div>
                        </section>
                        <section class="examples">
                            <div class="code-card">
                                <div>
                                    <span>{{ $t('client.27050b686e84') }}</span
                                    ><button @click="copy(curlCode, 'cURL')">
                                        <CopyOutlined /> {{ $t('client.af74f7c5362a') }}
                                    </button>
                                </div>
                                <pre>{{ curlCode }}</pre>
                            </div>
                            <div class="code-card response">
                                <div>
                                    <span>{{ $t('client.214be48b6453') }}</span
                                    ><button
                                        @click="copy(responseCode, 'response')"
                                    >
                                        <CopyOutlined /> {{ $t('client.af74f7c5362a') }}
                                    </button>
                                </div>
                                <pre>{{ responseCode }}</pre>
                            </div>
                        </section>
                    </div>
                </article>
            </section>
            </template>
        </main>
    </AppShell>
</template>

<style scoped>
.api-page {
    min-height: calc(100vh - 64px);
    padding: 24px;
    background: #f5f7fb;
    color: #172033;
}

/* ── Top Switcher: Product API vs SMM API ── */
.api-top-switcher {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
    background: #ffffff;
    padding: 6px 8px;
    border-radius: 14px;
    border: 1px solid #eef2f6;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    width: fit-content;
}

.api-switch-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 18px;
    border-radius: 10px;
    border: 0;
    background: transparent;
    cursor: pointer;
    transition: all 0.2s ease;
    user-select: none;
}

.api-switch-btn.active {
    background: #4f46e5;
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
}

.switch-badge {
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.switch-badge.prod {
    background: #ccfbf1;
    color: #0f766e;
}

.api-switch-btn.active .switch-badge.prod {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

.switch-badge.smm {
    background: #e0e7ff;
    color: #4338ca;
}

.api-switch-btn.active .switch-badge.smm {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

.switch-text {
    font-size: 13.5px;
    font-weight: 700;
    color: #475569;
}

.api-switch-btn.active .switch-text {
    color: #ffffff;
}

/* ── Product API Header ── */
.prod-doc-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.prod-badge-tag {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    background: #ccfbf1;
    color: #0d9488;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.prod-doc-title {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: 0.5px;
}

/* ── 4 Top Information Cards ── */
.prod-config-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.prod-config-card {
    background: #ffffff;
    border: 1px solid #eef2f6;
    border-radius: 16px;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 120px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
}

.prod-card-lbl {
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #94a3b8;
    text-transform: uppercase;
}

.prod-card-val-row {
    margin: 10px 0;
    min-height: 28px;
    display: flex;
    align-items: center;
}

.prod-url-val {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    font-family: monospace;
}

.prod-card-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    border: 0;
    background: #eff6ff;
    color: #2563eb;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
    width: fit-content;
}

.prod-card-action-btn:hover {
    background: #2563eb;
    color: #ffffff;
}

.prod-key-masked {
    font-size: 15px;
    font-family: monospace;
    font-weight: 700;
    color: #059669;
    letter-spacing: 1.5px;
    word-break: break-all;
}

.prod-key-action-bar {
    display: flex;
    align-items: center;
    gap: 8px;
}

.prod-pill-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 8px;
    border: 0;
    background: #ecfdf5;
    color: #059669;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}

.prod-pill-btn:hover {
    background: #059669;
    color: #ffffff;
}

.prod-icon-sq-btn {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 0;
    background: #f1f5f9;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.18s ease;
}

.prod-icon-sq-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}

.prod-icon-sq-btn.is-reload {
    background: #fef2f2;
    color: #dc2626;
}

.prod-icon-sq-btn.is-reload:hover {
    background: #dc2626;
    color: #ffffff;
}

.prod-badge-method {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 6px;
    background: #fffbeb;
    border: 1px solid #fef3c7;
    color: #d97706;
    font-size: 12px;
    font-weight: 800;
}

.prod-badge-format {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 6px;
    background: #ecfeff;
    border: 1px solid #cffafe;
    color: #0891b2;
    font-size: 12px;
    font-weight: 800;
}

.prod-card-sub {
    font-size: 11.5px;
    color: #94a3b8;
    font-weight: 500;
}

/* ── Main Layout: Sidebar & Content ── */
.prod-main-layout {
    display: grid;
    grid-template-columns: 240px 1fr;
    gap: 24px;
    align-items: start;
}

.prod-sidebar {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.prod-sidebar-btn {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 18px;
    border-radius: 12px;
    border: 0;
    background: #ffffff;
    color: #475569;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    text-align: left;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
}

.prod-sidebar-btn:hover {
    background: #f8fafc;
    color: #1e293b;
    transform: translateX(3px);
}

.prod-sidebar-btn.active {
    background: #4f46e5;
    color: #ffffff;
    box-shadow: 0 8px 20px rgba(79, 70, 229, 0.28);
}

.prod-btn-icon {
    font-size: 17px;
}

.prod-detail-panel {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.prod-block {
    background: #ffffff;
    border: 1px solid #eef2f6;
    border-radius: 16px;
    padding: 22px 24px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
}

.prod-block-head-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}

.prod-block-title {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
}

.prod-block-head-row .prod-block-title {
    margin: 0;
}

.prod-copy-resp-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}

.prod-copy-resp-btn:hover {
    background: #4f46e5;
    border-color: #4f46e5;
    color: #ffffff;
}

.prod-table-wrap {
    overflow-x: auto;
}

.prod-params-table {
    width: 100%;
    border-collapse: collapse;
}

.prod-params-table th {
    text-align: left;
    padding: 10px 14px;
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
    border-bottom: 1px solid #f1f5f9;
    letter-spacing: 0.5px;
}

.prod-params-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f8fafc;
    font-size: 13px;
    vertical-align: middle;
}

.prod-param-code {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 6px;
    background: #fef2f2;
    color: #ef4444;
    font-size: 12px;
    font-weight: 700;
    font-family: monospace;
}

.prod-param-type {
    color: #4f46e5;
    font-weight: 700;
    font-size: 12.5px;
    font-family: monospace;
}

.prod-param-desc {
    color: #334155;
    line-height: 1.45;
}

.prod-required-mark {
    color: #ef4444;
    margin-left: 4px;
    font-size: 11.5px;
}

/* ── Terminal Window ── */
.prod-terminal {
    border-radius: 14px;
    overflow: hidden;
    background: #0f172a;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.18);
}

.prod-terminal-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    background: #1e293b;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.terminal-dots {
    display: flex;
    align-items: center;
    gap: 6px;
}

.tdot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.dot-red {
    background: #ef4444;
}

.dot-yellow {
    background: #f59e0b;
}

.dot-green {
    background: #10b981;
}

.terminal-filename {
    font-size: 11.5px;
    font-family: monospace;
    color: #94a3b8;
}

.prod-terminal-pre {
    margin: 0;
    padding: 20px 22px;
    color: #e2e8f0;
    font-size: 12.5px;
    line-height: 1.6;
    font-family: 'Fira Code', Menlo, Monaco, Consolas, monospace;
    overflow-x: auto;
    max-height: 480px;
}

@media (max-width: 1100px) {
    .prod-config-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .prod-main-layout {
        grid-template-columns: 1fr;
    }

    .prod-sidebar {
        flex-direction: row;
        overflow-x: auto;
    }

    .prod-sidebar-btn {
        white-space: nowrap;
    }
}

@media (max-width: 640px) {
    .prod-config-grid {
        grid-template-columns: 1fr;
    }

    .api-top-switcher {
        flex-direction: column;
        width: 100%;
    }

    .api-switch-btn {
        width: 100%;
        justify-content: center;
    }
}
.hero {
    position: relative;
    display: flex;
    align-items: center;
    gap: 20px;
    overflow: hidden;
    margin-bottom: 22px;
    padding: 30px 34px;
    border-radius: 18px;
    background: linear-gradient(125deg, #111b3d, #173a75 62%, #1462a5);
    color: #fff;
    box-shadow: 0 16px 38px rgba(18, 43, 88, 0.18);
}
.hero:after {
    position: absolute;
    right: -80px;
    width: 320px;
    height: 320px;
    border: 55px solid rgba(255, 255, 255, 0.05);
    border-radius: 50%;
    content: "";
}
.hero-icon {
    display: grid;
    width: 64px;
    height: 64px;
    flex: none;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 17px;
    background: rgba(255, 255, 255, 0.1);
    font-size: 30px;
}
.eyebrow {
    color: #70c2ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.8px;
}
.hero h1 {
    margin: 3px 0 5px;
    color: #fff;
    font-size: 30px;
}
.hero h1 em {
    color: #79d0ff;
    font-size: 15px;
    font-style: normal;
}
.hero p {
    margin: 0;
    color: #cbd8ee;
}
.hero-status {
    z-index: 1;
    margin-left: auto;
    padding: 9px 14px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 30px;
    background: rgba(0, 0, 0, 0.12);
    font-size: 12px;
    white-space: nowrap;
}
.hero-status span {
    display: inline-block;
    width: 8px;
    height: 8px;
    margin-right: 7px;
    border-radius: 50%;
    background: #46e39b;
    box-shadow: 0 0 0 5px rgba(70, 227, 155, 0.12);
}
.config-grid {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    gap: 20px;
    margin-bottom: 22px;
}
.panel {
    border-radius: 15px;
    box-shadow: 0 7px 24px rgba(23, 42, 79, 0.06);
}
.panel :deep(.ant-card-head-title) {
    display: flex;
    align-items: center;
    gap: 9px;
    font-weight: 750;
}
.config-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 12px 0;
    border-bottom: 1px solid #eef1f5;
}
.config-row > span {
    color: #7b8799;
    font-size: 13px;
}
.config-row > div {
    display: flex;
    align-items: center;
    min-width: 0;
}
.config-row code {
    overflow: hidden;
    color: #235fc7;
    font-size: 13px;
    text-overflow: ellipsis;
}
.config-row .secret {
    color: #d4380d;
}
.connection-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 17px 0;
}
.connection-meta span {
    padding: 6px 9px;
    border-radius: 7px;
    background: #f4f7fb;
    color: #69758a;
    font-size: 11px;
}
.connection-meta b {
    margin-right: 4px;
    color: #245fca;
}
.security-card p {
    margin-top: -2px;
    color: #7b8799;
    font-size: 13px;
}
.ip-status {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 13px 0;
}
.ip-status div {
    display: flex;
    flex-direction: column;
}
.ip-status small {
    color: #8a94a5;
}
.security-actions {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
}
.docs-shell {
    display: grid;
    grid-template-columns: 230px minmax(0, 1fr);
    overflow: hidden;
    border: 1px solid #e6eaf0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 8px 26px rgba(23, 42, 79, 0.06);
}
.method-nav {
    padding: 18px 12px;
    border-right: 1px solid #e8ecf2;
    background: #f9fafc;
}
.nav-title {
    display: flex;
    justify-content: space-between;
    padding: 0 10px 12px;
    color: #8a95a6;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
}
.nav-title span {
    padding: 1px 6px;
    border-radius: 8px;
    background: #e8edf5;
}
.method-nav button {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 10px;
    margin: 3px 0;
    padding: 10px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: #526077;
    cursor: pointer;
    text-align: left;
}
.method-nav button i {
    width: 35px;
    color: #23a36d;
    font-size: 9px;
    font-style: normal;
    font-weight: 800;
}
.method-nav button span {
    font-size: 12px;
    font-weight: 650;
}
.method-nav button:hover {
    background: #edf3ff;
    color: #245fc8;
}
.method-nav button.active {
    background: #e9f1ff;
    color: #1858c4;
    box-shadow: inset 3px 0 #2872e1;
}
.method-content {
    min-width: 0;
    padding: 28px;
}
.method-content header > div {
    display: flex;
    align-items: center;
    gap: 11px;
}
.method-content h2 {
    margin: 0;
    font-size: 23px;
}
.method-content header p {
    margin: 8px 0 20px;
    color: #718096;
}
.method-badge {
    padding: 4px 8px;
    border-radius: 6px;
    background: #e8f8f1;
    color: #16855b;
    font-size: 10px;
    font-weight: 850;
}
.endpoint-line {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 25px;
    padding: 12px 14px;
    border: 1px solid #dfe7f2;
    border-radius: 10px;
    background: #f8faff;
}
.endpoint-line > span {
    color: #16855b;
    font-size: 10px;
    font-weight: 850;
}
.endpoint-line code {
    overflow: hidden;
    color: #2d5ca8;
    text-overflow: ellipsis;
}
.endpoint-line .ant-btn {
    margin-left: auto;
}
.doc-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(330px, 0.9fr);
    gap: 24px;
}
.doc-grid h3 {
    margin: 0 0 12px;
    font-size: 15px;
}
.param-table {
    overflow: hidden;
    border: 1px solid #e5e9ef;
    border-radius: 10px;
}
.param-head,
.param-row {
    display: grid;
    grid-template-columns: 43% 57%;
}
.param-head {
    padding: 9px 13px;
    background: #f6f8fb;
    color: #8994a5;
    font-size: 10px;
    font-weight: 800;
}
.param-row {
    padding: 13px;
    border-top: 1px solid #edf0f4;
    font-size: 12px;
}
.param-row > div {
    display: flex;
    align-items: center;
    gap: 7px;
}
.param-row code {
    color: #1859bf;
    font-weight: 700;
}
.param-row > span {
    color: #667286;
}
.param-row :deep(.ant-tag) {
    font-size: 9px;
}
.examples {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 15px;
}
.code-card {
    overflow: hidden;
    border-radius: 11px;
    background: #111a2f;
    color: #ced8eb;
}
.code-card > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 13px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    color: #8392ae;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.8px;
}
.code-card button {
    border: 0;
    background: none;
    color: #9db0ce;
    cursor: pointer;
}
.code-card pre {
    overflow: auto;
    max-height: 260px;
    margin: 0;
    padding: 16px;
    color: #d6e2f5;
    font:
        11px/1.65 Consolas,
        monospace;
    white-space: pre-wrap;
}
.code-card.response {
    background: #12231f;
}
.code-card.response pre {
    color: #a9e6cd;
}
@media (max-width: 1000px) {
    .config-grid {
        grid-template-columns: 1fr;
    }
    .docs-shell {
        grid-template-columns: 1fr;
    }
    .method-nav {
        display: flex;
        overflow: auto;
        border-right: 0;
        border-bottom: 1px solid #e8ecf2;
    }
    .nav-title {
        display: none;
    }
    .method-nav button {
        width: auto;
        flex: none;
    }
    .doc-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 600px) {
    .api-page {
        padding: 12px;
    }
    .hero {
        align-items: flex-start;
        padding: 22px;
    }
    .hero-icon {
        width: 48px;
        height: 48px;
    }
    .hero h1 {
        font-size: 22px;
    }
    .hero-status {
        display: none;
    }
    .config-row {
        align-items: flex-start;
        flex-direction: column;
        gap: 4px;
    }
    .method-content {
        padding: 18px;
    }
    .param-head,
    .param-row {
        grid-template-columns: 1fr;
    }
    .param-row {
        gap: 7px;
    }
    .doc-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
