<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { BankOutlined, CheckCircleOutlined, ClockCircleOutlined, CreditCardOutlined, EyeOutlined, FilterOutlined, HistoryOutlined, ReloadOutlined, SearchOutlined, UserOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';

const props = defineProps({ deposits: Object, filters: Object, stats: Object, config: Object });
const filter = reactive({ ...props.filters });
const loading = ref(false);
const rows = computed(() => props.deposits?.data || []);
const money = value => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const number = value => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const apply = () => {
    loading.value = true;
    const params = Object.fromEntries(Object.entries(filter).filter(([, value]) => value !== '' && value != null));
    params.page = 1;
    router.get(props.config.baseUrl, params, { preserveState: true, replace: true, onFinish: () => loading.value = false });
};
const reset = () => router.visit(props.config.baseUrl);
const filterStatus = status => { filter.status = status; apply(); };
const statusMeta = status => ({ 0: ['warning', 'Chờ xử lý'], 1: ['success', 'Đã nạp'], 2: ['error', 'Hủy'] }[status] || ['default', 'Không xác định']);
const paymentColor = type => ({ bank: 'blue', binance: 'gold', trc20: 'green', paypal: 'blue', other: 'default' }[type] || 'default');
</script>

<template>
<Head title="Lịch sử nạp tiền - Admin" />
<AppShell admin>
    <main class="deposits-page">
        <header class="page-head">
            <div><span>ADMIN / NẠP TIỀN</span><h1>Lịch sử nạp tiền</h1><p>Quản lý lịch sử nạp tiền của thành viên trong hệ thống.</p></div>
            <a-button :href="config.cardHistoryUrl"><CreditCardOutlined /> Lịch sử nạp thẻ</a-button>
        </header>

        <section class="stats">
            <button class="stat-card blue" @click="filterStatus('')"><span class="stat-icon"><HistoryOutlined /></span><span><small>Tổng giao dịch</small><b>{{ number(stats.total) }}</b></span></button>
            <button class="stat-card orange" @click="filterStatus('0')"><span class="stat-icon"><ClockCircleOutlined /></span><span><small>Chờ xử lý</small><b>{{ number(stats.pending) }}</b></span></button>
            <button class="stat-card green" @click="filterStatus('1')"><span class="stat-icon"><CheckCircleOutlined /></span><span><small>Đã nạp</small><b>{{ number(stats.completed) }}</b></span></button>
            <button class="stat-card purple" @click="filterStatus('1')"><span class="stat-icon"><WalletOutlined /></span><span><small>Tổng thực nhận</small><b>{{ money(stats.amount) }}</b></span></button>
        </section>

        <a-card class="filter-card" :bordered="false">
            <a-form layout="vertical" @submit.prevent="apply">
                <div class="filter-grid">
                    <a-form-item label="Tìm kiếm"><a-input v-model:value="filter.search" allow-clear placeholder="Mã hóa đơn, nội dung, tên, username, email..." @press-enter="apply"><template #prefix><SearchOutlined /></template></a-input></a-form-item>
                    <a-form-item label="Trạng thái"><a-select v-model:value="filter.status"><a-select-option value="">Tất cả trạng thái</a-select-option><a-select-option value="0">Chờ xử lý</a-select-option><a-select-option value="1">Đã nạp</a-select-option><a-select-option value="2">Hủy</a-select-option></a-select></a-form-item>
                    <a-form-item label="Hiển thị"><a-select v-model:value="filter.per_page"><a-select-option :value="20">20 dòng</a-select-option><a-select-option :value="50">50 dòng</a-select-option><a-select-option :value="100">100 dòng</a-select-option></a-select></a-form-item>
                </div>
                <div class="filter-actions"><a-button @click="reset"><ReloadOutlined /> Làm mới</a-button><a-button type="primary" html-type="submit" :loading="loading"><FilterOutlined /> Áp dụng bộ lọc</a-button></div>
            </a-form>
        </a-card>

        <a-card class="table-card" :bordered="false">
            <div class="table-title"><div><h2><HistoryOutlined /> Danh sách nạp tiền</h2><p>Tìm thấy {{ number(deposits?.total) }} giao dịch</p></div></div>
            <a-table :data-source="rows" :pagination="false" row-key="id" :loading="loading" :scroll="{x:1350}">
                <a-table-column title="#" data-index="id" :width="75"><template #default="{text}"><a-tag color="blue">#{{text}}</a-tag></template></a-table-column>
                <a-table-column title="Mã hóa đơn" data-index="invoice_code" :width="155"><template #default="{text}"><b class="invoice">{{text}}</b></template></a-table-column>
                <a-table-column title="Thành viên" :width="210"><template #default="{record}"><div v-if="record.user" class="user-cell"><a-avatar><UserOutlined /></a-avatar><span><b>{{record.user.name || record.user.username}}</b><small>{{record.user.email}}</small></span></div><span v-else class="missing">Thành viên không tồn tại</span></template></a-table-column>
                <a-table-column title="Phương thức" :width="210"><template #default="{record}"><div class="payment-method"><img v-if="record.payment_icon" :src="record.payment_icon" :alt="record.payment_method"><span v-else class="payment-fallback"><BankOutlined /></span><a-tag :color="paymentColor(record.payment_type)">{{record.payment_method}}</a-tag></div></template></a-table-column>
                <a-table-column title="Số tiền" align="right" :width="130"><template #default="{record}"><b class="amount">{{money(record.amount)}}</b></template></a-table-column>
                <a-table-column title="Khuyến mãi" align="right" :width="130"><template #default="{record}"><template v-if="record.bonus_amount>0"><b class="bonus">+{{money(record.bonus_amount)}}</b><small v-if="record.bonus_percent" class="sub">({{record.bonus_percent}})</small></template><span v-else class="missing">—</span></template></a-table-column>
                <a-table-column title="Thực nhận" align="right" :width="135"><template #default="{record}"><b class="received">{{money(record.received_amount)}}</b></template></a-table-column>
                <a-table-column title="Nội dung" data-index="invoice_content" :width="220" ellipsis><template #default="{text}"><span class="content" :title="text">{{text || '—'}}</span></template></a-table-column>
                <a-table-column title="Trạng thái" align="center" :width="120"><template #default="{record}"><a-tag :color="statusMeta(record.status)[0]">{{statusMeta(record.status)[1]}}</a-tag></template></a-table-column>
                <a-table-column title="Thời gian" :width="145"><template #default="{record}"><span class="created">{{record.created_at}}</span><small v-if="record.is_expired" class="expired">Đã hết hạn</small></template></a-table-column>
                <a-table-column title="Thao tác" fixed="right" align="right" :width="105"><template #default="{record}"><a-button type="primary" ghost size="small" :href="record.show_url"><EyeOutlined /> Chi tiết</a-button></template></a-table-column>
                <template #emptyText><a-empty description="Chưa có giao dịch nạp tiền nào" /></template>
            </a-table>
            <div v-if="deposits?.last_page>1" class="pagination"><AntPagination :links="deposits.links" /></div>
        </a-card>
    </main>
</AppShell>
</template>

<style scoped>
.deposits-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px}.page-head>div>span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:11px;margin-bottom:13px}.stat-card{--accent:#1677ff;--soft:#eaf3ff;display:flex;align-items:center;gap:12px;min-height:82px;padding:14px;border:1px solid #e5eaf1;border-radius:12px;text-align:left;background:#fff;box-shadow:0 4px 15px #17203309;cursor:pointer;transition:.18s}.stat-card:hover{transform:translateY(-2px);box-shadow:0 9px 24px #17203315}.stat-card.orange{--accent:#f59e0b;--soft:#fff7e6}.stat-card.green{--accent:#16a34a;--soft:#eaf9ef}.stat-card.purple{--accent:#8b5cf6;--soft:#f3edff}.stat-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;color:var(--accent);background:var(--soft);font-size:19px}.stat-card>span:last-child{display:grid}.stat-card small{color:#7d899b;font-size:9px}.stat-card b{margin-top:4px;font-size:18px}.filter-card,.table-card{margin-bottom:13px;border-radius:11px;box-shadow:none}.filter-card :deep(.ant-card-body){padding:14px}.filter-grid{display:grid;grid-template-columns:2fr 1fr 1fr;gap:10px}.filter-grid :deep(.ant-form-item){margin:0}.filter-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px;padding-top:12px;border-top:1px solid #edf1f5}.table-card :deep(.ant-card-body){padding:0}.table-title{padding:14px 16px;border-bottom:1px solid #edf1f5}.table-title h2{display:flex;align-items:center;gap:7px;margin:0;font-size:14px}.table-title p{margin:3px 0 0;color:#8b96a7;font-size:9px}.invoice{font-size:11px}.user-cell{display:flex;align-items:center;gap:9px}.user-cell>span{display:grid;min-width:0}.user-cell b{font-size:11px}.user-cell small,.sub,.created,.expired{display:block;margin-top:3px;font-size:9px}.user-cell small,.sub,.created{color:#8b96a7}.amount,.bonus{color:#16a34a}.received{color:#1677ff}.payment-method{display:flex;align-items:center;gap:7px}.payment-method img,.payment-fallback{width:24px;height:24px;object-fit:contain;border-radius:5px}.payment-fallback{display:grid;place-items:center;color:#1677ff;background:#eaf3ff}.missing,.content{color:#8b96a7;font-size:10px}.expired{color:#ef4444;font-weight:700}.pagination{padding:15px;border-top:1px solid #edf1f5}:deep(.ant-table){font-size:11px}:deep(.ant-table-thead>tr>th){background:#f8fafc;font-size:10px;text-transform:uppercase}:deep(.ant-tag){margin:0}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}.filter-grid{grid-template-columns:1fr 1fr}.filter-grid>div:first-child{grid-column:1/-1}}@media(max-width:600px){.deposits-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.stats,.filter-grid{grid-template-columns:1fr}.filter-grid>div:first-child{grid-column:auto}}
</style>
