<script setup>
import { i18n } from '../../i18n';

import { Head, router, usePage } from "@inertiajs/vue3";
import {
    computed,
    defineComponent,
    onMounted,
    reactive,
    ref,
    watch,
} from "vue";
import AppShell from "../../Layouts/AppShell.vue";
import {
    CalendarOutlined,
    CheckCircleFilled,
    ClockCircleOutlined,
    CloseCircleFilled,
    CopyOutlined,
    CreditCardOutlined,
    FileTextOutlined,
    HistoryOutlined,
    InfoCircleOutlined,
    LinkOutlined,
    NotificationOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    ShoppingCartOutlined,
    ThunderboltOutlined,
    WarningOutlined,
    SearchOutlined,
    ArrowDownOutlined,
    ArrowUpOutlined,
    CloseCircleOutlined,
    RocketOutlined,
} from "@ant-design/icons-vue";
import { message } from "ant-design-vue";

import ServiceAttributeBadges from '../../Components/ServiceAttributeBadges.vue';
const props = defineProps({
    paymentPinRequired: Boolean,
    alertEnabled: Boolean,
    alertContent: String,
    preloadedData: Object,
    displayBalance: String,
    displayTotalDeposit: String,
    displayLevelName: String,
});
const loading = ref(true),
    saving = ref(false),
    confirmOpen = ref(false),
    noticeOpen = ref(false),
    platforms = ref([]),
    categories = ref([]),
    services = ref([]),
    orderMode = ref("one"),
    schedule = ref(false),
    repeat = ref(false),
    scheduleTime = ref(null);
const platformSearch = ref("");
const categorySearch = ref("");
const serviceSearch = ref("");
const VNodes = defineComponent({
    props: {
        vnodes: {
            type: [Object, Array],
            required: true,
        },
    },
    setup: (componentProps) => () => componentProps.vnodes,
});
const inertiaPage = usePage();
const user = computed(() => inertiaPage.props.auth?.user || {});
const telegramUrl = computed(() => inertiaPage.props.announcementTelegramUrl || inertiaPage.props.site?.announcement_telegram_url || null);
const isAnnouncementEnabled = computed(() => {
    const site = inertiaPage.props.site || {};
    if (site.announcement_telegram_enabled !== undefined) {
        return Boolean(site.announcement_telegram_enabled);
    }
    if (inertiaPage.props.announcementTelegramEnabled !== undefined) {
        return Boolean(inertiaPage.props.announcementTelegramEnabled);
    }
    return true;
});
const isAnnouncementVisible = computed(() => isAnnouncementEnabled.value && Boolean(telegramUrl.value));
const telegramEmbedUrl = '/telegram-feed';
const preferences = computed(() => inertiaPage.props.preferences || {});
const currentCurrency = computed(() =>
    (preferences.value.currencies || []).find(
        (item) =>
            Number(item.id) === Number(preferences.value.current_currency),
    ),
);
const form = reactive({
    platform_id: undefined,
    category_id: undefined,
    service: undefined,
    link: "",
    quantity: 1000,
    payment_pin: "",
    repeat_count: 1,
    repeat_interval: 0,
    keywords: "",
    comments: "",
    usernames: "",
    hashtags: "",
    hashtag: "",
    username: "",
    media: "",
    comment_likes_username: "",
    comment_replies_username: "",
    comment_replies_comments: "",
    country: "US",
    device: "1",
    type_of_traffic: "1",
    google_keyword: "",
    referring_url: "",
    subscription_username: "",
    min_posts: 100,
    max_posts: 110,
    posts: 0,
    old_posts: 0,
    delay: 30,
    expiry: "",
    answer_number: undefined,
    groups: "",
    reaction: "",
    minutelive: "",
});
const categoriesForPlatform = computed(() =>
    categories.value.filter(
        (x) => String(x.platform_id) === String(form.platform_id),
    ),
);
const normalizeSearchText = (value) =>
    String(value || "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[đĐ]/g, "d")
        .toLowerCase()
        .trim();
const matchesSearch = (item, queryValue) => {
    const queryText = normalizeSearchText(queryValue);
    if (!queryText) return true;

    return normalizeSearchText(
        `${item?.id || ""} ${item?.custom_id || ""} ${item?.name || ""}`,
    ).includes(queryText);
};
const filteredPlatforms = computed(() =>
    platforms.value.filter((item) => matchesSearch(item, platformSearch.value)),
);
const filteredCategoriesForPlatform = computed(() =>
    categoriesForPlatform.value.filter((item) =>
        matchesSearch(item, categorySearch.value),
    ),
);
const selectedPlatform = computed(() =>
    platforms.value.find((x) => String(x.id) === String(form.platform_id)),
);
const platformLinkExample = computed(() => {
    const name = String(selectedPlatform.value?.name || "").toLowerCase();
    if (/facebook|\bfb\b|meta/.test(name)) return "facebook.com/4";
    if (/instagram|\big\b/.test(name)) return "instagram.com/4";
    if (/tiktok/.test(name)) return "tiktok.com/@4";
    if (/youtube|\byt\b/.test(name)) return "youtube.com/@4";
    if (/telegram/.test(name)) return "t.me/4";
    if (/twitter|\bx\b/.test(name)) return "x.com/4";
    if (/threads/.test(name)) return "threads.net/@4";
    if (/spotify/.test(name)) return "open.spotify.com/4";
    const slug = String(selectedPlatform.value?.slug || "");
    return slug ? `${slug}.com/4` : "platform.com/4";
});
const platformLinkDisplay = computed(() => {
    try {
        const url = new URL(`https://${platformLinkExample.value}`);
        return `${url.hostname.replace(/^www\./, "")}${url.pathname}`;
    } catch {
        return platformLinkExample.value;
    }
});
const selectedCategory = computed(() =>
    categories.value.find((x) => String(x.id) === String(form.category_id)),
);
const servicesForCategory = computed(() =>
    services.value.filter(
        (x) => String(x.category_id) === String(form.category_id),
    ),
);
const filteredServicesForCategory = computed(() =>
    servicesForCategory.value.filter((item) =>
        matchesSearch(item, serviceSearch.value),
    ),
);
const resetPlatformSearch = (open) => {
    if (!open) platformSearch.value = "";
};
const resetCategorySearch = (open) => {
    if (!open) categorySearch.value = "";
};
const resetServiceSearch = (open) => {
    if (!open) serviceSearch.value = "";
};
const service = computed(() =>
    services.value.find((x) => String(x.id) === String(form.service)),
);
const serviceType = computed(() => String(service.value?.type || ""));
const isType = (...types) => types.includes(serviceType.value);
const isPokes = computed(() => serviceType.value.toLowerCase() === 'pokes');
const lineCount = (value) =>
    String(value || "")
        .split(/\r?\n/)
        .filter((line) => line.trim()).length;
const commentCount = computed(() => lineCount(form.comments));
const isReactionType = computed(() =>
    /reaction|cảm xúc/i.test(serviceType.value),
);
const isLiveMinuteType = computed(() =>
    /live.?stream|livestream|livetream/i.test(serviceType.value),
);
const price = computed(() =>
    Number(service.value?.rate_display ?? service.value?.rate ?? 0),
);

const getServiceStartTime = (s) => {
    if (!s) return i18n.global.t('client.spec_na');
    if (s.start_time && !["-", "N/A", "n/a"].includes(String(s.start_time).trim())) {
        return s.start_time.startsWith('≈') ? s.start_time : `≈ ${s.start_time}`;
    }
    const text = `${s.name || ''} | ${s.desc || ''}`;
    const m = text.match(/(?:Start|Bắt\s*đầu)\s*:\s*([^|,()\[\]<>\r\n]+)/i);
    if (m && m[1]) {
        const cleaned = m[1].replace(/[\p{Emoji}\u200d]+/gu, '').trim();
        return `≈ ${cleaned || m[1].trim()}`;
    }
    return `≈ 0 - 15 ${i18n.global.locale.value === 'en' ? 'mins' : 'phút'}`;
};

const extractSourceSpeed = (s) => {
    if (!s) return null;
    const text = `${s.name || ''} | ${s.desc || ''}`;

    // 1. Explicit Speed
    let m = text.match(/(?:Speed|Tốc\s*độ)\s*:\s*([^|,()\[\]<>\r\n]+)/i);
    if (m && m[1]) {
        const val = m[1].replace(/[\p{Emoji}\u200d]+/gu, '').trim();
        if (val && !['n/a', '-', '--', 'none', 'unknown'].includes(val.toLowerCase())) {
            return val;
        }
    }
    // 2. Standalone tokens: 1-5K/D, 100K/D, etc.
    m = text.match(/\b(?:Up\s*to\s*)?(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?\s*[KkMm]?\s*\/\s*(?:D|Days?|H|Hours?|Ngày|Giờ))\b/i);
    if (m && m[1]) {
        return m[1].trim();
    }
    // 3. Day 10K, Days 50K
    m = text.match(/\b(?:Day|Days|Ngày)\s*(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?\s*[KkMm]?)\b/i);
    if (m && m[1]) {
        return `${m[1].trim()}/D`;
    }
    return null;
};

const getServiceSpeed = (s) => {
    if (!s) return i18n.global.t('client.spec_na');
    const formatSpeed = (v) => {
        if (!v) return v;
        const str = String(v).replace(/\/(?:Ngày|ngày|Day|day|Days)\b/gi, '/D');
        return str.startsWith('≈') ? str : `≈ ${str}`;
    };

    // 1. Lấy trực tiếp từ backend (đã lấy chuẩn từ API web mẹ hoặc tính theo đơn hàng thực tế)
    if (s.delivery_speed && !["-", "N/A", "n/a"].includes(String(s.delivery_speed).trim())) {
        return formatSpeed(s.delivery_speed);
    }
    // 2. Dự phòng: bóc tách từ thông tin dịch vụ nếu backend chưa kịp trả
    const sourceSpeed = extractSourceSpeed(s);
    if (sourceSpeed) {
        return formatSpeed(sourceSpeed);
    }
    return i18n.global.t('client.spec_na');
};
const linkItems = computed(() =>
    String(form.link || "")
        .split(/\r?\n/)
        .map((link) => link.trim())
        .filter(Boolean),
);
const linkCount = computed(() =>
    orderMode.value === "many"
        ? linkItems.value.length
        : String(form.link || "").trim()
          ? 1
          : 0,
);
const totalPerLink = computed(() =>
    service.value && form.quantity
        ? service.value.pricing_type === "per_unit"
            ? price.value * Number(form.quantity)
            : (price.value * Number(form.quantity)) / 1000
        : 0,
);
const total = computed(
    () => totalPerLink.value * Math.max(1, linkCount.value),
);
const balanceNumber = computed(() => {
    const rate = Number(currentCurrency.value?.rate_to_vnd || 1);
    return Number(user.value.balance || 0) / (rate > 0 ? rate : 1);
});
const remainingBalance = computed(() =>
    Math.max(0, balanceNumber.value - total.value),
);
const money = (value) => {
    const currency = currentCurrency.value;
    const amount = Number(value || 0);
    if (!currency) return amount.toLocaleString("vi-VN");
    const decimals = Number(
        currency.decimal_places ?? (currency.code === "VND" ? 0 : 2),
    );
    const formatted = amount.toLocaleString(
        currency.code === "VND" ? "vi-VN" : "en-US",
        {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        },
    );
    return `${currency.symbol_left || ""}${formatted}${currency.symbol_right || ""}`;
};
const copyServiceId = () => {
    const val = String(service.value?.custom_id || service.value?.id || '');
    if (!val) return;
    navigator.clipboard?.writeText(val);
    message.success(i18n.global.t('client.spec_copied') + ' #' + val);
};
const iconFallback = (x) => x?.name?.charAt(0)?.toUpperCase() || "?";
watch(
    () => form.platform_id,
    () => {
        const first = categories.value.find(
            (x) => String(x.platform_id) === String(form.platform_id),
        );
        form.category_id = first?.id;
        form.service = undefined;
    },
);
watch(
    () => form.category_id,
    () => {
        const first = services.value.find(
            (x) => String(x.category_id) === String(form.category_id),
        );
        form.service = first?.id;
    },
);
watch(service, (s) => {
    if (s) form.quantity = Math.max(Number(s.min || 1), 1000);
});
watch(
    () => form.comments,
    (comments) => {
        if (isType("Custom Comments", "Custom Comments Package")) {
            const count = lineCount(comments);
            if (count) form.quantity = count;
        }
    },
);
const platformSlug = (value) => String(value || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');onMounted(async () => {
    try {
        let data = props.preloadedData;
        if (!data?.platforms) {
            const response = await window.axios.get("/client/order/data");
            data =
                response.data.preloadedData ||
                response.data.data?.preloadedData ||
                response.data;
        }
        platforms.value = data?.platforms || [];
        categories.value = data?.categories || [];
        services.value = data?.services || [];
        const urlParams = new URLSearchParams(window.location.search);
        const requestedServiceId = urlParams.get("service_id");
        const requestedCatId = urlParams.get("category_id");
        if (requestedServiceId) {
            quickSelect(requestedServiceId);
        } else if (requestedCatId) {
            const cat = categories.value.find((c) => String(c.id) === String(requestedCatId));
            if (cat) {
                form.platform_id = cat.platform_id;
                setTimeout(() => {
                    form.category_id = cat.id;
                });
            }
        } else if (!form.platform_id && platforms.value.length) {
            const requestedPlatform = urlParams.get("platform");
            const selectedPlatform = platforms.value.find((item) => platformSlug(item.name) === requestedPlatform);
            form.platform_id = selectedPlatform?.id || platforms.value[0].id;
        }
    } finally {
        loading.value = false;
    }
});

watch(() => inertiaPage.url, (newUrl) => {
    if (!newUrl || !categories.value.length) return;
    const searchPart = newUrl.includes('?') ? newUrl.split('?')[1] : '';
    const params = new URLSearchParams(searchPart);
    const catId = params.get('category_id');
    if (catId && String(form.category_id) !== String(catId)) {
        const cat = categories.value.find((c) => String(c.id) === String(catId));
        if (cat) {
            form.platform_id = cat.platform_id;
            setTimeout(() => {
                form.category_id = cat.id;
            });
        }
    }
});
const quickSelect = (id) => {
    const s = services.value.find((x) => String(x.id) === String(id));
    if (!s) return;
    form.platform_id = s.platform_id;
    setTimeout(() => {
        form.category_id = s.category_id;
        setTimeout(() => (form.service = s.id));
    });
};
const paste = async () => {
    try {
        form.link = await navigator.clipboard.readText();
    } catch {}
};
const submit = () => {
    confirmOpen.value = true;
};
const placeOrder = async () => {
    saving.value = true;
    let completed = 0;
    try {
        const links =
            orderMode.value === "many"
                ? linkItems.value
                : [String(form.link || "").trim()].filter(Boolean);

        if (!links.length) {
            message.error(i18n.global.t('client.fb44826024f8'));
            return;
        }
        if (isPokes.value && !links.every((value) => /(?:^|[;\s])c_user\s*=\s*[^;\s]+/i.test(value))) {
            message.error('Cookie export chưa đúng định dạng hoặc thiếu c_user.');
            return;
        }

        for (const link of links) {
            const response = await window.axios.post("/client/order/store", {
                ...form,
                link,
                schedule_time:
                    schedule.value && scheduleTime.value
                        ? scheduleTime.value.format("YYYY-MM-DD HH:mm:ss")
                        : null,
                is_repeat: repeat.value ? 1 : 0,
            });
            const data = response.data || {};
            if (data.status !== "success") {
                throw new Error(
                    data.message || `Không thể đặt đơn cho link: ${link}`,
                );
            }
            completed += 1;
        }

        confirmOpen.value = false;
        message.success(
            links.length > 1
                ? `Đã đặt thành công ${links.length} đơn hàng.`
                : i18n.global.t('client.5ed36c3ac1d3'),
        );
        form.link = "";
        router.reload({
            only: ["displayBalance", "displayTotalDeposit", "preloadedData"],
            preserveScroll: true,
        });
    } catch (error) {
        const data = error.response?.data;
        const validation = data?.errors
            ? Object.values(data.errors).flat()[0]
            : null;
        const reason = validation || data?.message || error.message;
        message.error(
            completed
                ? `Đã đặt ${completed} đơn. Dừng lại vì: ${reason}`
                : reason || i18n.global.t('client.95b9251dec87'),
        );
    } finally {
        saving.value = false;
    }
};</script>

<template>
    <Head :title="$t('client.0feb4d112af9')" /><AppShell>
        <div class="order-page-header">
            <div class="order-page-header__left">
                <h1 class="order-page-title">{{ $t('client.c59c94e09696') || 'Đặt hàng mới' }}</h1>
            </div>
            <div class="order-page-header__right">
                <a-button class="notice-guide-btn" @click="noticeOpen = true">
                    <SafetyCertificateOutlined />
                    <span>{{ $t('client.90156e7e8b6e') || 'Lưu ý khi đặt đơn' }}</span>
                </a-button>
            </div>
        </div>

        <section
            v-if="alertEnabled && alertContent"
            class="order-notification"
        >
            <div class="notification-icon">
                <NotificationOutlined />
            </div>
            <div class="notification-content">
                <div class="notification-title">
                    <NotificationOutlined />
                    <span>{{ $t('client.5d6af377c23a') }}</span>
                </div>
                <div class="notification-prose" v-html="alertContent"></div>
            </div>
        </section>
        <a-row :gutter="22" align="top">
            <a-col :xs="24" :xl="17"
                ><a-card :bordered="false" class="order-card">
                    <a-spin :spinning="loading" tip="Đang tải dịch vụ..."
                        ><a-form
                            layout="vertical"
                            :model="form"
                            @finish="submit"
                        >

                            <a-form-item :label="$t('client.b6f48c3bf384')"
                                ><a-select
                                    class="service-form-select"
                                    size="large"
                                    show-search
                                    allow-clear
                                    :placeholder="$t('client.53539c230bef')"
                                    option-filter-prop="title"
                                     @change="quickSelect"
                                     >
                                     <a-select-option
                                        v-for="x in services"
                                        :key="x.id"
                                        :value="x.id"
                                        :title="`${x.id} ${x.name}`"
                                        >
                                            <div class="service-item-card">
                                                <div class="service-item-card__header">
                                                    <a-avatar v-if="x.icon" :size="22" :src="x.icon">{{ iconFallback(x) }}</a-avatar>
                                                    <a-tag color="blue" class="service-id-tag">#{{ x.custom_id || x.id }}</a-tag>
                                                    <span class="service-item-card__title">{{ x.name }}</span>
                                                </div>
                                                <div class="service-item-card__meta">
                                                    <span class="service-price-pill">{{ money(x.rate_display ?? x.rate) }}</span>
                                                    <ServiceAttributeBadges :attributes="x.attributes" />
                                                </div>
                                            </div>
                                    </a-select-option>
                                    </a-select>
                                <div class="helper">
                                    {{ $t('client.53539c230bef') }}
                                </div></a-form-item
                            >
                            <a-row :gutter="16"
                                ><a-col :xs="24" :md="12"
                                    ><a-form-item
                                        :label="$t('client.4676be0dabe4')"
                                        name="platform_id"
                                        :rules="[
                                            {
                                                required: true,
                                                message: 'Chọn nền tảng',
                                            },
                                        ]"
                                        ><a-select
                                            v-model:value="form.platform_id"
                                            size="large"
                                            :virtual="false"
                                            popup-class-name="order-searchable-select-popup"
                                            :placeholder="$t('client.2fa6b36a63cf')"
                                            not-found-content="Không tìm thấy nền tảng"
                                            @dropdown-visible-change="resetPlatformSearch"
                                            ><template #dropdownRender="{ menuNode: menu }">
                                                <div
                                                    class="select-dropdown-search"
                                                    @mousedown.stop
                                                    @click.stop
                                                >
                                                    <a-input
                                                        v-model:value="platformSearch"
                                                        allow-clear
                                                        autofocus
                                                        :placeholder="$t('client.f60103e8ca4e')"
                                                    >
                                                        <template #prefix><SearchOutlined /></template>
                                                    </a-input>
                                                </div>
                                                <VNodes :vnodes="menu" />
                                            </template><template #labelRender
                                             ><span class="selected-option"
                                              ><a-avatar
                                                        :size="22"
                                                        :src="
                                                            selectedPlatform?.icon
                                                        "
                                                        >{{
                                                            iconFallback(
                                                                selectedPlatform ||
                                                                    {},
                                                            )
                                                        }}</a-avatar
                                                    ><span>{{
                                                        selectedPlatform?.name
                                                    }}</span></span
                                                ></template
                                            ><a-select-option
                                                v-for="x in filteredPlatforms"
                                                :key="x.id"
                                                :value="x.id"
                                                :title="x.name"
                                                 ><span class="option-row"
                                                     ><a-avatar
                                                        :size="24"
                                                        :src="x.icon"
                                                        >{{
                                                            iconFallback(x)
                                                        }}</a-avatar
                                                    >{{ x.name }}</span
                                                ></a-select-option
                                            ></a-select
                                        ></a-form-item
                                    ></a-col
                                ><a-col :xs="24" :md="12"
                                    ><a-form-item
                                        :label="$t('client.f581d15adc20')"
                                        name="category_id"
                                        :rules="[
                                            {
                                                required: true,
                                                message: 'Chọn phân loại',
                                            },
                                        ]"
                                        ><a-select
                                            v-model:value="form.category_id"
                                            size="large"
                                            :virtual="false"
                                            :disabled="!form.platform_id"
                                            popup-class-name="order-searchable-select-popup"
                                            :placeholder="$t('client.9116abee86c1')"
                                            not-found-content="Không tìm thấy phân loại"
                                            @dropdown-visible-change="resetCategorySearch"
                                            ><template #dropdownRender="{ menuNode: menu }">
                                                <div
                                                    class="select-dropdown-search"
                                                    @mousedown.stop
                                                    @click.stop
                                                >
                                                    <a-input
                                                        v-model:value="categorySearch"
                                                        allow-clear
                                                        autofocus
                                                        :placeholder="$t('client.9ea355982109')"
                                                    >
                                                        <template #prefix><SearchOutlined /></template>
                                                    </a-input>
                                                </div>
                                                <VNodes :vnodes="menu" />
                                            </template><template #labelRender
                                                ><span class="selected-option"
                                              ><a-avatar
                                                        :size="22"
                                                        :src="
                                                            selectedCategory?.icon ||
                                                            selectedPlatform?.icon
                                                        "
                                                        >{{
                                                            iconFallback(
                                                                selectedCategory ||
                                                                    selectedPlatform ||
                                                                    {},
                                                            )
                                                        }}</a-avatar
                                                    ><span>{{
                                                        selectedCategory?.name
                                                    }}</span></span
                                                ></template
                                            ><a-select-option
                                                v-for="x in filteredCategoriesForPlatform"
                                                :key="x.id"
                                                :value="x.id"
                                                :title="x.name"
                                                ><span class="option-row"
                                                    ><a-avatar
                                                        :size="24"
                                                        :src="x.icon || selectedPlatform?.icon"
                                                        >{{
                                                            iconFallback(x)
                                                        }}</a-avatar
                                                    >{{ x.name }}</span
                                                ></a-select-option
                                            ></a-select
                                        ></a-form-item
                                    ></a-col
                                ></a-row
                            >
                            <a-form-item
                                :label="$t('client.2c50939960ad')"
                                name="service"
                                :rules="[
                                    { required: true, message: 'Chọn dịch vụ' },
                                ]"
                                ><a-select
                                    v-model:value="form.service"
                                    class="service-form-select"
                                    size="large"
                                    :virtual="false"
                                    popup-class-name="service-select-popup order-searchable-select-popup"
                                    :list-height="420"
                                    :disabled="!form.category_id"
                                    :placeholder="$t('client.c30e899652fd')"
                                    not-found-content="Không tìm thấy dịch vụ"
                                    @dropdown-visible-change="resetServiceSearch"
                                    ><template #dropdownRender="{ menuNode: menu }">
                                        <div
                                            class="select-dropdown-search"
                                            @mousedown.stop
                                            @click.stop
                                        >
                                            <a-input
                                                v-model:value="serviceSearch"
                                                allow-clear
                                                autofocus
                                                :placeholder="$t('client.74d590932836')"
                                            >
                                                <template #prefix><SearchOutlined /></template>
                                            </a-input>
                                        </div>
                                        <VNodes :vnodes="menu" />
                                    </template><template #labelRender>
                                        <div v-if="service" class="service-item-card service-item-card--selected">
                                            <div class="service-item-card__header">
                                                <a-avatar
                                                    :size="22"
                                                    :src="service?.icon || selectedPlatform?.icon"
                                                    class="service-avatar"
                                                >{{ iconFallback(selectedPlatform || {}) }}</a-avatar>
                                                <a-tag color="blue" class="service-id-tag">#{{ service?.custom_id || service?.id }}</a-tag>
                                                <span class="service-item-card__title">{{ service?.name }}</span>
                                            </div>
                                            <div class="service-item-card__meta">
                                                <span class="service-price-pill">{{ money(service.rate_display ?? service.rate) }}</span>
                                                <ServiceAttributeBadges :attributes="service?.attributes" />
                                            </div>
                                        </div>
                                    </template>
                                    <a-select-option
                                        v-for="x in filteredServicesForCategory"
                                        :key="x.id"
                                        :value="x.id"
                                        :title="`${x.id} ${x.name}`"
                                    >
                                        <div class="service-item-card">
                                            <div class="service-item-card__header">
                                                <a-avatar
                                                    :size="22"
                                                    :src="x.icon || selectedPlatform?.icon"
                                                    class="service-avatar"
                                                >{{ iconFallback(x) }}</a-avatar>
                                                <a-tag color="blue" class="service-id-tag">#{{ x.custom_id || x.id }}</a-tag>
                                                <span class="service-item-card__title">{{ x.name }}</span>
                                            </div>
                                            <div class="service-item-card__meta">
                                                <span class="service-price-pill">{{ money(x.rate_display ?? x.rate) }}</span>
                                                <ServiceAttributeBadges :attributes="x.attributes" />
                                            </div>
                                        </div>
                                    </a-select-option>
                                </a-select>
                                 </a-form-item>
                            <div v-if="service" class="status-grid">
                                <div>
                                    <span class="status-icon green"
                                        ><CheckCircleFilled /></span
                                    ><small>{{ $t('client.95e407b19dac') }}</small
                                    ><b class="green-text">{{ $t('client.ad939f04503d') }}</b>
                                </div>
                                <div>
                                    <span class="status-icon blue"
                                        ><ClockCircleOutlined /></span
                                    ><small>{{ $t('client.d661b0dcfea2') }}</small
                                    ><b>{{
                                        service.average_time &&
                                        !["-", "N/A", "n/a"].includes(
                                            String(service.average_time).trim(),
                                        )
                                            ? service.average_time
                                            : $t('client.1a567dab5f04')
                                    }}</b>
                                </div>
                                <div>
                                    <span
                                        class="status-icon"
                                        :class="
                                            service.cancel ? 'green' : 'red'
                                        "
                                        ><CheckCircleFilled
                                            v-if="
                                                service.cancel
                                            " /><CloseCircleFilled
                                            v-else /></span
                                    ><small>{{ $t('client.60eb18cc5313') }}</small
                                    ><b
                                        :class="
                                            service.cancel
                                                ? 'green-text'
                                                : 'red-text'
                                        "
                                        >{{
                                            service.cancel ? $t('client.82f3e4e6c65e') : $t('client.3b4a527f1d19')
                                        }}</b
                                    >
                                </div>
                                <div>
                                    <span
                                        class="status-icon"
                                        :class="
                                            service.refill ? 'green' : 'red'
                                        "
                                        ><CheckCircleFilled
                                            v-if="
                                                service.refill
                                            " /><CloseCircleFilled
                                            v-else /></span
                                    ><small>{{ $t('client.0b6ca2668548') }}</small
                                    ><b
                                        :class="
                                            service.refill
                                                ? 'green-text'
                                                : 'red-text'
                                        "
                                        >{{
                                            service.refill ? $t('client.82f3e4e6c65e') : $t('client.3b4a527f1d19')
                                        }}</b
                                    >
                                </div>
                            </div>
                            <div
                                v-if="service?.desc"
                                class="service-description"
                                v-html="service.desc"
                            ></div>
                            <div class="field-head">
                                <b>{{ isPokes ? 'Cookie export' : $t('client.d3bfc8122f12') }}</b
                                ><span
                                    >{{ $t('client.8623278c8e6b') }}
                                    <a-switch
                                        v-model:checked="orderMode"
                                        checked-value="many"
                                        un-checked-value="one"
                                        size="small"
                                /></span>
                            </div>
                            <a-form-item
                                name="link"
                                :rules="[
                                    {
                                        required: true,
                                        message: 'Nhập liên kết',
                                    },
                                ]"
                                ><a-input
                                    v-if="orderMode === 'one'"
                                    v-model:value="form.link"
                                    size="large"
                                    :placeholder="isPokes ? 'Dán Cookie export tại đây (không kèm thông tin nhạy cảm khác)' : $t('client.39b1946ad016')"
                                    ><template #suffix
                                        ><a-button type="text" @click="paste"
                                            ><CopyOutlined /> {{ $t('client.9d6862c6c260') }}</a-button
                                        ></template
                                    ></a-input
                                ><a-textarea
                                    v-else
                                    v-model:value="form.link"
                                    :rows="4"
                                    :placeholder="$t('client.d5afa0381e80')"
                            /></a-form-item>
                            <a-form-item
                                :label="$t('client.35d3f8b6760e')"
                                name="quantity"
                                :rules="[
                                    {
                                        required: true,
                                        message: 'Nhập số lượng',
                                    },
                                ]"
                                ><a-input-number
                                    v-model:value="form.quantity"
                                    size="large"
                                    style="width: 100%"
                                    :disabled="isType('Custom Comments', 'Custom Comments Package')"
                                    :min="Number(service?.min || 1)"
                                    :max="Number(service?.max || 999999999)"
                                />
                                <div v-if="service" class="helper">
                                    {{ $t('client.8a359c8d085a') }}
                                    {{
                                        Number(service.min).toLocaleString(
                                            "vi-VN",
                                        )
                                    }}
                                    {{ $t('client.ffc395010e2f') }}
                                    {{
                                        Number(service.max).toLocaleString(
                                            "vi-VN",
                                        )
                                    }}
                                </div></a-form-item
                            >
                            <div class="dynamic-fields">
                                <a-form-item
                                    v-if="isType('SEO')"
                                    :label="$t('client.221a41355a55')"
                                    name="keywords"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập keywords',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="form.keywords"
                                        size="large"
                                        :placeholder="$t('client.80a1bf67a513')"
                                    />
                                </a-form-item>

                                <a-form-item
                                    v-if="
                                        isType(
                                            'Custom Comments',
                                            'Custom Comments Package',
                                        )
                                    "
                                    :label="$t('client.1eb61891e672')"
                                    name="comments"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập bình luận',
                                        },
                                    ]"
                                >
                                    <a-textarea
                                        v-model:value="form.comments"
                                        :rows="6"
                                        :placeholder="$t('client.cb31e5308ef6')"
                                    />
                                    <div class="helper">
                                        {{ $t('client.eebe31aab954') }}
                                        <b>{{ commentCount }}</b> {{ $t('client.f6da93b2a36a') }}
                                    </div>
                                </a-form-item>

                                <a-form-item
                                    v-if="
                                        isType(
                                            'Mentions with Hashtags',
                                            'Mentions Custom List',
                                        )
                                    "
                                    :label="$t('client.54b8decb9ee8')"
                                    name="usernames"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập usernames',
                                        },
                                    ]"
                                >
                                    <a-textarea
                                        v-model:value="form.usernames"
                                        :rows="4"
                                        :placeholder="$t('client.ae43c01f0e08')"
                                    />
                                </a-form-item>
                                <a-form-item
                                    v-if="isType('Mentions with Hashtags')"
                                    :label="$t('client.5bd84784a8f6')"
                                    name="hashtags"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập hashtags',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="form.hashtags"
                                        size="large"
                                        :placeholder="$t('client.ef019329d06c')"
                                    />
                                </a-form-item>
                                <a-form-item
                                    v-if="isType('Mentions Hashtag')"
                                    :label="$t('client.2e3ebf747ff8')"
                                    name="hashtag"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập hashtag',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="form.hashtag"
                                        size="large"
                                        :placeholder="$t('client.a94a8fe5ccb1')"
                                    />
                                </a-form-item>
                                <a-form-item
                                    v-if="isType('Mentions User Followers')"
                                    :label="$t('client.84c29015de33')"
                                    name="username"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập username',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="form.username"
                                        size="large"
                                        :placeholder="$t('client.a94a8fe5ccb1')"
                                    />
                                </a-form-item>
                                <a-form-item
                                    v-if="isType('Mentions Media Likers')"
                                    :label="$t('client.89d43962ff02')"
                                    name="media"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập Media URL',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="form.media"
                                        size="large"
                                        :placeholder="$t('client.6e1f1c07de29')"
                                    />
                                </a-form-item>
                                <a-form-item
                                    v-if="isType('Comment Likes')"
                                    :label="$t('client.b6e15b445de5')"
                                    name="comment_likes_username"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập username',
                                        },
                                    ]"
                                >
                                    <a-input
                                        v-model:value="
                                            form.comment_likes_username
                                        "
                                        size="large"
                                        :placeholder="$t('client.249ba3600002')"
                                    />
                                    <div class="helper">
                                        {{ $t('client.a5017f21259e') }}
                                    </div>
                                </a-form-item>

                                <template v-if="isType('Comment Replies')">
                                    <a-form-item
                                        :label="$t('client.84c29015de33')"
                                        name="comment_replies_username"
                                        :rules="[
                                            {
                                                required: true,
                                                message: 'Nhập username',
                                            },
                                        ]"
                                        ><a-input
                                            v-model:value="
                                                form.comment_replies_username
                                            "
                                            size="large"
                                            :placeholder="$t('client.249ba3600002')"
                                    /></a-form-item>
                                    <a-form-item
                                        :label="$t('client.af7501af4ade')"
                                        name="comment_replies_comments"
                                        :rules="[
                                            {
                                                required: true,
                                                message: 'Nhập comments',
                                            },
                                        ]"
                                        ><a-textarea
                                            v-model:value="
                                                form.comment_replies_comments
                                            "
                                            :rows="6"
                                            :placeholder="$t('client.952d7d57c37c')"
                                        />
                                        <div class="helper">
                                            {{ $t('client.585070645942') }}
                                        </div></a-form-item
                                    >
                                </template>

                                <template v-if="isType('Web Traffic')">
                                    <a-row :gutter="12">
                                        <a-col :xs="24" :md="12"
                                            ><a-form-item
                                                :label="$t('client.d523ebbd1014')"
                                                name="country"
                                                :rules="[
                                                    {
                                                        required: true,
                                                        message:
                                                            'Nhập quốc gia',
                                                    },
                                                ]"
                                                ><a-input
                                                    v-model:value="form.country"
                                                    size="large"
                                                    :placeholder="$t('client.0684a65f0079')" /></a-form-item
                                        ></a-col>
                                        <a-col :xs="24" :md="12"
                                            ><a-form-item :label="$t('client.a5a74a6df092')"
                                                ><a-select
                                                    v-model:value="form.device"
                                                    size="large"
                                                    ><a-select-option value="1"
                                                        >{{ $t('client.532c67fe1b5a') }}</a-select-option
                                                    ><a-select-option value="2"
                                                        >{{ $t('client.8c5e724b49ef') }}</a-select-option
                                                    ><a-select-option value="3"
                                                        >{{ $t('client.4d4b76bd59dd') }}</a-select-option
                                                    ><a-select-option value="4"
                                                        >{{ $t('client.cba83f21f94b') }}</a-select-option
                                                    ><a-select-option value="5"
                                                        >{{ $t('client.4b7b3061bf3c') }}</a-select-option
                                                    ></a-select
                                                ></a-form-item
                                            ></a-col
                                        >
                                    </a-row>
                                    <a-row :gutter="12">
                                        <a-col :xs="24" :md="12"
                                            ><a-form-item
                                                :label="$t('client.a62e577c4910')"
                                                ><a-select
                                                    v-model:value="
                                                        form.type_of_traffic
                                                    "
                                                    size="large"
                                                    ><a-select-option value="1"
                                                        >{{ $t('client.ebe2a668fb98') }}</a-select-option
                                                    ><a-select-option value="2"
                                                        >{{ $t('client.b4bb930197a8') }}</a-select-option
                                                    ><a-select-option value="3"
                                                        >{{ $t('client.edd74746fc5f') }}</a-select-option
                                                    ></a-select
                                                ></a-form-item
                                            ></a-col
                                        >
                                        <a-col
                                            v-if="form.type_of_traffic === '1'"
                                            :xs="24"
                                            :md="12"
                                            ><a-form-item
                                                :label="$t('client.ebe2a668fb98')"
                                                name="google_keyword"
                                                :rules="[
                                                    {
                                                        required: true,
                                                        message:
                                                            'Nhập Google Keyword',
                                                    },
                                                ]"
                                                ><a-input
                                                    v-model:value="
                                                        form.google_keyword
                                                    "
                                                    size="large"
                                                    :placeholder="$t('client.a94a8fe5ccb1')" /></a-form-item
                                        ></a-col>
                                        <a-col
                                            v-if="form.type_of_traffic === '2'"
                                            :xs="24"
                                            :md="12"
                                            ><a-form-item
                                                :label="$t('client.9e87a9fc31fc')"
                                                name="referring_url"
                                                :rules="[
                                                    {
                                                        required: true,
                                                        message:
                                                            'Nhập Referring URL',
                                                    },
                                                ]"
                                                ><a-input
                                                    v-model:value="
                                                        form.referring_url
                                                    "
                                                    size="large"
                                                    :placeholder="$t('client.89dce6a446a6')" /></a-form-item
                                        ></a-col>
                                    </a-row>
                                </template>

                                <template v-if="isType('Subscriptions')">
                                    <a-form-item
                                        :label="$t('client.84c29015de33')"
                                        name="subscription_username"
                                        :rules="[
                                            {
                                                required: true,
                                                message: 'Nhập username',
                                            },
                                        ]"
                                        ><a-input
                                            v-model:value="
                                                form.subscription_username
                                            "
                                            size="large"
                                            :placeholder="$t('client.249ba3600002')"
                                    /></a-form-item>
                                    <a-row :gutter="12"
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item :label="$t('client.df13067e3b42')"
                                                ><a-input-number
                                                    v-model:value="
                                                        form.min_posts
                                                    "
                                                    :min="0"
                                                    size="large"
                                                    style="
                                                        width: 100%;
                                                    " /></a-form-item></a-col
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item :label="$t('client.6aed2d4a5544')"
                                                ><a-input-number
                                                    v-model:value="
                                                        form.max_posts
                                                    "
                                                    :min="0"
                                                    size="large"
                                                    style="
                                                        width: 100%;
                                                    " /></a-form-item></a-col
                                    ></a-row>
                                    <a-row :gutter="12"
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item
                                                :label="$t('client.581370619d42')"
                                                ><a-input-number
                                                    v-model:value="form.posts"
                                                    :min="0"
                                                    size="large"
                                                    style="
                                                        width: 100%;
                                                    " /></a-form-item></a-col
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item :label="$t('client.32095e020143')"
                                                ><a-input-number
                                                    v-model:value="
                                                        form.old_posts
                                                    "
                                                    :min="0"
                                                    size="large"
                                                    style="
                                                        width: 100%;
                                                    " /></a-form-item></a-col
                                    ></a-row>
                                    <a-row :gutter="12"
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item
                                                :label="$t('client.95ccbab0ce8c')"
                                                ><a-select
                                                    v-model:value="form.delay"
                                                    size="large"
                                                    ><a-select-option
                                                        v-for="delay in [
                                                            0, 5, 10, 15, 20,
                                                            30, 40, 50, 60, 90,
                                                            120, 150, 180, 210,
                                                            240, 270, 300, 360,
                                                            420, 480, 540, 600,
                                                        ]"
                                                        :key="delay"
                                                        :value="delay"
                                                        >{{
                                                            delay
                                                        }}</a-select-option
                                                    ></a-select
                                                ></a-form-item
                                            ></a-col
                                        ><a-col :xs="24" :md="12"
                                            ><a-form-item
                                                :label="$t('client.d60ceb48bc98')"
                                                ><a-input
                                                    v-model:value="form.expiry"
                                                    size="large"
                                                    placeholder="11/11/2022" /></a-form-item></a-col
                                    ></a-row>
                                </template>

                                <a-form-item
                                    v-if="isType('Poll')"
                                    :label="$t('client.69d9455e5bad')"
                                    name="answer_number"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập Answer Number',
                                        },
                                    ]"
                                    ><a-input-number
                                        v-model:value="form.answer_number"
                                        :min="1"
                                        size="large"
                                        style="width: 100%"
                                /></a-form-item>
                                <a-form-item
                                    v-if="isType('Invites from Groups')"
                                    :label="$t('client.e00e2d087029')"
                                    name="groups"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Nhập groups',
                                        },
                                    ]"
                                    ><a-textarea
                                        v-model:value="form.groups"
                                        :rows="4"
                                        :placeholder="$t('client.6ec349e468ec')"
                                /></a-form-item>
                                <a-form-item
                                    v-if="isReactionType"
                                    :label="$t('client.7c179817fe13')"
                                    name="reaction"
                                    :rules="[
                                        {
                                            required: true,
                                            message: 'Chọn cảm xúc',
                                        },
                                    ]"
                                    ><a-select
                                        v-model:value="form.reaction"
                                        size="large"
                                        :placeholder="$t('client.13c32544b431')"
                                        ><a-select-option value="like"
                                            >{{ $t('client.c7e02c95fe85') }}</a-select-option
                                        ><a-select-option value="care"
                                            >{{ $t('client.757b341c33ab') }}</a-select-option
                                        ><a-select-option value="love"
                                            >{{ $t('client.4f61ec4d2d1f') }}</a-select-option
                                        ><a-select-option value="haha"
                                            >{{ $t('client.ec74492e1bc9') }}</a-select-option
                                        ><a-select-option value="wow"
                                            >{{ $t('client.0bbcdbd1616a') }}</a-select-option
                                        ><a-select-option value="sad"
                                            >{{ $t('client.6b742888c732') }}</a-select-option
                                        ><a-select-option value="angry"
                                            >{{ $t('client.c01fdc384625') }}</a-select-option
                                        ></a-select
                                    ></a-form-item
                                >
                                <a-form-item
                                    v-if="isLiveMinuteType"
                                    :label="$t('client.ffe2cf80ac02')"
                                    name="minutelive"
                                    :rules="[
                                        {
                                            required: true,
                                            message:
                                                'Chọn thời gian livestream',
                                        },
                                    ]"
                                    ><a-select
                                        v-model:value="form.minutelive"
                                        size="large"
                                        :placeholder="$t('client.fbbc33167c05')"
                                        ><a-select-option
                                            v-for="minute in [
                                                15, 30, 60, 90, 120, 150, 180,
                                                210, 240, 270, 300,
                                            ]"
                                            :key="minute"
                                            :value="String(minute)"
                                            >{{ minute }} {{ $t('client.e5d923aa5870') }}</a-select-option
                                        ></a-select
                                    ></a-form-item
                                >
                            </div>
                            <div class="switch-row">
                                <b><CalendarOutlined /> {{ $t('client.50de44a4e7bb') }}</b>
                                <a-switch
                                    v-model:checked="schedule"
                                    size="small"
                                />
                            </div>
                            <div v-if="schedule" class="option-panel">
                                <a-form-item
                                    :label="$t('client.0df992b23520')"
                                    required
                                >
                                    <a-date-picker
                                        v-model:value="scheduleTime"
                                        show-time
                                        format="DD/MM/YYYY HH:mm"
                                        size="large"
                                        style="width: 100%"
                                        :placeholder="$t('client.b6b36929a2a6')"
                                    />
                                    <div class="helper">
                                        {{ $t('client.693fde9b9b84') }}
                                    </div>
                                </a-form-item>
                            </div>
                            <div class="switch-row">
                                <b><ReloadOutlined /> {{ $t('client.41f2db93a827') }}</b>
                                <a-switch
                                    v-model:checked="repeat"
                                    size="small"
                                />
                            </div>
                            <div v-if="repeat" class="option-panel">
                                <a-alert
                                    type="warning"
                                    show-icon
                                    message="Tự động đặt lại đơn sau khi đơn hiện tại hoàn thành. Hãy đảm bảo số dư đủ."
                                />
                                <a-row :gutter="12" class="repeat-fields">
                                    <a-col :xs="24" :md="12"
                                        ><a-form-item :label="$t('client.91fb6698d4b6')"
                                            ><a-input-number
                                                v-model:value="
                                                    form.repeat_count
                                                "
                                                :min="1"
                                                :max="1000"
                                                size="large"
                                                style="
                                                    width: 100%;
                                                " /></a-form-item
                                    ></a-col>
                                    <a-col :xs="24" :md="12"
                                        ><a-form-item :label="$t('client.118eb2aa8279')"
                                            ><a-input-number
                                                v-model:value="
                                                    form.repeat_interval
                                                "
                                                :min="0"
                                                size="large"
                                                style="
                                                    width: 100%;
                                                " /></a-form-item
                                    ></a-col>
                                </a-row>
                            </div>
                            <a-form-item
                                v-if="paymentPinRequired"
                                :label="$t('client.b65328c5bb37')"
                                name="payment_pin"
                                :rules="[
                                    { required: true, message: 'Nhập PIN' },
                                ]"
                                ><a-input-password
                                    v-model:value="form.payment_pin"
                                    size="large"
                            /></a-form-item>
                            <div class="total-box">
                                <div v-if="orderMode === 'many'">
                                    <span>{{ $t('client.d197e38adb6f') }}</span
                                    ><b>{{ linkCount }}</b>
                                </div>
                                <div v-if="orderMode === 'many'">
                                    <span>{{ $t('client.f3f2d97e03ce') }}</span
                                    ><span>{{ money(totalPerLink) }}</span>
                                </div>
                                <div>
                                    <span>{{ $t('client.a10436eddfd1') }}</span
                                    ><span>{{ money(total) }}</span>
                                </div>
                                <a-divider />
                                <div>
                                    <b>{{ $t('client.02125fb3130e') }}</b
                                    ><strong>{{ money(total) }}</strong>
                                </div>
                            </div>
                            <a-button
                                type="primary"
                                html-type="submit"
                                size="large"
                                block
                                :loading="saving"
                                ><ShoppingCartOutlined /> {{ $t('client.09d43bad6df1') }}</a-button
                            >
                        </a-form></a-spin
                    >
                </a-card></a-col
            >
            <a-col :xs="24" :xl="7"
                ><a-card v-if="isAnnouncementVisible" :bordered="false" class="side-card announcement-card">
                    <template #title>
                        <div class="announcement-title">
                            <a class="announcement-channel-link" :href="telegramUrl" target="_blank" rel="noopener noreferrer" aria-label="Open the Telegram channel configured by admin">
                                <span class="announcement-telegram"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.75-.55 2.92-1.27 4.86-2.11 5.83-2.52 2.77-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .37z" /></svg></span>
                                <b>Announcement Channel</b>
                            </a>
                            <span class="live-dot"></span>
                            <a :href="telegramUrl" target="_blank" rel="noopener noreferrer" aria-label="Open Telegram channel">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            </a>
                        </div>
                    </template>
                    <iframe v-if="telegramUrl" class="telegram-channel-frame" :src="telegramEmbedUrl" title="Telegram Feed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox" allow="clipboard-write"></iframe>
                    <a-empty v-else :image="false" description="Set your public Telegram channel in Admin → System Settings → Contact." />
                </a-card>
                <div class="service-spec-container">
                    <div class="service-spec-grid-v2">
                        <!-- SERVICE ID -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--purple">#</span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_service_id') }}</span>
                                <span class="spec-tile__value">
                                    <template v-if="service">
                                        #{{ service.custom_id || service.id }}
                                        <CopyOutlined class="spec-copy-btn" title="Sao chép ID" @click.stop="copyServiceId" />
                                    </template>
                                    <template v-else>{{ $t('client.spec_na') }}</template>
                                </span>
                            </div>
                        </div>

                        <!-- PRICE / 1K -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--amber">$</span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_price_1k') }}</span>
                                <span class="spec-tile__value">{{ service ? money(price) : $t('client.spec_na') }}</span>
                            </div>
                        </div>

                        <!-- REFILL -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--sky"><ReloadOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_refill') }}</span>
                                <span class="spec-tile__value">{{ service ? (service.refill ? $t('client.spec_yes') : $t('client.spec_no')) : $t('client.spec_na') }}</span>
                            </div>
                        </div>

                        <!-- CANCEL BUTTON -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--slate"><CloseCircleOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_cancel') }}</span>
                                <span class="spec-tile__value">{{ service ? (service.cancel ? $t('client.spec_yes') : $t('client.spec_no')) : $t('client.spec_na') }}</span>
                            </div>
                        </div>

                        <!-- MIN -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--cyan"><ArrowDownOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_min') }}</span>
                                <span class="spec-tile__value">{{ service?.min != null ? Number(service.min).toLocaleString('vi-VN') : $t('client.spec_na') }}</span>
                            </div>
                        </div>

                        <!-- MAX -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--rose"><ArrowUpOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_max') }}</span>
                                <span class="spec-tile__value">{{ service?.max != null ? Number(service.max).toLocaleString('vi-VN') : $t('client.spec_na') }}</span>
                            </div>
                        </div>

                        <!-- START TIME -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--orange"><ThunderboltOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_start_time') }}</span>
                                <span class="spec-tile__value">{{ getServiceStartTime(service) }}</span>
                            </div>
                        </div>

                        <!-- SPEED -->
                        <div class="spec-tile">
                            <span class="spec-tile__icon spec-tile__icon--emerald"><RocketOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_speed') }}</span>
                                <span class="spec-tile__value">{{ getServiceSpeed(service) }}</span>
                            </div>
                        </div>

                        <!-- AVG. TIME (Full Width) -->
                        <div class="spec-tile spec-tile--full">
                            <span class="spec-tile__icon spec-tile__icon--blue"><ClockCircleOutlined /></span>
                            <div class="spec-tile__info">
                                <span class="spec-tile__label">{{ $t('client.spec_avg_time') }}</span>
                                <span class="spec-tile__value">{{ service?.average_time && !["-", "N/A", "n/a"].includes(String(service.average_time).trim()) ? service.average_time : $t('client.spec_na') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- DESCRIPTION -->
                    <div class="spec-desc-box">
                        <div class="spec-desc-box__head">
                            <FileTextOutlined />
                            <span>{{ $t('client.spec_description') }}</span>
                        </div>
                        <div v-if="service?.desc" class="spec-desc-box__content" v-html="service.desc"></div>
                        <div v-else class="spec-desc-box__content">{{ $t('client.spec_na') }}</div>
                    </div>
                </div>
                <template v-if="service">
                    <a-card :bordered="false" class="side-card notice-card danger-notice">
                        <div class="notice-head">
                            <span class="notice-icon"><WarningOutlined /></span>
                            <div>
                                <h3>{{ $t('client.4f9b64f76234') }}</h3>
                                <p>{{ $t('client.1c7cc48dda66') }}</p>
                            </div>
                        </div>
                        <ul class="notice-list">
                            <li><CloseCircleFilled /><span>{{ $t('client.31eba1d323a7') }}</span></li>
                            <li><CloseCircleFilled /><span>{{ $t('client.d354f0bf1443') }}</span></li>
                            <li><CloseCircleFilled /><span>{{ $t('client.3b9d4ffb39ef') }}</span></li>
                            <li><CloseCircleFilled /><span>{{ $t('client.60bd7d1f9048') }}</span></li>
                        </ul>
                    </a-card>
                    <a-card :bordered="false" class="side-card notice-card guide-notice">
                        <div class="notice-head">
                            <span class="notice-icon"><SafetyCertificateOutlined /></span>
                            <div>
                                <h3>{{ $t('client.6ee9b8bc82ad') }}</h3>
                                <p>{{ $t('client.dc80e849a810') }}</p>
                            </div>
                        </div>
                        <ul class="notice-list">
                            <li><CheckCircleFilled /><span>{{ $t('client.018f6620d6b6') }}</span></li>
                            <li><CheckCircleFilled /><span>{{ $t('client.dc99417667ab') }}</span></li>
                            <li><CheckCircleFilled /><span>{{ $t('client.a07ae6a5a434') }}</span></li>
                            <li><CheckCircleFilled /><span>{{ $t('client.66a1da8e38b4') }}</span></li>
                        </ul>
                    </a-card>
                </template>
            </a-col>
        </a-row>
        <a-modal v-model:open="noticeOpen" :footer="null" :closable="false" width="670px" class="order-notice-modal">
            <section class="notice-modal-head"><span class="notice-modal-head__icon"><SafetyCertificateOutlined /></span><div><h2>{{ $t('client.90156e7e8b6e') }}</h2><p>{{ $t('client.c1662181a7e9') }}</p></div><a-button type="text" shape="circle" @click="noticeOpen = false"><CloseCircleFilled /></a-button></section>
            <div class="notice-modal-body">
                <article class="notice-rule"><span class="notice-rule__icon"><InfoCircleOutlined /></span><div><header><b>{{ $t('client.d9f72f123f4e') }}</b><em>{{ $t('client.b015a16a0a8a') }}</em></header><p>{{ $t('client.284f4e4e1f1a') }} <strong>{{ $t('client.6753c3b1eae2') }}</strong>{{ $t('client.0dbc437a19bb') }}</p></div></article>
                <article class="notice-rule"><span class="notice-rule__icon"><LinkOutlined /></span><div><header><b>{{ $t('client.a7ea146994cf') }}</b><em>{{ $t('client.a04d3dee9f04') }}</em></header><p>{{ $t('client.4a2acfb9faa2') }}<strong>{{ $t('client.903fe3e1f603') }}</strong>, <strong>{{ $t('client.6b8235562b20') }}</strong>{{ $t('client.f069377f79df') }}</p></div></article>
                <article class="notice-rule"><span class="notice-rule__icon"><WarningOutlined /></span><div><header><b>{{ $t('client.505c7ab0aa22') }}</b><em>{{ $t('client.a548e44b5b00') }}</em></header><p>{{ $t('client.2ba3ac703dcd') }} <strong>{{ $t('client.58f8d6d2c457') }}</strong> {{ $t('client.2797f4b34fee') }} <strong>{{ $t('client.fe90dc3bca71') }}</strong>{{ $t('client.74ac289a8433') }}</p></div></article>
                <article class="notice-rule"><span class="notice-rule__icon"><ThunderboltOutlined /></span><div><header><b>{{ $t('client.59d2cf896af4') }}</b><em>{{ $t('client.9d2b66e406a0') }}</em></header><p>{{ $t('client.a3cc72f95f75') }} <strong>{{ $t('client.06482ddfb86c') }}</strong>{{ $t('client.83a20fecf44f') }} <b>{{ $t('client.8f4a73b1046e') }}</b>.</p></div></article>
                <article class="notice-rule"><span class="notice-rule__icon"><SafetyCertificateOutlined /></span><div><header><b>{{ $t('client.6abab62804dc') }}</b><em>{{ $t('client.d19f5fe58111') }}</em></header><p>{{ $t('client.841de9441bf5') }} <strong>{{ $t('client.9e3620be802b') }}</strong>{{ $t('client.54e4fca564b3') }} <strong>{{ $t('client.730396e32141') }}</strong> {{ $t('client.9aea335ba196') }}</p></div></article>
            </div>
            <footer class="notice-modal-foot"><a-button type="primary" size="large" @click="noticeOpen = false"><CheckCircleFilled /> {{ $t('client.93420c46267d') }}</a-button></footer>
        </a-modal>
        <a-modal
            v-model:open="confirmOpen"
            :title="$t('client.f555e4930590')"
            :closable="true"
            :mask-closable="false"
            :footer="null"
            width="520px"
        >
            <div class="confirm-list">
                <div>
                    <span>{{ $t('client.479f96dbec6c') }}</span><b>{{ service?.name }}</b><ServiceAttributeBadges :attributes='service?.attributes' />
                </div>
                <div>
                    <span>{{ $t('client.aa9603f8ad70') }}</span
                    ><b>{{ form.link }}</b>
                </div>
                <div>
                    <span>{{ $t('client.0433ae99010a') }}</span
                    ><b>{{
                        Number(form.quantity || 0).toLocaleString("vi-VN")
                    }}</b>
                </div>
                <a-divider />
                <div>
                    <span>{{ $t('client.38924fa7a158') }}</span
                    ><strong class="confirm-total">{{ money(total) }}</strong>
                </div>
                <div>
                    <span>{{ $t('client.a49edb3402b2') }}</span
                    ><strong class="confirm-balance">{{
                        displayBalance
                    }}</strong>
                </div>
                <div>
                    <span>{{ $t('client.3c75d81f9919') }}</span
                    ><b>{{ money(remainingBalance) }}</b>
                </div>
            </div>
            <div class="confirm-actions">
                <a-button size="large" @click="confirmOpen = false"
                    >{{ $t('client.8a09e03d2052') }}</a-button
                ><a-button
                    type="primary"
                    size="large"
                    :loading="saving"
                    @click="placeOrder"
                    >{{ $t('client.84e5dea68204') }}</a-button
                >
            </div>
        </a-modal>
    </AppShell>
</template>
<style scoped>
/* ==========================================================================
   Metronic Demo 1 Clean SaaS Theme - Single Primary Color (#1677ff)
   ========================================================================== */

/* Page Header */
.order-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
}
.order-page-header__left {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.order-page-title {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.02em;
}
.order-page-subtitle {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}
.notice-guide-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    padding: 0 16px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s ease;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}
.notice-guide-btn:hover {
    border-color: #1677ff;
    color: #1677ff;
    background: #eff6ff;
}

/* Alert Notification Banner */
.order-notification {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    margin-bottom: 20px;
    padding: 16px 18px;
    border: 1px solid #dbeafe;
    border-left: 4px solid #1677ff;
    border-radius: 10px;
    background: #f8faff;
    box-shadow: 0 1px 3px rgba(22, 119, 255, 0.05);
}
.notification-icon {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 18px;
}
.notification-content {
    min-width: 0;
    flex: 1;
}
.notification-title {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 6px;
    color: #1e3a8a;
    font-weight: 700;
    font-size: 14px;
}
.notification-prose {
    color: #334155;
    font-size: 13px;
    line-height: 1.6;
}
.notification-prose :deep(p:last-child) {
    margin-bottom: 0;
}
.notification-prose :deep(img) {
    max-width: 100%;
    height: auto;
    border-radius: 6px;
}

/* Cards */
.order-card,
.side-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 20px;
    overflow: hidden;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}
.order-card :deep(.ant-card-body) {
    padding: 24px;
}

/* Quick Nav Tabs */
.order-quick-nav {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
    margin-bottom: 22px;
    padding: 5px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
}
.order-quick-nav :deep(.ant-btn) {
    height: 38px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    box-shadow: none;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s ease;
}
.order-quick-nav :deep(.ant-btn:hover) {
    color: #1677ff;
    background: #f1f5f9;
}
.order-quick-nav :deep(.ant-btn.order-quick-nav__active) {
    background: #1677ff;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(22, 119, 255, 0.25);
}

/* Form Helper & Dropdowns */
.helper {
    margin-top: 6px;
    color: #64748b;
    font-size: 12px;
}
.selected-option {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    max-width: 100%;
}
.service-name {
    min-width: 0;
    font-weight: 500;
}
.option-row .service-name {
    flex: 0 1 auto;
    min-width: 0;
}
.option-row .service-attribute-list {
    flex: 0 0 auto;
    margin-left: 0;
}
.selected-option .service-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.option-row {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}
.option-row .service-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.option-row .service-price {
    margin-left: auto;
    border-radius: 4px;
    font-weight: 600;
}
.selected-option :deep(.ant-avatar),
.option-row :deep(.ant-avatar) {
    flex: 0 0 auto;
    border: none !important;
    border-radius: 4px;
    background: transparent !important;
    box-shadow: none !important;
    color: #1677ff;
    font-size: 12px;
    font-weight: 700;
}
.selected-option :deep(.ant-avatar img),
.option-row :deep(.ant-avatar img) {
    padding: 0 !important;
    object-fit: contain;
}

.select-dropdown-search {
    position: sticky;
    top: 0;
    z-index: 3;
    padding: 8px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}
.select-dropdown-search :deep(.ant-input-affix-wrapper) {
    height: 38px;
    border-color: #e2e8f0;
    border-radius: 8px;
    box-shadow: none;
}
.select-dropdown-search :deep(.ant-input-prefix) {
    color: #94a3b8;
}
.select-dropdown-search :deep(.ant-input-affix-wrapper-focused) {
    border-color: #1677ff;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1);
}

:global(.order-searchable-select-popup) {
    max-width: calc(100vw - 24px);
    padding: 4px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
}
:global(.order-searchable-select-popup .rc-virtual-list-holder) {
    padding-bottom: 4px;
    overscroll-behavior: contain;
}
:global(.order-searchable-select-popup .ant-select-item-option) {
    min-height: 40px;
    margin: 2px 4px;
    padding: 8px 10px;
    border-radius: 6px;
    transition: background 0.15s ease;
}
:global(.order-searchable-select-popup .ant-select-item-option-selected) {
    background: #eff6ff;
    color: #1677ff;
    font-weight: 600;
}
:global(.order-searchable-select-popup .ant-empty) {
    margin-block: 16px 12px;
}
:global(.service-select-popup) {
    max-width: calc(100vw - 24px);
}
:global(.service-select-popup .rc-virtual-list-holder-inner) {
    gap: 0;
}
:global(.service-select-popup .ant-select-item-option) {
    min-height: 52px;
    height: auto;
    padding: 10px 12px !important;
    border-bottom: 1px solid #f1f5f9;
}
:global(.service-select-popup .ant-select-item-option:last-child) {
    border-bottom: none;
}
:global(.service-select-popup .ant-select-item-option-content) {
    overflow: visible !important;
    white-space: normal !important;
    line-height: normal !important;
}

/* Service Select Styles */
.service-form-select :deep(.ant-select-arrow),
:deep(.service-form-select.ant-select .ant-select-arrow) {
    top: 50% !important;
    transform: translateY(-50%) !important;
    right: 12px !important;
}

.service-item-card {
    display: flex;
    width: 100%;
    min-width: 0;
    text-align: left;
}
.service-item-card__header {
    display: flex;
    gap: 6px;
    min-width: 0;
}
.service-avatar {
    flex: 0 0 22px !important;
    width: 22px !important;
    height: 22px !important;
}
.service-id-tag {
    flex: 0 0 auto;
    font-size: 11px !important;
    font-weight: 700 !important;
    padding: 0 6px !important;
    line-height: 20px !important;
    height: 20px !important;
    border-radius: 4px !important;
    margin-inline-end: 0 !important;
    background: #e0f2fe !important;
    border: 1px solid #bae6fd !important;
    color: #0284c7 !important;
}
.service-price-pill {
    display: inline-flex;
    align-items: center;
    font-size: 11px;
    font-weight: 700;
    color: #15803d;
    background: #dcfce7;
    border: 1px solid #86efac;
    padding: 1px 7px;
    border-radius: 999px;
    line-height: 18px;
    white-space: nowrap;
}

/* PC Desktop: Single-line horizontal layout (as before) */
@media (min-width: 768px) {
    .service-form-select :deep(.ant-select-selector),
    :deep(.service-form-select.ant-select .ant-select-selector) {
        height: 40px !important;
        min-height: 40px !important;
        padding: 0 32px 0 11px !important;
        display: flex !important;
        align-items: center !important;
        border-radius: 8px !important;
    }
    .service-form-select :deep(.ant-select-selection-item),
    :deep(.service-form-select.ant-select .ant-select-selection-item) {
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        line-height: 38px !important;
        display: flex !important;
        align-items: center !important;
        width: 100% !important;
        padding-inline-end: 0 !important;
    }
    .service-item-card {
        flex-direction: row !important;
        align-items: center !important;
        gap: 8px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        padding: 0 !important;
    }
    .service-item-card__header {
        align-items: center !important;
        flex: 0 1 auto !important;
        min-width: 0 !important;
        overflow: hidden !important;
        white-space: nowrap !important;
    }
    .service-avatar {
        margin-top: 0 !important;
    }
    .service-item-card__title {
        flex: 0 1 auto !important;
        min-width: 0 !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        color: #0f172a !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        line-height: normal !important;
    }
    .service-item-card__meta {
        margin-left: 0 !important;
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
    }
    /* In desktop dropdown list, push price to the right */
    :global(.service-select-popup .service-item-card) {
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 8px !important;
    }
    :global(.service-select-popup .service-item-card__header) {
        flex: 1 1 auto !important;
    }
    :global(.service-select-popup .service-item-card__meta) {
        margin-left: auto !important;
    }
}

/* Mobile: Multi-line card layout (full readable name on phones) */
@media (max-width: 767.98px) {
    .service-form-select :deep(.ant-select-selector),
    :deep(.service-form-select.ant-select .ant-select-selector) {
        height: auto !important;
        min-height: 48px !important;
        padding: 8px 30px 8px 10px !important;
        display: flex !important;
        align-items: center !important;
        border-radius: 10px !important;
    }
    .service-form-select :deep(.ant-select-selection-item),
    :deep(.service-form-select.ant-select .ant-select-selection-item) {
        white-space: normal !important;
        overflow: visible !important;
        text-overflow: clip !important;
        line-height: normal !important;
        width: 100% !important;
        position: relative !important;
        padding-inline-end: 0 !important;
    }
    .service-item-card {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 5px !important;
        padding: 2px 0 !important;
    }
    .service-item-card__header {
        align-items: flex-start !important;
        width: 100% !important;
    }
    .service-avatar {
        margin-top: 1px !important;
    }
    .service-item-card__title {
        flex: 1 1 auto !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        color: #0f172a !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
    }
    .service-item-card__meta {
        margin-left: 0 !important;
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 5px !important;
    }
}

/* Service Status Grid */
.status-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin: 8px 0 20px;
}
.status-grid > div {
    position: relative;
    min-height: 66px;
    padding: 13px 12px 11px 58px;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    transition: all 0.2s ease;
}
.status-grid > div:hover {
    border-color: #94a3b8;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    transform: translateY(-1px);
}
.status-grid small,
.status-grid b {
    display: block;
}
.status-grid small {
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 3px;
}
.status-grid b {
    color: #0f172a;
    font-size: 13.5px;
    font-weight: 750;
    line-height: 1.3;
}
.status-icon {
    position: absolute;
    left: 12px;
    top: 15px;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    font-size: 16px;
    background: #eff6ff;
    color: #1677ff;
    border: 1px solid #dbeafe;
}
.status-icon.green,
.status-icon.active {
    color: #1677ff;
    background: #eff6ff;
    border: 1px solid #dbeafe;
}
.status-icon.blue {
    color: #1677ff;
    background: #eff6ff;
    border: 1px solid #dbeafe;
}
.status-icon.red,
.status-icon.inactive {
    color: #64748b;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}
.green-text,
.status-val.active {
    color: #1677ff !important;
}
.red-text,
.status-val.inactive {
    color: #64748b !important;
}
.blue-text {
    color: #1677ff;
}

/* Service Inline Description */
.service-description {
    margin: 16px 0 20px;
    padding: 16px 20px;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #1677ff;
    border-radius: 12px;
    background: #f8fafc;
    color: #1e293b;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.65;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow-wrap: anywhere;
    white-space: pre-line;
}
.service-description :deep(p:last-child),
.service-description :deep(ul:last-child),
.service-description :deep(ol:last-child) {
    margin-bottom: 0;
}

/* Form Fields & Switches */
.field-head,
.switch-row,
.info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.field-head {
    margin-bottom: 8px;
}
.field-head span {
    color: #64748b;
    font-size: 12px;
}
.switch-row {
    min-height: 52px;
    padding: 0 4px;
    border-bottom: 1px solid #f1f5f9;
}
.switch-row b {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #0f172a;
    font-size: 14px;
    font-weight: 600;
}
.switch-row b .anticon {
    color: #1677ff;
    font-size: 16px;
}
.option-panel {
    margin-top: 10px;
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
}
.repeat-fields {
    margin-top: 12px;
}

/* Total Box - Professional SaaS Invoice Style */
.total-box {
    margin: 20px 0;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
}
.total-box > div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 13px;
    color: #475569;
}
.total-box > div b {
    color: #0f172a;
    font-weight: 600;
}
.total-box :deep(.ant-divider) {
    margin: 12px 0;
    border-color: #e2e8f0;
}
.total-box > div:last-child {
    padding-top: 2px;
}
.total-box > div:last-child b {
    font-size: 15px;
    color: #0f172a;
    font-weight: 700;
}
.total-box strong {
    color: #1677ff;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

/* Primary Submit Button */
:deep(.ant-btn-primary) {
    background: #1677ff !important;
    border-color: #1677ff !important;
    border-radius: 8px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.25) !important;
    transition: all 0.2s ease !important;
}
:deep(.ant-btn-primary:hover) {
    background: #4096ff !important;
    border-color: #4096ff !important;
    box-shadow: 0 6px 16px rgba(22, 119, 255, 0.35) !important;
}

/* Right Side - Telegram Announcement Card */
.announcement-card {
    overflow: hidden;
}
.announcement-card :deep(.ant-card-head) {
    min-height: 48px;
    padding: 0 16px;
    border-bottom: 1px solid #e2e8f0;
    background: #0f172a;
}
.announcement-card :deep(.ant-card-head-title) {
    overflow: visible;
    padding: 10px 0;
    color: #ffffff;
}
.announcement-card :deep(.ant-card-body) {
    padding: 0;
    background: #0f172a;
}
.announcement-title {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    font-size: 14px;
    font-weight: 600;
}
.announcement-telegram {
    display: grid;
    width: 22px;
    height: 22px;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 6px;
    background: #1677ff;
    color: #ffffff;
}
.announcement-title b {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #f8fafc;
}
.announcement-channel-link {
    display: inline-flex;
    min-width: 0;
    align-items: center;
    gap: 8px;
    color: inherit;
    text-decoration: none;
}
.announcement-channel-link:hover {
    color: #93c5fd;
}
.announcement-title .live-dot {
    width: 8px;
    height: 8px;
    flex: 0 0 auto;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
}
.announcement-title > a[aria-label="Open Telegram channel"] {
    display: grid;
    width: 28px;
    height: 28px;
    flex: 0 0 auto;
    margin-left: auto;
    place-items: center;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    transition: all 0.2s ease;
}
.announcement-title > a[aria-label="Open Telegram channel"]:hover {
    background: rgba(255, 255, 255, 0.2);
    color: #ffffff;
}
.telegram-channel-frame {
    display: block;
    width: 100%;
    height: 480px;
    border: 0;
    background: #0f172a;
}

/* Service Info Side Card */
.service-info :deep(.ant-card-body) {
    padding: 22px;
}
.service-details-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}
.service-details-icon,
.service-spec-icon {
    display: grid;
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    place-items: center;
    border-radius: 8px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 16px;
}
.service-details-title {
    flex: 1;
    min-width: 0;
}
.service-details-title h3 {
    margin: 0;
    color: #0f172a;
    font-size: 15px;
    font-weight: 700;
}
.service-details-title p {
    margin: 2px 0 0;
    color: #64748b;
    font-size: 12px;
}
.service-details-head :deep(.ant-tag) {
    margin: 0;
    font-size: 11px;
    border-radius: 4px;
}
.service-average {
    display: flex;
    min-height: 40px;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 16px;
    padding: 0 14px;
    border: 1px solid #dbeafe;
    border-radius: 8px;
    background: #f8faff;
    color: #1e40af;
    font-size: 12px;
}
.service-average span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
}
.service-average b {
    color: #1677ff;
    font-weight: 700;
}

.service-spec-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.service-spec {
    display: flex;
    min-width: 0;
    min-height: 72px;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #ffffff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}
.service-spec:hover {
    border-color: #cbd5e1;
    box-shadow: 0 3px 8px rgba(15, 23, 42, 0.05);
}
.service-spec-icon {
    width: 36px;
    height: 36px;
    flex-basis: 36px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 16px;
}
.service-spec-icon.yellow,
.service-spec-icon.orange,
.service-spec-icon.green,
.service-spec-icon.blue {
    background: #eff6ff;
    color: #1677ff;
}
.service-spec > div {
    display: grid;
    min-width: 0;
    flex: 1;
    gap: 4px;
}
.service-spec small {
    color: #64748b;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.service-spec b {
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.35;
}
.service-spec .service-link-example {
    display: block;
    overflow: hidden;
    color: #1677ff;
    font-size: 11px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.service-description-panel {
    margin-top: 16px;
}
.service-description-panel h4 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 10px;
    color: #0f172a;
    font-size: 13px;
    font-weight: 700;
}
.service-description-panel h4 :deep(.anticon) {
    color: #1677ff;
}
.service-description-panel .service-description {
    margin: 0;
    padding: 14px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
    color: #334155;
    font-size: 12px;
    line-height: 1.6;
}
.service-benefits {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin: 18px -22px -22px;
    padding: 12px 22px;
    border-top: 1px solid #f1f5f9;
    color: #64748b;
    font-size: 11px;
}
.service-benefits span {
    display: flex;
    align-items: center;
    gap: 6px;
}
.service-benefits span :deep(.anticon) {
    color: #1677ff;
}

/* Notice Cards (Danger & Guide) */
.notice-card :deep(.ant-card-body) {
    padding: 20px;
}
.notice-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}
.notice-icon {
    display: grid;
    width: 36px;
    height: 36px;
    flex: none;
    place-items: center;
    border-radius: 8px;
    font-size: 18px;
}
.notice-head h3 {
    margin: 0 0 2px;
    font-size: 15px;
    font-weight: 700;
}
.notice-head p {
    margin: 0;
    color: #64748b;
    font-size: 12px;
}
.notice-list {
    display: grid;
    gap: 10px;
    margin: 0;
    padding: 0;
    list-style: none;
}
.notice-list li {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    color: #334155;
    font-size: 12px;
    line-height: 1.5;
}
.notice-list li > .anticon {
    flex: none;
    margin-top: 3px;
}

.danger-notice .notice-icon {
    background: #fef2f2;
    color: #ef4444;
}
.danger-notice h3 {
    color: #0f172a;
}
.danger-notice .notice-list .anticon {
    color: #ef4444;
}

.guide-notice .notice-icon {
    background: #eff6ff;
    color: #1677ff;
}
.guide-notice h3 {
    color: #0f172a;
}
.guide-notice .notice-list .anticon {
    color: #1677ff;
}

/* Notice Modal - Single Primary Blue Theme */
.order-notice-modal :deep(.ant-modal-content) {
    padding: 0;
    border-radius: 14px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
}
.notice-modal-head {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}
.notice-modal-head__icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex: 0 0 40px;
    border-radius: 10px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 20px;
}
.notice-modal-head > div {
    flex: 1;
}
.notice-modal-head h2 {
    margin: 0;
    color: #0f172a;
    font-size: 16px;
    font-weight: 700;
}
.notice-modal-head p {
    margin: 3px 0 0;
    color: #64748b;
    font-size: 12px;
}
.notice-modal-head .ant-btn {
    color: #94a3b8;
    background: #f8fafc;
}
.notice-modal-head .ant-btn:hover {
    color: #0f172a;
    background: #f1f5f9;
}
.notice-modal-body {
    display: grid;
    gap: 12px;
    padding: 24px;
    background: #ffffff;
}
.notice-rule {
    display: flex;
    gap: 14px;
    padding: 14px 16px;
    border: 1px solid #e2e8f0;
    border-left: 3px solid #1677ff;
    border-radius: 10px;
    background: #f8fafc;
    transition: background 0.15s ease;
}
.notice-rule:hover {
    background: #f1f5f9;
}
.notice-rule__icon {
    display: grid;
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    place-items: center;
    border-radius: 8px;
    font-size: 18px;
    background: #eff6ff;
    color: #1677ff;
}
.notice-rule > div {
    min-width: 0;
    flex: 1;
}
.notice-rule header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.notice-rule b {
    color: #0f172a;
    font-size: 13px;
    font-weight: 700;
}
.notice-rule em {
    padding: 2px 8px;
    border: 1px solid #dbeafe;
    border-radius: 6px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 11px;
    font-style: normal;
    font-weight: 600;
}
.notice-rule p {
    margin: 6px 0 0;
    color: #475569;
    font-size: 12px;
    line-height: 1.5;
}
.notice-rule strong {
    color: #0f172a;
    font-weight: 700;
}
.notice-modal-foot {
    display: flex;
    justify-content: flex-end;
    padding: 16px 24px;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
}
.notice-modal-foot .ant-btn {
    border-radius: 8px;
    font-weight: 600;
    padding: 0 20px;
}

/* Confirm Modal */
.confirm-list > div {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    padding: 10px 0;
}
.confirm-list > div > span {
    flex: none;
    color: #64748b;
    font-size: 13px;
}
.confirm-list > div > b,
.confirm-list > div > strong,
.confirm-list > div > a {
    text-align: right;
    word-break: break-word;
    font-size: 13px;
    color: #0f172a;
}
.confirm-total {
    color: #1677ff !important;
    font-size: 20px !important;
    font-weight: 800;
}
.confirm-balance {
    color: #0f172a !important;
    font-weight: 700;
}
.confirm-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 24px;
}

/* Responsive adjustments */
@media (max-width: 900px) {
    .status-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 600px) {
    .order-page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .notice-guide-btn {
        width: 100%;
        justify-content: center;
    }
    .order-quick-nav :deep(.ant-btn) {
        padding-inline: 6px;
        font-size: 11px;
    }
    .status-grid {
        grid-template-columns: 1fr;
    }
    .service-spec-grid {
        grid-template-columns: 1fr;
    }
    .service-info :deep(.ant-card-body) {
        padding: 16px;
    }
    .service-benefits {
        margin: 16px -16px -16px;
        padding: 10px 12px;
        font-size: 10px;
    }
    .notice-modal-head,
    .notice-modal-body,
    .notice-modal-foot {
        padding: 16px;
    }
    .notice-modal-foot .ant-btn {
        width: 100%;
    }
}

/* ==========================================================================
   Image 1 Service Specification Grid & Description Styling
   ========================================================================== */
.service-spec-container {
    margin-bottom: 20px;
}
.service-spec-grid-v2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 12px;
}
.spec-tile {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 60px;
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    transition: all 0.2s ease;
}
.spec-tile:hover {
    border-color: #cbd5e1;
    box-shadow: 0 3px 8px rgba(15, 23, 42, 0.04);
}
.spec-tile--full {
    grid-column: 1 / -1;
}
.spec-tile__icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 800;
}
.spec-tile__icon--purple {
    background: #f5f3ff;
    color: #8b5cf6;
    font-family: monospace;
    font-size: 19px;
}
.spec-tile__icon--amber {
    background: #fef3c7;
    color: #d97706;
    font-size: 18px;
}
.spec-tile__icon--sky {
    background: #e0f2fe;
    color: #0284c7;
    font-size: 16px;
}
.spec-tile__icon--slate {
    background: #f1f5f9;
    color: #64748b;
    font-size: 16px;
}
.spec-tile__icon--cyan {
    background: #cffafe;
    color: #0891b2;
    font-size: 15px;
}
.spec-tile__icon--rose {
    background: #ffe4e6;
    color: #e11d48;
    font-size: 15px;
}
.spec-tile__icon--orange {
    background: #ffedd5;
    color: #ea580c;
    font-size: 16px;
}
.spec-tile__icon--emerald {
    background: #dcfce7;
    color: #16a34a;
    font-size: 16px;
}
.spec-tile__icon--blue {
    background: #eff6ff;
    color: #3b82f6;
    font-size: 16px;
}
.spec-tile__info {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 2px;
}
.spec-tile__label {
    font-size: 10.5px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    line-height: 1.2;
}
.spec-tile__value {
    font-size: 14px;
    font-weight: 750;
    color: #0f172a;
    line-height: 1.35;
    display: flex;
    align-items: center;
    gap: 6px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.spec-copy-btn {
    color: #94a3b8;
    font-size: 13px;
    cursor: pointer;
    transition: color 0.15s ease;
}
.spec-copy-btn:hover {
    color: #1677ff;
}

/* Description Card with Blue Accent Bar */
.spec-desc-box {
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1677ff;
    border-radius: 10px;
    background: #ffffff;
    padding: 16px 18px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
}
.spec-desc-box__head {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #1677ff;
    font-size: 12.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 12px;
}
.spec-desc-box__content {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.6;
    word-break: break-word;
}
.spec-desc-box__content :deep(p:last-child) {
    margin-bottom: 0;
}

</style>
