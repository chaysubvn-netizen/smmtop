<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { message } from 'ant-design-vue';
import { ArrowLeftOutlined, CheckCircleOutlined, HistoryOutlined, MinusCircleOutlined, PlusCircleOutlined, SearchOutlined, UserOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ recentTransactions: Array, config: Object });
const query = ref('');
const results = ref([]);
const selectedUser = ref(null);
const type = ref('add');
const amount = ref(null);
const note = ref('');
const searching = ref(false);
const submitting = ref(false);
const searchOpen = ref(false);
let timer;

const money = value => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const shortMoney = value => value >= 1000000 ? `${value / 1000000} triệu` : `${value / 1000}k`;
const quickAmounts = [50000, 100000, 200000, 500000, 1000000];
const projectedBalance = computed(() => {
    if (!selectedUser.value || !amount.value) return selectedUser.value?.balance || 0;
    return Number(selectedUser.value.balance) + (type.value === 'add' ? Number(amount.value) : -Number(amount.value));
});

watch(query, value => {
    clearTimeout(timer);
    const term = value.trim();
    if (term.length < 2) { results.value = []; searchOpen.value = false; return; }
    timer = setTimeout(() => search(term), 300);
});

async function search(term) {
    searching.value = true;
    searchOpen.value = true;
    try {
        const { data } = await window.axios.get(props.config.searchUrl, { params: { q: term } });
        results.value = Array.isArray(data) ? data : [];
        if (results.value.length === 1) {
            const user = results.value[0];
            if (String(user.id) === term || String(user.username).toLowerCase() === term.toLowerCase()) selectUser(user);
        }
    } catch { message.error('Không thể tìm kiếm thành viên.'); }
    finally { searching.value = false; }
}
function selectUser(user) { selectedUser.value = user; query.value = ''; results.value = []; searchOpen.value = false; }
function clearUser() { selectedUser.value = null; query.value = ''; results.value = []; }
async function submit() {
    if (!selectedUser.value) return message.warning('Vui lòng chọn thành viên.');
    if (!amount.value || Number(amount.value) < 0.01) return message.warning('Vui lòng nhập số tiền hợp lệ.');
    submitting.value = true;
    try {
        const { data } = await window.axios.post(props.config.submitUrl, { user_id: selectedUser.value.id, type: type.value, amount: amount.value, note: note.value });
        if (data.status !== 'success') throw new Error(data.message || 'Không thể điều chỉnh số dư.');
        message.success(data.message || 'Điều chỉnh số dư thành công!');
        selectedUser.value.balance = projectedBalance.value;
        amount.value = null;
        note.value = '';
        router.reload({ only: ['recentTransactions'] });
    } catch (error) {
        message.error(error.response?.data?.message || error.response?.data?.errors?.amount?.[0] || error.message || 'Không thể điều chỉnh số dư.');
    } finally { submitting.value = false; }
}
</script>

<template>
<Head title="Điều chỉnh quỹ thành viên - Admin" />
<AppShell admin>
    <main class="balance-page">
        <header class="page-head">
            <div class="title-wrap"><span class="title-icon"><WalletOutlined /></span><div><h1>Điều chỉnh quỹ thành viên</h1><p>Cộng hoặc trừ số dư thủ công cho thành viên hệ thống</p></div></div>
            <a-button :href="config.usersUrl"><ArrowLeftOutlined /> Danh sách thành viên</a-button>
        </header>

        <div class="page-grid">
            <a-card class="form-card" :bordered="false">
                <template #title><span class="card-title"><WalletOutlined /> Thông tin điều chỉnh</span></template>
                <a-form layout="vertical" @submit.prevent="submit">
                    <a-form-item label="1. Tìm kiếm thành viên" required>
                        <div class="search-wrap">
                            <a-input v-if="!selectedUser" v-model:value="query" size="large" placeholder="Nhập ID, username, email hoặc SĐT..." @focus="searchOpen=results.length>0"><template #prefix><SearchOutlined /></template></a-input>
                            <div v-else class="selected-user"><a-avatar size="large"><UserOutlined /></a-avatar><div><b>{{ selectedUser.username }}</b><span>ID: #{{ selectedUser.id }} · Số dư: <strong>{{ money(selectedUser.balance) }}</strong></span></div><a-button type="text" danger @click="clearUser">Thay đổi</a-button></div>
                            <div v-if="searchOpen" class="search-results">
                                <div v-if="searching" class="search-state"><a-spin size="small" /> Đang tìm...</div>
                                <button v-for="user in results" :key="user.id" type="button" class="result" @click="selectUser(user)"><a-avatar><UserOutlined /></a-avatar><span><b>{{ user.username }}</b><small>{{ user.email || user.phone || 'Không có thông tin' }}</small></span><em>#{{ user.id }}<strong>{{ money(user.balance) }}</strong></em></button>
                                <div v-if="!searching && !results.length" class="search-state">Không tìm thấy thành viên</div>
                            </div>
                        </div>
                    </a-form-item>

                    <a-form-item label="2. Loại thao tác" required><div class="type-grid"><button type="button" :class="['type-btn','add',{active:type==='add'}]" @click="type='add'"><PlusCircleOutlined /><b>Cộng tiền</b></button><button type="button" :class="['type-btn','subtract',{active:type==='subtract'}]" @click="type='subtract'"><MinusCircleOutlined /><b>Trừ tiền</b></button></div></a-form-item>
                    <a-form-item label="3. Số tiền điều chỉnh" required><a-input-number v-model:value="amount" :min="1" size="large" :formatter="v=>`${v||''}`.replace(/\B(?=(\d{3})+(?!\d))/g,'.')" :parser="v=>v.replace(/\./g,'')" addon-after="₫" class="amount-input" /><div class="quick"><a-button v-for="value in quickAmounts" :key="value" shape="round" @click="amount=value">{{ shortMoney(value) }}</a-button></div></a-form-item>
                    <div v-if="selectedUser && amount" :class="['preview',type]"><span>Số dư sau điều chỉnh</span><b>{{ money(projectedBalance) }}</b></div>
                    <a-form-item label="4. Lý do điều chỉnh"><a-textarea v-model:value="note" :rows="3" :maxlength="500" show-count placeholder="Nhập lý do (tùy chọn)..." /></a-form-item>
                    <a-button type="primary" html-type="submit" size="large" block :loading="submitting" :disabled="!selectedUser"><CheckCircleOutlined /> Xác nhận thay đổi</a-button>
                </a-form>
            </a-card>

            <a-card class="history-card" :bordered="false">
                <template #title><span class="card-title"><HistoryOutlined /> Giao dịch điều chỉnh gần đây</span></template>
                <template #extra><a-button type="link" :href="config.cashflowsUrl">Xem tất cả</a-button></template>
                <a-table :data-source="recentTransactions || []" :pagination="false" row-key="id" :scroll="{x:650}">
                    <a-table-column title="Thành viên" :width="190"><template #default="{record}"><div class="user-cell"><a-avatar><UserOutlined /></a-avatar><span><b>{{record.username}}</b><small>ID: #{{record.user_id}}</small></span></div></template></a-table-column>
                    <a-table-column title="Biến động" align="right" :width="180"><template #default="{record}"><div class="change" :class="record.amount>=0?'positive':'negative'"><b>{{record.amount>=0?'+':''}}{{money(record.amount)}}</b><small>{{record.description}}</small></div></template></a-table-column>
                    <a-table-column title="Số dư mới" align="right" :width="150"><template #default="{record}"><b>{{money(record.balance_after)}}</b><small class="before">Trước: {{money(record.balance_before)}}</small></template></a-table-column>
                    <a-table-column title="Thời gian" align="right" :width="120"><template #default="{record}"><b>{{record.time}}</b><small class="before">{{record.date}}</small></template></a-table-column>
                    <template #emptyText><a-empty description="Chưa có lịch sử điều chỉnh" /></template>
                </a-table>
            </a-card>
        </div>
    </main>
</AppShell>
</template>

<style scoped>
.balance-page{width:100%;max-width:100%;min-width:0;min-height:calc(100vh - 64px);box-sizing:border-box;padding:22px;background:#f5f7fb;overflow-x:clip}.page-head,.title-wrap{display:flex;align-items:center}.page-head{justify-content:space-between;gap:16px;margin-bottom:18px}.title-wrap{min-width:0;gap:13px}.title-wrap>div{min-width:0}.title-icon{display:grid;flex:none;place-items:center;width:48px;height:48px;border-radius:13px;color:#fff;background:linear-gradient(135deg,#1677ff,#695cff);font-size:23px;box-shadow:0 8px 20px #1677ff35}.page-head h1{margin:0;font-size:24px}.page-head p{margin:4px 0 0;color:#8290a3;font-size:12px}.page-grid{display:grid;min-width:0;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:18px}.page-grid>*{min-width:0}.form-card,.history-card{min-width:0;border-radius:13px;box-shadow:0 5px 22px #2636500c}.form-card :deep(.ant-card-body),.history-card :deep(.ant-card-body){min-width:0}.history-card :deep(.ant-table-wrapper){max-width:100%;min-width:0;overflow:hidden}.card-title{display:flex;align-items:center;gap:8px;font-size:14px}.search-wrap{position:relative}.selected-user{display:flex;align-items:center;gap:11px;padding:11px;border:1px solid #b9d4ff;border-radius:9px;background:#f2f7ff}.selected-user>div{display:grid;flex:1}.selected-user span{margin-top:2px;color:#748197;font-size:11px}.selected-user strong{color:#16a34a}.search-results{position:absolute;z-index:20;top:calc(100% + 5px);width:100%;overflow:auto;max-height:310px;border:1px solid #e5eaf2;border-radius:10px;background:#fff;box-shadow:0 14px 35px #17203320}.result{display:flex;align-items:center;gap:10px;width:100%;padding:11px 13px;border:0;border-bottom:1px solid #f0f2f5;text-align:left;background:#fff;cursor:pointer}.result:hover{background:#f5f9ff}.result>span{display:grid;flex:1}.result small,.result em{color:#8491a3;font-size:10px;font-style:normal}.result em{display:grid;text-align:right}.result em strong{color:#16a34a}.result :deep(.ant-avatar){display:inline-flex;flex:0 0 32px;width:32px;min-width:32px;max-width:32px;height:32px;align-items:center;justify-content:center;border-radius:50%;overflow:hidden}.selected-user :deep(.ant-avatar){flex:0 0 40px;width:40px;min-width:40px;height:40px;border-radius:50%;overflow:hidden}.search-state{padding:18px;text-align:center;color:#8591a3}.type-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.type-btn{display:flex;align-items:center;justify-content:center;gap:8px;padding:15px;border:1px solid #dce3ec;border-radius:10px;color:#69778b;background:#fff;font-size:14px}.type-btn.add.active{border-color:#22c55e;color:#15803d;background:#effcf3}.type-btn.subtract.active{border-color:#ef4444;color:#dc2626;background:#fff2f2}.amount-input{width:100%}.quick{display:flex;flex-wrap:wrap;gap:7px;justify-content:center;margin-top:10px}.preview{display:flex;justify-content:space-between;margin:-4px 0 17px;padding:11px 13px;border-radius:8px;background:#effcf3}.preview.add b{color:#16a34a}.preview.subtract{background:#fff2f2}.preview.subtract b{color:#dc2626}.user-cell{display:flex;align-items:center;gap:9px}.user-cell>span,.change{display:grid}.user-cell small,.change small,.before{display:block;margin-top:3px;color:#8b96a7;font-size:9px}.change.positive b{color:#16a34a}.change.negative b{color:#ef4444}:deep(.ant-table){font-size:11px}:deep(.ant-table-thead>tr>th){background:#f8fafc;font-size:10px;text-transform:uppercase}@media(max-width:1050px){.page-grid{grid-template-columns:minmax(0,1fr)}}@media(max-width:600px){.balance-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.page-head h1{font-size:20px}.page-head> :deep(.ant-btn){max-width:100%}.type-grid{grid-template-columns:1fr}.title-icon{width:42px;height:42px}}
</style>
