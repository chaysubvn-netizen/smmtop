<script setup>
import { i18n } from '../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { message } from "ant-design-vue";
import {
    BankOutlined,
    CopyOutlined,
    DollarOutlined,
    EyeOutlined,
    HistoryOutlined,
    SafetyCertificateOutlined,
    WalletOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";

const props = defineProps({
    banks: Array,
    config: Object,
    currencies: Array,
    defaultCurrency: Object,
    selectedCurrency: Object,
    minAmountDisplay: [Number, String],
    maxAmountDisplay: [Number, String],
    milestones: Array,
    userDeposits: Array,
    activeCardFees: Object,
    binanceSources: Array,
    paypalEnabled: Boolean,
    paypalMinUsd: [Number, String],
    paypalUsdVndRate: [Number, String],
    cryptomusEnabled: Boolean,
    cryptomusMinUsd: [Number, String],
    cryptomusUsdVndRate: [Number, String],
});
const cryptomusIcon = '/images/payments/cryptomus.svg';
const activeTab = ref("bank"),
    saving = ref(false);
const currentTime = ref(Date.now());
let expiryTimer;
onMounted(() => { expiryTimer = window.setInterval(() => currentTime.value = Date.now(), 15000); });
onBeforeUnmount(() => window.clearInterval(expiryTimer));
const binanceModalOpen = ref(false);
const binanceStep = ref(0);
const binanceInvoice = ref(null);
const binanceOrderId = ref("");
const verifyingBinance = ref(false);
const bankForm = reactive({ bank_id: props.banks?.[0]?.id, amount: null });
const usdtForm = reactive({ amount: null });
const paypalForm = reactive({ amount: Number(props.paypalMinUsd || 50) });
const paypalVndEstimate = computed(() => Math.round(Number(paypalForm.amount || 0) * Number(props.paypalUsdVndRate || 25000)));
const cryptomusForm = reactive({ amount: Number(props.cryptomusMinUsd || 1) });
const cryptomusVndEstimate = computed(() => Math.round(Number(cryptomusForm.amount || 0) * Number(props.cryptomusUsdVndRate || 25000)));
const usdtVndEstimate = computed(() =>
    Math.round(Number(usdtForm.amount || 0) * 25000),
);
const binanceForm = reactive({
    binance_id: props.binanceSources?.[0]?.id,
    amount: null,
});const binanceVndEstimate = computed(() =>
    Math.round(Number(binanceForm.amount || 0) * 25000),
);
const currency = computed(
    () =>
        props.selectedCurrency ||
        props.defaultCurrency || {
            code: "VND",
            rate_to_vnd: 1,
            decimal_places: 0,
            symbol_right: "₫",
        },
);
const formatMoney = (vnd) => {
    const c = currency.value;
    const amount =
        c.code === "VND"
            ? Number(vnd || 0)
            : Number(vnd || 0) / Number(c.rate_to_vnd || 1);
    const value = amount.toLocaleString(c.code === "VND" ? "vi-VN" : "en-US", {
        minimumFractionDigits: Number(c.decimal_places || 0),
        maximumFractionDigits: Number(c.decimal_places || 0),
    });
    return `${c.symbol_left || ""}${value}${c.symbol_right || ""}`;
};
const statusMeta = (status) =>
    Number(status) === 1
        ? { color: "green", text: i18n.global.t('client.65cd4912656c') }
        : Number(status) === 0
          ? { color: "orange", text: i18n.global.t('client.65e7f963509f') }
          : { color: "red", text: i18n.global.t('client.7504d1f7c5d2') };
const depositStatusMeta = (record) => {
    const expiresAt = record.expires_at ? new Date(record.expires_at).getTime() : NaN;
    if (Number(record.status) === 0 && Number.isFinite(expiresAt) && expiresAt <= currentTime.value) {
        return { color: 'default', text: i18n.global.t('client.e9aab2b78bc1') };
    }
    return statusMeta(record.status);
};
const copy = async (value) => {
    await navigator.clipboard.writeText(String(value));
    message.success(i18n.global.t('client.40e825dba70d'));
};
const submit = async (type) => {
    saving.value = true;
    try {
        const url =
            type === "bank"
                ? "/client/deposit"
                : type === "usdt"
                  ? "/client/deposit/trc20"
                  : "/client/deposit/binance";
        const payload =
            type === "bank"
                ? bankForm
                : type === "usdt"
                  ? usdtForm
                  : binanceForm;
        const { data } = await window.axios.post(url, { ...payload });
        if (data.status === "success") {
            message.success(data.message);
            if (type === "binance" && data.deposit) {
                binanceInvoice.value = data.deposit;
                binanceStep.value = 0;
                binanceOrderId.value = "";
                binanceModalOpen.value = true;
            } else if (data.redirect) window.location.href = data.redirect;
        } else message.error(data.message || i18n.global.t('client.af6b8163624b'));
    } catch (e) {
        const d = e.response?.data;
        message.error(
            (d?.errors && Object.values(d.errors).flat()[0]) ||
                d?.message ||
                i18n.global.t('client.af6b8163624b'),
        );
    } finally {
        saving.value = false;
    }
};
const submitPayPal = async () => {
    saving.value = true;
    try {
        const { data } = await window.axios.post('/client/deposit/paypal', { amount: paypalForm.amount });
        if (data.status === 'success' && (data.approval_url || data.redirect)) window.location.href = data.approval_url || data.redirect;
        else message.error(data.message || 'Unable to start PayPal checkout.');
    } catch (e) {
        const d = e.response?.data;
        message.error((d?.errors && Object.values(d.errors).flat()[0]) || d?.message || 'Unable to start PayPal checkout.');
    } finally { saving.value = false; }
};
const submitCryptomus = async () => {
    saving.value = true;
    try { const { data } = await window.axios.post('/client/deposit/cryptomus', { amount: cryptomusForm.amount }); if (data.redirect) window.location.href = data.redirect; else message.error(data.message || 'Không thể tạo thanh toán Cryptomus.'); }
    catch (e) { message.error(e.response?.data?.message || 'Không thể tạo thanh toán Cryptomus.'); } finally { saving.value = false; }
};
const verifyBinancePayment = async () => {
    if (!binanceOrderId.value.trim()) { message.warning(i18n.global.t('client.506e7b34a5ca')); return; }
    verifyingBinance.value = true;
    try {
        const { data } = await window.axios.post(`/client/deposit/${binanceInvoice.value.id}/binance/verify`, { transaction_id: binanceOrderId.value.trim() });
        if (data.status === "success") { message.success(data.message); binanceModalOpen.value = false; router.reload(); }
        else message.error(data.message || i18n.global.t('client.35afacf943ac'));
    } catch (e) {
        const d = e.response?.data;
        message.error((d?.errors && Object.values(d.errors).flat()[0]) || d?.message || i18n.global.t('client.35afacf943ac'));
    } finally { verifyingBinance.value = false; }
};
const closeBinanceModal = () => { if (!verifyingBinance.value) binanceModalOpen.value = false; };
const openDeposit = (record) => {
    const isPendingBinance = record.card_source_id && Number(record.status) === 0 && (!record.expires_at || new Date(record.expires_at).getTime() > Date.now());
    if (isPendingBinance) {
        binanceInvoice.value = {
            id: record.id,
            amount_usdt: record.amount_usdt,
            binance_id: record.card_source?.binance_id,
            account_name: record.card_source?.account_name,
            qr_code_url: record.card_source?.qr_code_url,
        };
        binanceOrderId.value = "";
        binanceStep.value = 0;
        binanceModalOpen.value = true;
        return;
    }
    router.visit(`/client/deposit/${record.id}`);
};
const depositPortName = (record) => {
    if (record.payment_method) return record.payment_method;
    if (record.trc20_wallet) return 'USDT TRC20';
    if (record.bank?.api_provider === 'trc20') return 'USDT TRC20';
    if (record.bank) return record.bank.name || 'Bank';
    if (record.card_source) return record.card_source.name || 'Binance Pay';
    if (record.telco) return String(record.telco).toUpperCase();
    return '—';
};
const historyColumns = [
    { title: i18n.global.t('client.a4d427fb4ccf'), dataIndex: "invoice_code", key: "code" },
    { title: i18n.global.t('client.8108b082228f'), key: "bank" },
    { title: i18n.global.t('client.d5261b2d2127'), dataIndex: "amount", key: "amount", align: "right" },
    {
        title: i18n.global.t('client.02c4809a315d'),
        dataIndex: "bonus_amount",
        key: "bonus",
        align: "right",
    },
    {
        title: i18n.global.t('client.bda3b5abe5e4'),
        dataIndex: "received_amount",
        key: "received",
        align: "right",
    },
    {
        title: i18n.global.t('client.e03c1401e314'),
        dataIndex: "status",
        key: "status",
        align: "center",
    },
    {
        title: i18n.global.t('client.83cf0944547b'),
        dataIndex: "created_at",
        key: "time",
        align: "right",
    },    { title: "", key: "action", align: "center", width: 64 },
];
</script>

<template>
    <Head :title="$t('client.f0b14005ac2e')" /><AppShell>
        <div class="page-head">
            <div>
                <a-typography-title :level="2">{{ $t('client.f0b14005ac2e') }}</a-typography-title
                ><a-typography-text type="secondary"
                    >{{ $t('client.8c49d38fe0ce') }}</a-typography-text
                >
            </div>
        </div>
        <a-row :gutter="20"
            ><a-col :xs="24" :xl="17"
                ><a-card :bordered="false" class="deposit-card"
                    ><a-tabs v-model:activeKey="activeTab" size="large"
                        ><a-tab-pane key="bank"
                            ><template #tab
                                ><BankOutlined /> {{ $t('client.983bba817b2f') }}</template
                            ><a-form
                                layout="vertical"
                                :model="bankForm"
                                @finish="submit('bank')"
                                ><a-form-item
                                    :label="$t('client.4c0b8187b397')"
                                    name="bank_id"
                                    :rules="[
                                        {
                                            required: true,
                                            message: i18n.global.t('client.4c0b8187b397'),
                                        },
                                    ]"
                                    ><div class="bank-grid">
                                        <button
                                            v-for="bank in banks"
                                            :key="bank.id"
                                            type="button"
                                            :class="[
                                                'bank-item',
                                                {
                                                    active:
                                                        Number(
                                                            bankForm.bank_id,
                                                        ) === Number(bank.id),
                                                },
                                            ]"
                                            @click="bankForm.bank_id = bank.id"
                                        >
                                            <img
                                                v-if="bank.icon"
                                                :src="bank.icon"
                                            /><BankOutlined v-else /><span
                                                ><b>{{ bank.name }}</b
                                                ><small>{{
                                                    bank.account_number
                                                }}</small></span
                                            >
                                        </button>
                                    </div></a-form-item
                                ><a-form-item
                                    :label="$t('client.6d2fb9c0f4a4')"
                                    name="amount"
                                    :rules="[
                                        {
                                            required: true,
                                            message: i18n.global.t('client.5f335e1cdb33'),
                                        },
                                    ]"
                                    ><a-input-number
                                        v-model:value="bankForm.amount"
                                        size="large"
                                        :min="Number(config?.min_amount || 1)"
                                        :max="
                                            Number(
                                                config?.max_amount || 999999999,
                                            )
                                        "
                                        style="width: 100%"
                                        :formatter="
                                            (value) =>
                                                String(value || '').replace(
                                                    /\B(?=(\d{3})+(?!\d))/g,
                                                    '.',
                                                )
                                        "
                                        :parser="
                                            (value) => value.replace(/\./g, '')
                                        "
                                        ><template #addonAfter>{{
                                            currency.code
                                        }}</template></a-input-number
                                    >
                                    <div class="limits">
                                        {{ $t('client.f356262be6a7') }}
                                        {{ formatMoney(config?.min_amount) }} —
                                        {{ formatMoney(config?.max_amount) }}
                                    </div></a-form-item
                                >
                                <div
                                    v-if="milestones?.length"
                                    class="milestones"
                                >
                                    <b>{{ $t('client.be0afb63b4a0') }}</b>
                                    <div>
                                        <a-tag
                                            v-for="item in milestones"
                                            :key="item.id"
                                            color="green"
                                            >{{ $t('client.7fa869bd37b3') }}
                                            {{ formatMoney(item.min_amount) }}
                                            +{{ item.bonus_percent }}%</a-tag
                                        >
                                    </div>
                                </div>
                                <a-button
                                    type="primary"
                                    html-type="submit"
                                    size="large"
                                    block
                                    :loading="saving"
                                    ><WalletOutlined /> {{ $t('client.b86787053026') }}</a-button
                                ></a-form
                            ></a-tab-pane
                        >
                        <a-tab-pane v-if="binanceSources?.length" key="binance"
                            ><template #tab
                                ><DollarOutlined /> {{ $t('client.78644d7e26b6') }}</template
                            ><a-form
                                layout="vertical"
                                :model="binanceForm"
                                @finish="submit('binance')"
                                ><a-alert
                                    type="info"
                                    show-icon
                                    :message="$t('client.37adaa098ea3')"
                                    :description="$t('client.ed48d78a1338')"
                                    class="binance-alert"
                                /><a-form-item
                                    :label="$t('client.44508ac2f8ec')"
                                    name="binance_id"
                                    :rules="[
                                        {
                                            required: true,
                                            message: i18n.global.t('client.57c22c8fddbd'),
                                        },
                                    ]"
                                    ><a-select
                                        v-model:value="binanceForm.binance_id"
                                        size="large"
                                        :options="
                                            binanceSources.map((x) => ({
                                                value: x.id,
                                                label: x.name,
                                            }))
                                        " /></a-form-item
                                ><a-form-item
                                    :label="$t('client.30c46e497a91')"
                                    name="amount"
                                    :rules="[
                                        {
                                            required: true,
                                            message: i18n.global.t('client.5f335e1cdb33'),
                                        },
                                    ]"
                                    ><a-input-number
                                        v-model:value="binanceForm.amount"
                                        size="large"
                                        :min="0.01"
                                        :step="0.01"
                                        style="width: 100%"
                                        addon-after="USDT" /></a-form-item
                                ><div class="quick-amounts">
                                    <a-button v-for="value in [1, 5, 10, 20, 50, 100]" :key="`binance-${value}`" @click="binanceForm.amount = value">{{ value }} {{ $t('client.e269dc19efe0') }}</a-button>
                                </div>
                                <a-descriptions bordered :column="1" size="small" class="usdt-summary">
                                    <a-descriptions-item :label="$t('client.4a3b50cba91e')">{{ $t('client.dd53ce3fa209') }}</a-descriptions-item>
                                    <a-descriptions-item :label="$t('client.9cd237f8eb18')"><b class="primary">{{ Number(binanceVndEstimate).toLocaleString("vi-VN") }}₫</b></a-descriptions-item>
                                </a-descriptions
                                ><a-button
                                    type="primary"
                                    html-type="submit"
                                    size="large"
                                    block
                                    :loading="saving"
                                    >{{ $t('client.3220113274f6') }}</a-button
                                ></a-form
                            ></a-tab-pane
                        >
                        <a-tab-pane key="paypal" v-if="paypalEnabled">
                            <template #tab><span class="paypal-tab-label">PayPal</span></template>
                            <a-alert type="info" show-icon message="Nạp tiền tự động bằng PayPal" :description="`Thanh toán bằng PayPal hoặc thẻ được PayPal hỗ trợ. Tỷ giá: 1 USD = ${Number(paypalUsdVndRate || 25000).toLocaleString('vi-VN')} VND.`" />
                            <a-form layout="vertical" class="paypal-deposit-form" @finish="submitPayPal">
                                <div class="paypal-minimum">Min Amount: ${{ Number(paypalMinUsd || 50).toFixed(2) }}</div>
                                <a-form-item label="USD quantity" name="amount" :rules="[{ required: true, message: 'Nhập số USD cần nạp.' }, { type: 'number', min: Number(paypalMinUsd || 50), message: `Số tiền tối thiểu là $${Number(paypalMinUsd || 50).toFixed(2)}.` }]">
                                    <a-input-number v-model:value="paypalForm.amount" size="large" :min="Number(paypalMinUsd || 50)" :step="1" :precision="2" style="width: 100%" addon-before="$" addon-after="USD" />
                                </a-form-item>
                                <div class="paypal-quick-amounts">
                                    <a-button v-for="value in [...new Set([Number(paypalMinUsd || 50), 100, 200, 500])]" :key="value" @click="paypalForm.amount = value">${{ value }}</a-button>
                                </div>
                                <a-descriptions bordered :column="1" size="small" class="paypal-summary">
                                    <a-descriptions-item label="Exchange rate">1 USD = {{ Number(paypalUsdVndRate || 25000).toLocaleString('vi-VN') }} VND</a-descriptions-item>
                                    <a-descriptions-item label="Estimated conversion"><b class="primary">{{ Number(paypalVndEstimate).toLocaleString('vi-VN') }}₫</b></a-descriptions-item>
                                </a-descriptions>
                                <a-button type="primary" html-type="submit" size="large" block :loading="saving" class="paypal-submit">Continue with <b>PayPal</b></a-button>
                                <div class="paypal-card-methods"><span class="visa-mark">VISA</span><span class="mastercard-mark"><i></i><i></i></span><span>Credit or debit card</span></div>
                                <div class="paypal-caption">Pay by card through PayPal guest checkout when available for your country and PayPal account.</div>
                            </a-form>
                        </a-tab-pane>
                        <a-tab-pane key="cryptomus" v-if="cryptomusEnabled">
                            <template #tab><span class="payment-tab"><img :src="cryptomusIcon" alt="Cryptomus" /> <span>Cryptomus</span></span></template>
                            <a-alert type="info" show-icon message="Nạp tiền tự động bằng Cryptomus" description="Thanh toán bằng crypto, hệ thống tự động cộng số dư sau khi giao dịch được xác nhận." />
                            <a-form layout="vertical" class="paypal-deposit-form" @finish="submitCryptomus">
                                <a-form-item label="Số tiền USD" name="amount" :rules="[{ required: true, message: 'Nhập số tiền cần nạp.' }]">
                                    <a-input-number v-model:value="cryptomusForm.amount" size="large" :min="Number(cryptomusMinUsd || 1)" :precision="2" style="width: 100%" addon-before="$" addon-after="USD" />
                                </a-form-item>
                                <a-descriptions bordered :column="1" size="small" class="paypal-summary">
                                    <a-descriptions-item label="Tỷ giá">1 USD = {{ Number(cryptomusUsdVndRate || 25000).toLocaleString('vi-VN') }} VND</a-descriptions-item>
                                    <a-descriptions-item label="Số tiền dự kiến"><b class="primary">{{ Number(cryptomusVndEstimate).toLocaleString('vi-VN') }}₫</b></a-descriptions-item>
                                </a-descriptions>
                                <a-button type="primary" html-type="submit" size="large" block :loading="saving">Thanh toán bằng Cryptomus</a-button>
                            </a-form>
                        </a-tab-pane>
                        <a-tab-pane key="usdt">
                            <template #tab
                                ><DollarOutlined /> {{ $t('client.2208b92ad328') }}</template
                            >
                            <a-form
                                layout="vertical"
                                :model="usdtForm"
                                @finish="submit('usdt')"
                            >
                                <a-alert
                                    type="info"
                                    show-icon
                                    :message="$t('client.0e58e74de28f')"
                                    :description="$t('client.1a2cb871e6bf')"
                                />
                                <a-form-item
                                    :label="$t('client.30c46e497a91')"
                                    name="amount"
                                    :rules="[
                                        {
                                            required: true,
                                            message: i18n.global.t('client.455ea1258b75'),
                                        },
                                    ]"
                                    class="usdt-amount"
                                >
                                    <a-input-number
                                        v-model:value="usdtForm.amount"
                                        size="large"
                                        :min="0.01"
                                        :step="0.01"
                                        style="width: 100%"
                                        addon-after="USDT"
                                    />
                                </a-form-item>
                                <div class="quick-amounts">
                                    <a-button
                                        v-for="value in [1, 5, 10, 20, 50, 100]"
                                        :key="value"
                                        @click="usdtForm.amount = value"
                                        >{{ value }} {{ $t('client.e269dc19efe0') }}</a-button
                                    >
                                </div>
                                <a-descriptions
                                    bordered
                                    :column="1"
                                    size="small"
                                    class="usdt-summary"
                                    ><a-descriptions-item :label="$t('client.4a3b50cba91e')"
                                        >{{ $t('client.dd53ce3fa209') }}</a-descriptions-item
                                    ><a-descriptions-item
                                        :label="$t('client.9cd237f8eb18')"
                                        ><b class="primary"
                                            >{{
                                                Number(
                                                    usdtVndEstimate,
                                                ).toLocaleString("vi-VN")
                                            }}₫</b
                                        ></a-descriptions-item
                                    ></a-descriptions
                                >
                                <a-button
                                    type="primary"
                                    html-type="submit"
                                    size="large"
                                    block
                                    :loading="saving"
                                    ><DollarOutlined /> {{ $t('client.8d4f51ccbc0f') }}</a-button
                                >
                            </a-form>
                        </a-tab-pane>
                    </a-tabs></a-card
                ></a-col
            >
            <a-col :xs="24" :xl="7"
                ><a-card
                    :title="$t('client.e8b547d1592c')"
                    :bordered="false"
                    class="guide-card"
                    ><a-steps
                        direction="vertical"
                        size="small"
                        :current="0"
                        :items="[
                            { title: $t('client.83907956af7a') },
                            { title: $t('client.9dbef3ba54ef') },
                            { title: $t('client.5181812e7cd4') },
                            { title: $t('client.b4521ff0eabe') },
                        ]" /><a-alert
                        type="warning"
                        show-icon
                        :message="$t('client.d262cf9aecb3')" /></a-card></a-col
        ></a-row>
        <a-modal v-model:open="binanceModalOpen" :footer="null" :closable="!verifyingBinance" :mask-closable="false" width="480px" class="binance-pay-modal" @cancel="closeBinanceModal">
            <template #title>{{ $t('client.a4b36f20068d') }}</template>
            <div v-if="binanceInvoice" class="binance-dialog">
                <a-steps :current="binanceStep" size="small" :items="[{ title: $t('client.939802e1fac3') }, { title: $t('client.5b11155476bd') }]" />
                <template v-if="binanceStep === 0">
                    <div class="binance-amount"><b>{{ binanceInvoice.amount_usdt }}</b> {{ $t('client.e269dc19efe0') }}</div>
                    <label>{{ $t('client.b8ca5403797c') }}</label>
                    <a-input :value="binanceInvoice.binance_id" readonly size="large"><template #addonAfter><button type="button" class="binance-copy" @click="copy(binanceInvoice.binance_id)"><CopyOutlined /> {{ $t('client.af74f7c5362a') }}</button></template></a-input>
                    <div class="binance-instructions"><img v-if="binanceInvoice.qr_code_url" :src="binanceInvoice.qr_code_url" :alt="$t('client.f5124108c1e0')" /><ol><li>{{ $t('client.7933095815e2') }}</li><li>{{ $t('client.11b70e4479ba') }} <b>{{ binanceInvoice.amount_usdt }} {{ $t('client.e269dc19efe0') }}</b>{{ $t('client.f1f43a23cafd') }}</li></ol></div>
                    <a-button type="primary" size="large" block @click="binanceStep = 1">{{ $t('client.5febc18b5482') }}</a-button>
                </template>
                <template v-else>
                    <a-descriptions bordered size="small" :column="2" class="binance-summary"><a-descriptions-item :label="$t('client.43dc8532f7e5')">{{ binanceInvoice.amount_usdt }} {{ $t('client.e269dc19efe0') }}</a-descriptions-item><a-descriptions-item :label="$t('client.b8ca5403797c')">{{ binanceInvoice.binance_id }}</a-descriptions-item></a-descriptions>
                    <label>{{ $t('client.1ea9766eecc1') }}</label>
                    <a-input v-model:value="binanceOrderId" size="large" :placeholder="$t('client.34633d5a0665')" autocomplete="off" @press-enter="verifyBinancePayment" />
                    <div class="binance-instructions order-help"><div class="order-demo"><span class="success-dot">✓</span><small>{{ $t('client.8fb6fb6810f1') }}</small><b>{{ binanceInvoice.amount_usdt }} {{ $t('client.e269dc19efe0') }}</b><i>{{ $t('client.814153426d43') }}</i><em>{{ $t('client.0a1b2a5ae9c8') }}</em></div><ol><li>{{ $t('client.56396c7d0928') }}</li><li>{{ $t('client.0585f1a78166') }}</li></ol></div>
                    <a-button type="primary" size="large" block :loading="verifyingBinance" @click="verifyBinancePayment">{{ $t('client.5b11155476bd') }}</a-button>
                </template>
            </div>
        </a-modal>
        <a-card :bordered="false" class="history-card"
            ><template #title><HistoryOutlined /> {{ $t('client.c13a91063693') }}</template
            ><a-table
                :columns="historyColumns"
                :data-source="userDeposits || []"
                row-key="id"
                :pagination="false"
                :scroll="{ x: 900 }"
                ><template #bodyCell="{ column, record }"
                    ><template v-if="column.key === 'code'"
                        ><a-button
                            type="link"
                            @click="copy(record.invoice_code)"
                            >{{ record.invoice_code }}
                            <CopyOutlined /></a-button></template
                    ><template v-if="column.key === 'bank'"
                        ><a-space
                            ><a-avatar :src="record.bank?.icon"
                                ><BankOutlined /></a-avatar
                            >{{ depositPortName(record) }}</a-space
                        ></template
                    ><template v-if="column.key === 'amount'"
                        ><b>{{ formatMoney(record.amount) }}</b></template
                    ><template v-if="column.key === 'bonus'"
                        ><span
                            v-if="Number(record.bonus_amount) > 0"
                            class="success"
                            >+{{ formatMoney(record.bonus_amount) }}</span
                        ><span v-else>—</span></template
                    ><template v-if="column.key === 'received'"
                        ><b class="primary">{{
                            formatMoney(record.received_amount || record.amount)
                        }}</b></template
                    ><template v-if="column.key === 'status'"
                        ><a-tag :color="depositStatusMeta(record).color">{{
                            depositStatusMeta(record).text
                        }}</a-tag></template
                    ><template v-if="column.key === 'time'">{{
                        new Date(record.created_at).toLocaleString("vi-VN")
                    }}</template
                    ><template v-if="column.key === 'action'">
                        <a-tooltip :title="$t('client.e30c9371699e')">
                            <a-button v-if="record.card_source_id && Number(record.status) === 0 && (!record.expires_at || new Date(record.expires_at).getTime() > Date.now())" type="primary" size="small" class="binance-pay-action" @click="openDeposit(record)"><DollarOutlined /> {{ $t('client.9d5a6614ca44') }}</a-button><a-button v-else class="view-deposit" shape="circle" type="text" @click="openDeposit(record)"><EyeOutlined /></a-button>
                        </a-tooltip>
                    </template></template
                ><template #emptyText
                    ><a-empty
                        :description="$t('client.bf1818d2b8ac')" /></template></a-table
        ></a-card>
    </AppShell>
</template>
<style scoped>
.page-head {
    margin-bottom: 22px;
}
.page-head h2 {
    margin: 0 0 4px !important;
}
.deposit-card,
.guide-card,
.history-card {
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
}
.bank-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}
.bank-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    background: #fff;
    text-align: left;
    cursor: pointer;
}
.bank-item:hover,
.bank-item.active {
    border-color: #1677ff;
    background: #f0f6ff;
    box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.08);
}
.bank-item img,
.bank-item > .anticon {
    width: 40px;
    height: 40px;
    object-fit: contain;
    font-size: 32px;
}
.bank-item span {
    display: grid;
}
.bank-item small,
.limits {
    color: #8c8c8c;
}
.limits {
    margin-top: 7px;
    font-size: 12px;
}
.milestones {
    margin-bottom: 18px;
    padding: 14px;
    border-radius: 9px;
    background: #f6ffed;
}
.milestones > div {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
}
.binance-alert { margin-bottom: 18px; }
.usdt-amount {
    margin-top: 18px;
}
.quick-amounts {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: -8px 0 16px;
}
.usdt-summary {
    margin-bottom: 18px;
}
.guide-card {
    height: 100%;
}
.guide-card .ant-alert {
    margin-top: 12px;
}
.history-card {
    margin-top: 20px;
}
.view-deposit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
    color: #475569;
}
.view-deposit:hover {
    background: #eef2f7 !important;
    color: #1677ff !important;
}.success {
    color: #52c41a;
    font-weight: 600;
}
.primary {
    color: #1677ff;
}
.binance-dialog { padding-top: 18px; }
.binance-dialog :deep(.ant-steps) { margin-bottom: 26px; }
.binance-amount { margin: 8px 0 26px; text-align: center; font-size: 18px; }
.binance-amount b { font-size: 34px; }
.binance-dialog label { display: block; margin: 0 0 7px; color: #171717; font-weight: 700; }
.copy-icon { color: #1677ff; cursor: pointer; }
.binance-copy { display: inline-flex; align-items: center; gap: 6px; padding: 0; border: 0; background: transparent; color: #222; cursor: pointer; }
.order-demo { display: grid; width: 150px; margin: 0 auto 28px; padding: 15px 12px; border-radius: 7px; background: #fff; box-shadow: 0 8px 24px rgba(15,23,42,.08); color: #64748b; text-align: center; }
.order-demo .success-dot { display: grid; width: 24px; height: 24px; margin: auto; place-items: center; border-radius: 50%; background: #dcfce7; color: #22c55e; }
.order-demo small { margin: 6px 0 2px; font-size: 8px; }
.order-demo b { color: #334155; font-size: 11px; }
.order-demo i { margin-top: 12px; padding: 5px; border: 1px solid #93c5fd; color: #94a3b8; font-size: 8px; font-style: normal; }
.order-demo em { font-size: 7px; font-style: normal; }
.binance-instructions { margin: 15px 0 20px; padding: 22px 14px 14px; border-radius: 6px; background: #f5f5f5; }
.binance-instructions img { display: block; width: 155px; height: 155px; margin: 0 auto 22px; object-fit: contain; }
.binance-instructions ol { margin: 0; padding-left: 20px; line-height: 1.55; }
.binance-summary { margin-bottom: 17px; }
.order-help { min-height: 285px; padding: 45px 16px 25px; }
.paypal-tab-label { color: #0070ba; font-weight: 800; font-style: italic; }
.paypal-deposit-form { padding-top: 18px; }
.paypal-minimum { display: inline-flex; margin-bottom: 20px; padding: 7px 13px; border-radius: 8px; background: #172b4d; color: #fff; font-weight: 700; }
.paypal-quick-amounts { display: flex; flex-wrap: wrap; gap: 8px; margin: 6px 0 16px; }
.paypal-quick-amounts :deep(.ant-btn) { min-width: 68px; border-radius: 20px; }
.paypal-summary { margin-bottom: 18px; }
.paypal-submit { min-height: 52px; border-radius: 28px; background: #ffc439; border-color: #ffc439; color: #172c50; font-size: 17px; }
.paypal-submit:hover { background: #f5b923 !important; border-color: #f5b923 !important; color: #172c50 !important; }
.paypal-submit b { color: #0070ba; font-size: 20px; font-style: italic; }
.paypal-caption { margin-top: 10px; color: #7c8795; font-size: 11px; text-align: center; }
.paypal-card-methods { display: flex; align-items: center; justify-content: center; gap: 9px; margin-top: 14px; color: #465265; font-size: 13px; }
.visa-mark { color: #1434cb; font-size: 20px; font-weight: 900; font-style: italic; }
.mastercard-mark { display: inline-flex; }
.mastercard-mark i { width: 18px; height: 18px; border-radius: 50%; background: #eb001b; }
.mastercard-mark i+i { margin-left: -7px; background: #f79e1b; opacity: .9; }
.deposit-card :deep(.ant-tabs-nav-wrap) { overflow-x: auto; }
.payment-tab { display: inline-flex; align-items: center; gap: 7px; }
.payment-tab img { width: 22px; height: 22px; border-radius: 6px; object-fit: contain; }
.deposit-card :deep(.ant-tabs-nav-list) { min-width: max-content; }
.deposit-card :deep(.ant-tabs-tab) { flex: 0 0 auto; min-width: 132px; justify-content: center; white-space: nowrap; }
@media (max-width: 650px) {
    .deposit-card :deep(.ant-tabs-nav) { margin-bottom: 14px; overflow: visible; }
    .deposit-card :deep(.ant-tabs-nav-wrap) { overflow: visible; }
    .deposit-card :deep(.ant-tabs-nav-list) { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; min-width: 0; gap: 8px; }
    .deposit-card :deep(.ant-tabs-tab) { min-width: 0; min-height: 44px; margin: 0 !important; padding: 10px 8px; border: 1px solid #e5e7eb; border-radius: 9px; justify-content: center; font-size: 12px; }
    .deposit-card :deep(.ant-tabs-tab-active) { border-color: #1677ff; background: #eff6ff; }
    .deposit-card :deep(.ant-tabs-ink-bar) { display: none; }
    .deposit-card :deep(.ant-tabs-content-holder) { overflow: hidden; }
    .bank-grid {
        grid-template-columns: 1fr;
    }
}
</style>
