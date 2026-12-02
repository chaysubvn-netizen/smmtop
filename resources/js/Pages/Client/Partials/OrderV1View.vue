<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import ServiceAttributeBadges from '@/Components/ServiceAttributeBadges.vue';
import MultiOrderModal from './MultiOrderModal.vue';
import {
    GlobalOutlined,
    RightOutlined,
    ShoppingCartOutlined,
    UnorderedListOutlined,
    LinkOutlined,
    CopyOutlined,
    SearchOutlined,
    LoadingOutlined,
    InfoCircleOutlined,
    SafetyCertificateOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ThunderboltOutlined,
    WalletOutlined,
    UserOutlined,
    ReloadOutlined,
    DollarOutlined,
    CreditCardOutlined,
    QuestionCircleOutlined,
    CheckOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    form: { type: Object, required: true },
    platforms: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    selectedPlatform: { type: Object, default: () => ({}) },
    selectedCategory: { type: Object, default: () => ({}) },
    service: { type: Object, default: () => null },
    filteredServices: { type: Array, default: () => [] },
    user: { type: Object, default: () => ({}) },
    userStats: { type: Object, default: () => ({}) },
    currencies: { type: Array, default: () => [] },
    currentCurrency: { type: Object, default: () => ({}) },
    money: { type: Function, required: true },
    orderMode: { type: Object, required: true },
    linkItems: { type: Array, default: () => [] },
    saving: { type: Boolean, default: false },
    recentOrders: { type: Array, default: () => [] },
    alertEnabled: { type: Boolean, default: false },
    alertContent: { type: String, default: '' },
    isPokes: { type: Boolean, default: false },
});

const emit = defineEmits(['submit', 'select-service', 'order-completed']);

const pageTab = ref('create'); // 'create' | 'view'
const multiBuy = ref(false);
const multiModalOpen = ref(false);
const multiLinksText = ref('');
const gettingUid = ref(false);
const orderSearch = ref('');
const progressModalVisible = ref(false);




const isReactionService = computed(() => {
    const text = `${props.selectedCategory?.name || ''} ${props.service?.name || ''}`.toLowerCase();
});

// Copy from clipboard
const handlePaste = async () => {
    try {
        if (navigator.clipboard && navigator.clipboard.readText) {
            const text = await navigator.clipboard.readText();
            if (text && text.trim()) {
                if (multiBuy.value) {
                    multiLinksText.value = multiLinksText.value ? `${multiLinksText.value}\n${text.trim()}` : text.trim();
                } else {
                    props.form.link = text.trim();
                }
                message.success('Đã dán từ bộ nhớ tạm!');
            }
        }
    } catch {
        message.warning('Không thể truy cập bộ nhớ tạm.');
    }
};

// Get UID
const handleGetUid = async (customLink = null) => {
    const target = (typeof customLink === 'string' ? customLink : props.form.link || '').trim();
    if (!target) {
        message.warning('Vui lòng nhập link trước khi lấy UID!');
        return;
    }
    if (/^[0-9]{4,25}$/.test(target)) return;

    gettingUid.value = true;
    try {
        const res = await window.axios.post('/api/tool/get-uid', {
            link: target,
            path: props.selectedPlatform?.slug || 'facebook',
        });
        if (res.data?.status === 'success' && res.data?.data?.uid) {
            props.form.link = String(res.data.data.uid);
            message.success('Lấy UID thành công: ' + res.data.data.uid);
        } else {
            message.info(res.data?.message || 'Không thể lấy UID tự động, vui lòng dùng link gốc.');
        }
    } catch {
        // silent fail
    } finally {
        gettingUid.value = false;
    }
};

// Toggle reaction
const selectReaction = (key) => {
    props.form.reaction = key;
};

// Select server
const selectServer = (s) => {
    if (!s) return;
    props.form.service = s.id;
    emit('select-service', s);
    if (!props.form.quantity || props.form.quantity < (s.min || 1)) {
        props.form.quantity = s.min || 100;
    }
};

// Multi-buy parsed items
const parsedMultiItems = computed(() => {
    if (!multiBuy.value || !multiLinksText.value) return [];
    return multiLinksText.value
        .split('\n')
        .map((l) => l.trim())
        .filter(Boolean)
        .map((l) => {
            if (l.includes('|')) {
                const parts = l.split('|');
                const link = parts[0]?.trim();
                const qty = parseInt(parts[1]?.trim() || '', 10);
                return { link, quantity: !isNaN(qty) && qty > 0 ? qty : (props.form.quantity || 100) };
            }
            return { link: l, quantity: props.form.quantity || 100 };
        });
});

watch(multiBuy, (val) => {
    props.orderMode.value = val ? 'many' : 'one';
    if (val && multiLinksText.value) {
        props.form.link = multiLinksText.value;
    }
});

watch(multiLinksText, (val) => {
    if (multiBuy.value) {
        props.form.link = val;
    }
});

const totalMultiQuantity = computed(() => {
    return parsedMultiItems.value.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
});

const effectiveQuantity = computed(() => {
    if (multiBuy.value && parsedMultiItems.value.length > 0) {
        return totalMultiQuantity.value;
    }
    return Number(props.form.quantity || 0);
});

const isCustomComments = computed(() => {
    const type = String(props.service?.type || '');
    return type === 'Custom Comments' || type === 'Custom Comments Package';
});

const commentLines = computed(() => {
    if (!props.form.comments) return 0;
    return String(props.form.comments)
        .split(/\r?\n/)
        .map((l) => l.trim())
        .filter(Boolean).length;
});

watch(
    () => props.form.comments,
    () => {
        if (isCustomComments.value) {
            props.form.quantity = commentLines.value;
        }
    }
);

watch(
    () => props.service,
    (s) => {
        if (s && isCustomComments.value) {
            props.form.quantity = commentLines.value;
        }
    }
);

const isPerUnit = computed(() => {
    return props.service?.pricing_type === 'per_unit' || props.service?.pricing_type === 'per_1';
});

const unitRate = computed(() => {
    return Number(props.service?.rate_display ?? props.service?.rate ?? props.service?.price ?? 0);
});

const totalCost = computed(() => {
    const qty = effectiveQuantity.value;
    if (!qty) return 0;
    if (isPerUnit.value) {
        return unitRate.value * qty;
    }
    return (unitRate.value * qty) / 1000;
});

const userBalance = computed(() => {
    return Number(props.user?.balance || 0);
});

const isBalanceSufficient = computed(() => {
    return userBalance.value >= totalCost.value;
});

// Filter recent orders
const filteredRecentOrders = computed(() => {
    let list = props.recentOrders || [];
    if (!orderSearch.value.trim()) return list;
    const q = orderSearch.value.toLowerCase().trim();
    return list.filter((o) => {
        return (
            String(o.id).includes(q) ||
            String(o.code || '').toLowerCase().includes(q) ||
            String(o.link || '').toLowerCase().includes(q) ||
            String(o.service_name || '').toLowerCase().includes(q) ||
            String(o.status || '').toLowerCase().includes(q)
        );
    });
});

const handleSubmitOrder = () => {
    if (!props.service) {
        message.error('Vui lòng chọn một máy chủ!');
        return;
    }
    const targetLink = String(props.form.link || '').trim();
    if (!targetLink) {
        message.error('Vui lòng nhập Link hoặc UID bài viết / video!');
        return;
    }
    if (isCustomComments.value && !String(props.form.comments || '').trim()) {
        message.error('Vui lòng nhập nội dung bình luận (mỗi dòng 1 bình luận)!');
        return;
    }
    if (props.service.min && effectiveQuantity.value < props.service.min) {
        message.error(`Số lượng tối thiểu là ${props.service.min.toLocaleString()}`);
        return;
    }
    if (props.service.max && effectiveQuantity.value > props.service.max) {
        message.error(`Số lượng tối đa là ${props.service.max.toLocaleString()}`);
        return;
    }
    if (!isBalanceSufficient.value) {
        message.error('Số dư tài khoản không đủ để thanh toán!');
        return;
    }
    emit('submit');
};
</script>

<template>
    <div class="dvmxh-v1-container">
        <!-- TOP BREADCRUMB & TAB SWITCHER -->
        

        <!-- TAB 1: FORM TẠO ĐƠN HÀNG (CREATE ORDER) -->
        <div v-show="pageTab === 'create'" class="row g-4">
            <!-- Left Column (8 cols): Order Form -->
            <div class="col-xxl-8 col-xl-8 col-lg-8">
                <div class="card shadow-sm border rounded-4" style="border-color: #e2e8f0; background: #ffffff;">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="card-title text-uppercase mb-0 fw-bold fs-15 text-dark d-flex align-items-center">
                            <img
                                v-if="selectedPlatform?.icon"
                                :src="selectedPlatform.icon.startsWith('/') || selectedPlatform.icon.startsWith('http') ? selectedPlatform.icon : `/${selectedPlatform.icon}`"
                                class="rounded-1 me-2"
                                style="width: 22px; height: 22px; object-fit: contain;"
                            />
                            <span>{{ selectedPlatform?.name }}</span>
                            <span class="mx-2 text-muted">&gt;</span>
                            <span class="text-primary">{{ selectedCategory?.name }}</span>
                        </h5>
                    </div>

                    <div class="card-body p-3.5">
                        <form @submit.prevent="handleSubmitOrder">
                            <!-- Instruction & Notes Box (HƯỚNG DẪN VÀ GHI CHÚ) -->
                            <div class="p-3 mb-3 rounded-4" style="background-color: #fff9f0; border: 1px solid #ffe8cc;">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <div class="text-warning f-13 mt-0.5 fw-semibold d-flex align-items-center gap-1">
                                        <InfoCircleOutlined class="fs-5" />
                                        <span>HƯỚNG DẪN VÀ GHI CHÚ</span>
                                    </div>
                                </div>
                                <div class="f-12 fw-medium text-secondary-emphasis" style="line-height: 1.6; font-size: 12.5px;">
                                    <div v-if="selectedCategory?.desc" v-html="selectedCategory.desc"></div>
                                    <template v-else>
                                        <p class="mb-1">&bull; Các máy chủ đều sử dụng nguồn tài khoản chất lượng cao, tự động xử lý ngay sau khi tạo đơn.</p>
                                        <p class="mb-0">&bull; Mua bằng link đúng định dạng: ví dụ link bài viết, video hoặc UID trang cá nhân hợp lệ.</p>
                                    </template>
                                </div>
                            </div>

                            <!-- Link / UID Input Field -->
                            <div class="form-group mb-3">
                                <label class="form-label fw-bold text-dark fs-13 mb-1">
                                    Nhập Link hoặc UID Của Bài Viết, Video:
                                </label>

                                <div
                                    v-if="!multiBuy"
                                    class="d-flex align-items-center rounded-3 bg-white mb-2 transition-all"
                                    style="border: 1px solid #cbd5e1; padding: 4px 6px 4px 12px; min-height: 46px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);"
                                >
                                    <LinkOutlined class="text-muted me-2 fs-5 flex-shrink-0" />
                                    <input
                                        v-model="form.link"
                                        type="text"
                                        class="form-control border-0 p-0 shadow-none fs-13 bg-transparent text-dark flex-grow-1"
                                        placeholder="Nhập Link hoặc UID cần tăng tương tác..."
                                        style="outline: none;"
                                        required
                                    />
                                    <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-2">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 px-2.5 py-1.5 rounded-2 fs-12 fw-semibold text-secondary"
                                            style="background-color: #f8fafc; border-color: #e2e8f0;"
                                            title="Dán từ bộ nhớ tạm"
                                            @click="handlePaste"
                                        >
                                            <CopyOutlined />
                                            <span>Dán</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-3 py-1.5 rounded-2 fs-12 fw-bold text-white shadow-xs"
                                            style="background-color: #2563eb; border-color: #2563eb;"
                                            :disabled="gettingUid"
                                            @click="() => handleGetUid()"
                                        >
                                            <LoadingOutlined v-if="gettingUid" />
                                            <SearchOutlined v-else />
                                            <span>{{ gettingUid ? 'Đang tìm...' : 'Lấy UID' }}</span>
                                        </button>
                                    </div>
                                </div>

                                <div v-else class="mb-2">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="text-muted fs-12">Mỗi dòng một link (định dạng: <code>link | số lượng</code>)</span>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded-2 fs-12 fw-semibold text-secondary"
                                            @click="handlePaste"
                                        >
                                            <CopyOutlined />
                                            <span>Dán</span>
                                        </button>
                                    </div>
                                    <textarea
                                        v-model="multiLinksText"
                                        rows="4"
                                        class="form-control fs-13 py-2 px-3 font-monospace"
                                        placeholder="https://facebook.com/link1&#10;https://facebook.com/link2&#10;Hoặc: https://facebook.com/link1 | 50"
                                        style="border-radius: 8px; border-color: #cbd5e1;"
                                    ></textarea>
                                    <div v-if="parsedMultiItems.length > 0" class="d-flex align-items-center justify-content-between mt-1 bg-light py-1 px-2 rounded-2 border">
                                        <span class="text-muted fs-12">
                                            Đã nhận diện: <strong class="text-primary">{{ parsedMultiItems.length }}</strong> link
                                        </span>
                                        <span class="text-muted fs-12">
                                            Tổng số lượng: <strong class="text-danger">{{ totalMultiQuantity.toLocaleString() }}</strong>
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-2 pt-1 flex-wrap gap-2">
                                    <div class="form-check">
                                        <input
                                            id="multiModeSwitch"
                                            v-model="multiModalOpen"
                                            class="form-check-input"
                                            type="checkbox"
                                            style="cursor: pointer;"
                                        />
                                        <label
                                            class="form-check-label text-dark fs-13 cursor-pointer user-select-none fw-medium"
                                            for="multiModeSwitch"
                                        >
                                            Mua Nhiều Đơn Cùng Lúc (Multi-Link)
                                        </label>
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 fs-11 fw-semibold d-inline-flex align-items-center gap-1"
                                        @click="multiModalOpen = true"
                                    >
                                        <ShoppingCartOutlined />
                                        <span>Mở giao diện mua cùng lúc</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Server Selection (Chọn máy chủ) -->
                            <div class="mb-3">
                                <label class="form-label fw-bold text-dark fs-13">Chọn máy chủ:</label>
                                <div class="mb-2">
                                    <template v-if="filteredServices && filteredServices.length > 0">
                                        <div
                                            v-for="s in filteredServices"
                                            :key="s.id"
                                            class="mb-2 position-relative cursor-pointer"
                                            @click="selectServer(s)"
                                        >
                                            <input
                                                :id="`provider-server-${s.id}`"
                                                type="radio"
                                                class="server-radio-input d-none"
                                                name="provider_server"
                                                :value="s.id"
                                                :checked="String(form.service) === String(s.id)"
                                                @change="selectServer(s)"
                                            />
                                            <label
                                                class="server-label-wrap d-flex align-items-center justify-content-between gap-3 w-100 cursor-pointer"
                                                :htmlFor="`provider-server-${s.id}`"
                                            >
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="d-flex align-items-center flex-shrink-0">
                                                        <div class="server-custom-radio"></div>
                                                    </div>
                                                    <div class="d-flex flex-column gap-1">
                                                        <div class="fw-medium f-13 server-name text-dark" style="transition: color 0.18s ease; line-height: 1.5;">
                                                            <span class="server-index me-1 align-middle">
                                                                {{ s.id }}
                                                            </span>
                                                            <span class="fw-medium f-12">{{ s.name }}</span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="badge bg-success fw-semibold f-10">
                                                                <span class="dhAmount">{{ money(s.rate_display ?? s.rate) }}{{ s.pricing_type === 'per_unit' ? '/1' : '/1.000' }}</span>
                                                            </span>
                                                            <span v-if="s.is_active !== false" class="badge bg-primary-subtle text-primary f-10">
                                                                Hoạt động
                                                            </span>
                                                            <span v-else class="badge bg-danger text-white f-10">
                                                                Bảo trì
                                                            </span>
                                                            <span v-if="s.refill" class="badge bg-warning-subtle text-warning f-10">
                                                                Có Bảo Hành
                                                            </span>
                                                            <span v-if="s.cancel" class="badge bg-danger-subtle text-danger f-10">
                                                                Có Hủy Đơn
                                                            </span>
                                                            <span class="badge bg-info-subtle text-info f-10">
                                                                Tự động
                                                            </span>
                                                            <ServiceAttributeBadges :attributes="s.attributes" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </template>
                                    <div v-else class="alert alert-warning py-2 fs-13 mb-0">
                                        Hiện chưa có máy chủ nào hoạt động cho dịch vụ này.
                                    </div>
                                </div>
                            </div>

                            <!-- 4 METRIC CARDS BELOW SELECTED SERVER -->
                            <div v-if="service" id="informationServer" class="mt-3">
                                <div id="serverInfoMenu" class="row g-2 mb-3">
                                    <div class="col-6 col-lg-3">
                                        <div class="bg-light px-3 py-2 rounded-3 fw-semibold" style="border: 1px solid #e2e8f0;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avtar avtar-xs bg-light-success d-flex justify-content-center align-items-center" style="width: 34px; height: 34px; border-radius: 8px;">
                                                    <img src="https://wowdash.wowtheme7.com/demo/assets/images/pricing/price-icon3.png" alt="pack" style="width: 22px; height: 22px; object-fit: contain;" />
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <small class="text-muted text-truncate d-block f-11 mb-0.5">Mã gói</small>
                                                    <div class="mt-0 f-13 fw-bold text-dark">#{{ service.id }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 col-lg-3">
                                        <div class="bg-light px-3 py-2 rounded-3 fw-semibold" style="border: 1px solid #e2e8f0;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avtar avtar-xs bg-light-info d-flex justify-content-center align-items-center" style="width: 34px; height: 34px; border-radius: 8px;">
                                                    <img src="https://cdn-icons-png.flaticon.com/128/15301/15301840.png" alt="rate" style="width: 22px; height: 22px; object-fit: contain;" />
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <small class="text-muted text-truncate d-block f-11 mb-0.5">Giá tương tác</small>
                                                    <div class="mt-0 f-13 fw-bold text-primary">{{ money(service.rate_display ?? service.rate) }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 col-lg-3">
                                        <div class="bg-light px-3 py-2 rounded-3 fw-semibold" style="border: 1px solid #e2e8f0;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avtar avtar-xs bg-light-warning d-flex justify-content-center align-items-center" style="width: 34px; height: 34px; border-radius: 8px;">
                                                    <img src="https://cdn-icons-png.flaticon.com/128/10336/10336471.png" alt="min" style="width: 22px; height: 22px; object-fit: contain;" />
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <small class="text-muted text-truncate d-block f-11 mb-0.5">Mua tối thiểu</small>
                                                    <div class="mt-0 f-13 fw-bold text-dark">{{ Number(service.min || 1).toLocaleString() }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 col-lg-3">
                                        <div class="bg-light px-3 py-2 rounded-3 fw-semibold" style="border: 1px solid #e2e8f0;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avtar avtar-xs bg-light-warning d-flex justify-content-center align-items-center" style="width: 34px; height: 34px; border-radius: 8px;">
                                                    <img src="https://cdn-icons-png.flaticon.com/128/7446/7446910.png" alt="max" style="width: 22px; height: 22px; object-fit: contain;" />
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <small class="text-muted text-truncate d-block f-11 mb-0.5">Mua tối đa</small>
                                                    <div class="mt-0 f-13 fw-bold text-dark">{{ Number(service.max || 9999999).toLocaleString() }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Server Description Box -->
                                <div class="p-3 rounded-3 bg-light mb-3" style="border: 1px solid #e2e8f0;">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <div class="fw-semibold text-muted small text-uppercase f-11">Mô tả máy chủ:</div>
                                          
                                              
                                        </div>
                                    </div>
                                    <div
                                        class="fw-medium text-dark f-13"
                                        style="line-height: 1.6;"
                                        v-html="service.desc || service.description || 'Không có ghi chú thêm cho máy chủ này.'"
                                    ></div>
                                </div>
                            </div>

                            
                            <!-- Comments Field (Chỉ hiện khi dịch vụ yêu cầu nhập Custom Comments) -->
                            <div v-if="isCustomComments" class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold text-dark fs-13 mb-0" for="v1_comments">
                                        Nội dung bình luận (Mỗi dòng 1 bình luận): <span class="text-danger">*</span>
                                    </label>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12">
                                        Đã nhập: {{ commentLines }} bình luận
                                    </span>
                                </div>
                                <textarea
                                    id="v1_comments"
                                    v-model="form.comments"
                                    rows="6"
                                    class="form-control fs-13 font-monospace py-2 px-3"
                                    placeholder="Nội dung bình luận 1&#10;Nội dung bình luận 2&#10;Nội dung bình luận 3..."
                                    style="border-radius: 8px; border-color: #cbd5e1;"
                                    required
                                ></textarea>
                                <div class="text-muted fs-11 mt-1">
                                    Mỗi dòng tương ứng với 1 bình luận. Số lượng mua sẽ tự động tính theo số dòng bình luận bạn nhập.
                                </div>
                            </div>

                            <!-- Quantity Field -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold text-dark fs-13 mb-0" for="v1_quantity">
                                        {{ multiBuy ? 'Số lượng mỗi link:' : 'Số lượng cần tăng:' }}
                                        <span class="text-muted fw-normal">
                                            ({{ Number(service?.min || 1).toLocaleString() }} ~ {{ Number(service?.max || 9999999).toLocaleString() }})
                                        </span>
                                    </label>
                                    <span v-if="multiBuy && parsedMultiItems.length > 0" class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12">
                                        Tổng: {{ effectiveQuantity.toLocaleString() }}
                                    </span>
                                </div>
                                <input
                                    id="v1_quantity"
                                    v-model.number="form.quantity"
                                    type="number"
                                    class="form-control fs-14 fw-semibold py-2 px-3"
                                    placeholder="Nhập số lượng"
                                    :disabled="isCustomComments"
                                    :min="service?.min || 1"
                                    :max="service?.max || 9999999"
                                    style="border-radius: 8px; border-color: #cbd5e1;"
                                    required
                                />
                            </div>

                            <!-- Note Field (Khi không phải dịch vụ bình luận) -->
                            <div v-if="!isCustomComments" class="mb-3">
                                <label class="form-label fw-bold text-dark fs-13 mb-1" for="v1_note">Ghi chú (Tùy chọn):</label>
                                <textarea
                                    id="v1_note"
                                    v-model="form.runs"
                                    class="form-control fs-13"
                                    rows="2"
                                    placeholder="Nhập ghi chú đơn hàng nếu cần..."
                                    style="border-radius: 8px; border-color: #cbd5e1;"
                                ></textarea>
                            </div>

                            <!-- Total Payment Box (Thatim / dvmxhv1 Exact Layout) -->
                            <div class="p-3 rounded-4 mb-3" style="background: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.2);">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <div
                                            class="rounded-3 d-flex align-items-center justify-content-center"
                                            style="width: 40px; height: 40px; background: rgba(37, 99, 235, 0.15); color: #2563eb;"
                                        >
                                            <WalletOutlined class="fs-4" />
                                        </div>
                                        <div class="d-flex flex-column fw-medium">
                                            <div class="d-flex align-items-center gap-1.5">
                                                <span class="text-uppercase fw-bold f-10 text-muted" style="letter-spacing: 0.5px;">TỔNG THANH TOÁN</span>
                                                <span v-if="multiBuy && parsedMultiItems.length > 0" class="badge bg-primary-subtle text-primary border border-primary-subtle f-10 py-0.5 px-1.5">
                                                    {{ parsedMultiItems.length }} link
                                                </span>
                                            </div>
                                            <span class="f-20 fw-bold text-primary mt-0.5">
                                                {{ money(totalCost) }}
                                            </span>
                                            <div class="fs-12 text-muted mt-0.5">
                                                Số dư ví: <strong class="text-dark">{{ money(userBalance) }}</strong>
                                                <span v-if="isBalanceSufficient" class="text-success ms-2 fw-semibold">
                                                    <CheckCircleOutlined /> Đủ thanh toán
                                                </span>
                                                <span v-else class="text-danger ms-2 fw-semibold">
                                                    <CloseCircleOutlined /> Không đủ số dư
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <button
                                            type="submit"
                                            :disabled="saving || !service"
                                            class="btn btn-primary d-flex align-items-center justify-content-center gap-2 px-4 py-2.5 fw-semibold rounded-3 shadow-sm"
                                            style="background: #2563eb; border: none; font-size: 14px;"
                                        >
                                            <LoadingOutlined v-if="saving" />
                                            <ShoppingCartOutlined v-else />
                                            <span>{{ saving ? 'Đang tạo...' : 'Tạo tiến trình đặt hàng' }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column (4 cols): Profile & Important Notices -->
            <div class="col-xxl-4 col-xl-4 col-lg-4">
                <!-- Profile Card (Exact Thatim Layout) -->
                <div class="card card-body p-3 shadow-sm border rounded-4 mb-3" style="border-color: #e2e8f0; background: #ffffff;">
                    <div class="d-flex align-items-center mb-1">
                        <div class="flex-shrink-0">
                            <img
                                :src="`https://ui-avatars.com/api/?background=2563eb&color=fff&name=${encodeURIComponent(user.name || user.username || 'User')}`"
                                alt="avatar"
                                class="rounded-circle"
                                height="38"
                                width="38"
                            />
                        </div>
                        <div class="flex-grow-1 ms-2" style="line-height: 1.2;">
                            <h6 class="mb-0 fw-bold text-dark fs-14">
                                {{ user.name || user.username || 'Khách hàng' }}
                            </h6>
                            <span class="f-12 text-muted fw-medium">{{ user.email || user.phone || 'Thành viên' }}</span>
                        </div>
                    </div>

                    <div style="border-bottom: 1px dashed #e2e8f0; margin: 12px 0;"></div>

                    <!-- 4 Stat Boxes (2x2 Grid) -->
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <div class="bg-light-subtle px-3 py-2 rounded-4" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                                <small class="text-muted d-block fw-semibold f-11">Số dư</small>
                                <span class="fw-bold f-14 text-primary">{{ money(user.balance || 0) }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light-subtle px-3 py-2 rounded-4" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                                <small class="text-muted d-block fw-semibold f-11">Cấp bậc</small>
                                <div class="fw-bold f-14 text-warning text-uppercase">
                                    {{ userStats?.displayLevelName || user.level || 'ĐỒNG' }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light-subtle px-3 py-2 rounded-4" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                                <small class="text-muted d-block fw-semibold f-11">Tổng nạp</small>
                                <span class="fw-bold f-14 text-primary">{{ money(userStats?.totalDeposit || user.total_deposit || 0) }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light-subtle px-3 py-2 rounded-4" style="border: 1px solid #e2e8f0; background: #f8fafc;">
                                <small class="text-muted d-block fw-semibold f-11">Nạp tháng</small>
                                <div class="fw-bold f-14 text-primary">
                                    {{ money(userStats?.totalDepositThisMonth || 0) }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Action Links -->
                    <div class="row g-2 text-center mt-2 pt-2 border-top">
                        <div class="col-3">
                            <Link href="/client/deposit" class="text-decoration-none d-block quick-action-link">
                                <div class="avtar avtar-s btn-light-primary rounded-4 mx-auto d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <CreditCardOutlined />
                                </div>
                                <p class="mt-1.5 mb-0 f-11 text-muted fw-semibold text-nowrap">Nạp tiền</p>
                            </Link>
                        </div>
                        <div class="col-3">
                            <Link href="/client/orders" class="text-decoration-none d-block quick-action-link">
                                <div class="avtar avtar-s btn-light-info rounded-4 mx-auto d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <UnorderedListOutlined />
                                </div>
                                <p class="mt-1.5 mb-0 f-11 text-muted fw-semibold text-nowrap">Đơn hàng</p>
                            </Link>
                        </div>
                        <div class="col-3">
                            <Link href="/client/levels" class="text-decoration-none d-block quick-action-link">
                                <div class="avtar avtar-s btn-light-warning rounded-4 mx-auto d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <ThunderboltOutlined />
                                </div>
                                <p class="mt-1.5 mb-0 f-11 text-muted fw-semibold text-nowrap">Cấp bậc</p>
                            </Link>
                        </div>
                        <div class="col-3">
                            <Link href="/client/tickets" class="text-decoration-none d-block quick-action-link">
                                <div class="avtar avtar-s btn-light-success rounded-4 mx-auto d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <QuestionCircleOutlined />
                                </div>
                                <p class="mt-1.5 mb-0 f-11 text-muted fw-semibold text-nowrap">Hỗ trợ</p>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Important Notice Card -->
                <div class="card card-body p-3 shadow-sm border rounded-4" style="border-color: #e2e8f0; background: #ffffff;">
                    <h6 class="fw-bold fs-14 text-dark mb-2.5 d-flex align-items-center gap-1.5">
                        <SafetyCertificateOutlined class="text-warning" />
                        <span>Lưu ý quan trọng</span>
                    </h6>
                    <ul class="list-unstyled mb-0 f-12 text-muted d-flex flex-column gap-2" style="line-height: 1.5;">
                        <li class="d-flex align-items-start gap-1.5">
                            <CheckCircleOutlined class="text-success mt-0.5 flex-shrink-0" />
                            <span>Vui lòng kiểm tra kỹ đường link trước khi tạo đơn, để bài viết/kênh ở chế độ <b>Công khai</b>.</span>
                        </li>
                        <li class="d-flex align-items-start gap-1.5">
                            <CheckCircleOutlined class="text-success mt-0.5 flex-shrink-0" />
                            <span>Không mua 2 đơn cùng lúc cho 1 link trên cùng 1 máy chủ khi đơn cũ chưa hoàn thành.</span>
                        </li>
                        <li class="d-flex align-items-start gap-1.5">
                            <CheckCircleOutlined class="text-success mt-0.5 flex-shrink-0" />
                            <span>Đơn hàng đã bấm tạo sẽ tự động trừ tiền và đẩy vào hệ thống, không thể hoàn tác nếu điền sai link.</span>
                        </li>
                        <li class="d-flex align-items-start gap-1.5">
                            <CheckCircleOutlined class="text-success mt-0.5 flex-shrink-0" />
                            <span>Nếu gặp sự cố, vui lòng sao chép mã đơn và mở <b>Ticket hỗ trợ</b> để được xử lý nhanh nhất.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- TAB 2: LỊCH SỬ ĐƠN HÀNG (ORDER HISTORY) -->
        <div v-show="pageTab === 'view'" class="card shadow-sm border rounded-4" style="border-color: #e2e8f0; background: #ffffff;">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="mb-0 fw-bold fs-15 text-dark">
                    Lịch sử đơn hàng gần đây
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <input
                        v-model="orderSearch"
                        type="text"
                        class="form-control form-control-sm"
                        style="width: 220px; border-radius: 6px;"
                        placeholder="Tìm kiếm đơn..."
                    />
                    <Link href="/client/orders" class="btn btn-sm btn-outline-primary rounded-pill px-3 fs-12 fw-semibold">
                        Tất cả đơn hàng &rarr;
                    </Link>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 fs-13">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">Mã</th>
                                <th>Dịch vụ</th>
                                <th>Link / UID</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-end">Thanh toán</th>
                                <th class="text-center">Trạng thái</th>
                                <th class="text-end">Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!filteredRecentOrders.length">
                                <td colspan="7" class="text-center py-5 text-muted">
                                    Chưa có đơn hàng nào cho dịch vụ này.
                                </td>
                            </tr>
                            <tr v-for="ord in filteredRecentOrders" :key="ord.id">
                                <td class="text-center fw-bold text-primary">#{{ ord.code || ord.id }}</td>
                                <td class="fw-medium text-dark">{{ ord.service_name }}</td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px;" :title="ord.link">
                                        {{ ord.link }}
                                    </span>
                                </td>
                                <td class="text-center fw-bold">{{ Number(ord.quantity || 0).toLocaleString() }}</td>
                                <td class="text-end fw-bold text-success">{{ money(ord.cost) }}</td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-2.5 py-1 fw-semibold" :class="{
                                        'bg-success': ord.status === 'Completed' || ord.status === 'Hoàn thành',
                                        'bg-primary': ord.status === 'Running' || ord.status === 'Active' || ord.status === 'Đang chạy',
                                        'bg-warning text-dark': ord.status === 'Pending' || ord.status === 'Chờ duyệt',
                                        'bg-danger': ord.status === 'Cancelled' || ord.status === 'Đã hủy',
                                    }">
                                        {{ ord.status }}
                                    </span>
                                </td>
                                <td class="text-end text-muted fs-12">{{ ord.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Mua Nhiều Đơn Cùng Lúc -->
        <MultiOrderModal
            :open="multiModalOpen"
            :servers="filteredServices && filteredServices.length > 0 ? filteredServices : services"
            :initial-server-id="form.service"
            :money="money"
            :user-balance="Number(userStats?.balance ?? user?.balance ?? 0)"
            @close="multiModalOpen = false"
            @order-completed="() => { emit('order-completed'); }"
        />
    </div>
</template>

<style>
/* ==========================================================================
   Complete Self-Contained Velzon & Thatim CSS for Order V1
   ========================================================================== */
.dvmxh-v1-container {
    --dh-border-color: #e2e8f0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #1e293b;
}

/* Grid System */
.dvmxh-v1-container .row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -0.75rem;
    margin-left: -0.75rem;
}
.dvmxh-v1-container .row > * {
    flex-shrink: 0;
    width: 100%;
    max-width: 100%;
    padding-right: 0.75rem;
    padding-left: 0.75rem;
}
.dvmxh-v1-container .g-2 {
    margin-right: -0.25rem;
    margin-left: -0.25rem;
}
.dvmxh-v1-container .g-2 > * {
    padding-right: 0.25rem;
    padding-left: 0.25rem;
}
.dvmxh-v1-container .g-4 {
    margin-right: -1rem;
    margin-left: -1rem;
}
.dvmxh-v1-container .g-4 > * {
    padding-right: 1rem;
    padding-left: 1rem;
}

.dvmxh-v1-container .col-3 { width: 25%; }
.dvmxh-v1-container .col-6 { width: 50%; }
.dvmxh-v1-container .col-12 { width: 100%; }

@media (min-width: 992px) {
    .dvmxh-v1-container .col-lg-3 { width: 25%; }
    .dvmxh-v1-container .col-lg-8 { width: 66.66667%; }
    .dvmxh-v1-container .col-lg-4 { width: 33.33333%; }
}
@media (min-width: 1200px) {
    .dvmxh-v1-container .col-xl-8 { width: 66.66667%; }
    .dvmxh-v1-container .col-xl-4 { width: 33.33333%; }
}
@media (min-width: 1400px) {
    .dvmxh-v1-container .col-xxl-8 { width: 66.66667%; }
    .dvmxh-v1-container .col-xxl-4 { width: 33.33333%; }
}

/* Flex utilities */
.dvmxh-v1-container .d-flex { display: flex !important; }
.dvmxh-v1-container .d-none { display: none !important; }
.dvmxh-v1-container .d-block { display: block !important; }
.dvmxh-v1-container .d-inline-flex { display: inline-flex !important; }
.dvmxh-v1-container .d-inline-block { display: inline-block !important; }
.dvmxh-v1-container .align-items-center { align-items: center !important; }
.dvmxh-v1-container .align-items-start { align-items: flex-start !important; }
.dvmxh-v1-container .justify-content-between { justify-content: space-between !important; }
.dvmxh-v1-container .justify-content-center { justify-content: center !important; }
.dvmxh-v1-container .justify-content-start { justify-content: flex-start !important; }
.dvmxh-v1-container .flex-column { flex-direction: column !important; }
.dvmxh-v1-container .flex-wrap { flex-wrap: wrap !important; }
.dvmxh-v1-container .flex-shrink-0 { flex-shrink: 0 !important; }
.dvmxh-v1-container .flex-grow-1 { flex-grow: 1 !important; }

/* Gaps */
.dvmxh-v1-container .gap-1 { gap: 0.25rem !important; }
.dvmxh-v1-container .gap-1\.5 { gap: 0.375rem !important; }
.dvmxh-v1-container .gap-2 { gap: 0.5rem !important; }
.dvmxh-v1-container .gap-3 { gap: 1rem !important; }
.dvmxh-v1-container .gap-4 { gap: 1.5rem !important; }

/* Margins & Paddings */
.dvmxh-v1-container .m-0 { margin: 0 !important; }
.dvmxh-v1-container .mb-0 { margin-bottom: 0 !important; }
.dvmxh-v1-container .mb-1 { margin-bottom: 0.25rem !important; }
.dvmxh-v1-container .mb-2 { margin-bottom: 0.5rem !important; }
.dvmxh-v1-container .mb-2\.5 { margin-bottom: 0.625rem !important; }
.dvmxh-v1-container .mb-3 { margin-bottom: 1rem !important; }
.dvmxh-v1-container .mb-4 { margin-bottom: 1.5rem !important; }
.dvmxh-v1-container .mt-0 { margin-top: 0 !important; }
.dvmxh-v1-container .mt-0\.5 { margin-top: 0.125rem !important; }
.dvmxh-v1-container .mt-1 { margin-top: 0.25rem !important; }
.dvmxh-v1-container .mt-1\.5 { margin-top: 0.375rem !important; }
.dvmxh-v1-container .mt-2 { margin-top: 0.5rem !important; }
.dvmxh-v1-container .mt-3 { margin-top: 1rem !important; }
.dvmxh-v1-container .mt-4 { margin-top: 1.5rem !important; }
.dvmxh-v1-container .ms-1 { margin-left: 0.25rem !important; }
.dvmxh-v1-container .ms-2 { margin-left: 0.5rem !important; }
.dvmxh-v1-container .ms-auto { margin-left: auto !important; }
.dvmxh-v1-container .me-1 { margin-right: 0.25rem !important; }
.dvmxh-v1-container .me-2 { margin-right: 0.5rem !important; }
.dvmxh-v1-container .p-0 { padding: 0 !important; }
.dvmxh-v1-container .p-1 { padding: 0.25rem !important; }
.dvmxh-v1-container .p-2 { padding: 0.5rem !important; }
.dvmxh-v1-container .p-3 { padding: 1rem !important; }
.dvmxh-v1-container .p-3\.5 { padding: 14px !important; }
.dvmxh-v1-container .px-1\.5 { padding-left: 0.375rem !important; padding-right: 0.375rem !important; }
.dvmxh-v1-container .px-2 { padding-left: 0.5rem !important; padding-right: 0.5rem !important; }
.dvmxh-v1-container .px-2\.5 { padding-left: 0.625rem !important; padding-right: 0.625rem !important; }
.dvmxh-v1-container .px-3 { padding-left: 1rem !important; padding-right: 1rem !important; }
.dvmxh-v1-container .px-4 { padding-left: 1.5rem !important; padding-right: 1.5rem !important; }
.dvmxh-v1-container .py-0\.5 { padding-top: 0.125rem !important; padding-bottom: 0.125rem !important; }
.dvmxh-v1-container .py-1 { padding-top: 0.25rem !important; padding-bottom: 0.25rem !important; }
.dvmxh-v1-container .py-1\.5 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }
.dvmxh-v1-container .py-2 { padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; }
.dvmxh-v1-container .py-2\.5 { padding-top: 0.625rem !important; padding-bottom: 0.625rem !important; }
.dvmxh-v1-container .py-3 { padding-top: 1rem !important; padding-bottom: 1rem !important; }
.dvmxh-v1-container .py-5 { padding-top: 3rem !important; padding-bottom: 3rem !important; }
.dvmxh-v1-container .pt-2 { padding-top: 0.5rem !important; }

/* Card */
.dvmxh-v1-container .card {
    position: relative;
    display: flex;
    flex-direction: column;
    min-width: 0;
    word-wrap: break-word;
    background-color: #fff;
    background-clip: border-box;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
}
.dvmxh-v1-container .card-header {
    padding: 1rem 1.25rem;
    margin-bottom: 0;
    background-color: #fff;
    border-bottom: 1px solid #e2e8f0;
    border-top-left-radius: 16px;
    border-top-right-radius: 16px;
}
.dvmxh-v1-container .card-body {
    flex: 1 1 auto;
    padding: 1.25rem;
}
.dvmxh-v1-container .card-title {
    margin-bottom: 0.5rem;
}

/* Borders */
.dvmxh-v1-container .border { border: 1px solid #e2e8f0 !important; }
.dvmxh-v1-container .border-0 { border: 0 !important; }
.dvmxh-v1-container .border-top { border-top: 1px solid #e2e8f0 !important; }
.dvmxh-v1-container .border-bottom { border-bottom: 1px solid #e2e8f0 !important; }

/* Rounded */
.dvmxh-v1-container .rounded-1 { border-radius: 4px !important; }
.dvmxh-v1-container .rounded-2 { border-radius: 6px !important; }
.dvmxh-v1-container .rounded-3 { border-radius: 8px !important; }
.dvmxh-v1-container .rounded-4 { border-radius: 16px !important; }
.dvmxh-v1-container .rounded-circle { border-radius: 50% !important; }
.dvmxh-v1-container .rounded-pill { border-radius: 50rem !important; }

/* Buttons */
.dvmxh-v1-container .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 500;
    line-height: 1.5;
    text-align: center;
    vertical-align: middle;
    cursor: pointer;
    user-select: none;
    border: 1px solid transparent;
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
    border-radius: 6px;
    transition: all 0.15s ease-in-out;
    text-decoration: none;
}
.dvmxh-v1-container .btn-primary {
    color: #fff !important;
    background-color: #2563eb !important;
    border-color: #2563eb !important;
}
.dvmxh-v1-container .btn-primary:hover {
    background-color: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
}
.dvmxh-v1-container .btn-light {
    color: #334155 !important;
    background-color: #f8fafc !important;
    border-color: #e2e8f0 !important;
}
.dvmxh-v1-container .btn-light:hover {
    background-color: #f1f5f9 !important;
}
.dvmxh-v1-container .btn-outline-primary {
    color: #2563eb !important;
    border-color: #2563eb !important;
    background: transparent !important;
}
.dvmxh-v1-container .btn-outline-primary:hover {
    background: #2563eb !important;
    color: #fff !important;
}

/* Forms */
.dvmxh-v1-container .form-control {
    display: block;
    width: 100%;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    font-weight: 400;
    line-height: 1.5;
    color: #1e293b;
    background-color: #fff;
    background-clip: padding-box;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out;
}
.dvmxh-v1-container .form-control:focus {
    border-color: #2563eb;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
}
.dvmxh-v1-container .form-label {
    margin-bottom: 0.35rem;
    font-size: 0.8125rem;
}
.dvmxh-v1-container .form-switch .form-check-input {
    width: 2.2em;
    height: 1.2em;
    background-color: #cbd5e1;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='white'/%3e%3c/svg%3e");
    background-position: left center;
    background-repeat: no-repeat;
    border-radius: 2em;
    transition: all .15s ease-in-out;
    cursor: pointer;
    appearance: none;
    border: 1px solid #cbd5e1;
    display: inline-block;
    vertical-align: middle;
    margin-right: 8px;
}
.dvmxh-v1-container .form-switch .form-check-input:checked {
    background-position: right center;
    background-color: #2563eb;
    border-color: #2563eb;
}

/* Badges */
.dvmxh-v1-container .badge {
    display: inline-block;
    padding: 0.35em 0.65em;
    font-size: 0.75em;
    font-weight: 600;
    line-height: 1;
    color: #fff;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 0.25rem;
}
.dvmxh-v1-container .bg-success { background-color: #10b981 !important; color: #fff !important; }
.dvmxh-v1-container .bg-primary { background-color: #2563eb !important; color: #fff !important; }
.dvmxh-v1-container .bg-warning { background-color: #f59e0b !important; color: #fff !important; }
.dvmxh-v1-container .bg-danger { background-color: #ef4444 !important; color: #fff !important; }
.dvmxh-v1-container .bg-light { background-color: #f8fafc !important; }
.dvmxh-v1-container .bg-white { background-color: #fff !important; }

/* Colors */
.dvmxh-v1-container .text-dark { color: #0f172a !important; }
.dvmxh-v1-container .text-muted { color: #64748b !important; }
.dvmxh-v1-container .text-primary { color: #2563eb !important; }
.dvmxh-v1-container .text-success { color: #10b981 !important; }
.dvmxh-v1-container .text-danger { color: #ef4444 !important; }
.dvmxh-v1-container .text-warning { color: #f59e0b !important; }
.dvmxh-v1-container .text-white { color: #fff !important; }

/* Typography */
.dvmxh-v1-container .fw-bold { font-weight: 700 !important; }
.dvmxh-v1-container .fw-semibold { font-weight: 600 !important; }
.dvmxh-v1-container .fw-medium { font-weight: 500 !important; }
.dvmxh-v1-container .text-uppercase { text-transform: uppercase !important; }
.dvmxh-v1-container .fs-10 { font-size: 10px !important; }
.dvmxh-v1-container .fs-11 { font-size: 11px !important; }
.dvmxh-v1-container .fs-12 { font-size: 12px !important; }
.dvmxh-v1-container .fs-13 { font-size: 13px !important; }
.dvmxh-v1-container .fs-14 { font-size: 14px !important; }
.dvmxh-v1-container .fs-15 { font-size: 15px !important; }
.dvmxh-v1-container .fs-16 { font-size: 16px !important; }
.dvmxh-v1-container .fs-18 { font-size: 18px !important; }
.dvmxh-v1-container .fs-20 { font-size: 20px !important; }
.dvmxh-v1-container .font-monospace { font-family: SFMono-Regular,Menlo,Monaco,Consolas,"Liberation Mono","Courier New",monospace !important; }

/* Tab page buttons */
.dvmxh-v1-container .tab-page-btn {
    border: none;
    background: transparent;
    color: #64748b;
    transition: all 0.2s ease-in-out;
}
.dvmxh-v1-container .tab-page-btn.active-tab {
    background: #2563eb !important;
    color: #ffffff !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
}

/* Server Radio Card Wrap */
.dvmxh-v1-container .server-radio-input {
    display: none !important;
}
.dvmxh-v1-container .server-label-wrap {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    cursor: pointer;
    background: #ffffff;
    transition: all 0.2s ease-in-out;
    display: flex;
    margin-bottom: 8px;
    user-select: none;
    position: relative;
    overflow: hidden;
}
.dvmxh-v1-container .server-label-wrap::after {
    content: "";
    background: #2563eb;
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    height: 25px;
    width: 3px;
    border-radius: 12px 0 0 12px;
    opacity: 0;
    transition: opacity 0.18s;
}
.dvmxh-v1-container .server-label-wrap:hover {
    border-color: #93c5fd !important;
    background-color: #f8fafc;
}
.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap {
    border-color: #2563eb !important;
    background-color: #f0f7ff !important;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
}
.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap::after {
    opacity: 1;
}
.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap .server-name {
    color: #2563eb !important;
}

/* Radio circle inside card */
.dvmxh-v1-container .server-custom-radio {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 2px solid #cbd5e1;
    background: #ffffff;
    transition: all 0.2s;
    display: inline-block;
    margin-right: 8px;
    position: relative;
}
.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap .server-custom-radio {
    border-color: #2563eb;
    background: #2563eb;
    box-shadow: inset 0 0 0 3.5px #ffffff;
}

/* Server Index badge (ID) */
.dvmxh-v1-container .server-index {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: auto !important;
    min-width: 24px !important;
    height: 22px !important;
    border-radius: 6px !important;
    background: #2563eb !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 11px !important;
    padding: 0 7px !important;
    white-space: nowrap !important;
}
.dvmxh-v1-container .server-radio-input:checked + .server-label-wrap .server-index {
    background: #1d4ed8 !important;
    color: #ffffff !important;
    box-shadow: 0 2px 6px rgba(29, 78, 216, 0.4) !important;
}

/* Metric bar */
.dvmxh-v1-container #serverInfoMenu .bg-light {
    background-color: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    padding: 10px 14px !important;
    border-radius: 10px !important;
}
.dvmxh-v1-container #serverInfoMenu small {
    font-size: 11px !important;
    color: #64748b !important;
    font-weight: 500 !important;
    margin-bottom: 2px !important;
}
.dvmxh-v1-container #serverInfoMenu .f-13 {
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #1e293b !important;
}

/* Floating Reaction Dock */
.dvmxh-v1-container .reaction-item {
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.dvmxh-v1-container .reaction-item:hover {
    transform: translateY(-3px) scale(1.08);
}

/* Quick action links in Profile card */
.dvmxh-v1-container .quick-action-link {
    transition: all 0.2s ease-in-out;
}
.dvmxh-v1-container .quick-action-link .avtar {
    transition: all 0.2s ease-in-out;
}
.dvmxh-v1-container .quick-action-link:hover .avtar {
    background-color: #2563eb !important;
    color: #ffffff !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
}
.dvmxh-v1-container .quick-action-link:hover p {
    color: #2563eb !important;
}

/* Avatars & Badges */
.dvmxh-v1-container .btn-light-primary {
    background-color: rgba(37, 99, 235, 0.12) !important;
    color: #2563eb !important;
}
.dvmxh-v1-container .btn-light-info {
    background-color: rgba(14, 165, 233, 0.12) !important;
    color: #0284c7 !important;
}
.dvmxh-v1-container .btn-light-warning {
    background-color: rgba(245, 158, 11, 0.12) !important;
    color: #d97706 !important;
}
.dvmxh-v1-container .btn-light-success {
    background-color: rgba(16, 185, 129, 0.12) !important;
    color: #059669 !important;
}

.dvmxh-v1-container .bg-light-success {
    background-color: rgba(16, 185, 129, 0.12) !important;
    color: #059669 !important;
}
.dvmxh-v1-container .bg-light-info {
    background-color: rgba(14, 165, 233, 0.12) !important;
    color: #0284c7 !important;
}
.dvmxh-v1-container .bg-light-warning {
    background-color: rgba(245, 158, 11, 0.12) !important;
    color: #d97706 !important;
}

.dvmxh-v1-container .badge.bg-primary-subtle {
    background-color: #eff6ff !important;
    color: #2563eb !important;
    border: 1px solid rgba(37, 99, 235, 0.15);
}
.dvmxh-v1-container .badge.bg-info-subtle {
    background-color: #f0f9ff !important;
    color: #0284c7 !important;
    border: 1px solid rgba(2, 132, 199, 0.15);
}
.dvmxh-v1-container .badge.bg-warning-subtle {
    background-color: #fffbeb !important;
    color: #d97706 !important;
    border: 1px solid rgba(217, 119, 6, 0.15);
}
.dvmxh-v1-container .badge.bg-danger-subtle {
    background-color: #fef2f2 !important;
    color: #dc2626 !important;
    border: 1px solid rgba(220, 38, 38, 0.15);
}
.dvmxh-v1-container .badge.bg-secondary-subtle {
    background-color: #f1f5f9 !important;
    color: #475569 !important;
    border: 1px solid rgba(71, 85, 105, 0.15);
}

.dvmxh-v1-container .f-10 { font-size: 10px !important; }
.dvmxh-v1-container .f-11 { font-size: 11px !important; }
.dvmxh-v1-container .f-12 { font-size: 12px !important; }
.dvmxh-v1-container .f-13 { font-size: 13px !important; }
.dvmxh-v1-container .f-14 { font-size: 14px !important; }
.dvmxh-v1-container .f-20 { font-size: 20px !important; }

/* Tables */
.dvmxh-v1-container .table {
    width: 100%;
    margin-bottom: 0;
    color: #1e293b;
    vertical-align: middle;
    border-color: #e2e8f0;
}
.dvmxh-v1-container .table > :not(caption) > * > * {
    padding: 0.75rem 1rem;
    border-bottom-width: 1px;
}
.dvmxh-v1-container .table-light {
    background-color: #f8fafc;
    color: #475569;
}
.dvmxh-v1-container .table-hover > tbody > tr:hover > * {
    background-color: #f8fafc;
}
.dvmxh-v1-container .table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
</style>
