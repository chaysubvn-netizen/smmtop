<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { ArrowLeftOutlined, BankOutlined, CheckOutlined, CodeOutlined, CopyOutlined, CreditCardOutlined, DollarOutlined, InfoCircleOutlined, SafetyCertificateOutlined, StopOutlined, UserOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ deposit: Object, config: Object });
const processing = ref(false);
const money = value => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const statusMeta = computed(() => ({ 0: ['warning', 'Chờ xử lý'], 1: ['success', 'Đã nạp'], 2: ['error', 'Đã hủy'] }[props.deposit.status] || ['default', 'Không xác định']));
const json = computed(() => JSON.stringify(props.deposit.transaction_data, null, 2));
const usdAmount = computed(() => props.deposit.transaction_data?.usd_amount);
const usdRate = computed(() => props.deposit.transaction_data?.usd_rate);

function updateStatus(status, addBalance) {
    const approving = status === 1;
    const content = approving
        ? (addBalance ? 'Duyệt giao dịch và cộng tiền vào số dư thành viên?' : 'Duyệt giao dịch nhưng không cộng tiền vào số dư?')
        : 'Bạn có chắc muốn hủy giao dịch này?';
    Modal.confirm({
        title: approving ? 'Xác nhận duyệt giao dịch' : 'Xác nhận hủy giao dịch',
        content,
        okText: 'Xác nhận', cancelText: 'Quay lại', okType: approving ? 'primary' : 'danger',
        async onOk() {
            processing.value = true;
            try {
                const { data } = await window.axios.post(props.config.updateStatusUrl, { status, add_balance: addBalance });
                if (data.status !== 'success') throw new Error(data.message || 'Không thể cập nhật giao dịch.');
                message.success(data.message || 'Cập nhật trạng thái thành công!');
                router.reload({ only: ['deposit'] });
            } catch (error) {
                message.error(error.response?.data?.message || error.message || 'Có lỗi xảy ra khi xử lý yêu cầu.');
                throw error;
            } finally { processing.value = false; }
        },
    });
}
async function copyJson() {
    try { await navigator.clipboard.writeText(json.value); message.success('Đã sao chép dữ liệu giao dịch.'); }
    catch { message.error('Không thể sao chép dữ liệu.'); }
}
</script>

<template>
<Head title="Chi tiết nạp tiền - Admin" />
<AppShell admin>
    <main class="detail-page">
        <header class="page-head"><div><span>ADMIN / NẠP TIỀN / #{{deposit.id}}</span><h1>Chi tiết nạp tiền</h1><p>Thông tin chi tiết giao dịch nạp tiền.</p></div><a-button size="large" :href="config.backUrl"><ArrowLeftOutlined /> Quay lại</a-button></header>

        <div class="detail-grid">
            <a-card class="panel transaction-panel" :bordered="false">
                <template #title><span class="panel-title"><InfoCircleOutlined /> Thông tin giao dịch</span></template>
                <dl class="info-list">
                    <div><dt>Mã hóa đơn</dt><dd><b>{{deposit.invoice_code}}</b></dd></div>
                    <div><dt>Trạng thái</dt><dd><a-tag :color="statusMeta[0]">{{statusMeta[1]}}</a-tag></dd></div>
                    <div><dt>Số tiền</dt><dd><b class="green">{{money(deposit.amount)}}</b></dd></div>
                    <div v-if="deposit.bonus_amount>0"><dt>Khuyến mãi</dt><dd><b class="green">+{{money(deposit.bonus_amount)}}</b><small v-if="deposit.bonus_percent">({{deposit.bonus_percent}})</small></dd></div>
                    <div><dt>Thực nhận</dt><dd><b class="blue">{{money(deposit.received_amount)}}</b><small v-if="deposit.status!==1">(sau khi xác nhận)</small></dd></div>
                    <div><dt>Nội dung</dt><dd><b>{{deposit.invoice_content || '—'}}</b></dd></div>
                    <div><dt>Phương thức nạp</dt><dd><a-tag :color="deposit.payment_type==='binance'?'gold':deposit.payment_type==='trc20'?'green':'blue'"><WalletOutlined /> {{deposit.payment_name}}</a-tag></dd></div>
                    <template v-if="deposit.payment_type==='trc20'">
                        <div v-if="usdAmount!=null"><dt>Số tiền USDT</dt><dd><b class="green">{{Number(usdAmount).toFixed(6)}} USDT</b></dd></div>
                        <div v-if="usdRate!=null"><dt>Tỷ giá quy đổi</dt><dd>{{money(usdRate)}}/USDT</dd></div>
                        <div v-if="deposit.bank_account"><dt>Địa chỉ ví TRC20</dt><dd><b>{{deposit.bank_account}}</b></dd></div>
                    </template>
                    <template v-else-if="deposit.payment_type==='binance'">
                        <div><dt>Tài khoản nhận</dt><dd><b>{{deposit.account_name || 'N/A'}}</b><small v-if="deposit.account_detail">({{deposit.account_detail}})</small></dd></div>
                    </template>
                    <template v-else-if="deposit.payment_type==='card'">
                        <div><dt>Loại thẻ</dt><dd><a-tag color="cyan">{{deposit.telco}}</a-tag></dd></div><div><dt>Số seri</dt><dd><b class="blue">{{deposit.serial}}</b></dd></div><div><dt>Mã thẻ</dt><dd><b class="red">{{deposit.pin}}</b></dd></div>
                    </template>
                    <div v-else><dt>Ngân hàng</dt><dd><a-tag color="blue"><BankOutlined /> {{deposit.payment_name}}</a-tag><small v-if="deposit.bank_account">({{deposit.bank_account}})</small></dd></div>
                    <div><dt>Thời gian tạo</dt><dd>{{deposit.created_at}}</dd></div>
                    <div><dt>Hết hạn</dt><dd>{{deposit.expires_at || 'Không giới hạn'}} <a-tag v-if="deposit.is_expired" color="error">Đã hết hạn</a-tag></dd></div>
                    <div v-if="deposit.completed_at"><dt>Hoàn thành</dt><dd>{{deposit.completed_at}}</dd></div>
                    <div v-if="deposit.transaction_id"><dt>ID giao dịch</dt><dd><b>{{deposit.transaction_id}}</b></dd></div>
                </dl>

                <section v-if="deposit.status===0" class="manual-actions"><h3><SafetyCertificateOutlined /> Thao tác duyệt tay</h3><a-alert type="warning" show-icon message="Hãy kiểm tra kỹ thông tin giao dịch trước khi duyệt." /><a-button type="primary" size="large" block :loading="processing" class="approve" @click="updateStatus(1,true)"><CheckOutlined /> Duyệt giao dịch + Cộng tiền</a-button><a-button size="large" block :disabled="processing" class="approve-outline" @click="updateStatus(1,false)"><CheckOutlined /> Duyệt giao dịch (Không cộng tiền)</a-button><a-button danger type="primary" size="large" block :disabled="processing" @click="updateStatus(2,false)"><StopOutlined /> Hủy bỏ giao dịch</a-button></section>
            </a-card>

            <div class="right-column">
                <a-card class="panel" :bordered="false"><template #title><span class="panel-title"><UserOutlined /> Thông tin thành viên</span></template>
                    <dl v-if="deposit.user" class="info-list compact"><div><dt>Tên</dt><dd><b>{{deposit.user.name || 'N/A'}}</b></dd></div><div><dt>Username</dt><dd>{{deposit.user.username}}</dd></div><div><dt>Email</dt><dd>{{deposit.user.email}}</dd></div><div><dt>Số dư hiện tại</dt><dd><b class="green">{{money(deposit.user.balance)}}</b></dd></div><div><dt>Tổng nạp</dt><dd><b>{{money(deposit.user.total_deposit)}}</b></dd></div></dl>
                    <a-empty v-else description="Thành viên không tồn tại" />
                </a-card>

                <a-card v-if="deposit.transaction_data" class="panel json-panel" :bordered="false"><template #title><span class="panel-title"><CodeOutlined /> Dữ liệu giao dịch</span></template><pre>{{json}}</pre><a-button type="link" block @click="copyJson"><CopyOutlined /> Sao chép JSON</a-button></a-card>
            </div>
        </div>
    </main>
</AppShell>
</template>

<style scoped>
.detail-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}.page-head>div>span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.detail-grid{display:grid;grid-template-columns:minmax(520px,1fr) minmax(400px,1fr);gap:18px;align-items:start}.right-column{display:grid;gap:18px}.panel{border-radius:12px;box-shadow:0 5px 22px #2636500c}.panel-title{display:flex;align-items:center;gap:8px;font-size:14px}.info-list{display:grid;margin:0}.info-list>div{display:grid;grid-template-columns:38% 62%;align-items:start;padding:10px 12px;border-bottom:1px solid #f0f2f5}.info-list>div:last-child{border:0}.info-list dt{color:#7e899b;font-size:10px}.info-list dd{margin:0;font-size:12px}.info-list dd small{margin-left:8px;color:#8b96a7;font-size:9px}.green{color:#16a34a}.blue{color:#1677ff}.red{color:#ef4444}.manual-actions{display:grid;gap:9px;margin-top:17px;padding-top:17px;border-top:1px solid #e8edf3}.manual-actions h3{display:flex;align-items:center;gap:7px;margin:0 0 3px;font-size:13px}.manual-actions .approve{border-color:#22a879;background:#22a879}.approve-outline{color:#16936b;border-color:#22a879}.json-panel pre{overflow:auto;max-height:420px;margin:0;padding:17px;border:1px solid #e1e7ef;border-radius:9px;color:#1f2937;background:#fbfcfe;font:11px/1.7 Consolas,monospace}:deep(.ant-card-head){min-height:50px;border-bottom:1px solid #edf1f5}:deep(.ant-card-body){padding:16px}:deep(.ant-tag){margin:0}@media(max-width:1000px){.detail-grid{grid-template-columns:1fr}}@media(max-width:600px){.detail-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.page-head h1{font-size:21px}.detail-grid{grid-template-columns:minmax(0,1fr)}.info-list>div{grid-template-columns:1fr;gap:5px;padding:10px 4px}}
</style>
