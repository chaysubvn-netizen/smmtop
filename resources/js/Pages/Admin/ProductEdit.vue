<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    DatabaseOutlined,
    FileTextOutlined,
    GiftOutlined,
    PictureOutlined,
    PlusOutlined,
    SaveOutlined,
    StarOutlined,
    TagsOutlined,
    ThunderboltOutlined,
    UploadOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    isChildSite: {
        type: Boolean,
        default: false,
    },
    config: {
        type: Object,
        default: () => ({}),
    },
});

const saving = ref(false);
const imageFile = ref(null);
const imagePreview = ref(props.product?.image_url || '');
const errors = reactive({});

const form = reactive({
    product_category_id: props.product?.product_category_id ?? undefined,
    name: props.product?.name ?? '',
    slug: props.product?.slug ?? '',
    sku: props.product?.sku ?? '',
    duration_label: props.product?.duration_label ?? '',
    short_description: props.product?.short_description ?? '',
    input_prompt: props.product?.input_prompt ?? '',
    show_input: Boolean(props.product?.show_input ?? true),
    price: props.product?.price ?? 0,
    sale_price: props.product?.sale_price ?? null,
    order: props.product?.order ?? 0,
    description: props.product?.description ?? '',
    content: props.product?.content ?? '',
    delivery_type: props.product?.delivery_type || 'manual',
    check_live_type: props.product?.check_live_type || 'none',
    selling_priority: props.product?.selling_priority || 'last_checked_live',
    product_type: props.product?.product_type || 'normal',
    tut_content: props.product?.tut_content || '',
    is_active: Boolean(props.product?.is_active ?? true),
    is_featured: Boolean(props.product?.is_featured ?? false),
});

const durationPresets = ['1 Tháng', '3 Tháng', '6 Tháng', '12 Tháng', 'Vĩnh viễn'];

const isTut = computed(() => form.product_type === 'tut');
const effectiveDelivery = computed(() => (isTut.value ? 'manual' : form.delivery_type));
const finalPrice = computed(() => {
    const hasSale = form.sale_price !== null && form.sale_price !== '' && Number(form.sale_price) > 0;
    return Number(hasSale ? form.sale_price : form.price || 0);
});
const discountPercent = computed(() => {
    const base = Number(form.price || 0);
    const sale = Number(form.sale_price || 0);
    if (base > 0 && sale > 0 && sale < base) {
        return Math.round(((base - sale) / base) * 100);
    }
    return 0;
});

const productTypes = [
    { label: 'Sản phẩm thường', value: 'normal' },
    { label: 'Bán TUT / hướng dẫn', value: 'tut' },
];
const deliveryTypes = [
    { label: 'Giao thủ công', value: 'manual' },
    { label: 'Giao tự động', value: 'auto' },
];

const money = (value) => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const number = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0));

function chooseImage(info) {
    const file = info?.file?.originFileObj || info?.file || null;
    imageFile.value = file;
    if (file instanceof Blob) {
        imagePreview.value = URL.createObjectURL(file);
    }
}

function clearErrors() {
    Object.keys(errors).forEach((key) => delete errors[key]);
}

async function submit() {
    saving.value = true;
    clearErrors();
    try {
        const data = new FormData();
        data.append('_method', 'PUT');

        Object.entries(form).forEach(([key, value]) => {
            if (key === 'is_active' || key === 'is_featured' || key === 'show_input') {
                data.append(key, value ? '1' : '0');
                return;
            }
            if (key === 'delivery_type') {
                data.append(key, effectiveDelivery.value);
                return;
            }
            if (key === 'sale_price' && (value === null || value === '')) {
                return;
            }
            if (value !== null && value !== undefined) {
                data.append(key, String(value));
            }
        });

        if (imageFile.value) {
            data.append('image', imageFile.value);
        }

        const response = await window.axios.post(props.config.updateUrl, data, {
            headers: { Accept: 'application/json' },
        });
        message.success(response.data?.message || 'Cập nhật sản phẩm thành công!');
        router.visit(response.data?.redirect || props.config.indexUrl);
    } catch (error) {
        Object.assign(errors, error.response?.data?.errors || {});
        message.error(
            error.response?.data?.message ||
                Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
                'Không thể cập nhật sản phẩm.',
        );
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head :title="`Sửa sản phẩm #${product.id} - Admin`" />
    <AppShell admin>
        <main class="edit-page">
            <header class="page-head">
                <div>
                    <span>ADMIN / SẢN PHẨM / CHỈNH SỬA #{{ product.id }}</span>
                    <h1>Sửa sản phẩm: {{ product.name }}</h1>
                    <p>Cập nhật thông tin sản phẩm, giá bán, hình ảnh và phương thức bàn giao.</p>
                </div>
                <div class="head-actions">
                    <Link v-if="!isChildSite && !isTut && config.addItemsUrl" :href="config.addItemsUrl">
                        <a-button type="primary" ghost>
                            <PlusOutlined /> Thêm vào kho ({{ number(product.available_stock) }})
                        </a-button>
                    </Link>
                    <Link :href="config.indexUrl">
                        <a-button>
                            <ArrowLeftOutlined /> Quay lại danh sách
                        </a-button>
                    </Link>
                </div>
            </header>

            <a-alert
                v-if="isChildSite"
                type="warning"
                show-icon
                class="child-alert"
                message="Lưu ý dành cho Site con"
                description="Sản phẩm này được đồng bộ từ site mẹ. Site con không có quyền chỉnh sửa cấu hình sản phẩm thủ công."
            />

            <a-form layout="vertical" @submit.prevent="submit">
                <div class="layout">
                    <section class="main-column">
                        <a-card :bordered="false" class="form-card">
                            <template #title>
                                <GiftOutlined /> Thông tin cơ bản
                            </template>
                            <div class="grid two">
                                <a-form-item
                                    label="Danh mục sản phẩm"
                                    required
                                    :validate-status="errors.product_category_id ? 'error' : ''"
                                    :help="errors.product_category_id?.[0]"
                                >
                                    <a-select
                                        v-model:value="form.product_category_id"
                                        show-search
                                        option-filter-prop="label"
                                        placeholder="Chọn danh mục"
                                        :disabled="isChildSite"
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
                                    <Link v-if="config.categoriesUrl" :href="config.categoriesUrl" class="category-link">
                                        <TagsOutlined /> Quản lý danh mục
                                    </Link>
                                </a-form-item>

                                <a-form-item
                                    label="Tên sản phẩm"
                                    required
                                    :validate-status="errors.name ? 'error' : ''"
                                    :help="errors.name?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.name"
                                        placeholder="Ví dụ: Tài khoản Facebook ngoại"
                                        :disabled="isChildSite"
                                    />
                                </a-form-item>

                                <a-form-item
                                    label="Slug"
                                    :validate-status="errors.slug ? 'error' : ''"
                                    :help="errors.slug?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.slug"
                                        placeholder="Tự tạo từ tên nếu để trống"
                                        :disabled="isChildSite"
                                    />
                                    <small class="hint">Đường dẫn thân thiện SEO (tự tạo từ tên nếu để trống).</small>
                                </a-form-item>

                                <a-form-item
                                    label="Mã SKU"
                                    :validate-status="errors.sku ? 'error' : ''"
                                    :help="errors.sku?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.sku"
                                        placeholder="Ví dụ: FB-NGOAI-001"
                                        :disabled="isChildSite"
                                    />
                                    <small class="hint">Mã định danh duy nhất cho sản phẩm.</small>
                                </a-form-item>

                                <a-form-item
                                    label="Nhãn thời hạn / Số tháng (Tùy chọn)"
                                    :validate-status="errors.duration_label ? 'error' : ''"
                                    :help="errors.duration_label?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.duration_label"
                                        placeholder="Ví dụ: 6 Tháng, 12 Tháng (Để trống sẽ dùng Tên sản phẩm)"
                                        :disabled="isChildSite"
                                    />
                                    <div class="preset-chips">
                                        <span
                                            v-for="preset in durationPresets"
                                            :key="preset"
                                            class="preset-chip"
                                            :class="{ active: form.duration_label === preset }"
                                            @click="!isChildSite && (form.duration_label = preset)"
                                        >
                                            + {{ preset }}
                                        </span>
                                    </div>
                                </a-form-item>

                                <a-form-item
                                    label="Mô tả ngắn dưới thẻ gói"
                                    :validate-status="errors.short_description ? 'error' : ''"
                                    :help="errors.short_description?.[0]"
                                >
                                    <a-input
                                        v-model:value="form.short_description"
                                        placeholder="VD: Nâng Cấp Chính Chủ + Tặng Kèm Gemini Pro + 5TB Driver"
                                        :disabled="isChildSite"
                                    />
                                    <small class="hint">Hiển thị ngay bên dưới số tháng trên thẻ chọn gói.</small>
                                </a-form-item>
                            </div>

                            <a-form-item
                                label="Tiêu đề hướng dẫn khách nhập thông tin khi thanh toán"
                                :validate-status="errors.input_prompt ? 'error' : ''"
                                :help="errors.input_prompt?.[0]"
                            >
                                <a-input
                                    v-model:value="form.input_prompt"
                                    placeholder="VD: Nhập Gmail Cần Nâng Cấp Chính Chủ Chưa Tham Gia Nhóm Gia Đình Nếu Mua Chính Chủ"
                                    :disabled="isChildSite"
                                />
                                <small class="hint">Hiển thị trong hộp màu xanh ở cột Thanh Toán Đơn Hàng.</small>
                            </a-form-item>

                            <a-form-item
                                label="Ô nhập thông tin khi thanh toán"
                                style="margin-bottom: 0"
                            >
                                <div class="toggle-card">
                                    <a-switch v-model:checked="form.show_input" :disabled="isChildSite" />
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
                            <template #title>
                                <FileTextOutlined /> Nội dung sản phẩm
                            </template>
                            <a-form-item
                                label="Thông tin sản phẩm"
                                :validate-status="errors.description ? 'error' : ''"
                                :help="errors.description?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.description"
                                    :rows="7"
                                    placeholder="Mô tả chi tiết sản phẩm, hỗ trợ nội dung HTML..."
                                    :disabled="isChildSite"
                                />
                                <small class="hint">Có thể nhập mã HTML để định dạng nội dung hiển thị.</small>
                            </a-form-item>

                            <a-form-item
                                label="Chính sách bảo hành"
                                :validate-status="errors.content ? 'error' : ''"
                                :help="errors.content?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.content"
                                    :rows="6"
                                    placeholder="Điều kiện và chính sách bảo hành sản phẩm..."
                                    :disabled="isChildSite"
                                />
                                <small class="hint">Hỗ trợ định dạng HTML.</small>
                            </a-form-item>
                        </a-card>

                        <a-card v-if="isTut" :bordered="false" class="form-card tut-card">
                            <template #title>
                                <FileTextOutlined /> Nội dung TUT / hướng dẫn
                            </template>
                            <a-alert
                                type="warning"
                                show-icon
                                message="Nội dung bảo mật sau thanh toán"
                                description="Chỉ khách hàng đã mua sản phẩm mới xem và sao chép được nội dung này trong lịch sử đơn hàng."
                            />
                            <a-form-item
                                class="tut-editor"
                                :validate-status="errors.tut_content ? 'error' : ''"
                                :help="errors.tut_content?.[0]"
                            >
                                <a-textarea
                                    v-model:value="form.tut_content"
                                    :rows="10"
                                    placeholder="Nhập nội dung TUT, hướng dẫn hoặc tài liệu bàn giao..."
                                    :disabled="isChildSite"
                                />
                            </a-form-item>
                        </a-card>
                    </section>

                    <aside class="side-column">
                        <a-card :bordered="false" class="form-card stock-card">
                            <template #title>
                                <DatabaseOutlined /> Tình trạng kho hàng
                            </template>
                            <div class="stock-grid">
                                <div class="stock-item green">
                                    <span>Tồn kho</span>
                                    <b>{{ number(product.available_stock) }}</b>
                                </div>
                                <div class="stock-item blue">
                                    <span>Đã bán</span>
                                    <b>{{ number(product.sold_count) }}</b>
                                </div>
                                <div class="stock-item slate">
                                    <span>Tổng nhập</span>
                                    <b>{{ number(product.total_items) }}</b>
                                </div>
                            </div>
                            <Link
                                v-if="!isChildSite && !isTut && config.addItemsUrl"
                                :href="config.addItemsUrl"
                                class="stock-btn-link"
                            >
                                <a-button block type="dashed" class="stock-add-btn">
                                    <PlusOutlined /> Nhập thêm tài khoản vào kho
                                </a-button>
                            </Link>
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title>
                                <PictureOutlined /> Hình ảnh sản phẩm
                            </template>
                            <a-upload-dragger
                                :show-upload-list="false"
                                :before-upload="() => false"
                                :disabled="isChildSite"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                @change="chooseImage"
                            >
                                <img v-if="imagePreview" :src="imagePreview" class="image-preview" />
                                <template v-else>
                                    <p class="upload-icon">
                                        <UploadOutlined />
                                    </p>
                                    <p>Nhấn hoặc kéo ảnh vào đây</p>
                                    <small>JPEG, PNG, GIF, WebP · tối đa 20MB</small>
                                </template>
                            </a-upload-dragger>
                            <small class="hint" style="margin-top: 8px">
                                Để trống nếu muốn giữ nguyên hình ảnh hiện tại.
                            </small>
                            <small v-if="errors.image" class="field-error">{{ errors.image[0] }}</small>
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title>
                                <ThunderboltOutlined /> Giá và giao hàng
                            </template>
                            <a-form-item
                                label="Giá sản phẩm (₫)"
                                required
                                :validate-status="errors.price ? 'error' : ''"
                                :help="errors.price?.[0]"
                            >
                                <a-input-number
                                    v-model:value="form.price"
                                    :min="0"
                                    :precision="0"
                                    class="wide"
                                    addon-after="₫"
                                    placeholder="0"
                                    :disabled="isChildSite"
                                />
                            </a-form-item>

                            <a-form-item
                                label="Giá khuyến mãi (₫)"
                                :validate-status="errors.sale_price ? 'error' : ''"
                                :help="errors.sale_price?.[0]"
                            >
                                <a-input-number
                                    v-model:value="form.sale_price"
                                    :min="0"
                                    :precision="0"
                                    class="wide"
                                    addon-after="₫"
                                    placeholder="Để trống nếu không giảm giá"
                                    :disabled="isChildSite"
                                />
                            </a-form-item>

                            <div class="price-preview">
                                <div>
                                    <span>Giá khách thanh toán</span>
                                    <a-tag v-if="discountPercent > 0" color="red" style="margin-left: 6px">
                                        -{{ discountPercent }}%
                                    </a-tag>
                                </div>
                                <b>{{ money(finalPrice) }}</b>
                            </div>

                            <a-form-item label="Kiểu sản phẩm">
                                <a-radio-group
                                    v-model:value="form.product_type"
                                    :options="productTypes"
                                    option-type="button"
                                    button-style="solid"
                                    class="wide"
                                    :disabled="isChildSite"
                                />
                            </a-form-item>

                            <a-form-item
                                v-if="!isTut"
                                label="Phương thức giao hàng"
                                :validate-status="errors.delivery_type ? 'error' : ''"
                                :help="errors.delivery_type?.[0]"
                            >
                                <a-radio-group
                                    v-model:value="form.delivery_type"
                                    :options="deliveryTypes"
                                    option-type="button"
                                    button-style="solid"
                                    class="wide"
                                    :disabled="isChildSite"
                                />
                                <small class="hint">
                                    Giao tự động: trừ tài khoản trực tiếp từ kho. Giao thủ công: Admin xử lý đơn.
                                </small>
                            </a-form-item>

                            <template v-if="!isTut && form.delivery_type === 'auto'">
                                <a-form-item label="Check live tài khoản:">
                                    <a-select v-model:value="form.check_live_type" class="wide" :disabled="isChildSite">
                                        <a-select-option value="none">Không check live</a-select-option>
                                        <a-select-option value="clone_via_fb">Clone Via Facebook</a-select-option>
                                    </a-select>
                                    <small class="hint">Kiểm tra tài khoản Facebook có bị checkpoint/die trước khi bán.</small>
                                </a-form-item>

                                <a-form-item label="Tài khoản nào trong kho hàng được ưu tiên bán trước?">
                                    <a-select v-model:value="form.selling_priority" class="wide" :disabled="isChildSite">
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
                                message="Sản phẩm TUT được bàn giao dưới dạng nội dung hướng dẫn sau khi mua."
                            />
                        </a-card>

                        <a-card :bordered="false" class="form-card">
                            <template #title>
                                <StarOutlined /> Hiển thị
                            </template>
                            <a-form-item
                                label="Thứ tự hiển thị"
                                :validate-status="errors.order ? 'error' : ''"
                                :help="errors.order?.[0]"
                            >
                                <a-input-number
                                    v-model:value="form.order"
                                    :min="0"
                                    class="wide"
                                    :disabled="isChildSite"
                                />
                                <small class="hint">Số nhỏ hơn sẽ được ưu tiên hiển thị trước.</small>
                            </a-form-item>

                            <div class="switch-row">
                                <span>
                                    <b>Kích hoạt sản phẩm</b>
                                    <small>Cho phép khách hàng xem và mua</small>
                                </span>
                                <a-switch v-model:checked="form.is_active" :disabled="isChildSite" />
                            </div>

                            <div class="switch-row">
                                <span>
                                    <b>Sản phẩm nổi bật</b>
                                    <small>Gắn nhãn nổi bật ngoài cửa hàng</small>
                                </span>
                                <a-switch v-model:checked="form.is_featured" :disabled="isChildSite" />
                            </div>
                        </a-card>

                        <div class="submit-bar">
                            <Link :href="config.indexUrl">
                                <a-button>Hủy</a-button>
                            </Link>
                            <a-button
                                type="primary"
                                size="large"
                                :loading="saving"
                                :disabled="isChildSite"
                                @click="submit"
                            >
                                <SaveOutlined /> Cập nhật sản phẩm
                            </a-button>
                        </div>
                    </aside>
                </div>
            </a-form>
        </main>
    </AppShell>
</template>

<style scoped>
.edit-page {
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
    letter-spacing: 0.4px;
}

.page-head h1 {
    margin: 4px 0;
    font-size: 24px;
    color: #0f172a;
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px;
}

.head-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.child-alert {
    margin-bottom: 16px;
    border-radius: 10px;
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
    font-weight: 700;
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
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 6px;
    font-size: 11px;
    color: #1677ff;
}

.hint {
    display: block;
    margin-top: 5px;
    color: #8995a7;
    font-size: 10px;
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

/* Stock card */
.stock-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

.stock-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 10px 8px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
}

.stock-item span {
    font-size: 10px;
    color: #64748b;
    font-weight: 600;
}

.stock-item b {
    margin-top: 3px;
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
}

.stock-item.green {
    background: #f0fdf4;
    border-color: #bbf7d0;
}
.stock-item.green b {
    color: #16a34a;
}

.stock-item.blue {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.stock-item.blue b {
    color: #2563eb;
}

.stock-btn-link {
    display: block;
    margin-top: 12px;
}

.stock-add-btn {
    border-color: #93c5fd;
    color: #1d4ed8;
    font-weight: 600;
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
    font-size: 11px;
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
    color: #64748b;
    font-size: 11px;
    font-weight: 600;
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
    font-size: 12px;
}

.switch-row small {
    margin-top: 2px;
    color: #8995a7;
    font-size: 10px;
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
    .edit-page {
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

