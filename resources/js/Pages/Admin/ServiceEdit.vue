<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    ApiOutlined,
    DollarOutlined,
    SaveOutlined,
    SettingOutlined,
    TagsOutlined,
    PlusOutlined,
    DeleteOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import ServiceAttributeBadges from '../../Components/ServiceAttributeBadges.vue';

const p = defineProps({
    service: Object,
    categories: Array,
    providers: Array,
    levels: Array,
    isChildSite: Boolean,
    config: Object,
});

const form = reactive({ ...p.service });
const tiers = reactive((p.levels || []).map(x => ({ ...x })));
const tags = ref(((p.service?.attributes) || []).map(t => ({
    name: t.name || '',
    icon: t.icon || '',
    iconType: t.icon_type || t.iconType || 'iconify',
    style: t.style || 'purple',
    styleType: t.style_type || t.styleType || 'outline',
    customColor: t.custom_color || t.customColor || '#7c3aed',
})));

const iconFile = ref(null);
const saving = ref(false);

const types = [
    'Default', 'Package', 'Custom Comments', 'Custom Comments Package',
    'Mentions Hashtag', 'Mentions with Hashtags', 'Mentions Custom List',
    'Mentions User Followers', 'Mentions Media Likers', 'Comment Likes',
    'Poll', 'Comment Replies', 'Invites from Groups', 'Subscriptions',
    'Web Traffic', 'SEO'
];

const provider = computed(() => p.providers.find(x => Number(x.id) === Number(form.provider_id)));
const currency = computed(() => provider.value?.currency || 'VND');
const previewIcon = computed(() => iconFile.value ? URL.createObjectURL(iconFile.value) : (form.icon_type === 'link' ? form.icon_link : form.icon));
const finalPrice = x => Number(form.rate || 0) * (1 + Number(x.price_increase_percent || 0) / 100);
const num = v => new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 4 }).format(Number(v || 0));

function addTag() {
    tags.value.push({
        icon: '',
        name: '',
        iconType: 'iconify',
        style: 'purple',
        styleType: 'outline',
        customColor: '#7c3aed',
    });
}

function removeTag(index) {
    tags.value.splice(index, 1);
}

async function submit() {
    saving.value = true;
    const d = new FormData();
    d.append('_method', 'PUT');
    d.append('is_active', form.is_active ? '1' : '0');
    tiers.forEach((x, i) => {
        d.append('level_prices[' + i + '][level]', x.level);
        d.append('level_prices[' + i + '][price_increase_percent]', String(x.price_increase_percent ?? 0));
    });
    if (!p.isChildSite) {
        ['category_id', 'provider_id', 'service_id', 'custom_id', 'name', 'desc', 'type', 'rate', 'min', 'max', 'icon_type', 'icon_link'].forEach(k => {
            if (form[k] !== null && form[k] !== undefined) d.append(k, String(form[k]));
        });
        ['dripfeed', 'refill', 'cancel'].forEach(k => {
            if (form[k]) d.append(k, '1');
        });
        if (iconFile.value) d.append('icon_file', iconFile.value);
        d.append('attributes', JSON.stringify(tags.value.filter(t => t.name && t.name.trim()).map(t => ({
            ...t,
            name: t.name.trim(),
            customColor: t.style === 'custom' ? (t.customColor || '#7c3aed') : null,
        }))));
    }
    try {
        const { data } = await axios.post(p.config.updateUrl, d, { headers: { Accept: 'application/json' } });
        message.success(data.message || 'Đã cập nhật dịch vụ');
        router.visit(data.redirect || p.config.indexUrl);
    } catch (e) {
        const errs = e.response?.data?.errors;
        message.error(errs ? Object.values(errs).flat()[0] : (e.response?.data?.message || 'Không thể cập nhật dịch vụ'));
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <Head :title="'Sửa dịch vụ #' + service.id" />
    <AppShell admin>
        <main class="page">
            <header>
                <div>
                    <a-button shape="circle" @click="router.visit(config.indexUrl)">
                        <ArrowLeftOutlined />
                    </a-button>
                    <span>
                        <small>ADMIN / DỊCH VỤ / #{{ service.id }}</small>
                        <h1>Sửa dịch vụ <a-tag v-if="isChildSite" color="orange">Site con</a-tag></h1>
                        <p>{{ isChildSite ? 'Chỉ được thay đổi trạng thái và giá theo cấp bậc.' : 'Cập nhật thông tin, giá bán và tùy chọn dịch vụ.' }}</p>
                    </span>
                </div>
                <a-button type="primary" size="large" :loading="saving" @click="submit">
                    <SaveOutlined /> Lưu thay đổi
                </a-button>
            </header>
            <a-alert
                v-if="isChildSite"
                type="info"
                show-icon
                message="Thông tin dịch vụ được đồng bộ từ Site Mẹ"
                description="Bạn chỉ có thể bật/tắt dịch vụ và điều chỉnh phần trăm giá cho từng cấp bậc."
                class="notice"
            />
            <section class="layout">
                <aside>
                    <a-card :bordered="false">
                        <template #title><ApiOutlined /> Nhà cung cấp</template>
                        <a-form layout="vertical">
                            <a-form-item label="Nhà cung cấp (bỏ trống = đơn tay)">
                                <a-select
                                    v-model:value="form.provider_id"
                                    allow-clear
                                    show-search
                                    option-filter-prop="label"
                                    :disabled="isChildSite"
                                    :options="providers.map(x => ({ value: x.id, label: x.name + ' (' + x.currency + ')' }))"
                                />
                            </a-form-item>
                            <a-form-item label="Service ID API">
                                <a-input-number v-model:value="form.service_id" :min="1" class="full" :disabled="isChildSite" />
                            </a-form-item>
                        </a-form>
                    </a-card>
                    <a-card :bordered="false">
                        <template #title><SettingOutlined /> Tùy chọn nâng cao</template>
                        <div class="switches">
                            <label><a-switch v-model:checked="form.dripfeed" :disabled="isChildSite" /> Hỗ trợ Dripfeed</label>
                            <label><a-switch v-model:checked="form.refill" :disabled="isChildSite" /> Hỗ trợ bảo hành (Refill)</label>
                            <label><a-switch v-model:checked="form.cancel" :disabled="isChildSite" /> Cho phép hủy đơn</label>
                        </div>
                    </a-card>
                    <a-card :bordered="false" title="Trạng thái">
                        <a-radio-group v-model:value="form.is_active" button-style="solid">
                            <a-radio-button :value="true">Hiển thị</a-radio-button>
                            <a-radio-button :value="false">Ẩn</a-radio-button>
                        </a-radio-group>
                    </a-card>
                </aside>
                <article>
                    <a-card :bordered="false" title="Thông tin chính">
                        <a-form layout="vertical">
                            <a-form-item label="Danh mục dịch vụ" required>
                                <a-select
                                    v-model:value="form.category_id"
                                    show-search
                                    option-filter-prop="label"
                                    :disabled="isChildSite"
                                    :options="categories.map(x => ({ value: x.id, label: x.platform_name + ' — ' + x.name }))"
                                />
                            </a-form-item>
                            <div class="grid">
                                <a-form-item label="Tên dịch vụ" required>
                                    <a-input v-model:value="form.name" :disabled="isChildSite" />
                                </a-form-item>
                                <a-form-item label="Service ID hiển thị trên web">
                                    <a-input-number v-model:value="form.custom_id" :min="1" class="full" :disabled="isChildSite" />
                                </a-form-item>
                            </div>
                            <a-form-item label="Logo dịch vụ">
                                <a-select v-model:value="form.icon_type" :disabled="isChildSite">
                                    <a-select-option value="default">Mặc định từ danh mục</a-select-option>
                                    <a-select-option value="upload">Upload ảnh</a-select-option>
                                    <a-select-option value="link">Nhập link ảnh</a-select-option>
                                </a-select>
                                <div class="icon-row">
                                    <img v-if="previewIcon" :src="previewIcon" />
                                    <a-upload
                                        v-if="form.icon_type === 'upload'"
                                        :show-upload-list="false"
                                        :before-upload="x => (iconFile = x, false)"
                                        accept="image/*"
                                    >
                                        <a-button :disabled="isChildSite">Chọn ảnh mới</a-button>
                                    </a-upload>
                                    <a-input
                                        v-if="form.icon_type === 'link'"
                                        v-model:value="form.icon_link"
                                        placeholder="https://example.com/icon.png"
                                        :disabled="isChildSite"
                                    />
                                </div>
                            </a-form-item>
                            <a-form-item label="Loại dịch vụ" required>
                                <a-select v-model:value="form.type" :disabled="isChildSite" :options="types.map(x => ({ value: x, label: x }))" />
                            </a-form-item>
                            <a-form-item label="Mô tả chi tiết">
                                <a-textarea v-model:value="form.desc" :rows="8" :disabled="isChildSite" placeholder="Hỗ trợ nội dung HTML" />
                            </a-form-item>
                        </a-form>
                    </a-card>

                    <a-card :bordered="false">
                        <template #title><TagsOutlined /> Thuộc tính dịch vụ (Badges / Tags)</template>
                        <p class="muted">Hiển thị nhãn nổi bật bên cạnh tên dịch vụ (ví dụ: ⭐ Đề Xuất, 🕒 Siêu Tốc, 📁 Giá Rẻ...)</p>
                        <div class="tags-container">
                            <div v-for="(tag, index) in tags" :key="index" class="tag-edit-row">
                                <a-input
                                    v-model:value="tag.icon"
                                    placeholder="Icon / FontAwesome / Emoji (VD: fa-solid fa-star, fa-clock, ⭐)"
                                    style="width: 190px;"
                                    :disabled="isChildSite"
                                />
                                <a-input
                                    v-model:value="tag.name"
                                    placeholder="Tên nhãn (Đề Xuất, Siêu Tốc...)"
                                    style="flex: 1;"
                                    :disabled="isChildSite"
                                />
                                <a-select v-model:value="tag.style" style="width: 160px;" :disabled="isChildSite">
                                    <a-select-option value="purple">🟣 Tím (Đề xuất)</a-select-option>
                                    <a-select-option value="success">🟢 Xanh lá (Siêu tốc)</a-select-option>
                                    <a-select-option value="warning">🟠 Cam / Vàng (Giá rẻ)</a-select-option>
                                    <a-select-option value="primary">🔵 Xanh dương</a-select-option>
                                    <a-select-option value="danger">🔴 Đỏ</a-select-option>
                                    <a-select-option value="pink">🌸 Hồng</a-select-option>
                                    <a-select-option value="cyan">🩵 Xanh ngọc</a-select-option>
                                    <a-select-option value="secondary">⚪ Xám</a-select-option>
                                    <a-select-option value="custom">🎨 Mã màu tùy chọn</a-select-option>
                                </a-select>
                                <input
                                    v-if="tag.style === 'custom'"
                                    type="color"
                                    v-model="tag.customColor"
                                    class="tag-color-picker"
                                    title="Chọn mã màu tùy chỉnh"
                                    :disabled="isChildSite"
                                />
                                <a-select v-model:value="tag.styleType" style="width: 140px;" :disabled="isChildSite">
                                    <a-select-option value="outline">Viền + Nền nhạt</a-select-option>
                                    <a-select-option value="solid">Nền đặc</a-select-option>
                                </a-select>
                                <div class="tag-preview-col">
                                    <ServiceAttributeBadges :attributes="[tag]" />
                                </div>
                                <a-button danger :disabled="isChildSite" @click="removeTag(index)">
                                    <DeleteOutlined />
                                </a-button>
                            </div>
                            <a-button v-if="!isChildSite" type="dashed" block @click="addTag">
                                <PlusOutlined /> Thêm thuộc tính
                            </a-button>
                        </div>
                    </a-card>

                    <a-card :bordered="false">
                        <template #title><DollarOutlined /> Giá và số lượng</template>
                        <a-form layout="vertical">
                            <a-form-item label="Giá gốc API / 1.000">
                                <a-input :value="form.original_rate" readonly />
                            </a-form-item>
                            <a-form-item :label="'Giá bán Web / 1.000 (' + currency + ')'" required>
                                <a-input-number v-model:value="form.rate" :min="0" :precision="4" class="full" :disabled="isChildSite" />
                            </a-form-item>
                            <div class="grid">
                                <a-form-item label="Tối thiểu" required>
                                    <a-input-number v-model:value="form.min" :min="1" class="full" :disabled="isChildSite" />
                                </a-form-item>
                                <a-form-item label="Tối đa" required>
                                    <a-input-number v-model:value="form.max" :min="1" class="full" :disabled="isChildSite" />
                                </a-form-item>
                            </div>
                        </a-form>
                    </a-card>
                    <a-card :bordered="false">
                        <template #title><TagsOutlined /> Giá theo cấp bậc</template>
                        <p class="muted">Thiết lập phần trăm tăng giá trên giá bán cơ bản.</p>
                        <a-table :data-source="tiers" row-key="level" :pagination="false">
                            <a-table-column title="Cấp bậc" data-index="display_name" />
                            <a-table-column title="% tăng giá">
                                <template #default="{ record }">
                                    <a-input-number v-model:value="record.price_increase_percent" :precision="4" addon-after="%" />
                                </template>
                            </a-table-column>
                            <a-table-column title="Giá sau tăng">
                                <template #default="{ record }">
                                    <b>{{ num(finalPrice(record)) }} {{ currency }}</b>
                                </template>
                            </a-table-column>
                        </a-table>
                    </a-card>
                    <div class="actions">
                        <a-button size="large" @click="router.visit(config.indexUrl)">Hủy</a-button>
                        <a-button type="primary" size="large" :loading="saving" @click="submit">
                            <SaveOutlined /> Cập nhật dịch vụ
                        </a-button>
                    </div>
                </article>
            </section>
        </main>
    </AppShell>
</template>
<style scoped>
.page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb
}

header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px
}

header>div {
    display: flex;
    align-items: flex-start;
    gap: 12px
}

header h1 {
    margin: 2px 0;
    font-size: 25px
}

header small {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px
}

header p,
.muted {
    margin: 3px 0;
    color: #8190a3
}

.notice {
    margin-bottom: 14px
}

.layout {
    display: grid;
    grid-template-columns: 360px minmax(0, 1fr);
    gap: 15px
}

.layout aside,
.layout article {
    display: flex;
    flex-direction: column;
    gap: 14px
}

.switches {
    display: grid;
    gap: 17px
}

.switches label {
    display: flex;
    align-items: center;
    gap: 9px;
    font-weight: 600
}

.grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 14px
}

.full {
    width: 100%
}

.icon-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px
}

.icon-row img {
    width: 52px;
    height: 52px;
    object-fit: contain;
    border: 1px solid #e5eaf0;
    border-radius: 8px
}

.tags-container {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 12px;
}

.tag-edit-row {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f8fafc;
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.tag-color-picker {
    width: 36px;
    height: 32px;
    padding: 1px 2px;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
    cursor: pointer;
    background: #fff;
}

.tag-preview-col {
    min-width: 110px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.actions {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    padding: 4px 0 20px
}

@media(max-width:950px) {
    .layout {
        grid-template-columns: 1fr
    }
}

@media(max-width:600px) {
    .page {
        padding: 12px
    }

    header {
        align-items: flex-start;
        flex-direction: column
    }

    .grid {
        grid-template-columns: 1fr
    }

    .tag-edit-row {
        flex-wrap: wrap;
    }
}
</style>