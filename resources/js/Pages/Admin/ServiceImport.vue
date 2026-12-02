<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import { ApiOutlined, ArrowLeftOutlined, CheckSquareOutlined, CloudDownloadOutlined, EditOutlined, FolderAddOutlined, FolderOutlined, InboxOutlined, PlusOutlined, SearchOutlined, DatabaseOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
const props = defineProps({ providers: Array, platforms: Array, existingCategories: { type: Array, default: () => [] }, config: Object });
const selection = reactive({ provider_id: null, platform_id: null });
const categories = ref([]), fetchMeta = ref(null), fetching = ref(false), importing = ref(false), search = ref(''), progress = ref(0), currency = ref('VND'), exchangeRate = ref(1), pricingType = ref('per_1000'), descModal = ref(false), editingService = ref(null), descDraft = ref('');
const customCategoryNames = ref([]);
const newCategoryInput = ref('');
const bulkTargetCategory = ref('');
const number = v => new Intl.NumberFormat('vi-VN').format(Number(v || 0));
const filtered = computed(() => { const q = search.value.trim().toLowerCase(); if (!q) return categories.value; return categories.value.map(cat => ({ ...cat, services: cat.services.filter(s => String(s.name || '').toLowerCase().includes(q) || String(s.service || '').includes(q)) })).filter(cat => cat.services.length || cat._name.toLowerCase().includes(q)); });
const allServices = computed(() => categories.value.flatMap(cat => cat.services));
const selectedServices = computed(() => allServices.value.filter(s => s._selected));
const sourceApiCategories = computed(() => categories.value.filter(cat => cat.services.some(s => s._selected && !s._targetCategory)));
const targetCategoryCount = computed(() => {
    const keys = new Set();
    selectedServices.value.forEach(s => {
        keys.add(s._targetCategory ? s._targetCategory : `api:${s.category || ''}`);
    });
    return keys.size;
});
const platformExistingCategories = computed(() => (props.existingCategories || []).filter(c => Number(c.platform_id) === Number(selection.platform_id)));
const otherExistingCategories = computed(() => (props.existingCategories || []).filter(c => Number(c.platform_id) !== Number(selection.platform_id)));

function normalizeCategory(cat, idx, total) {
    return {
        ...cat,
        _name: cat.name,
        _selected: true,
        _groupTarget: '',
        _expanded: total <= 8 ? true : idx < 3,
        services: (cat.services || []).map(service => ({
            ...service,
            _selected: true,
            _name: service.name || '',
            _desc: service.desc || service.description || '',
            _targetCategory: '',
        })),
    };
}
function toggleExpandAll(expand) {
    categories.value.forEach(cat => {
        cat._expanded = expand;
    });
}
function isCatExpanded(cat) {
    return Boolean(search.value.trim()) || cat._expanded;
}
function addCustomCategory() {
    const name = newCategoryInput.value.trim();
    if (!name) {
        message.warning('Vui lòng nhập tên danh mục riêng.');
        return;
    }
    if (!customCategoryNames.value.some(n => n.toLowerCase() === name.toLowerCase())) {
        customCategoryNames.value.unshift(name);
    }
    bulkTargetCategory.value = `new:${name}`;
    newCategoryInput.value = '';
    message.success(`Đã thêm danh mục riêng "${name}". Bạn có thể chọn cho từng dịch vụ hoặc áp dụng nhanh cho các dịch vụ đã tích!`);
}
function applyBulkTargetCategory() {
    if (!selectedServices.value.length) {
        message.warning('Vui lòng tích chọn ít nhất một dịch vụ.');
        return;
    }
    selectedServices.value.forEach(s => {
        s._targetCategory = bulkTargetCategory.value || '';
    });
    message.success(`Đã gán danh mục đích cho ${selectedServices.value.length} dịch vụ đã chọn.`);
}
function applyGroupTarget(cat, value) {
    cat._groupTarget = value || '';
    cat.services.forEach(s => {
        s._targetCategory = value || '';
    });
}
async function fetchServices() { if (!selection.provider_id || !selection.platform_id) { message.warning('Vui lòng chọn nhà cung cấp và nền tảng.'); return; } fetching.value = true; categories.value = []; try { const { data } = await window.axios.post(props.config.fetchUrl, selection); if (data.status !== 'success') throw new Error(data.message); const rawCats = data.data.categories || []; categories.value = rawCats.map((cat, idx) => normalizeCategory(cat, idx, rawCats.length)); fetchMeta.value = data.data; currency.value = data.data.provider_currency || 'VND'; exchangeRate.value = data.data.provider_exchange_rate || 1; pricingType.value = data.data.provider_pricing_type || 'per_1000'; if (data.data.services_count > 0) message.success('Đã tải ' + number(data.data.services_count) + ' dịch vụ.'); else message.warning(data.data.skipped_existing_count > 0 ? 'Tất cả dịch vụ API đã tồn tại trong hệ thống.' : 'API không trả về dịch vụ hợp lệ.'); } catch (e) { message.error(e.response?.data?.message || e.message || 'Không thể tải dịch vụ từ API.'); } finally { fetching.value = false; } }
function categoryChecked(cat) { return cat.services.length > 0 && cat.services.every(s => s._selected); } function categoryIndeterminate(cat) { const n = cat.services.filter(s => s._selected).length; return n > 0 && n < cat.services.length; } function toggleCategory(cat, checked) { cat._selected = checked; cat.services.forEach(s => s._selected = checked); } function toggleAll(checked) { categories.value.forEach(cat => toggleCategory(cat, checked)); }
function openDesc(service) { editingService.value = service; descDraft.value = service._desc || ''; descModal.value = true; } function saveDesc() { if (editingService.value) editingService.value._desc = descDraft.value; descModal.value = false; }
function convertedRate(service) { let value = Number(service.rate || 0) * Number(exchangeRate.value || 1); if (pricingType.value === 'per_1') value *= 1000; return number(Math.round(value)); }
function parseTarget(targetVal) {
    if (!targetVal) return { target_category_id: null, target_category_name: null };
    if (String(targetVal).startsWith('id:')) return { target_category_id: Number(String(targetVal).slice(3)), target_category_name: null };
    if (String(targetVal).startsWith('new:')) return { target_category_id: null, target_category_name: String(targetVal).slice(4) };
    return { target_category_id: null, target_category_name: null };
}
async function importServices() {
    if (!selectedServices.value.length) { message.warning('Vui lòng chọn ít nhất một dịch vụ.'); return; }
    importing.value = true; progress.value = 0;
    const batchSize = 100;
    const services = [...selectedServices.value];
    const batches = [];
    for (let i = 0; i < services.length; i += batchSize) batches.push(services.slice(i, i + batchSize));
    try {
        for (let i = 0; i < batches.length; i++) {
            const batch = batches[i];
            const payload = {
                provider_id: selection.provider_id,
                platform_id: selection.platform_id,
                is_batch: 1,
                batch_index: i,
                services: batch.map(s => {
                    const target = parseTarget(s._targetCategory);
                    return JSON.stringify({
                        ...s,
                        name: s.name,
                        api_name: s.name,
                        edited_name: s._name,
                        desc: s._desc,
                        target_category_id: target.target_category_id,
                        target_category_name: target.target_category_name,
                    });
                }),
                service_names: batch.map(s => s._name),
                service_api_names: batch.map(s => s.name || ''),
            };
            if (i === 0) {
                payload.categories = sourceApiCategories.value.map(cat => cat.name);
                payload.category_names = sourceApiCategories.value.map(cat => cat._name);
                payload.category_api_names = sourceApiCategories.value.map(cat => cat.name);
            }
            const { data } = await window.axios.post(props.config.processUrl, payload, { timeout: 120000 });
            if (data.status !== 'success') throw new Error(data.message);
            progress.value = Math.round(((i + 1) / batches.length) * 100);
        }
        message.success(`Import thành công ${services.length} dịch vụ.`);
        setTimeout(() => router.visit(props.config.indexUrl), 900);
    } catch (e) {
        message.error(e.response?.data?.message || e.message || 'Import dịch vụ thất bại.');
    } finally {
        importing.value = false;
    }
}
</script>
<template>

    <Head title="Nhập dịch vụ từ API - Admin" />
    <AppShell admin>
        <main class="import-page">
            <header class="page-head">
                <div><span>ADMIN / DỊCH VỤ / IMPORT API</span>
                    <h1>Nhập dịch vụ từ API</h1>
                    <p>Tải danh mục và dịch vụ trực tiếp từ nhà cung cấp vào hệ thống.</p>
                </div><a-button :href="config.indexUrl">
                    <ArrowLeftOutlined /> Quay lại
                </a-button>
            </header>
            <a-card :bordered="false" class="setup-card"><template #title><span class="card-title">
                        <DatabaseOutlined /> Chọn nguồn dữ liệu
                    </span></template>
                <div class="setup"><a-form-item label="Nhà cung cấp" required><a-select
                            v-model:value="selection.provider_id" show-search option-filter-prop="label"
                            placeholder="Chọn nhà cung cấp"><a-select-option v-for="p in providers" :key="p.id"
                                :value="p.id" :label="p.name">
                                <div class="select-row">
                                    <DatabaseOutlined /><span>{{ p.name }}<small>{{ p.domain }}</small></span>
                                </div>
                            </a-select-option></a-select></a-form-item><a-form-item label="Nền tảng" required><a-select
                            v-model:value="selection.platform_id" show-search option-filter-prop="label"
                            placeholder="Chọn nền tảng"><a-select-option v-for="p in platforms" :key="p.id"
                                :value="p.id" :label="p.name">
                                <div class="select-row"><img v-if="p.icon" :src="p.icon" />
                                    <ApiOutlined v-else /><span>{{ p.name }}</span>
                                </div>
                            </a-select-option></a-select></a-form-item><a-button type="primary" size="large"
                        :loading="fetching" @click="fetchServices">
                        <CloudDownloadOutlined /> Lấy danh sách dịch vụ
                    </a-button></div>
            </a-card>
            <a-alert v-if="fetchMeta?.filter_fallback" class="api-alert" type="warning" show-icon
                message="Nhà cung cấp không có dữ liệu nền tảng tương thích"
                :description="`Đang hiển thị toàn bộ ${number(fetchMeta.available_services_count)} dịch vụ chưa tồn tại. Hãy kiểm tra và chỉ chọn đúng dịch vụ cho nền tảng này.`" />
            <a-alert v-else-if="fetchMeta && fetchMeta.services_count === 0" class="api-alert" type="info" show-icon
                message="Không còn dịch vụ để nhập"
                :description="`API trả về ${number(fetchMeta.api_services_count)} dịch vụ; ${number(fetchMeta.skipped_existing_count)} dịch vụ đã tồn tại, ${number(fetchMeta.available_services_count)} dịch vụ còn lại.`" /><a-card
                v-if="fetching" :bordered="false" class="loading-card"><a-spin size="large" /><b>Đang kết nối API nhà
                    cung
                    cấp...</b><span>Quá trình này có thể mất vài giây</span></a-card>
            <template v-if="categories.length && !fetching">
                <section class="summary">
                    <div><small>Danh mục tìm thấy</small><b>{{ number(categories.length) }}</b></div>
                    <div><small>Dịch vụ tìm thấy</small><b>{{ number(allServices.length) }}</b></div>
                    <div><small>Đã chọn import</small><b>{{ number(selectedServices.length) }}</b></div>
                    <div><small>Tiền tệ nguồn</small><b>{{ currency }}</b></div>
                </section>
                <a-card :bordered="false" class="services-card"><template #title><span class="card-title">
                            <InboxOutlined /> Danh sách từ API
                        </span></template><template #extra>
                        <div class="toolbar"><a-input v-model:value="search" allow-clear
                                placeholder="Tìm tên hoặc ID..."><template #prefix>
                                    <SearchOutlined />
                                </template></a-input><a-button @click="toggleExpandAll(true)">Mở tất cả</a-button><a-button
                                @click="toggleExpandAll(false)">Thu gọn</a-button><a-button @click="toggleAll(true)">
                                <CheckSquareOutlined /> Chọn tất cả
                            </a-button><a-button @click="toggleAll(false)">Bỏ chọn</a-button><a-button type="primary"
                                :disabled="!selectedServices.length" :loading="importing" @click="importServices">
                                <CloudDownloadOutlined /> Import {{ selectedServices.length }} dịch vụ
                            </a-button></div>
                    </template>
                    <div class="custom-cat-bar">
                        <div class="custom-cat-create">
                            <span class="bar-label"><FolderAddOutlined /> Tạo danh mục riêng:</span>
                            <a-input v-model:value="newCategoryInput" placeholder="Nhập tên danh mục riêng (VD: Facebook Like VIP)..."
                                style="flex: 1; min-width: 200px;" @pressEnter="addCustomCategory" />
                            <a-button type="primary" ghost @click="addCustomCategory">
                                <PlusOutlined /> Thêm danh mục
                            </a-button>
                        </div>
                        <div class="custom-cat-bulk">
                            <span class="bar-label"><FolderOutlined /> Gán nhanh cho {{ selectedServices.length }} sv đã chọn:</span>
                            <a-select v-model:value="bulkTargetCategory" show-search option-filter-prop="label"
                                placeholder="Chọn danh mục đích..." style="min-width: 240px; flex: 1;">
                                <a-select-option value="" label="Theo danh mục nguồn API">Theo danh mục nguồn API</a-select-option>
                                <a-select-opt-group v-if="customCategoryNames.length" label="Danh mục riêng mới tạo">
                                    <a-select-option v-for="name in customCategoryNames" :key="'new:' + name"
                                        :value="'new:' + name" :label="name">
                                        ✨ {{ name }} (Mới)
                                    </a-select-option>
                                </a-select-opt-group>
                                <a-select-opt-group v-if="platformExistingCategories.length" label="Danh mục có sẵn (Nền tảng đang chọn)">
                                    <a-select-option v-for="c in platformExistingCategories" :key="'id:' + c.id"
                                        :value="'id:' + c.id" :label="c.name">
                                        {{ c.name }}
                                    </a-select-option>
                                </a-select-opt-group>
                                <a-select-opt-group v-if="otherExistingCategories.length" label="Danh mục nền tảng khác">
                                    <a-select-option v-for="c in otherExistingCategories" :key="'id:' + c.id"
                                        :value="'id:' + c.id" :label="`${c.platform_name} - ${c.name}`">
                                        {{ c.platform_name }} — {{ c.name }}
                                    </a-select-option>
                                </a-select-opt-group>
                            </a-select>
                            <a-button type="primary" :disabled="!selectedServices.length" @click="applyBulkTargetCategory">
                                Áp dụng
                            </a-button>
                        </div>
                    </div>
                    <div class="category-list">
                        <section v-for="cat in filtered" :key="cat.name" class="category">
                            <header>
                                <button type="button" class="collapse-btn" :title="isCatExpanded(cat) ? 'Thu gọn' : 'Mở rộng'"
                                    @click="cat._expanded = !cat._expanded">
                                    {{ isCatExpanded(cat) ? '▾' : '▸' }}
                                </button>
                                <input type="checkbox" class="native-cb" :checked="categoryChecked(cat)"
                                    :indeterminate.prop="categoryIndeterminate(cat)"
                                    @change="e => toggleCategory(cat, e.target.checked)" />
                                <div class="category-name"><input v-model="cat._name" /><small>Tên API:
                                        {{ cat.name }}</small></div>
                                <div class="cat-header-right">
                                    <select class="native-cat-select" :value="cat._groupTarget"
                                        @change="e => applyGroupTarget(cat, e.target.value)">
                                        <option value="">Gán cả nhóm: Theo nguồn API</option>
                                        <optgroup v-if="customCategoryNames.length" label="Danh mục riêng mới tạo">
                                            <option v-for="name in customCategoryNames" :key="'new:' + name" :value="'new:' + name">
                                                ✨ {{ name }}
                                            </option>
                                        </optgroup>
                                        <optgroup v-if="platformExistingCategories.length" label="Danh mục có sẵn">
                                            <option v-for="c in platformExistingCategories" :key="'id:' + c.id" :value="'id:' + c.id">
                                                {{ c.name }}
                                            </option>
                                        </optgroup>
                                        <optgroup v-if="otherExistingCategories.length" label="Nền tảng khác">
                                            <option v-for="c in otherExistingCategories" :key="'id:' + c.id" :value="'id:' + c.id">
                                                {{ c.platform_name }} — {{ c.name }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <span class="count-pill">{{ cat.services.filter(s => s._selected).length }} / {{ cat.services.length }}</span>
                                </div>
                            </header>
                            <template v-if="isCatExpanded(cat)">
                                <div class="service-head"><span></span><span>Dịch vụ / ID
                                        API</span><span>Danh mục đích</span><span>Loại</span><span>Giá
                                        API</span><span>Giá quy đổi</span><span>Giới hạn</span><span></span></div>
                                <div v-for="service in cat.services" :key="service.service"
                                    v-memo="[service._selected, service._name, service._targetCategory, customCategoryNames.length, platformExistingCategories.length]"
                                    class="service-row" :class="{ 'is-selected': service._selected }">
                                    <input type="checkbox" class="native-cb" v-model="service._selected" />
                                    <div class="service-name"><input
                                            v-model="service._name" /><small>#{{ service.service }}</small></div>
                                    <div class="service-target-cat">
                                        <select class="native-cat-select" :class="{ 'has-custom': Boolean(service._targetCategory) }"
                                            v-model="service._targetCategory">
                                            <option value="">Theo nguồn API</option>
                                            <optgroup v-if="customCategoryNames.length" label="Danh mục riêng mới tạo">
                                                <option v-for="name in customCategoryNames" :key="'new:' + name" :value="'new:' + name">
                                                    ✨ {{ name }}
                                                </option>
                                            </optgroup>
                                            <optgroup v-if="platformExistingCategories.length" label="Danh mục có sẵn">
                                                <option v-for="c in platformExistingCategories" :key="'id:' + c.id" :value="'id:' + c.id">
                                                    {{ c.name }}
                                                </option>
                                            </optgroup>
                                            <optgroup v-if="otherExistingCategories.length" label="Nền tảng khác">
                                                <option v-for="c in otherExistingCategories" :key="'id:' + c.id" :value="'id:' + c.id">
                                                    {{ c.platform_name }} — {{ c.name }}
                                                </option>
                                            </optgroup>
                                        </select>
                                    </div>
                                    <span class="type-pill">{{ service.type || 'Default' }}</span><span>{{ service.rate }}
                                        {{ currency }}</span><b>{{ convertedRate(service) }}₫</b><span>{{ number(service.min) }} –
                                        {{ number(service.max) }}</span>
                                    <button type="button" class="icon-btn" title="Sửa mô tả" @click="openDesc(service)">
                                        <EditOutlined />
                                    </button>
                                </div>
                            </template>
                        </section>
                    </div>
                </a-card>
                <div class="import-footer"><span>Đã chọn <b>{{ selectedServices.length }}</b> dịch vụ vào
                        <b>{{ targetCategoryCount }}</b> danh mục đích</span><a-button type="primary" size="large"
                        :loading="importing" :disabled="!selectedServices.length" @click="importServices">
                        <CloudDownloadOutlined /> Bắt đầu Import
                    </a-button></div><a-progress v-if="importing" :percent="progress" status="active" />
            </template>
            <a-empty v-else-if="!fetching" class="initial-empty"
                description="Chọn nhà cung cấp và nền tảng để tải danh sách dịch vụ" />
            <a-modal v-model:open="descModal" title="Sửa mô tả dịch vụ" ok-text="Lưu mô tả" cancel-text="Đóng"
                width="700px" @ok="saveDesc">
                <p class="modal-name">{{ editingService?._name }}</p><a-textarea v-model:value="descDraft" :rows="10"
                    placeholder="Nhập mô tả, hỗ trợ HTML..." /><small class="hint">Nội dung sẽ được hệ thống lọc HTML
                    độc hại khi
                    lưu.</small>
            </a-modal>
        </main>
    </AppShell>
</template>
<style scoped>
.import-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb
}

.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 15px
}

.page-head span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800
}

.page-head h1 {
    margin: 4px 0;
    font-size: 25px
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px
}

.setup-card,
.services-card {
    border-radius: 11px
}

.card-title {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 13px
}

.setup {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    align-items: end;
    gap: 12px
}

.setup :deep(.ant-form-item) {
    margin: 0
}

.select-row {
    display: flex;
    align-items: center;
    gap: 8px
}

.select-row img {
    width: 20px;
    height: 20px;
    object-fit: contain
}

.select-row span {
    display: grid
}

.select-row small {
    color: #8793a4;
    font-size: 8px
}

.api-alert {
    margin: 12px 0
}

.loading-card :deep(.ant-card-body) {
    display: flex;
    align-items: center;
    flex-direction: column;
    gap: 8px;
    padding: 50px
}

.loading-card span {
    color: #8490a2;
    font-size: 10px
}

.summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin: 12px 0
}

.summary>div {
    display: grid;
    padding: 13px;
    border: 1px solid #e4e9f0;
    border-radius: 10px;
    background: #fff
}

.summary small {
    color: #8290a1;
    font-size: 9px
}

.summary b {
    margin-top: 3px;
    font-size: 17px
}

.toolbar {
    display: flex;
    gap: 7px
}

.toolbar .ant-input-affix-wrapper {
    width: 220px
}

.category-list {
    display: grid;
    gap: 11px
}

.category {
    overflow: hidden;
    border: 1px solid #e3e8ef;
    border-radius: 9px
}

.category>header {
    display: grid;
    grid-template-columns: 24px auto 1fr auto;
    align-items: center;
    gap: 10px;
    padding: 10px 13px;
    background: #f7faff
}

.collapse-btn {
    width: 24px;
    height: 24px;
    border: 1px solid #dbe4f0;
    border-radius: 6px;
    background: #fff;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    line-height: 1;
    padding: 0;
}

.collapse-btn:hover {
    border-color: #1677ff;
    color: #1677ff;
}

.native-cb {
    width: 16px;
    height: 16px;
    accent-color: #1677ff;
    cursor: pointer;
    margin: 0;
}

.native-cat-select {
    width: 100%;
    max-width: 220px;
    height: 28px;
    padding: 0 8px;
    border: 1px solid #d9e2ec;
    border-radius: 6px;
    background: #fff;
    color: #1e293b;
    font-size: 12px;
    outline: none;
    cursor: pointer;
}

.native-cat-select:focus {
    border-color: #1677ff;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.14);
}

.native-cat-select.has-custom {
    border-color: #3b82f6;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 600;
}

.count-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 6px;
    background: #e6f4ff;
    border: 1px solid #91caff;
    color: #0958d9;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.type-pill {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 5px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    color: #475569;
    font-size: 11px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.icon-btn {
    width: 26px;
    height: 26px;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
    background: #fff;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
}

.icon-btn:hover {
    border-color: #1677ff;
    color: #1677ff;
}

.category-name {
    display: grid
}

.category-name input,
.service-name input {
    width: 100%;
    border: 0;
    background: transparent;
    font-weight: 700;
    outline: 0
}

.category-name small,
.service-name small {
    color: #8895a7;
    font-size: 8px
}

.custom-cat-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    margin-bottom: 14px;
    border: 1px solid #dbeafe;
    border-radius: 10px;
    background: #f0f7ff;
}

.custom-cat-create,
.custom-cat-bulk {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1 1 360px;
    flex-wrap: wrap;
}

.bar-label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    color: #1e3a8a;
    white-space: nowrap;
}

.cat-header-right {
    display: flex;
    align-items: center;
    gap: 8px;
}

.service-target-cat {
    min-width: 0;
}

.service-head,
.service-row {
    display: grid;
    grid-template-columns: 28px minmax(220px, 1fr) 210px 100px 95px 105px 115px 35px;
    align-items: center;
    gap: 8px;
    padding: 7px 12px
}

.service-head {
    color: #7b8798;
    background: #fafbfd;
    font-size: 8px;
    text-transform: uppercase
}

.service-row {
    min-height: 46px;
    border-top: 1px solid #edf1f5;
    font-size: 10px
}

.service-row:hover {
    background: #f8fbff
}

.service-row b {
    color: #1677ff
}

.service-name {
    display: grid
}

.import-footer {
    position: sticky;
    bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 12px;
    padding: 11px 14px;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 8px 25px #1e3a5f18;
    font-size: 11px
}

.initial-empty {
    margin-top: 12px;
    padding: 70px;
    border-radius: 11px;
    background: #fff
}

.modal-name {
    font-weight: 700
}

.hint {
    display: block;
    margin-top: 6px;
    color: #8793a4;
    font-size: 9px
}

@media(max-width:900px) {

    .setup,
    .summary {
        grid-template-columns: 1fr 1fr
    }

    .toolbar {
        align-items: stretch;
        flex-direction: column
    }

    .service-head {
        display: none
    }

    .service-row {
        grid-template-columns: 25px 1fr auto
    }

    .service-row>:nth-child(4),
    .service-row>:nth-child(6) {
        display: none
    }
}

@media(max-width:600px) {
    .import-page {
        padding: 12px
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column
    }

    .setup,
    .summary {
        grid-template-columns: 1fr
    }

    .import-footer {
        align-items: flex-start;
        flex-direction: column;
        gap: 8px
    }
}
</style>