<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { message, Modal } from 'ant-design-vue';
import AppShell from '../../Layouts/AppShell.vue';
import OrderV1View from './Partials/OrderV1View.vue';
import ServiceAttributeBadges from '@/Components/ServiceAttributeBadges.vue';

const props = defineProps({
    initialPlatformSlug: String,
    initialServiceSlug: String,
    initialPlatformId: [Number, String],
    initialCategoryId: [Number, String],
    preloadedData: Object,
    userStats: Object,
    recentOrders: { type: Array, default: () => [] },
    alertEnabled: Boolean,
    alertContent: String,
    displayBalance: String,
});

const page = usePage();
const loading = ref(!props.preloadedData);
const saving = ref(false);
const confirmOpen = ref(false);

const platforms = ref(props.preloadedData?.platforms || []);
const categories = ref(props.preloadedData?.categories || []);
const services = ref(props.preloadedData?.services || []);

const form = reactive({
    platform_id: null,
    category_id: null,
    service: null,
    link: '',
    quantity: null,
    comments: '',
    runs: null,
    interval: null,
    speed: null,
    minutes: null,
    posts: null,
    answer: '',
});

const orderMode = ref('one'); // 'one' | 'many'

const preferences = computed(() => page.props.preferences || {});
const currentCurrency = computed(() => {
    return (preferences.value.currencies || []).find(
        (item) => Number(item.id) === Number(preferences.value.current_currency)
    ) || { symbol: 'đ', exchange_rate: 1, precision: 0 };
});

const money = (val) => {
    const rate = Number(currentCurrency.value.exchange_rate) || 1;
    const precision = currentCurrency.value.precision !== undefined ? currentCurrency.value.precision : 0;
    const converted = (Number(val) || 0) * rate;
    const formatted = converted.toLocaleString('vi-VN', {
        minimumFractionDigits: precision,
        maximumFractionDigits: precision,
    });
    return `${formatted} ${currentCurrency.value.symbol || 'đ'}`;
};

const linkItems = computed(() => {
    return String(form.link || '')
        .split('\n')
        .map((x) => x.trim())
        .filter(Boolean);
});

const platformSlug = (str) => {
    if (!str) return '';
    return str
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
};

const categorySlug = (str) => platformSlug(str);

const selectedPlatform = computed(() => {
    if (form.platform_id) {
        const found = platforms.value.find((p) => String(p.id) === String(form.platform_id));
        if (found) return found;
    }
    if (props.initialPlatformId) {
        const found = platforms.value.find((p) => String(p.id) === String(props.initialPlatformId));
        if (found) return found;
    }
    if (props.initialPlatformSlug) {
        const found = platforms.value.find((p) => platformSlug(p.name) === props.initialPlatformSlug || p.slug === props.initialPlatformSlug);
        if (found) return found;
    }
    return platforms.value[0] || null;
});

const selectedCategory = computed(() => {
    const platId = selectedPlatform.value?.id;
    if (form.category_id) {
        const found = categories.value.find((c) => String(c.id) === String(form.category_id));
        if (found) return found;
    }
    if (props.initialCategoryId) {
        const found = categories.value.find((c) => String(c.id) === String(props.initialCategoryId));
        if (found) return found;
    }
    if (props.initialServiceSlug) {
        const found = categories.value.find((c) => {
            const matchesPlat = !platId || String(c.platform_id) === String(platId);
            return matchesPlat && (categorySlug(c.name) === props.initialServiceSlug || c.slug === props.initialServiceSlug);
        });
        if (found) return found;
    }
    if (platId) {
        const found = categories.value.find((c) => String(c.platform_id) === String(platId));
        if (found) return found;
    }
    return categories.value[0] || null;
});

const filteredServicesForCategory = computed(() => {
    const catId = selectedCategory.value?.id || form.category_id || props.initialCategoryId;
    if (!catId) return [];
    return services.value.filter(
        (s) => String(s.category_id) === String(catId) && (s.is_active === true || s.is_active === 1 || s.is_active === '1' || s.is_active === undefined)
    );
});

const service = computed(() => {
    const list = filteredServicesForCategory.value;
    if (!list || !list.length) return null;
    if (form.service) {
        const found = list.find((s) => String(s.id) === String(form.service));
        if (found) return found;
    }
    return list[0];
});

const isPokes = computed(() => {
    return String(service.value?.type || '').toLowerCase() === 'pokes';
});

const initSelection = () => {
    if (selectedPlatform.value && !form.platform_id) {
        form.platform_id = selectedPlatform.value.id;
    }
    if (selectedCategory.value) {
        form.category_id = selectedCategory.value.id;
    }
    if (service.value) {
        form.service = service.value.id;
    }
};

watch(
    () => [props.initialPlatformId, props.initialCategoryId, props.initialServiceSlug, props.initialPlatformSlug],
    () => {
        if (props.initialPlatformId) form.platform_id = props.initialPlatformId;
        if (props.initialCategoryId) form.category_id = props.initialCategoryId;
        initSelection();
    },
    { immediate: true }
);

watch(
    () => props.preloadedData,
    (newData) => {
        if (newData) {
            if (newData.platforms?.length) platforms.value = newData.platforms;
            if (newData.categories?.length) categories.value = newData.categories;
            if (newData.services?.length) services.value = newData.services;
            initSelection();
        }
    },
    { deep: true }
);

onMounted(async () => {
    try {
        if (!platforms.value.length) {
            let data = props.preloadedData;
            if (!data?.platforms) {
                const res = await window.axios.get('/client/order/data');
                data = res.data.preloadedData || res.data.data?.preloadedData || res.data;
            }
            platforms.value = data?.platforms || [];
            categories.value = data?.categories || [];
            services.value = data?.services || [];
        }
        initSelection();
    } catch (e) {
        console.error('Failed to load order data:', e);
    } finally {
        loading.value = false;
    }
});

watch(
    () => form.category_id,
    (newCatId) => {
        if (!newCatId) return;
        const catServices = services.value.filter(
            (s) => String(s.category_id) === String(newCatId) && (s.is_active === true || s.is_active === 1 || s.is_active === '1' || s.is_active === undefined)
        );
        if (catServices.length && (!form.service || !catServices.some((s) => String(s.id) === String(form.service)))) {
            form.service = catServices[0].id;
        }
    }
);

// Submit order
const handleSubmit = () => {
    confirmOpen.value = true;
};

const placeOrder = async () => {
    saving.value = true;
    let completed = 0;
    try {
        const links = orderMode.value === 'many'
            ? linkItems.value
            : [String(form.link || '').trim()].filter(Boolean);

        if (!links.length) {
            message.error('Vui lòng nhập Link hoặc UID');
            return;
        }

        if (isPokes.value && !links.every((v) => /(?:^|[;\s])c_user\s*=\s*[^;\s]+/i.test(v))) {
            message.error('Cookie export chưa đúng định dạng hoặc thiếu c_user.');
            return;
        }

        for (const link of links) {
            const res = await window.axios.post('/client/order/store', {
                ...form,
                link,
            });
            const data = res.data || {};
            if (data.status !== 'success') {
                throw new Error(data.message || `Không thể đặt đơn cho link: ${link}`);
            }
            completed += 1;
        }

        confirmOpen.value = false;
        message.success(links.length > 1 ? `Đã đặt thành công ${links.length} đơn hàng.` : 'Đặt hàng thành công!');
        form.link = '';
        router.reload({
            only: ['displayBalance', 'recentOrders', 'userStats'],
            preserveScroll: true,
        });
    } catch (error) {
        const data = error.response?.data;
        const validation = data?.errors ? Object.values(data.errors).flat()[0] : null;
        const reason = validation || data?.message || error.message;
        message.error(completed ? `Đã đặt ${completed} đơn. Dừng lại vì: ${reason}` : reason || 'Không thể tạo đơn hàng.');
    } finally {
        saving.value = false;
    }
};

const isPerUnit = computed(() => {
    return service.value?.pricing_type === 'per_unit' || service.value?.pricing_type === 'per_1';
});

const totalCost = computed(() => {
    if (!service.value) return 0;
    const rate = Number(service.value.rate_display ?? service.value.rate ?? service.value.price ?? 0);
    const qty = Number(form.quantity || 0);
    const count = orderMode.value === 'many' ? Math.max(linkItems.value.length, 1) : 1;
    const base = isPerUnit.value ? (rate * qty) : ((rate * qty) / 1000);
    return base * count;
});

const userBalance = computed(() => {
    return Number(page.props.auth?.user?.balance || 0);
});

const remainingBalance = computed(() => {
    return userBalance.value - totalCost.value;
});
</script>

<template>
    <Head :title="`${selectedCategory?.name || 'Đặt hàng'} - ${selectedPlatform?.name || 'Dịch vụ V1'}`" />
    <AppShell>
        <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="text-muted mt-2">Đang tải danh mục dịch vụ...</p>
        </div>

        <OrderV1View
            v-else
            :form="form"
            :platforms="platforms"
            :categories="categories"
            :services="services"
            :selected-platform="selectedPlatform"
            :selected-category="selectedCategory"
            :service="service"
            :filtered-services="filteredServicesForCategory"
            :user="page.props.auth?.user || {}"
            :user-stats="userStats"
            :currencies="preferences.currencies || []"
            :current-currency="currentCurrency"
            :money="money"
            :order-mode="orderMode"
            :link-items="linkItems"
            :saving="saving"
            :recent-orders="recentOrders"
            :alert-enabled="alertEnabled"
            :alert-content="alertContent"
            :is-pokes="isPokes"
            @submit="handleSubmit"
            @select-service="(s) => { form.service = s.id; }"
            @order-completed="() => router.reload({ only: ['displayBalance', 'recentOrders', 'userStats'], preserveScroll: true })"
        />

        <!-- Confirm Order Modal -->
        <a-modal
            v-model:open="confirmOpen"
            title="Xác nhận tạo đơn hàng"
            :closable="true"
            :mask-closable="false"
            :footer="null"
            width="520px"
        >
            <div class="confirm-list">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2">
                    <span class="text-muted">Dịch vụ:</span>
                    <div class="text-end">
                        <strong class="d-block">{{ service?.name }}</strong>
                        <ServiceAttributeBadges v-if="service?.attributes" :attributes="service.attributes" class="mt-1" />
                    </div>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Link / UID:</span>
                    <span class="text-break text-end" style="max-width: 280px;">{{ form.link }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Số lượng:</span>
                    <strong>{{ Number(form.quantity || 0).toLocaleString('vi-VN') }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Tổng thanh toán:</span>
                    <strong class="text-danger fs-5">{{ money(totalCost) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Số dư hiện tại:</span>
                    <strong class="text-primary">{{ displayBalance || money(userBalance) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted">Số dư sau khi mua:</span>
                    <strong :class="remainingBalance < 0 ? 'text-danger' : 'text-success'">
                        {{ money(remainingBalance) }}
                    </strong>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a-button size="large" @click="confirmOpen = false">Hủy bỏ</a-button>
                <a-button
                    type="primary"
                    size="large"
                    :loading="saving"
                    @click="placeOrder"
                >
                    Xác nhận đặt hàng
                </a-button>
            </div>
        </a-modal>
    </AppShell>
</template>

<style scoped>
.confirm-list {
    font-size: 14px;
}
</style>
