<script setup>
import { Head, router } from '@inertiajs/vue3'; import { computed, reactive, ref } from 'vue'; import { message, Modal } from 'ant-design-vue';
import { CalendarOutlined, DeleteOutlined, EditOutlined, EyeOutlined, PlusCircleOutlined, ReloadOutlined, SyncOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue'; import AntPagination from '../../Components/AntPagination.vue';
const props = defineProps({ logs: Object, stats: Object, filters: Object, options: Object });
const form = reactive({ ...props.filters, per_page: Number(props.filters?.per_page || 20) }), detail = ref(null), open = ref(false);
const rows = computed(() => props.logs?.data || []), categoryOptions = computed(() => { const p = String(form.platform_id || ''); return (props.options?.categories || []).filter(x => !p || !x.platform_id || String(x.platform_id) === p) });
const apply = () => router.get('/admin/service-update', form, { preserveState: true, replace: true }); const reset = () => router.get('/admin/service-update');
const clearAll = () => Modal.confirm({ title: 'Xóa tất cả lịch sử cập nhật?', content: 'Toàn bộ lịch sử cập nhật dịch vụ và sản phẩm của site hiện tại sẽ bị xóa vĩnh viễn.', okText: 'Xóa tất cả', cancelText: 'Hủy', okType: 'danger', async onOk() { try { const { data } = await window.axios.delete('/admin/service-update/clear-all'); message.success(data.message || 'Đã xóa toàn bộ lịch sử.'); router.get('/admin/service-update'); } catch (e) { message.error(e.response?.data?.message || 'Không thể xóa lịch sử cập nhật.'); } } });
const date = v => v ? new Intl.DateTimeFormat('vi-VN', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(v)) : '-';
const label = (items, v, fallback = 'Tất cả') => items?.find(x => String(x.value) === String(v))?.label || fallback;
const actionColor = a => ({ added: 'success', updated: 'processing', deleted: 'error' }[a] || 'default'); const actionLabel = a => ({ added: 'Dịch vụ mới', updated: 'Thay đổi', deleted: 'Đã xóa' }[a] || a);
const typeLabel = t => ({ service: 'Dịch vụ', product: 'Sản phẩm', product_category: 'Danh mục SP' }[t] || t);
const changes = r => { const keys = [...new Set([...Object.keys(r.old_data || {}), ...Object.keys(r.new_data || {})])].filter(k => k !== 'change_types'); return keys.filter(k => JSON.stringify(r.old_data?.[k]) !== JSON.stringify(r.new_data?.[k])).slice(0, 4) };
const display = v => typeof v === 'boolean' ? (v ? 'Có' : 'Không') : (v === null || v === undefined || v === '' ? '-' : typeof v === 'object' ? JSON.stringify(v) : String(v));
const columns = [{ title: 'Thời gian', key: 'time', width: 155 }, { title: 'Loại', key: 'type', width: 150 }, { title: 'Nhà cung cấp', key: 'provider', width: 160 }, { title: 'Nền tảng / Danh mục', key: 'category', width: 230 }, { title: 'Dịch vụ / Sản phẩm', key: 'target', width: 300 }, { title: 'Chi tiết thay đổi', key: 'changes', width: 390 }, { title: 'Xem', key: 'action', width: 75, fixed: 'right' }];
const cards = computed(() => [{ l: 'Tổng cập nhật', v: props.stats?.total || 0, i: SyncOutlined, c: 'blue' }, { l: 'Dịch vụ mới', v: props.stats?.added || 0, i: PlusCircleOutlined, c: 'green' }, { l: 'Đã cập nhật', v: props.stats?.updated || 0, i: EditOutlined, c: 'cyan' }, { l: 'Đã xóa', v: props.stats?.deleted || 0, i: DeleteOutlined, c: 'red' }, { l: 'Hôm nay', v: props.stats?.today || 0, i: CalendarOutlined, c: 'orange' }]);
</script>
<template>

    <Head title="Cập nhật dịch vụ - Admin" />
    <AppShell admin>
        <main class="page">
            <header>
                <h1>Cập nhật dịch vụ</h1>
                <p>Theo dõi thay đổi dịch vụ và sản phẩm từ API nhà cung cấp</p>
            </header>
            <section class="stats"><a-card v-for="x in cards" :key="x.l" class="stat"><span :class="['ico', x.c]">
                        <component :is="x.i" />
                    </span>
                    <div><small>{{ x.l }}</small><strong>{{ Number(x.v).toLocaleString('vi-VN') }}</strong></div>
                </a-card></section>
            <a-card class="panel" :bordered="false"><template #title>
                    <SyncOutlined class="primary" /> Lịch sử cập nhật
                </template><template #extra><a-button danger :disabled="!logs?.total" @click="clearAll">
                        <DeleteOutlined /> Xóa tất cả
                    </a-button></template>
                <div class="filters">
                    <a-select v-model:value="form.log_type" @change="apply"><a-select-option
                            v-for="x in options?.logTypes" :key="x.value"
                            :value="x.value">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.provider_id" show-search option-filter-prop="label"
                        @change="apply"><a-select-option v-for="x in options?.providers" :key="x.value" :value="x.value"
                            :label="x.label">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.platform_id" show-search option-filter-prop="label"
                        @change="form.category_id = ''; apply()"><a-select-option v-for="x in options?.platforms"
                            :key="x.value" :value="x.value" :label="x.label">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.category_id" show-search option-filter-prop="label"
                        @change="apply"><a-select-option v-for="x in categoryOptions" :key="x.value" :value="x.value"
                            :label="x.label">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.product_category_id" show-search option-filter-prop="label"
                        @change="apply"><a-select-option v-for="x in options?.productCategories" :key="x.value"
                            :value="x.value" :label="x.label">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.action" @change="apply"><a-select-option v-for="x in options?.actions"
                            :key="x.value" :value="x.value">{{ x.label }}</a-select-option></a-select>
                    <a-select v-model:value="form.per_page" @change="apply"><a-select-option :value="20">20
                            dòng</a-select-option><a-select-option :value="50">50 dòng</a-select-option><a-select-option
                            :value="100">100 dòng</a-select-option></a-select><a-button @click="reset">
                        <ReloadOutlined /> Làm mới
                    </a-button>
                </div>
                <a-table :columns="columns" :data-source="rows" row-key="id" :pagination="false"
                    :scroll="{ x: 1450 }"><template #emptyText><a-empty
                            description="Chưa có cập nhật nào" /></template><template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'time'">{{ date(record.created_at) }}</template><template
                            v-else-if="column.key === 'type'"><a-tag>{{ typeLabel(record.log_type) }}</a-tag><a-tag
                                :color="actionColor(record.action)">{{ actionLabel(record.action) }}</a-tag></template><template
                            v-else-if="column.key === 'provider'">{{ record.provider?.name || '-' }}</template>
                        <template v-else-if="column.key === 'category'">
                            <div class="identity"><a-avatar :src="record.platform?.icon">
                                    <SyncOutlined />
                                </a-avatar>
                                <div><b>{{ record.platform?.name || '-' }}</b><small>{{ record.category?.name || '-' }}</small>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'target'"><b v-if="record.target?.service_id">API
                                #{{ record.target.service_id }}</b><small
                                class="block">{{ record.target?.name || record.new_data?.name || record.old_data?.name || '-' }}</small></template>
                        <template v-else-if="column.key === 'changes'">
                            <div class="change"><span v-for="k in changes(record)"
                                    :key="k"><em>{{ k }}</em><del>{{ display(record.old_data?.[k]) }}</del><b>→
                                        {{ display(record.new_data?.[k]) }}</b></span><small
                                    v-if="!changes(record).length">Không có dữ liệu chi tiết</small></div>
                        </template>
                        <template v-else-if="column.key === 'action'"><a-button shape="circle"
                                @click="detail = record; open = true">
                                <EyeOutlined />
                            </a-button></template></template></a-table>
                <AntPagination :links="logs?.links" :from="logs?.from" :to="logs?.to" :total="logs?.total"
                    :current-page="logs?.current_page" :per-page="logs?.per_page" />
            </a-card>
            <a-modal v-model:open="open" title="Chi tiết dữ liệu cập nhật" :footer="null" width="780px"><a-row
                    :gutter="12"><a-col :xs="24" :md="12">
                        <h4>Dữ liệu cũ</h4>
                        <pre>{{ JSON.stringify(detail?.old_data || {}, null, 2) }}</pre>
                    </a-col><a-col :xs="24" :md="12">
                        <h4>Dữ liệu mới</h4>
                        <pre>{{ JSON.stringify(detail?.new_data || {}, null, 2) }}</pre>
                    </a-col></a-row></a-modal>
        </main>
    </AppShell>
</template>
<style
    scoped>
    .page {
        padding: 22px;
        background: #f5f7fa;
        min-height: calc(100vh - 64px)
    }

    header {
        margin-bottom: 18px
    }

    h1 {
        margin: 0;
        font-size: 26px;
        color: #172033
    }

    header p {
        margin: 5px 0;
        color: #7c8799
    }

    .stats {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
        margin-bottom: 16px
    }

    .stat,
    .panel {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 12px #0f172a0d
    }

    .stat :deep(.ant-card-body) {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px
    }

    .ico {
        width: 44px;
        height: 44px;
        border-radius: 11px;
        display: grid;
        place-items: center;
        font-size: 21px
    }

    .blue {
        color: #1677ff;
        background: #eaf3ff
    }

    .green {
        color: #16a34a;
        background: #ecfdf3
    }

    .cyan {
        color: #0891b2;
        background: #ecfeff
    }

    .red {
        color: #ef4444;
        background: #fef2f2
    }

    .orange {
        color: #f59e0b;
        background: #fff7e6
    }

    .stat small {
        display: block;
        color: #7c8799
    }

    .stat strong {
        display: block;
        font-size: 22px
    }

    .filters {
        display: grid;
        grid-template-columns: repeat(4, minmax(150px, 1fr));
        gap: 10px;
        margin-bottom: 18px
    }

    .identity {
        display: flex;
        gap: 9px;
        align-items: center
    }

    .identity b,
    .identity small,
    .block {
        display: block
    }

    .identity small,
    .block {
        color: #7c8799
    }

    .change {
        display: flex;
        flex-direction: column;
        gap: 4px
    }

    .change span {
        display: flex;
        gap: 7px;
        font-size: 12px
    }

    .change em {
        font-style: normal;
        color: #64748b;
        min-width: 68px
    }

    .change del {
        color: #ef4444
    }

    .change b {
        color: #16a34a
    }

    pre {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        max-height: 480px;
        overflow: auto;
        font-size: 12px
    }

    .primary {
        color: #1677ff
    }

    @media(max-width:1000px) {
        .stats {
            grid-template-columns: repeat(2, 1fr)
        }

        .filters {
            grid-template-columns: 1fr 1fr
        }
    }

    @media(max-width:600px) {
        .page {
            padding: 12px
        }

        .filters {
            grid-template-columns: 1fr
        }

        h1 {
            font-size: 21px
        }
    }
</style>
