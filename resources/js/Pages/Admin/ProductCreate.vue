<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    FileTextOutlined,
    GiftOutlined,
    PictureOutlined,
    SaveOutlined,
    StarOutlined,
    TagsOutlined,
    ThunderboltOutlined,
    UploadOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ categories: Array, config: Object });
const saving = ref(false),
    imageFile = ref(null),
    imagePreview = ref('');
const errors = reactive({});
const form = reactive({
    product_category_id: undefined,
    name: '',
    slug: '',
    sku: '',
    duration_label: '',
    short_description: '',
    input_prompt: '',
    show_input: true,
    price: null,
    sale_price: null,
    order: 0,
    description: '',
    content: '',
    delivery_type: 'manual',
    check_live_type: 'none',
    selling_priority: 'last_checked_live',
    product_type: 'normal',
    tut_content: '',
    is_active: true,
    is_featured: false,
});
const durationPresets = ['1 Tháng', '3 Tháng', '6 Tháng', '12 Tháng', 'Vĩnh viễn'];
const isTut = computed(() => form.product_type === 'tut');
const effectiveDelivery = computed(() => (isTut.value ? 'manual' : form.delivery_type));
const finalPrice = computed(() => Number(form.sale_price ?? form.price ?? 0));
const productTypes = [
    { label: 'Sản phẩm thường', value: 'normal' },
    { label: 'Bán TUT / hướng dẫn', value: 'tut' },
];
const deliveryTypes = [
    { label: 'Giao thủ công', value: 'manual' },
    { label: 'Giao tự động', value: 'auto' },
];
const money = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + '₫';
function chooseImage(info) {
    const file = info?.file?.originFileObj || info?.file || null;
    imageFile.value = file;
    if (file instanceof Blob) imagePreview.value = URL.createObjectURL(file);
}
function clearErrors() {
    Object.keys(errors).forEach((key) => delete errors[key]);
}
async function submit() {
    saving.value = true;
    clearErrors();
    try {
        const data = new FormData();
        Object.entries(form).forEach(([key, value]) => {
            if (key === 'is_active' || key === 'is_featured' || key === 'show_input') {
                data.append(key, value ? '1' : '0');
                return;
            }
            if (key === 'delivery_type') {
                data.append(key, effectiveDelivery.value);
                return;
            }
            if (value !== null && value !== undefined) data.append(key, String(value));
        });
        if (imageFile.value) data.append('image', imageFile.value);
        const response = await window.axios.post(props.config.storeUrl, data, {
            headers: { Accept: 'application/json' },
        });
        message.success(response.data?.message || 'Đã thêm sản phẩm.');
        router.visit(response.data?.redirect || props.config.indexUrl);
    } catch (error) {
        Object.assign(errors, error.response?.data?.errors || {});
        message.error(
            error.response?.data?.message ||
                Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
                'Không thể thêm sản phẩm.',
        );
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head title="Thêm sản phẩm - Admin" />
    <AppShell admin>
        <main class="create-page">
            <header class="page-head">
                <div>
                    <span>ADMIN / SẢN PHẨM / THÊM MỚI</span>
                    <h1>Thêm sản phẩm</h1>
                    <p>Tạo sản phẩm mới, thiết lập gói số tháng, giá bán và phương thức giao hàng.</p>
                </div>
                <a-button :href="config.indexUrl"><ArrowLeftOutlined /> Quay lại danh sách</a-button>
            </header>
            <a-form layout="vertical" @submit.prevent="submit">
                <div class="layout">
                    <section class="main-column">
                        <a-card :bordered="false" class="form-card">
                            <template #title><GiftOutlined /> Thông tin cơ bản</template>
                            <div class="grid two">
                                <a-form-item
                                    label="Danh mục sản phẩm"
                                    required
                                    :validate-status="errors.product_category_id ? `error` : ``"
                                    :help="errors.product_category_id?.[0]"
                                >
                                    <a-select
                                        v-model:value="form.product_category_id"
                                        show-search
                                        option-filter-prop="label"
                                        placeholder="Chọn danh mục"
                                    >
                                        <a-select-option
                                            v-for="category in categories"
                                            :key="category.id"
                                            :value="category.id"
                                            :label="category.name"
                                        >
                                            {{ category.name }}
                                        </a-select-option>
                                    </a-select>
                                    <a-button type="link" class="category-link" :href="config.categoriesUrl">
                                        <TagsOutlined /> Quản lý danh mục
                                    </a-button>
                                </a-form-item>
                                <a-form-item
                                    label="Tên sản phẩm / Tên gói"
                                    required
                                    :validate-status="errors.name ? `error` : ``"
                                    :help="errors.name?.[0]"
                                >
                                    <a-input v-model:value="form.name" placeholder="Ví dụ: 6 Tháng, 12 Tháng..." />
                                </a-form-item>
                                <a-form-item
                                    label="Slug"
                                    :validate-status="errors.slug ? `error` : ``"
                                    :help="errors.slug?.[0]"
                                >
                                    <a-input v-model:value="form.slug" placeholder="Tự tạo từ tên nếu để trống" />
                                </a-form-item>
                                <a-form-item
                                    label="Mã SKU"
                                    :validate-status="errors.sku ? `error` : ``"
                                    :help="errors.sku?.[0]"
                                >
                                    <a-input v-model:value="form.sku" placeholder="Ví dụ: FB-NGOAI-001" />
                                </a-form-item>
                                <a-form-item
                                    label="Nhãn thời hạn / Số tháng (Tùy chọn)"
                                    :validate-status="errors.duration_label ? `error` : ``"
                                    :help="errors.duration_label?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.duration_label"
                                        placeholder="Ví dụ: 6 Tháng (Để trống sẽ dùng Tên sản phẩm)"
                                    />
                                    <div class="preset-chips">
                                        <span
                                            v-for="preset in durationPresets"
                                            :key="preset"
                                            class="preset-chip"
                                            :class="{ active: form.duration_label === preset }"
                                            @click="form.duration_label = preset"
                                        >
                                            + {{ preset }}
                                        </span>
                                    </div>
                                </a-form-item>
                                <a-form-item
                                    label="Mô tả ngắn dưới thẻ gói"
                                    :validate-status="errors.short_description ? `error` : ``"
                                    :help="errors.short_description?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.short_description"
                                        placeholder="VD: Nâng Cấp Chính Chủ + Tặng Kèm Gemini Pro + 5TB Driver"
                                    />
                                </a-form-item>
                            </div>
                            <a-form-item
                                label="Tiêu đề hướng dẫn khách nhập thông tin khi thanh toán"
                                :validate-status="errors.input_prompt ? `error` : ``"
                                :help="errors.input_prompt?.[0]"
                            >
                                <a-input
                                    v-model:value="form.input_prompt"
                                    placeholder="VD: Nhập Gmail Cần Nâng Cấp Chính Chủ Chưa Tham Gia Nhóm Gia Đình Nếu Mua Chính Chủ"
                                />
                            </a-form-item>

                            <a-form-item
                                label="Ô nhập thông tin khi thanh toán"
                                style="margin-bottom: 0"
                            >
                                <div class="toggle-card">
                                    <a-switch v-model:checked="form.show_input" />
                                    <div class="toggle-texts">
                                        <b class="toggle-title">
                                            {{ form.show_input ? 'Đang BẬT ô nhập thông tin khi thanh toán' : 'Đang TẮT (Khách không cần nhập thông tin)' }}
                                        </b>
                                        <small class="hint">Bật hoặc tắt dòng "Thông tin này sẽ được admin tiếp nhận và xử lý" và ô nhập thông tin ở trang đặt hàng.</small>
                                    </div>
                                </div>
                            </a-form-item>
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title><FileTextOutlined /> Nội dung sản phẩm</template>
                            <a-form-item
                                label="Thông tin sản phẩm"
                                :validate-status="errors.description ? `error` : ``"
                                :help="errors.description?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.description"
                                    :rows="7"
                                    placeholder="Mô tả chi tiết sản phẩm, hỗ trợ nội dung HTML..."
                                />
                                <small class="hint">Có thể nhập HTML để định dạng nội dung hiển thị.</small>
                            </a-form-item>
                            <a-form-item
                                label="Chính sách bảo hành"
                                :validate-status="errors.content ? `error` : ``"
                                :help="errors.content?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.content"
                                    :rows="6"
                                    placeholder="Điều kiện và chính sách bảo hành sản phẩm..."
                                />
                            </a-form-item>
                        </a-card>

                        <a-card v-if="isTut" :bordered="false" class="form-card tut-card">
                            <template #title><FileTextOutlined /> Nội dung TUT / hướng dẫn</template>
                            <a-alert
                                type="warning"
                                show-icon
                                message="Nội dung bảo mật sau thanh toán"
                                description="Chỉ khách hàng đã mua sản phẩm mới xem và sao chép được nội dung này."
                            />
                            <a-form-item
                                class="tut-editor"
                                :validate-status="errors.tut_content ? `error` : ``"
                                :help="errors.tut_content?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.tut_content"
                                    :rows="10"
                                    placeholder="Nhập nội dung TUT, hướng dẫn hoặc tài liệu bàn giao..."
                                />
                            </a-form-item>
                        </a-card>
                    </section>

                    <aside class="side-column">
                        <a-card :bordered="false" class="form-card">
                            <template #title><PictureOutlined /> Hình ảnh sản phẩm</template>
                            <a-upload-dragger
                                :show-upload-list="false"
                                :before-upload="() => false"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                @change="chooseImage"
                            >
                                <img v-if="imagePreview" :src="imagePreview" class="image-preview" />
                                <template v-else>
                                    <p class="upload-icon"><UploadOutlined /></p>
                                    <p>Nhấn hoặc kéo ảnh vào đây</p>
                                    <small>JPEG, PNG, GIF, WebP · tối đa 20MB</small>
                                </template>
                            </a-upload-dragger>
                            <small v-if="errors.image" class="field-error">{{ errors.image[0] }}</small>
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title><ThunderboltOutlined /> Giá và giao hàng</template>
                            <a-form-item
                                label="Giá sản phẩm"
                                required
                                :validate-status="errors.price ? `error` : ``"
                                :help="errors.price?.[0]"
                            >
                                <a-input-number
                                    v-model:value="form.price"
                                    :min="0"
                                    :precision="0"
                                    class="wide"
                                    addon-after="₫"
                                    placeholder="0"
                                />
                            </a-form-item>
                            <a-form-item
                                label="Giá khuyến mãi"
                                :validate-status="errors.sale_price ? `error` : ``"
                                :help="errors.sale_price?.[0]"
                            >
                                <a-input-number
                                    v-model:value="form.sale_price"
                                    :min="0"
                                    :precision="0"
                                    class="wide"
                                    addon-after="₫"
                                    placeholder="Để trống nếu không giảm giá"
                                />
                            </a-form-item>
                            <div class="price-preview">
                                <span>Giá khách thanh toán</span><b>{{ money(finalPrice) }}</b>
                            </div>
                            <a-form-item label="Kiểu sản phẩm">
                                <a-radio-group
                                    v-model:value="form.product_type"
                                    :options="productTypes"
                                    option-type="button"
                                    button-style="solid"
                                    class="wide"
                                />
                            </a-form-item>
                            <a-form-item
                                v-if="!isTut"
                                label="Phương thức giao hàng"
                                :validate-status="errors.delivery_type ? `error` : ``"
                                :help="errors.delivery_type?.[0]"
                            >
                                <a-radio-group
                                    v-model:value="form.delivery_type"
                                    :options="deliveryTypes"
                                    option-type="button"
                                    button-style="solid"
                                    class="wide"
                                />
                                <small class="hint">Giao tự động sử dụng dữ liệu được nhập trong kho sản phẩm.</small>
                            </a-form-item>

                            <template v-if="!isTut && form.delivery_type === 'auto'">
                                <a-form-item label="Check live tài khoản:">
                                    <a-select v-model:value="form.check_live_type" class="wide">
                                        <a-select-option value="none">Không check live</a-select-option>
                                        <a-select-option value="clone_via_fb">Clone Via Facebook</a-select-option>
                                    </a-select>
                                    <small class="hint">Kiểm tra tài khoản Facebook có bị checkpoint/die trước khi bán.</small>
                                </a-form-item>

                                <a-form-item label="Tài khoản nào trong kho hàng được ưu tiên bán trước?">
                                    <a-select v-model:value="form.selling_priority" class="wide">
                                        <a-select-option value="last_checked_live">Check live gần nhất</a-select-option>
                                        <a-select-option value="fifo">Cũ nhất trước (FIFO)</a-select-option>
                                        <a-select-option value="lifo">Mới nhất trước (LIFO)</a-select-option>
                                    </a-select>
                                    <small class="hint">Thứ tự ưu tiên khi xuất kho giao cho khách mua tự động.</small>
                                </a-form-item>
                            </template>
                            <a-alert
                                v-else
                                type="info"
                                show-icon
                                message="Sản phẩm TUT được giao dưới dạng nội dung hướng dẫn."
                            />
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title><StarOutlined /> Hiển thị</template>
                            <a-form-item
                                label="Thứ tự"
                                :validate-status="errors.order ? `error` : ``"
                                :help="errors.order?.[0]"
                            >
                                <a-input-number v-model:value="form.order" :min="0" class="wide" />
                                <small class="hint">Số nhỏ hơn sẽ được ưu tiên hiển thị trước.</small>
                            </a-form-item>
                            <div class="switch-row">
                                <span><b>Kích hoạt sản phẩm</b><small>Cho phép khách hàng xem và mua</small></span>
                                <a-switch v-model:checked="form.is_active" />
                            </div>
                            <div class="switch-row">
                                <span><b>Sản phẩm nổi bật (Bán chạy)</b><small>Gắn nhãn Bán chạy / Nổi bật</small></span>
                                <a-switch v-model:checked="form.is_featured" />
                            </div>
                        </a-card>

                        <div class="submit-bar">
                            <a-button :href="config.indexUrl">Hủy</a-button>
                            <a-button type="primary" size="large" :loading="saving" @click="submit">
                                <SaveOutlined /> Lưu sản phẩm
                            </a-button>
                        </div>
                    </aside>
                </div>
            </a-form>
        </main>
    </AppShell>
</template>

<style scoped>
.create-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb;
}
.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}
.page-head > div > span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800;
}
.page-head h1 {
    margin: 4px 0;
    font-size: 25px;
}
.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px;
}
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 370px;
    gap: 14px;
    align-items: start;
}
.main-column,
.side-column {
    display: grid;
    gap: 14px;
}
.form-card {
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    box-shadow: none;
}
.form-card :deep(.ant-card-head) {
    min-height: 48px;
    border-bottom-color: #edf1f5;
}
.form-card :deep(.ant-card-head-title) {
    font-size: 13px;
}
.form-card :deep(.ant-card-body) {
    padding: 17px;
}
.grid.two {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 14px;
}
.category-link {
    height: auto;
    padding: 4px 0 0;
    font-size: 10px;
}
.hint {
    display: block;
    margin-top: 5px;
    color: #8995a7;
    font-size: 9px;
}
.preset-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
}
.preset-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    border: 1px solid #dbeafe;
    background: #eff6ff;
    color: #2563eb;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.preset-chip:hover,
.preset-chip.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}
.wide {
    width: 100%;
}
.image-preview {
    display: block;
    width: 100%;
    height: 220px;
    object-fit: contain;
    border-radius: 8px;
}
.upload-icon {
    margin: 0 0 5px;
    color: #1677ff;
    font-size: 28px;
}
.field-error {
    display: block;
    margin-top: 5px;
    color: #ff4d4f;
}
.price-preview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: -5px 0 16px;
    padding: 10px 12px;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    background: #f0fdf4;
}
.price-preview span {
    color: #718096;
    font-size: 10px;
}
.price-preview b {
    color: #16a34a;
    font-size: 17px;
}
.form-card :deep(.ant-radio-group) {
    display: flex;
}
.form-card :deep(.ant-radio-button-wrapper) {
    flex: 1;
    text-align: center;
}
.switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 0;
    border-top: 1px solid #eef2f6;
}
.switch-row:first-of-type {
    border-top: 0;
}
.switch-row > span {
    display: grid;
}
.switch-row b {
    font-size: 11px;
}
.switch-row small {
    margin-top: 2px;
    color: #8995a7;
    font-size: 9px;
}
.tut-card {
    border-color: #fde68a;
}
.toggle-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.toggle-texts {
    display: flex;
    flex-direction: column;
}
.toggle-title {
    font-size: 13px;
    color: #0f172a;
}
.tut-editor {
    margin-top: 14px;
    margin-bottom: 0;
}
.submit-bar {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    position: sticky;
    bottom: 12px;
    padding: 11px;
    border: 1px solid #dfe6ee;
    border-radius: 11px;
    background: #ffffffed;
    box-shadow: 0 8px 24px #17203318;
    backdrop-filter: blur(8px);
}
@media (max-width: 1050px) {
    .layout {
        grid-template-columns: 1fr;
    }
    .side-column {
        grid-template-columns: 1fr 1fr;
    }
    .side-column .submit-bar {
        grid-column: 1 / -1;
    }
}
@media (max-width: 700px) {
    .create-page {
        padding: 12px;
    }
    .page-head {
        align-items: flex-start;
        flex-direction: column;
    }
    .grid.two,
    .side-column {
        grid-template-columns: 1fr;
    }
    .side-column .submit-bar {
        grid-column: auto;
    }
    .form-card :deep(.ant-card-body) {
        padding: 13px;
    }
}
</style>
