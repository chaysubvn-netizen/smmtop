<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { ApiOutlined, AppstoreOutlined, CheckCircleOutlined, DeleteOutlined, DollarOutlined, EditOutlined, FolderAddOutlined, FolderOutlined, ImportOutlined, PauseCircleOutlined, PlusOutlined, ReloadOutlined, SearchOutlined, ShoppingOutlined, SyncOutlined, TagsOutlined, UndoOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import ServiceAttributeBadges from '../../Components/ServiceAttributeBadges.vue';
const props = defineProps({ services: Object, categories: Array, platforms: { type: Array, default: () => [] }, filters: Object, stats: Object, isChildSite: Boolean, levelConfigWarning: Boolean, config: Object });
const filter = reactive({ ...props.filters }); watch(() => props.filters, v => Object.assign(filter, v)); const selected = ref([]), selectAllResults = ref(false), loading = ref(false), syncing = ref(false), priceModal = ref(false), priceLoading = ref(false), descModal = ref(false), attributesModal = ref(false), bulkSaving = ref(false), bulkDesc = ref(''), levelPrices = ref([]), bulkTags = ref([{ name: '', icon: '', style: 'purple', styleType: 'outline', customColor: '#c026d3' }]), bulkScope = ref('all'), bulkMode = ref('replace');
const moveCatModal = ref(false);
const moveCatSaving = ref(false);
const moveCatTarget = ref(null);
const moveCatForm = reactive({ mode: 'existing', category_id: undefined, platform_id: undefined, new_category_name: '', new_category_order: 0 });
const number = (v, d = 0) => new Intl.NumberFormat('vi-VN', { minimumFractionDigits: d, maximumFractionDigits: d }).format(Number(v || 0)); const money = v => number(v, 0) + '₫'; const url = (template, id) => template.replace('__ID__', id); const isTrash = computed(() => filter.status === 'trash');
const allChecked = computed(() => props.services.data.length > 0 && props.services.data.every(row => selected.value.includes(row.id))); const selectionCount = computed(() => selectAllResults.value ? Number(props.services.filtered_total || props.services.total || 0) : selected.value.length); function toggleAll(checked) { selectAllResults.value = false; selected.value = checked ? props.services.data.map(row => row.id) : []; } function chooseAllResults() { selectAllResults.value = true; selected.value = props.services.data.map(row => row.id); } function clearSelection() { selectAllResults.value = false; selected.value = []; }
function apply() { clearSelection(); router.get(props.config.indexUrl, { search: filter.search || undefined, category_id: filter.category_id || undefined, per_page: filter.per_page, status: filter.status }, { preserveState: true, replace: true }); } function reset() { Object.assign(filter, { search: '', category_id: '', per_page: '20', status: 'active' }); apply(); }
function visit(link) { if (link.url) { clearSelection(); router.visit(link.url, { preserveState: true }); } }
function remove(row) { Modal.confirm({ title: 'Đưa dịch vụ vào thùng rác?', content: row.name, okText: 'Xóa', cancelText: 'Hủy', okType: 'danger', async onOk() { try { const { data } = await window.axios.delete(url(props.config.deleteUrl, row.id)); message.success(data.message || 'Đã xóa dịch vụ.'); router.reload({ only: ['services', 'stats'] }); } catch (e) { message.error(e.response?.data?.message || 'Không thể xóa dịch vụ.'); } } }); }
async function restore(row) { try { const { data } = await window.axios.post(url(props.config.restoreUrl, row.id)); message.success(data.message || 'Đã khôi phục dịch vụ.'); router.reload({ only: ['services', 'stats'] }); } catch (e) { message.error(e.response?.data?.message || 'Không thể khôi phục dịch vụ.'); } }
function bulkDelete() { if (!selectionCount.value) return; const deletingAll = selectAllResults.value; Modal.confirm({ title: deletingAll ? `Xóa tất cả ${selectionCount.value} dịch vụ trong kết quả?` : `Xóa ${selectionCount.value} dịch vụ đã chọn?`, content: deletingAll ? 'Thao tác áp dụng cho mọi trang theo bộ lọc hiện tại. Dịch vụ sẽ được chuyển vào thùng rác.' : 'Các dịch vụ đã chọn sẽ được chuyển vào thùng rác.', okText: deletingAll ? 'Xóa tất cả kết quả' : 'Xóa đã chọn', cancelText: 'Hủy', okType: 'danger', async onOk() { loading.value = true; try { const payload = deletingAll ? { select_all: true, confirm_all: 'DELETE_ALL', category_id: filter.category_id || null, search: filter.search || null } : { service_ids: selected.value }; const { data } = await window.axios.post(props.config.bulkDeleteUrl, payload); message.success(data.message); clearSelection(); router.reload({ only: ['services', 'stats'] }); } catch (e) { message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể xóa dịch vụ.'); } finally { loading.value = false; } } }); } async function syncMother() { syncing.value = true; try { const { data } = await window.axios.post(props.config.syncFromMotherUrl); if (data.status === 'success') { message.success(data.message); router.reload(); } else message.error(data.message); } catch (e) { message.error(e.response?.data?.message || 'Không thể đồng bộ Site mẹ.'); } finally { syncing.value = false; } } async function openPrices() { priceModal.value = true; priceLoading.value = true; try { const { data } = await window.axios.get(props.config.defaultPricesUrl); levelPrices.value = (data.levels || []).map(level => ({ level: level.name, display_name: level.display_name, price_increase_percent: Number(data.defaultPrices?.[level.name]?.price_increase_percent || 0) })); } catch (e) { message.error(e.response?.data?.message || 'Không thể tải cấu hình giá.'); } finally { priceLoading.value = false; } }
async function savePrices() { priceLoading.value = true; try { const { data } = await window.axios.post(props.config.updateDefaultPricesUrl, { level_prices: levelPrices.value.map(item => ({ level: item.level, price_increase_percent: item.price_increase_percent })) }); message.success(data.message); priceModal.value = false; router.reload({ only: ['services', 'levelConfigWarning'] }); } catch (e) { message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể lưu giá cấp bậc.'); } finally { priceLoading.value = false; } }
function openBulkDesc() { if (!selected.value.length) return; bulkDesc.value = ''; descModal.value = true; }
async function saveBulkDesc() { bulkSaving.value = true; try { const { data } = await window.axios.post(props.config.bulkUpdateDescUrl, { service_ids: selected.value, desc: bulkDesc.value }); message.success(data.message); descModal.value = false; router.reload({ only: ['services'] }); } catch (e) { message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể cập nhật mô tả.'); } finally { bulkSaving.value = false; } }
function openAllAttributes() { bulkScope.value = 'all'; bulkMode.value = 'replace'; if (!bulkTags.value.length || !bulkTags.value[0].name) { bulkTags.value = [{ name: '', icon: '', style: 'purple', styleType: 'outline', customColor: '#c026d3' }]; } attributesModal.value = true; }
function openBulkAttributes() { bulkScope.value = selected.value.length ? 'selected' : 'all'; bulkMode.value = 'replace'; if (!bulkTags.value.length || !bulkTags.value[0].name) { bulkTags.value = [{ name: '', icon: '', style: 'purple', styleType: 'outline', customColor: '#c026d3' }]; } attributesModal.value = true; }
function addTag() { bulkTags.value.push({ name: '', icon: '', style: 'purple', styleType: 'outline', customColor: '#c026d3' }); } function removeTag(index) { bulkTags.value.splice(index, 1); }
async function saveBulkAttributes() {
    if (bulkMode.value !== 'clear') {
        const tags = bulkTags.value.filter(tag => tag.name.trim()).map(tag => ({ ...tag, name: tag.name.trim() }));
        if (!tags.length) {
            message.warning('Vui lòng thêm ít nhất một thuộc tính.');
            return;
        }
    }
    bulkSaving.value = true;
    try {
        const tags = bulkTags.value.filter(tag => tag.name.trim()).map(tag => ({
            ...tag,
            name: tag.name.trim(),
            customColor: tag.style === 'custom' ? (tag.customColor || '#7c3aed') : null,
        }));
        const payload = {
            scope: bulkScope.value,
            mode: bulkMode.value,
            service_ids: selected.value.join(','),
            attributes: JSON.stringify(tags),
            category_id: filter.category_id || undefined,
            search: filter.search || undefined,
        };
        const { data } = await window.axios.post(props.config.bulkUpdateAttributesUrl, payload);
        message.success(data.message);
        attributesModal.value = false;
        clearSelection();
        router.reload({ only: ['services', 'stats'] });
    } catch (e) {
        message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể cập nhật thuộc tính.');
    } finally {
        bulkSaving.value = false;
    }
}
function openSingleMoveCategory(row) {
    moveCatTarget.value = row;
    moveCatForm.mode = 'existing';
    moveCatForm.category_id = row.category_id ? Number(row.category_id) : undefined;
    moveCatForm.platform_id = row.platform_id ? Number(row.platform_id) : (props.platforms?.[0]?.id ? Number(props.platforms[0].id) : undefined);
    moveCatForm.new_category_name = '';
    moveCatForm.new_category_order = 0;
    moveCatModal.value = true;
}
function openBulkMoveCategory() {
    if (!selectionCount.value) return;
    moveCatTarget.value = null;
    const firstRow = props.services.data.find(r => selected.value.includes(r.id));
    moveCatForm.mode = 'existing';
    moveCatForm.category_id = undefined;
    moveCatForm.platform_id = firstRow?.platform_id ? Number(firstRow.platform_id) : (props.platforms?.[0]?.id ? Number(props.platforms[0].id) : undefined);
    moveCatForm.new_category_name = '';
    moveCatForm.new_category_order = 0;
    moveCatModal.value = true;
}
async function saveMoveCategory() {
    if (moveCatForm.mode === 'existing' && !moveCatForm.category_id) {
        message.warning('Vui lòng chọn danh mục đích.');
        return;
    }
    if (moveCatForm.mode === 'new') {
        if (!moveCatForm.platform_id) {
            message.warning('Vui lòng chọn nền tảng cho danh mục mới.');
            return;
        }
        if (!moveCatForm.new_category_name || !moveCatForm.new_category_name.trim()) {
            message.warning('Vui lòng nhập tên danh mục riêng.');
            return;
        }
    }
    moveCatSaving.value = true;
    try {
        const isSingle = Boolean(moveCatTarget.value);
        const payload = {
            mode: moveCatForm.mode,
            category_id: moveCatForm.mode === 'existing' ? moveCatForm.category_id : undefined,
            platform_id: moveCatForm.mode === 'new' ? moveCatForm.platform_id : undefined,
            new_category_name: moveCatForm.mode === 'new' ? moveCatForm.new_category_name.trim() : undefined,
            new_category_order: moveCatForm.mode === 'new' ? Number(moveCatForm.new_category_order || 0) : undefined,
        };
        if (isSingle) {
            payload.service_ids = [moveCatTarget.value.id];
            payload.select_all = false;
        } else if (selectAllResults.value) {
            payload.select_all = true;
            payload.filter_category_id = filter.category_id || undefined;
            payload.filter_search = filter.search || undefined;
        } else {
            payload.service_ids = selected.value;
            payload.select_all = false;
        }
        const { data } = await window.axios.post(props.config.moveCategoryUrl, payload);
        message.success(data.message || 'Đã chuyển dịch vụ vào danh mục thành công!');
        moveCatModal.value = false;
        if (!isSingle) clearSelection();
        router.reload({ only: ['services', 'categories', 'stats'] });
    } catch (e) {
        message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể chuyển danh mục.');
    } finally {
        moveCatSaving.value = false;
    }
}
</script>
<template>

    <Head title="Quản lý dịch vụ - Admin" />
    <AppShell admin>
        <main class="svc-page">
            <header class="page-head">
                <div><span>ADMIN / DỊCH VỤ</span>
                    <h1>{{ isTrash ? 'Thùng rác dịch vụ' : 'Quản lý dịch vụ' }}</h1>
                    <p>Theo dõi dịch vụ, giá bán, nhà cung cấp và bảng giá thành viên.</p>
                </div>
                <div class="head-actions"><a-button v-if="isTrash" :href="config.indexUrl">
                        <ReloadOutlined /> Danh sách dịch vụ
                    </a-button><template v-else><a-button @click="openPrices">
                            <DollarOutlined /> Cấu hình giá cấp bậc
                        </a-button><template v-if="!isChildSite"><a-button @click="openAllAttributes">
                                <TagsOutlined /> Thuộc tính toàn bộ
                            </a-button><a-button danger :href="config.trashUrl">
                                <DeleteOutlined /> Thùng rác
                            </a-button><a-button :href="config.importUrl">
                                <ImportOutlined /> Nhập từ API
                            </a-button><a-button type="primary" :href="config.createUrl">
                                <PlusOutlined /> Thêm dịch vụ
                            </a-button></template><a-button v-else type="primary" :loading="syncing"
                            @click="syncMother">
                            <SyncOutlined /> Cập nhật Site mẹ
                        </a-button></template></div>
            </header>
            <a-alert v-if="levelConfigWarning" class="notice" type="warning" show-icon
                message="Chưa cấu hình giá theo cấp bậc"
                description="Hãy cấu hình phần trăm giá mặc định để dịch vụ đồng bộ có giá bán phù hợp." />
            <section class="stats">
                <div class="stat blue">
                    <ShoppingOutlined /><span><small>Tổng dịch vụ</small><b>{{ number(stats.total) }}</b></span>
                </div>
                <div class="stat green">
                    <CheckCircleOutlined /><span><small>Đang hoạt động</small><b>{{ number(stats.active) }}</b></span>
                </div>
                <div class="stat red">
                    <PauseCircleOutlined /><span><small>Trong thùng rác</small><b>{{ number(stats.inactive) }}</b></span>
                </div>
            </section>
            <a-card :bordered="false" class="filter-card">
                <div class="filters"><a-input v-model:value="filter.search" allow-clear
                        placeholder="Tên, ID Web hoặc ID API..." @pressEnter="apply"><template #prefix>
                            <SearchOutlined />
                        </template></a-input><a-select v-model:value="filter.category_id" show-search
                        option-filter-prop="label" placeholder="Tất cả danh mục"><a-select-option value=""
                            label="Tất cả danh mục">Tất cả danh
                            mục</a-select-option><a-select-option v-for="c in categories" :key="c.id"
                            :value="String(c.id)" :label="`${c.platform_name} - ${c.name}`">{{ c.platform_name }} —
                            {{ c.name }}</a-select-option></a-select><a-select
                        v-model:value="filter.per_page"><a-select-option value="10">10 /
                            trang</a-select-option><a-select-option value="20">20 /
                            trang</a-select-option><a-select-option value="50">50 /
                            trang</a-select-option><a-select-option value="100">100 /
                            trang</a-select-option></a-select><a-button type="primary" @click="apply">
                        <SearchOutlined /> Lọc
                    </a-button><a-button @click="reset">
                        <ReloadOutlined />
                    </a-button></div>
            </a-card>
            <div v-if="selectionCount" class="bulk"><b><template v-if="selectAllResults">Đã chọn tất cả
                        {{ selectionCount }} dịch vụ theo bộ lọc</template><template v-else>Đã chọn {{ selectionCount }}
                        dịch vụ</template></b>
                <div class="bulk-actions"><a-button @click="clearSelection">Bỏ chọn</a-button><template
                        v-if="!isTrash && !isChildSite"><a-button type="primary" ghost @click="openBulkMoveCategory">
                            <FolderAddOutlined /> Chuyển danh mục ({{ selectionCount }})
                        </a-button><a-button @click="openBulkAttributes">
                            <TagsOutlined /> Thuộc tính đã chọn ({{ selectionCount }})
                        </a-button><a-button v-if="!selectAllResults" @click="openBulkDesc">
                            <EditOutlined /> Sửa mô tả hàng loạt
                        </a-button><a-button danger :loading="loading" @click="bulkDelete">
                            <DeleteOutlined /> {{ selectAllResults ? 'Xóa tất cả' : 'Xóa đã chọn' }}
                        </a-button></template>
                </div>
            </div>
            <a-spin :spinning="loading">
                <section class="list">
                    <article v-for="row in services.data" :key="row.id" class="svc-card">
                        <div class="card-main"><a-checkbox v-if="!isChildSite" :checked="selected.includes(row.id)"
                                @change="e => e.target.checked ? selected.push(row.id) : selected = selected.filter(id => id !== row.id)" />
                            <div class="identity">
                                <div class="meta"><a-tag color="blue">#{{ row.id }}</a-tag><code>Web
                            #{{ row.custom_id || row.service_id }}</code><code>API
                            #{{ row.service_id }}</code><a-tag>{{ row.type }}</a-tag><a-tag color="purple">
                                        <ApiOutlined /> {{ row.provider_name }}
                                    </a-tag><a-tag v-if="row.refill" color="green">Bảo hành</a-tag><a-tag
                                        v-if="row.cancel" color="orange">Hủy đơn</a-tag></div>
                                <div class="path" :class="{ 'path-clickable': !isTrash && !isChildSite }"
                                    :title="!isTrash && !isChildSite ? 'Bấm để chuyển sang danh mục khác hoặc tạo danh mục riêng' : ''"
                                    @click="!isTrash && !isChildSite && openSingleMoveCategory(row)"><img v-if="row.platform_icon" :src="row.platform_icon" />
                                    <AppstoreOutlined v-else />
                                    <span>{{ row.platform_name }}</span><i>•</i><span>{{ row.category_name }}</span>
                                    <FolderOutlined v-if="!isTrash && !isChildSite" class="path-move-icon" />
                                </div>
                                <h3>{{ row.name }}</h3>
                                <div v-if="row.desc" class="desc" v-html="row.desc"></div>
                                <div class="range">Min: <b>{{ number(row.min) }}</b><span>—</span>Max:
                                    <b>{{ number(row.max) }}</b>
                                </div>
                                <div v-if="row.attributes.length" class="tags">
                                    <ServiceAttributeBadges :attributes="row.attributes" />
                                </div>
                            </div>
                            <aside><small>Giá cơ bản /
                                    1.000</small><strong>{{ money(row.rate) }}</strong><span>{{ number(row.provider_rate, 2) }}
                                    {{ row.provider_currency }}</span>
                                <div class="actions"><a-button v-if="isTrash && !isChildSite" type="primary" size="small"
                                        @click="restore(row)">
                                        <UndoOutlined />
                                    </a-button><a-tooltip v-if="!isTrash && !isChildSite" title="Thêm / Chuyển vào danh mục riêng"><a-button size="small" type="primary" ghost
                                        @click="openSingleMoveCategory(row)">
                                        <FolderOutlined />
                                    </a-button></a-tooltip><a-button v-if="!isTrash && !isChildSite" size="small"
                                        :href="url(config.editUrl, row.id)">
                                        <EditOutlined />
                                    </a-button><a-button v-if="!isTrash && !isChildSite" size="small" danger
                                        @click="remove(row)">
                                        <DeleteOutlined />
                                    </a-button></div>
                            </aside>
                        </div>
                        <div class="tiers"><span class="tier-label">Giá cấp bậc</span><span
                                v-for="tier in row.level_prices" :key="tier.display_name"
                                class="tier"><b>{{ tier.display_name }}</b> {{ money(tier.final_rate) }} <em
                                    v-if="Number(tier.price_increase_percent) > 0">+{{ tier.price_increase_formatted }}%</em><em
                                    v-else>Gốc</em></span></div>
                    </article><a-empty v-if="!services.data.length"
                        :description="isTrash ? 'Thùng rác đang trống' : 'Không tìm thấy dịch vụ'" />
                </section>
            </a-spin>
            <div v-if="services.data.length" class="footer">
                <div v-if="!isChildSite" class="select-tools"><a-checkbox :checked="allChecked"
                        @change="e => toggleAll(e.target.checked)">Chọn trang này</a-checkbox><a-button
                        v-if="!isTrash && Number(services.filtered_total || services.total) > services.data.length"
                        type="link" size="small" @click="chooseAllResults">Chọn tất cả
                        {{ number(services.filtered_total || services.total) }} kết
                        quả</a-button></div><span>Hiển thị {{ services.from }}–{{ services.to }} / {{ services.total }}</span>
                <div class="pages"><a-button v-for="link in services.links" :key="link.label" size="small"
                        :type="link.active ? 'primary' : 'default'" :disabled="!link.url" @click="visit(link)"><span
                            v-html="link.label"></span></a-button></div>
            </div>
            <a-modal v-model:open="priceModal" title="Cấu hình giá mặc định theo cấp bậc"
                :confirm-loading="priceLoading" ok-text="Lưu cấu hình" cancel-text="Đóng" width="650px"
                @ok="savePrices"><a-spin :spinning="priceLoading"><a-alert type="info" show-icon
                        message="Phần trăm này được áp dụng mặc định cho tất cả dịch vụ chưa cấu hình giá riêng." />
                    <div class="price-grid">
                        <div v-for="item in levelPrices" :key="item.level" class="price-item">
                            <span><b>{{ item.display_name }}</b><small>{{ item.level }}</small></span><a-input-number
                                v-model:value="item.price_increase_percent" :min="0" :max="1000" :precision="2"
                                addon-after="%" />
                        </div>
                    </div>
                </a-spin></a-modal>
            <a-modal v-model:open="descModal" :title="`Sửa mô tả cho ${selected.length} dịch vụ`"
                :confirm-loading="bulkSaving" ok-text="Cập nhật mô tả" cancel-text="Đóng" width="700px"
                @ok="saveBulkDesc"><a-alert type="warning" show-icon
                    message="Mô tả hiện tại của các dịch vụ được chọn sẽ bị thay thế." /><a-textarea
                    v-model:value="bulkDesc" :rows="10" class="modal-editor"
                    placeholder="Nhập mô tả mới, hỗ trợ HTML..." /></a-modal>
            <a-modal v-model:open="attributesModal"
                :title="bulkScope === 'all' ? `Cấu hình thuộc tính cho toàn bộ dịch vụ (${number(stats?.total || 0)})` : (bulkScope === 'filtered' ? 'Cấu hình thuộc tính theo bộ lọc hiện tại' : `Cấu hình thuộc tính cho ${selectionCount} dịch vụ đã chọn`)"
                :confirm-loading="bulkSaving" ok-text="Áp dụng thuộc tính" cancel-text="Đóng" width="940px"
                @ok="saveBulkAttributes">
                <div class="attr-modal-header">
                    <div class="attr-config-row">
                        <span class="attr-label">Phạm vi áp dụng:</span>
                        <a-radio-group v-model:value="bulkScope" button-style="solid">
                            <a-radio-button value="all">Toàn bộ dịch vụ ({{ number(stats?.total || 0) }})</a-radio-button>
                            <a-radio-button v-if="filter.category_id || filter.search" value="filtered">Theo bộ lọc hiện tại</a-radio-button>
                            <a-radio-button v-if="selected.length" value="selected">Đã chọn ({{ selected.length }})</a-radio-button>
                        </a-radio-group>
                    </div>
                    <div class="attr-config-row">
                        <span class="attr-label">Hành động:</span>
                        <a-radio-group v-model:value="bulkMode" button-style="solid">
                            <a-radio-button value="replace">Ghi đè thuộc tính</a-radio-button>
                            <a-radio-button value="append">Thêm nối tiếp (Append)</a-radio-button>
                            <a-radio-button value="clear">Xóa sạch thuộc tính</a-radio-button>
                        </a-radio-group>
                    </div>
                </div>

                <a-alert v-if="bulkMode === 'clear'" type="error" show-icon
                    message="Cảnh báo: Toàn bộ thuộc tính của các dịch vụ trong phạm vi đã chọn sẽ bị xóa sạch."
                    style="margin-bottom: 14px;" />
                <a-alert v-else type="info" show-icon
                    :message="bulkScope === 'all'
                        ? 'Thuộc tính này sẽ được áp dụng cho TOÀN BỘ dịch vụ trên hệ thống. Màu icon, viền và nền pastel sẽ đồng bộ ngay lập tức.'
                        : (bulkScope === 'filtered'
                            ? 'Thuộc tính này sẽ được áp dụng cho tất cả dịch vụ khớp với bộ lọc đang tìm kiếm/danh mục.'
                            : `Thuộc tính này sẽ được áp dụng cho ${selected.length} dịch vụ bạn đã chọn.`)"
                    style="margin-bottom: 14px;" />

                <div v-if="bulkMode !== 'clear'" class="tag-editor">
                    <div v-for="(tag, index) in bulkTags" :key="index" class="tag-edit-row">
                        <a-input v-model:value="tag.name" placeholder="Tên (VD: Đề Xuất, Siêu Tốc...)" style="flex: 1 1 140px;" />
                        <a-input v-model:value="tag.icon" placeholder="Icon / FontAwesome / Emoji (VD: fa-solid fa-star, fa-clock, ⭐)" style="flex: 1 1 180px;" />
                        <a-select v-model:value="tag.style" style="width: 145px;">
                            <a-select-option value="purple">🟣 Tím (Đề xuất)</a-select-option>
                            <a-select-option value="success">🟢 Xanh lá (Siêu tốc)</a-select-option>
                            <a-select-option value="warning">🟠 Cam/Vàng (Giá rẻ)</a-select-option>
                            <a-select-option value="primary">🔵 Xanh dương</a-select-option>
                            <a-select-option value="danger">🔴 Đỏ</a-select-option>
                            <a-select-option value="pink">🌸 Hồng</a-select-option>
                            <a-select-option value="cyan">🩵 Xanh ngọc</a-select-option>
                            <a-select-option value="secondary">⚪ Xám</a-select-option>
                            <a-select-option value="custom">🎨 Mã màu tùy chọn</a-select-option>
                        </a-select>
                        <input v-if="tag.style === 'custom'" type="color" v-model="tag.customColor" class="tag-color-picker" title="Chọn mã màu tùy chỉnh" />
                        <a-select v-model:value="tag.styleType" style="width: 135px;">
                            <a-select-option value="outline">Viền + Nền nhạt</a-select-option>
                            <a-select-option value="solid">Nền đặc</a-select-option>
                        </a-select>
                        <div class="tag-preview-col">
                            <ServiceAttributeBadges :attributes="[tag]" />
                        </div>
                        <a-button danger @click="removeTag(index)">
                            <DeleteOutlined />
                        </a-button>
                    </div>
                    <a-button type="dashed" block @click="addTag">
                        <PlusOutlined /> Thêm thuộc tính
                    </a-button>
                </div>
            </a-modal>
            <a-modal v-model:open="moveCatModal"
                :title="moveCatTarget ? `Thêm / Chuyển dịch vụ #${moveCatTarget.id} vào danh mục` : `Chuyển ${selectionCount} dịch vụ vào danh mục`"
                width="560px">
                <div class="move-cat-body">
                    <div v-if="moveCatTarget" class="move-cat-summary">
                        <div class="move-cat-svc-name">
                            <a-tag color="blue">#{{ moveCatTarget.id }}</a-tag>
                            <strong>{{ moveCatTarget.name }}</strong>
                        </div>
                        <small>Danh mục hiện tại: <b>{{ moveCatTarget.platform_name }} — {{ moveCatTarget.category_name }}</b></small>
                    </div>
                    <a-alert v-else type="info" show-icon
                        :message="selectAllResults ? `Áp dụng cho toàn bộ ${selectionCount} dịch vụ khớp bộ lọc hiện tại.` : `Áp dụng cho ${selectionCount} dịch vụ đã chọn.`" />

                    <div class="move-cat-mode">
                        <a-radio-group v-model:value="moveCatForm.mode" button-style="solid" style="width: 100%; display: flex;">
                            <a-radio-button value="existing" style="flex: 1; text-align: center;">
                                <FolderOutlined /> Chọn danh mục có sẵn
                            </a-radio-button>
                            <a-radio-button value="new" style="flex: 1; text-align: center;">
                                <FolderAddOutlined /> Tự tạo danh mục riêng mới
                            </a-radio-button>
                        </a-radio-group>
                    </div>

                    <a-form :model="moveCatForm" layout="vertical">
                        <template v-if="moveCatForm.mode === 'existing'">
                            <a-form-item label="Chọn danh mục đích" required>
                                <a-select v-model:value="moveCatForm.category_id" show-search option-filter-prop="label"
                                    placeholder="Tìm và chọn danh mục..." style="width: 100%;">
                                    <a-select-option v-for="c in categories" :key="c.id" :value="Number(c.id)"
                                        :label="`${c.platform_name || ''} - ${c.name}`">
                                        {{ c.platform_name }} — {{ c.name }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>
                        </template>
                        <template v-else>
                            <a-form-item label="Nền tảng (Platform)" required>
                                <a-select v-model:value="moveCatForm.platform_id" show-search option-filter-prop="label"
                                    placeholder="Chọn nền tảng..." style="width: 100%;">
                                    <a-select-option v-for="p in platforms" :key="p.id" :value="Number(p.id)" :label="p.name">
                                        {{ p.name }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>
                            <a-form-item label="Tên danh mục riêng mới" required>
                                <a-input v-model:value="moveCatForm.new_category_name"
                                    placeholder="VD: Facebook Like VIP, TikTok View Giá Rẻ..." @pressEnter="saveMoveCategory" />
                            </a-form-item>
                            <a-form-item label="Thứ tự hiển thị (0 = hiện lên đầu)">
                                <a-input-number v-model:value="moveCatForm.new_category_order" :min="0" style="width: 160px;" />
                            </a-form-item>
                        </template>
                    </a-form>
                </div>
                <template #footer>
                    <a-button html-type="button" @click="moveCatModal = false">Đóng</a-button>
                    <a-button html-type="button" type="primary" :loading="moveCatSaving" @click="saveMoveCategory">
                        {{ moveCatForm.mode === 'new' ? 'Tạo danh mục & Thêm vào' : 'Chuyển vào danh mục' }}
                    </a-button>
                </template>
            </a-modal>
        </main>
    </AppShell>
</template>
<style scoped>
.svc-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb
}

.page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    margin-bottom: 15px
}

.page-head>div:first-child>span {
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
    color: #7c899b;
    font-size: 12px
}

.head-actions {
    display: flex;
    gap: 8px
}

.notice {
    margin-bottom: 12px
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 11px;
    margin-bottom: 12px
}

.stat {
    --c: #1677ff;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    border: 1px solid #e4eaf1;
    border-radius: 12px;
    background: #fff;
    color: var(--c);
    font-size: 21px
}

.stat.green {
    --c: #16a34a
}

.stat.red {
    --c: #ef4444
}

.stat span {
    display: grid
}

.stat small {
    color: #8290a2;
    font-size: 9px
}

.stat b {
    color: #182230;
    font-size: 18px
}

.filter-card {
    margin-bottom: 11px
}

.filters {
    display: grid;
    grid-template-columns: 2fr 1.5fr 110px auto auto;
    gap: 9px
}

.bulk-actions {
    display: flex;
    gap: 7px
}

.price-grid {
    display: grid;
    gap: 9px;
    margin-top: 14px
}

.price-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border: 1px solid #e5eaf1;
    border-radius: 8px
}

.price-item>span {
    display: grid
}

.price-item small {
    color: #8a96a7;
    font-size: 9px
}

.modal-editor {
    margin-top: 13px
}

.attr-modal-header {
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 14px;
}

.attr-config-row {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

.attr-label {
    min-width: 120px;
    font-weight: 600;
    color: #475569;
    font-size: 13px;
}

.tag-editor {
    display: grid;
    gap: 8px;
    margin-top: 13px
}

.tag-edit-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: nowrap;
}

.tag-color-picker {
    width: 32px;
    height: 32px;
    padding: 0;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
    cursor: pointer;
    background: transparent;
    flex: 0 0 32px;
}

.tag-preview-col {
    display: flex;
    align-items: center;
    min-width: 120px;
    padding: 0 4px;
}

.bulk {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    padding: 10px 14px;
    border: 1px solid #bfdbfe;
    border-radius: 9px;
    background: #eff6ff;
    font-size: 11px
}

.list {
    display: grid;
    gap: 10px
}

.svc-card {
    overflow: hidden;
    border: 1px solid #e4e9f0;
    border-radius: 11px;
    background: #fff
}

.card-main {
    display: grid;
    grid-template-columns: auto 1fr 175px;
    gap: 12px;
    padding: 14px
}

.identity {
    min-width: 0
}

.meta,
.path,
.range,
.tags {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px
}

.meta code {
    font-size: 9px
}

.path {
    margin: 7px 0;
    color: #748196;
    font-size: 10px
}

.path img {
    width: 18px;
    height: 18px;
    object-fit: contain;
    border-radius: 4px
}

.path i {
    color: #c0c7d1
}

.identity h3 {
    margin: 5px 0;
    font-size: 14px
}

.desc {
    overflow: hidden;
    max-height: 44px;
    color: #697689;
    font-size: 10px
}

.range {
    margin-top: 8px;
    color: #8490a1;
    font-size: 9px
}

.tags {
    margin-top: 7px
}

.tags>span {
    padding: 3px 7px;
    border-radius: 5px;
    background: #eef2f7;
    font-size: 8px
}

aside {
    display: flex;
    align-items: flex-end;
    flex-direction: column;
    border-left: 1px solid #edf1f5;
    padding-left: 14px
}

aside small {
    color: #8490a1;
    font-size: 9px
}

aside strong {
    margin-top: 4px;
    color: #1677ff;
    font-size: 18px
}

aside>span {
    color: #8490a1;
    font-size: 9px
}

.actions {
    display: flex;
    gap: 6px;
    margin-top: auto
}

.tiers {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
    padding: 9px 14px;
    border-top: 1px solid #edf1f5;
    background: #fafbfd
}

.tier-label {
    color: #718096;
    font-size: 9px;
    font-weight: 700
}

.tier {
    padding: 4px 8px;
    border: 1px solid #e3e8ef;
    border-radius: 6px;
    background: #fff;
    font-size: 8px
}

.tier em {
    margin-left: 4px;
    color: #16a34a;
    font-style: normal
}

.footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 12px;
    padding: 10px 13px;
    border-radius: 9px;
    background: #fff;
    color: #748196;
    font-size: 10px
}

.select-tools {
    display: flex;
    align-items: center;
    gap: 5px
}

.pages {
    display: flex;
    gap: 4px
}

.path-clickable {
    cursor: pointer;
    padding: 2px 8px;
    margin-left: -8px;
    border-radius: 6px;
    width: fit-content;
    transition: background 0.15s ease, color 0.15s ease;
}

.path-clickable:hover {
    background: #eff6ff;
    color: #1677ff;
}

.path-move-icon {
    margin-left: 4px;
    font-size: 11px;
    opacity: 0.65;
}

.move-cat-body {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-top: 8px;
}

.move-cat-summary {
    padding: 10px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.move-cat-svc-name {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
}

.move-cat-summary small {
    color: #64748b;
    font-size: 12px;
}

.move-cat-mode {
    width: 100%;
}

@media(max-width:850px) {
    .filters {
        grid-template-columns: 1fr 1fr
    }

    .card-main {
        grid-template-columns: auto 1fr
    }

    .card-main aside {
        grid-column: 2;
        align-items: flex-start;
        border: 0;
        padding: 0
    }

    .stats {
        grid-template-columns: 1fr 1fr 1fr
    }
}

@media(max-width:600px) {
    .svc-page {
        padding: 12px
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column
    }

    .head-actions {
        flex-wrap: wrap
    }

    .stats,
    .filters {
        grid-template-columns: 1fr
    }

    .footer {
        align-items: flex-start;
        flex-direction: column
    }

    .pages {
        flex-wrap: wrap
    }
}
</style>