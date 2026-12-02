<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { ArrowDownOutlined, ArrowUpOutlined, DollarOutlined, FilterOutlined, GiftOutlined, HistoryOutlined, PlusOutlined, ReloadOutlined, SearchOutlined, ShoppingCartOutlined, SwapOutlined, UndoOutlined, UserOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';

const props = defineProps({ cashflows: Object, stats: Object, types: Array, filters: Object, config: Object });
const rows = computed(() => props.cashflows?.data || []);
const filter = reactive({ ...props.filters });
const loading = ref(false);
const money = value => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const number = value => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const signedMoney = value => `${Number(value) >= 0 ? '+' : ''}${money(value)}`;
const apply = () => {
    loading.value = true;
    const params = Object.fromEntries(Object.entries(filter).filter(([, value]) => value !== '' && value != null && value !== 'all'));
    if (filter.type === 'all') params.type = 'all';
    params.page = 1;
    router.get(props.config.baseUrl, params, { preserveState: true, replace: true, onFinish: () => loading.value = false });
};
const reset = () => router.visit(props.config.baseUrl);
const filterType = type => { filter.type = type; apply(); };
const typeMeta = type => ({
    initial: ['cyan', 'Tạo tài khoản', UserOutlined], deposit: ['green', 'Nạp tiền', ArrowDownOutlined],
    refund: ['orange', 'Hoàn tiền đơn hàng', UndoOutlined], order: ['red', 'Đặt hàng', ShoppingCartOutlined],
    product_order: ['volcano', 'Mua sản phẩm', ShoppingCartOutlined], product_refund: ['gold', 'Hoàn tiền sản phẩm', UndoOutlined],
    birthday_gift: ['purple', 'Quà sinh nhật', GiftOutlined], manual: ['geekblue', 'Điều chỉnh thủ công', SwapOutlined],
}[type] || ['default', 'Không xác định', DollarOutlined]);
</script>

<template>
<Head title="Biến động số dư - Admin" />
<AppShell admin>
<main class="cashflow-page">
    <header class="page-head"><div><span>ADMIN / DÒNG TIỀN</span><h1>Biến động số dư</h1><p>Theo dõi toàn bộ lịch sử thay đổi số dư của thành viên.</p></div><a-button type="primary" :href="config.addBalanceUrl"><PlusOutlined /> Điều chỉnh quỹ</a-button></header>

    <section class="stats">
        <button class="stat-card blue" @click="filterType('all')"><span class="stat-icon"><HistoryOutlined /></span><span><small>Tổng giao dịch</small><b>{{number(stats.total)}}</b></span></button>
        <button class="stat-card green" @click="filterType('deposit')"><span class="stat-icon"><ArrowDownOutlined /></span><span><small>Tổng nạp</small><b>{{money(stats.total_deposit)}}</b></span></button>
        <button class="stat-card red" @click="filterType('order')"><span class="stat-icon"><ArrowUpOutlined /></span><span><small>Tổng đặt hàng</small><b>{{money(stats.total_order)}}</b></span></button>
        <button class="stat-card orange" @click="filterType('refund')"><span class="stat-icon"><UndoOutlined /></span><span><small>Tổng hoàn tiền</small><b>{{money(stats.total_refund)}}</b></span></button>
    </section>

    <a-card class="filter-card" :bordered="false"><a-form layout="vertical" @submit.prevent="apply"><div class="filter-grid">
        <a-form-item label="Loại giao dịch"><a-select v-model:value="filter.type"><a-select-option value="all">Tất cả giao dịch</a-select-option><a-select-option v-for="item in types" :key="item.value" :value="item.value">{{item.label}}</a-select-option></a-select></a-form-item>
        <a-form-item label="Tìm kiếm"><a-input v-model:value="filter.search" allow-clear placeholder="Thành viên, email hoặc mô tả..." @press-enter="apply"><template #prefix><SearchOutlined /></template></a-input></a-form-item>
        <a-form-item label="Hiển thị"><a-select v-model:value="filter.per_page"><a-select-option v-for="size in [10,15,20,25,50,100]" :key="size" :value="size">{{size}} dòng</a-select-option></a-select></a-form-item>
        <a-form-item label="Sắp xếp theo"><a-select v-model:value="filter.sort_by"><a-select-option value="created_at">Thời gian</a-select-option><a-select-option value="amount">Số tiền</a-select-option></a-select></a-form-item>
        <a-form-item label="Thứ tự"><a-select v-model:value="filter.sort_order"><a-select-option value="desc">Mới nhất / Cao nhất</a-select-option><a-select-option value="asc">Cũ nhất / Thấp nhất</a-select-option></a-select></a-form-item>
    </div><div class="filter-actions"><a-button @click="reset"><ReloadOutlined /> Làm mới</a-button><a-button type="primary" html-type="submit" :loading="loading"><FilterOutlined /> Áp dụng bộ lọc</a-button></div></a-form></a-card>

    <a-card class="table-card" :bordered="false">
        <div class="table-title"><div><h2><WalletOutlined /> Danh sách biến động</h2><p>Hiển thị {{cashflows?.from || 0}}–{{cashflows?.to || 0}} trong tổng số {{number(cashflows?.total)}} kết quả</p></div></div>
        <a-table :data-source="rows" :pagination="false" row-key="id" :loading="loading" :scroll="{x:1050}">
            <a-table-column title="Thành viên" :width="210"><template #default="{record}"><div v-if="record.user" class="user-cell"><a-avatar><UserOutlined /></a-avatar><span><b>{{record.user.username || record.user.name}}</b><small>{{record.user.email}}</small></span></div><span v-else class="muted">N/A</span></template></a-table-column>
            <a-table-column title="Loại" :width="185"><template #default="{record}"><a-tag :color="typeMeta(record.type)[0]"><component :is="typeMeta(record.type)[2]" /> {{typeMeta(record.type)[1]}}</a-tag></template></a-table-column>
            <a-table-column title="Số tiền" align="right" :width="145"><template #default="{record}"><b :class="record.amount>=0?'positive':'negative'">{{signedMoney(record.amount)}}</b></template></a-table-column>
            <a-table-column title="Số dư trước" align="right" :width="145"><template #default="{record}"><span>{{money(record.balance_before)}}</span></template></a-table-column>
            <a-table-column title="Số dư sau" align="right" :width="145"><template #default="{record}"><b>{{money(record.balance_after)}}</b></template></a-table-column>
            <a-table-column title="Mô tả" data-index="description" :width="300" ellipsis><template #default="{text,record}"><span class="description" :title="text">{{text || '—'}}</span><small v-if="record.reference_type" class="reference">{{record.reference_type}} #{{record.reference_id}}</small></template></a-table-column>
            <a-table-column title="Thời gian" data-index="created_at" :width="155"><template #default="{text}"><span class="date">{{text}}</span></template></a-table-column>
            <template #emptyText><a-empty description="Chưa có biến động số dư" /></template>
        </a-table>
        <div v-if="cashflows?.last_page>1" class="pagination"><AntPagination :links="cashflows.links" /></div>
    </a-card>
</main>
</AppShell>
</template>

<style scoped>
.cashflow-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px}.page-head>div>span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:11px;margin-bottom:13px}.stat-card{--accent:#1677ff;--soft:#eaf3ff;display:flex;align-items:center;gap:12px;min-height:82px;padding:14px;border:1px solid #e5eaf1;border-radius:12px;text-align:left;background:#fff;box-shadow:0 4px 15px #17203309;cursor:pointer;transition:.18s}.stat-card:hover{transform:translateY(-2px);box-shadow:0 9px 24px #17203315}.stat-card.green{--accent:#16a34a;--soft:#eaf9ef}.stat-card.red{--accent:#ef4444;--soft:#fff0f0}.stat-card.orange{--accent:#f59e0b;--soft:#fff7e6}.stat-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;color:var(--accent);background:var(--soft);font-size:19px}.stat-card>span:last-child{display:grid}.stat-card small{color:#7d899b;font-size:9px}.stat-card b{margin-top:4px;font-size:18px}.filter-card,.table-card{margin-bottom:13px;border-radius:11px;box-shadow:none}.filter-card :deep(.ant-card-body){padding:14px}.filter-grid{display:grid;grid-template-columns:1.1fr 1.7fr .8fr 1fr 1.15fr;gap:10px}.filter-grid :deep(.ant-form-item){margin:0}.filter-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px;padding-top:12px;border-top:1px solid #edf1f5}.table-card :deep(.ant-card-body){padding:0}.table-title{padding:14px 16px;border-bottom:1px solid #edf1f5}.table-title h2{display:flex;align-items:center;gap:7px;margin:0;font-size:14px}.table-title p{margin:3px 0 0;color:#8b96a7;font-size:9px}.user-cell{display:flex;align-items:center;gap:9px}.user-cell>span{display:grid;min-width:0}.user-cell b{font-size:11px}.user-cell small,.reference{display:block;margin-top:3px;color:#8b96a7;font-size:9px}.positive{color:#16a34a}.negative{color:#ef4444}.muted,.description,.date{color:#7f8b9c;font-size:10px}.pagination{padding:15px;border-top:1px solid #edf1f5}:deep(.ant-table){font-size:11px}:deep(.ant-table-thead>tr>th){background:#f8fafc;font-size:10px;text-transform:uppercase}:deep(.ant-tag){margin:0}@media(max-width:1050px){.filter-grid{grid-template-columns:1fr 1fr 1fr}.filter-grid>div:nth-child(2){grid-column:span 2}}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}}@media(max-width:600px){.cashflow-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.stats,.filter-grid{grid-template-columns:1fr}.filter-grid>div:nth-child(2){grid-column:auto}}
</style>