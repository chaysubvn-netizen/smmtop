<script setup>
import { i18n } from '../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { message, Modal } from "ant-design-vue";
import { CheckCircleOutlined, ClockCircleOutlined, CopyOutlined, ExclamationCircleOutlined, FileTextOutlined, LeftOutlined, PlusCircleOutlined, QrcodeOutlined, StopOutlined, WalletOutlined } from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";

const props = defineProps({ deposit: Object, currency: Object });
const now = ref(Date.now());
let timer;
onMounted(() => { timer = window.setInterval(() => (now.value = Date.now()), 1000); });
onBeforeUnmount(() => window.clearInterval(timer));
const expired = computed(() => props.deposit.is_expired || (props.deposit.expires_at && new Date(props.deposit.expires_at).getTime() <= now.value));
const completed = computed(() => Number(props.deposit.status) === 1);
const cancelled = computed(() => Number(props.deposit.status) === 2);
const pending = computed(() => Number(props.deposit.status) === 0 && !expired.value);
const remaining = computed(() => {
    if (!pending.value || !props.deposit.expires_at) return "";
    const seconds = Math.max(0, Math.floor((new Date(props.deposit.expires_at).getTime() - now.value) / 1000));
    return `${String(Math.floor(seconds / 60)).padStart(2, "0")}:${String(seconds % 60).padStart(2, "0")}`;
});
const status = computed(() => completed.value ? { cls: "completed", title: i18n.global.t('client.e34329476067'), text: i18n.global.t('client.222ba624b2d1'), icon: CheckCircleOutlined } : cancelled.value ? { cls: "cancelled", title: i18n.global.t('client.41d342539bf6'), text: i18n.global.t('client.2a46d87c62a6'), icon: StopOutlined } : expired.value ? { cls: "expired", title: i18n.global.t('client.b89860f2d595'), text: i18n.global.t('client.77a54e21f73c'), icon: ExclamationCircleOutlined } : { cls: "pending", title: i18n.global.t('client.4fe8968f4b15'), text: i18n.global.t('client.62bea52a99da'), icon: ClockCircleOutlined });
const gatewayName = computed(() => props.deposit.payment_method || props.deposit.bank?.name || props.deposit.binance?.name || props.deposit.telco || "—");
const formatMoney = (value) => {
    const c = props.currency || { code: "VND", decimal_places: 0, symbol_right: "₫" };
    return `${c.symbol_left || ""}${Number(value || 0).toLocaleString(c.code === "VND" ? "vi-VN" : "en-US", { minimumFractionDigits: Number(c.decimal_places || 0), maximumFractionDigits: Number(c.decimal_places || 0) })}${c.symbol_right || ""}`;
};
const copy = async (value) => { await navigator.clipboard.writeText(String(value || "")); message.success(i18n.global.t('client.40e825dba70d')); };
const cancelInvoice = () => Modal.confirm({ title: i18n.global.t('client.611ab8571d2e'), content: i18n.global.t('client.af6914eb7641'), okText: i18n.global.t('client.a04f6210ea38'), okType: i18n.global.t('client.222b3e11200d'), cancelText: i18n.global.t('client.3b4a527f1d19'), async onOk() { try { const { data } = await window.axios.post(`/client/deposit/${props.deposit.id}/cancel`); message.success(data.message); router.reload(); } catch (e) { message.error(e.response?.data?.message || i18n.global.t('client.3952d61ab233')); } } });
const exportInvoice = () => window.open(`/client/deposit/${props.deposit.id}/invoice`, '_blank', 'noopener');
</script>

<template>
    <Head :title="`${$t('client.0ebad0f63e85')} #${deposit.invoice_code}`" />
    <AppShell>
        <div class="invoice-head">
            <div><h2><FileTextOutlined /> {{ $t('client.0ebad0f63e85') }}{{ deposit.invoice_code }}</h2><a-tag :color="completed ? 'success' : pending ? 'processing' : 'default'">{{ completed ? $t('client.65cd4912656c') : pending ? $t('client.65e7f963509f') : cancelled ? $t('client.7504d1f7c5d2') : $t('client.e9aab2b78bc1') }}</a-tag></div>
            <a-space><a-button @click="exportInvoice"><FileTextOutlined /> Xuất hóa đơn</a-button><a-button @click="router.visit('/client/deposit')"><LeftOutlined /> {{ $t('client.8a09e03d2052') }}</a-button></a-space>
        </div>
        <a-row :gutter="[18, 18]" align="stretch">
            <a-col :xs="24" :xl="14">
                <a-card :bordered="false" class="info-card" :title="$t('client.80c2f18b795a')">
                    <div class="info-row"><span>{{ $t('client.28e464f35186') }}</span><b class="gateway"><img v-if="deposit.bank?.icon" :src="deposit.bank.icon" alt=""><WalletOutlined v-else /> {{ gatewayName }}</b></div>
                    <template v-if="deposit.bank">
                        <div class="info-row"><span>{{ $t('client.d363815b0843') }}</span><b>{{ deposit.bank.account_name }} <a-button type="text" size="small" @click="copy(deposit.bank.account_name)"><CopyOutlined /></a-button></b></div>
                        <div class="info-row"><span v-if="deposit.bank.api_provider === 'trc20'">{{ $t('client.8476d7108cb7') }}</span><span v-else>{{ $t('client.dc0ca7a8d270') }}</span><b>{{ deposit.bank.account_number }} <a-button type="text" size="small" @click="copy(deposit.bank.account_number)"><CopyOutlined /></a-button></b></div>
                        
                        <template v-if="deposit.bank.api_provider === 'trc20'">
                            <div class="info-row"><span>{{ $t('client.30c46e497a91') }}</span><b class="binance-amount">{{ deposit.bank.amount_usdt }} {{ $t('client.e269dc19efe0') }} <a-button type="text" size="small" @click="copy(deposit.bank.amount_usdt)"><CopyOutlined /></a-button></b></div>
                            <a-alert style="margin-top: 10px;" type="error" show-icon :message="$t('client.b9db16122201')">
                                <template #description>{{ $t('client.bef44df4bf1c') }} <b>{{ $t('client.11db9d057fe4') }}</b> {{ $t('client.d1402d86bcb8') }}</template>
                            </a-alert>
                        </template>
                        <template v-else>
                            <div class="info-row"><span>{{ $t('client.78d2d8e86e8f') }}</span><b class="content-code">{{ deposit.invoice_content }} <a-button type="text" size="small" @click="copy(deposit.invoice_content)"><CopyOutlined /></a-button></b></div>
                        </template>
                    </template>
                    <template v-if="deposit.binance">
                        <div class="info-row"><span>{{ $t('client.e969f444487d') }}</span><b>{{ deposit.binance.binance_id }} <a-button type="text" size="small" @click="copy(deposit.binance.binance_id)"><CopyOutlined /></a-button></b></div>
                        <div class="info-row"><span>{{ $t('client.fc3d2e25b3de') }}</span><b>{{ deposit.binance.account_name || '—' }}</b></div>
                        <div class="info-row"><span>{{ $t('client.35d3f8b6760e') }}</span><b class="binance-amount">{{ deposit.binance.amount_usdt }} {{ $t('client.e269dc19efe0') }}</b></div>
                    </template>
                </a-card>
                <a-card :bordered="false" class="payment-card" :title="$t('client.29d2a4d2b073')">
                    <div class="money-row"><span>{{ $t('client.146db1f42fff') }}</span><b>{{ formatMoney(deposit.amount_display) }}</b></div>
                    <div v-if="Number(deposit.bonus_amount) > 0" class="money-row"><span>{{ $t('client.223964f872ca') }}{{ deposit.bonus_percent }}%)</span><b class="bonus">+{{ formatMoney(deposit.bonus_amount_display) }}</b></div>
                    <div class="money-row received"><span>{{ $t('client.bda3b5abe5e4') }}</span><b>{{ formatMoney(deposit.received_amount_display) }}</b></div>
                </a-card>
                <a-alert v-if="expired" type="error" show-icon :message="$t('client.b89860f2d595') + '!'" />
                <a-alert v-else-if="cancelled" type="warning" show-icon :message="$t('client.4ef226f9a6f8')" />
                <a-alert v-else-if="completed" type="success" show-icon :message="$t('client.cc7511c454a4')" />
                <a-alert v-else type="info" show-icon :message="$t('client.6e93b9ee88c4', { time: remaining })" />
            </a-col>
            <a-col :xs="24" :xl="10">
                <a-card :bordered="false" class="status-card" :class="status.cls">
                    <component :is="status.icon" class="status-icon" />
                    <h3>{{ status.title }}</h3><p>{{ status.text }}</p>
                    <div v-if="pending && deposit.qr_url" class="qr-wrap"><div class="qr-code-frame"><img :src="deposit.qr_url" :alt="$t('client.1c8ab3163c5d')"><span class="qr-scan-line" aria-hidden="true"></span></div><small><QrcodeOutlined /> {{ $t('client.be4fc6e3c482') }}</small></div>
                    <div v-if="pending" class="status-actions">
                        <a-button danger @click="cancelInvoice"><StopOutlined /> {{ $t('client.a04f6210ea38') }}</a-button>
                    </div>
                    <a-button v-else type="primary" size="large" @click="router.visit('/client/deposit')"><PlusCircleOutlined /> {{ $t('client.3218695d5d35') }}</a-button>
                </a-card>
            </a-col>
        </a-row>
    </AppShell>
</template>

<style scoped>
.invoice-head{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:18px}.invoice-head h2{display:flex;align-items:center;gap:9px;margin:0 0 8px;font-size:20px}.invoice-head h2 .anticon{color:#4778ff}.info-card,.payment-card,.status-card{border:1px solid #e7ebf1;border-radius:12px;box-shadow:0 3px 14px rgba(15,23,42,.06)}.payment-card{margin:18px 0}.info-row,.money-row{display:flex;min-height:46px;align-items:center;justify-content:space-between;gap:20px;border-bottom:1px dashed #e5e7eb}.info-row:last-child,.money-row:last-child{border:0}.info-row>span,.money-row>span{color:#758092}.info-row b,.money-row b{text-align:right}.gateway{display:flex;align-items:center;gap:8px}.gateway img{width:32px;height:24px;object-fit:contain}.content-code{font-family:ui-monospace,SFMono-Regular,Consolas,monospace}.binance-amount{color:#f0b90b}.payment-card{border-color:#a7efd0;background:#f5fffb}.money-row b{color:#4778ff;font-size:17px}.money-row .bonus{color:#16a34a}.money-row.received b{color:#0ba777;font-size:22px}.status-card{display:flex;min-height:290px;align-items:center;justify-content:center;flex-direction:column;text-align:center}.status-icon{margin-bottom:16px;font-size:58px}.status-card h3{margin:0 0 8px}.status-card p{color:#758092}.status-card.expired .status-icon,.status-card.expired h3{color:#dc2626}.status-card.cancelled .status-icon,.status-card.cancelled h3{color:#64748b}.status-card.completed .status-icon,.status-card.completed h3{color:#16a34a}.status-card.pending .status-icon,.status-card.pending h3{color:#1677ff}.qr-wrap{display:flex;align-items:center;flex-direction:column;margin:12px 0 20px}.qr-code-frame{position:relative;width:min(230px,100%);aspect-ratio:1;overflow:hidden;border:1px solid #e2e8f0;border-radius:12px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.12)}.qr-code-frame img{display:block;width:100%;height:100%;object-fit:contain}.qr-scan-line{position:absolute;top:0;left:0;width:100%;height:4px;pointer-events:none;z-index:2;background:linear-gradient(90deg,transparent 0%,#1d4ed8 12%,#38bdf8 50%,#1d4ed8 88%,transparent 100%);box-shadow:0 0 10px 3px rgba(37,99,235,.7);animation:qr-scan 1.8s linear infinite}.qr-wrap small{margin-top:8px;color:#758092}.status-actions{display:flex;flex-wrap:wrap;justify-content:center;gap:10px}.ant-alert{margin-top:16px}@keyframes qr-scan{from{top:0}to{top:calc(100% - 4px)}}@media(max-width:620px){.invoice-head{align-items:flex-start}.invoice-head h2{font-size:17px}.info-row,.money-row{align-items:flex-start;flex-direction:column;gap:5px;padding:12px 0}.info-row b,.money-row b{text-align:left}.status-card{min-height:260px}}
</style>
