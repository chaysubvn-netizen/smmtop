<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { SearchOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ logs: Object, stats: Object, filters: Object, config: Object });
const filter = reactive({ ...props.filters });
const loading = ref(false);
function apply() { loading.value = true; router.get(props.config.baseUrl, filter, { preserveState: true, replace: true, onFinish: () => loading.value = false }); }
</script>

<template>
    <Head title="AI kiểm tra link dịch vụ - Admin" />
    <AppShell admin>
        <main class="page">
            <header><div><h1>AI kiểm tra link dịch vụ</h1><p>Kiểm tra link buff và phát hiện nội dung có dấu hiệu vi phạm.</p></div></header>
            <section class="stats">
                <div><small>Tổng kiểm tra</small><b>{{ stats.total }}</b></div>
                <div class="safe"><small>An toàn</small><b>{{ stats.safe }}</b></div>
                <div class="violation"><small>Vi phạm</small><b>{{ stats.violations }}</b></div>
            </section>
            <a-card :bordered="false" class="filter"><a-select v-model:value="filter.status" style="width:150px"><a-select-option value="all">Tất cả</a-select-option><a-select-option value="safe">An toàn</a-select-option><a-select-option value="violation">Vi phạm</a-select-option></a-select><a-input v-model:value="filter.search" placeholder="Tìm link hoặc người dùng..." allow-clear @press-enter="apply"><template #prefix><SearchOutlined /></template></a-input><a-button type="primary" :loading="loading" @click="apply">Tìm kiếm</a-button></a-card>
            <a-card :bordered="false" class="table-card"><a-table :data-source="logs.data" row-key="id" :pagination="false" :scroll="{ x: 1100 }"><a-table-column title="Người dùng" data-index="username" :width="150" /><a-table-column title="Liên kết" data-index="link" :width="330" ellipsis /><a-table-column title="Kết quả" data-index="result" :width="110" /><a-table-column title="Lý do" data-index="reason" :width="200" ellipsis /><a-table-column title="AI Response" data-index="ai_response" :width="150" /><a-table-column title="Model" data-index="model" :width="140" /><a-table-column title="Thời gian" data-index="duration" :width="110" /><a-table-column title="Ngày" data-index="created_at" :width="150" /><template #emptyText><a-empty description="No data" /></template></a-table></a-card>
        </main>
    </AppShell>
</template>

<style scoped>
.page{padding:22px;min-height:calc(100vh - 64px);background:#f5f7fb}.page header{margin-bottom:16px}.page h1{margin:0;font-size:25px}.page header p{margin:5px 0;color:#8190a3}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}.stats>div{display:grid;gap:12px;justify-items:center;padding:24px;border-radius:11px;background:#fff;box-shadow:0 1px 3px #17203312}.stats small{color:#8190a3;font-size:14px}.stats b{font-size:25px;font-weight:500}.stats .safe b{color:#52c41a}.stats .violation b{color:#ff4d4f}.filter{margin-bottom:16px}.filter :deep(.ant-card-body){display:flex;align-items:center;gap:10px}.filter :deep(.ant-select),.filter :deep(.ant-input-affix-wrapper),.filter :deep(.ant-btn){margin:0}.filter :deep(.ant-input-affix-wrapper){width:300px}.table-card :deep(.ant-card-body){padding:24px}.table-card :deep(.ant-table-thead)>tr>th{font-weight:600}@media(max-width:700px){.page{padding:12px}.stats{grid-template-columns:1fr}.filter{flex-wrap:wrap}.filter :deep(.ant-input-affix-wrapper){width:100%}}
</style>


