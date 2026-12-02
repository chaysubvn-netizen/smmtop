<script setup>
import { i18n, translateCatalogText } from '../../i18n';

import { Head } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { message } from "ant-design-vue";
import {
    CheckCircleOutlined,
    CloseCircleOutlined,
    DeleteOutlined,
    InfoCircleOutlined,
    RocketOutlined,
    SafetyCertificateOutlined,
    StopOutlined,
    WarningOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
const props = defineProps({ paymentPinRequired: Boolean });
const ordersText = ref(""),
    globalNote = ref(""),
    paymentPin = ref(""),
    processing = ref(false),
    stopRequested = ref(false),
    completed = ref(0),
    successCount = ref(0),
    errorCount = ref(0),
    logs = ref([]);
const lines = computed(() =>
    ordersText.value
        .split(/\r?\n/)
        .map((x) => x.trim())
        .filter(Boolean),
);
const progress = computed(() =>
    lines.value.length
        ? Math.round((completed.value / lines.value.length) * 100)
        : 0,
);
const log = (text, type = "success") =>
    logs.value.unshift({
        id: Date.now() + Math.random(),
        time: new Date().toLocaleTimeString("vi-VN"),
        text,
        type,
    });
const errorText = (e) => translateCatalogText(e.response?.data?.message) || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || i18n.global.t('client.fix_mass_validation');
async function start() {
    if (!lines.value.length)
        return message.error(i18n.global.t('client.b458f2a62b72'));
    if (props.paymentPinRequired && !/^\d{6}$/.test(paymentPin.value))
        return message.error(i18n.global.t('client.47133076ef44'));
    processing.value = true;
    stopRequested.value = false;
    completed.value = successCount.value = errorCount.value = 0;
    logs.value = [];
    const batch = [...lines.value];
    for (let i = 0; i < batch.length; i++) {
        if (stopRequested.value) {
            log(i18n.global.t('client.fix_mass_stopped'), 'warning');
            break;
        }
        const raw = batch[i],
            parts = raw.split("|").map((x) => x.trim());
        if (parts.length < 2 || !parts[0] || !parts[1]) {
            errorCount.value++;
            completed.value++;
            log(i18n.global.t('client.fix_mass_invalid', { line: i + 1, raw }), 'error');
            continue;
        }
        try {
            const { data } = await window.axios.post(
                "/client/order/store",
                {
                    action: "",
                    service_id: parts[0],
                    link: parts[1],
                    quantity: parts[2] || 1,
                    comments: (parts[3] || "").replace(/\//g, "\n"),
                    note: globalNote.value.trim(),
                    payment_pin: paymentPin.value,
                },
                { headers: { Accept: "application/json" } },
            );
            if (data.status === "error") throw { response: { data } };
            successCount.value++;
            log(i18n.global.t('client.fix_mass_line_success', { line: i + 1, id: parts[0], message: translateCatalogText(data.message) || i18n.global.t('client.fix_mass_success') }));
        } catch (e) {
            errorCount.value++;
            log(i18n.global.t('client.fix_mass_line_error', { line: i + 1, id: parts[0], message: translateCatalogText(errorText(e)) }), 'error');
        }
        completed.value++;
        await new Promise((r) => setTimeout(r, 300));
    }
    processing.value = false;
    const summary = i18n.global.t('client.fix_mass_summary', { success: successCount.value, failed: errorCount.value });
    log(summary, errorCount.value ? "warning" : "success");
    errorCount.value ? message.warning(summary) : message.success(summary);
}
</script>
<template>
    <Head :title="$t('client.24a6946e8113')" /><AppShell
        ><main class="mass-page">
            <a-alert class="hero" type="info" show-icon
                ><template #icon><RocketOutlined /></template
                ><template #message><b>{{ $t('client.24a6946e8113') }}</b></template
                ><template #description
                    >{{ $t('client.31b7ab51b5e3') }}</template
                ><template #action
                    ><a-tag color="blue">{{ $t('client.dc209f820fa6') }}</a-tag></template
                ></a-alert
            >
            <a-row :gutter="[18, 18]"
                ><a-col :xs="24" :xl="16">
                    <a-card class="panel" :bordered="false"
                        ><template #title
                            ><RocketOutlined class="blue" /> {{ $t('client.0d64fdfefa81') }}</template
                        ><a-form layout="vertical">
                            <a-form-item :label="$t('client.23d7d80baad6')" required
                                ><a-textarea
                                    v-model:value="ordersText"
                                    :rows="12"
                                    :disabled="processing"
                                    class="orders"
                                    :placeholder="$t('client.d7c561666799')"
                                />
                                <div class="meta">
                                    <span
                                        >{{ $t('client.b229dd2b7484') }}
                                        <b>{{ lines.length }}</b></span
                                    ><a-button
                                        type="link"
                                        danger
                                        :disabled="processing || !ordersText"
                                        @click="ordersText = ''"
                                        ><DeleteOutlined /> {{ $t('client.4e569489c4b4') }}</a-button
                                    >
                                </div></a-form-item
                            >
                            <a-form-item :label="$t('client.5abf95894ba1')"
                                ><a-input
                                    v-model:value="globalNote"
                                    size="large"
                                    :disabled="processing"
                                    :placeholder="$t('client.a3247f6929ab')"
                            /></a-form-item>
                            <a-form-item
                                v-if="paymentPinRequired"
                                :label="$t('client.9461d452bee0')"
                                required
                                ><a-input-password
                                    v-model:value="paymentPin"
                                    size="large"
                                    :maxlength="6"
                                    :disabled="processing"
                                    :placeholder="$t('client.30b91bc9ee21')"
                            /></a-form-item>
                            <a-button
                                v-if="!processing"
                                type="primary"
                                size="large"
                                block
                                @click="start"
                                ><RocketOutlined /> {{ $t('client.75dfe49be7fa') }}</a-button
                            ><a-button
                                v-else
                                danger
                                size="large"
                                block
                                :disabled="stopRequested"
                                @click="stopRequested = true"
                                ><StopOutlined />
                                {{
                                    stopRequested ? $t('client.fix_mass_stopping') : $t('client.fix_mass_stop_after')
                                }}</a-button
                            >
                        </a-form></a-card
                    >
                    <a-card class="panel progress-card" :bordered="false"
                        ><template #title
                            ><InfoCircleOutlined class="blue" /> {{ $t('client.e643b2bd6d1a') }}</template
                        ><a-progress
                            :percent="progress"
                            :status="processing ? 'active' : 'normal'"
                        />
                        <div class="counts">
                            <span class="green"
                                ><CheckCircleOutlined />
                                {{ successCount }} {{ $t('client.e55501e62acc') }}</span
                            ><span class="red"
                                ><CloseCircleOutlined /> {{ errorCount }} {{ $t('client.f455a9dffbf3') }}</span
                            ><span>{{ completed }}/{{ lines.length }} {{ $t('client.1b0f2810cccf') }}</span>
                        </div>
                        <div class="log">
                            <a-empty
                                v-if="!logs.length"
                                :description="$t('client.7347852666ca')"
                                :image-style="{ height: '52px' }"
                            />
                            <div
                                v-for="item in logs"
                                :key="item.id"
                                class="log-line"
                                :class="item.type"
                            >
                                <span>[{{ item.time }}]</span> {{ item.text }}
                            </div>
                        </div></a-card
                    > </a-col
                ><a-col :xs="24" :xl="8">
                    <a-card class="side warning" :bordered="false"
                        ><template #title
                            ><WarningOutlined /> {{ $t('client.4f9b64f76234') }}</template
                        ><a-list
                            :data-source="[$t('client.fix_mass_warning_1'), $t('client.fix_mass_warning_2'), $t('client.fix_mass_warning_3'), $t('client.fix_mass_warning_4')]"
                            ><template #renderItem="{ item }"
                                ><a-list-item
                                    ><div class="list-row">
                                        <CloseCircleOutlined
                                            class="red"
                                        /><span>{{ item }}</span>
                                    </div></a-list-item
                                ></template
                            ></a-list
                        ></a-card
                    >
                    <a-card class="side" :bordered="false"
                        ><template #title
                            ><SafetyCertificateOutlined class="green" /> {{ $t('client.fa8bee89df10') }}</template
                        ><a-alert
                            type="info"
                            show-icon
                            :message="$t('client.fix_mass_format')"
                            class="format"
                            ><template #description
                                ><code>service_id | link | quantity</code
                                ><br /><code>service_id | link</code>
                                {{ $t('client.e1342acc0d0a') }}<br /><code
                                    >service_id | link | quantity |
                                    comment1/comment2</code
                                ></template
                            ></a-alert
                        ><a-list
                            :data-source="[$t('client.fix_mass_tip_1'), $t('client.fix_mass_tip_2'), $t('client.fix_mass_tip_3'), $t('client.fix_mass_tip_4')]"
                            ><template #renderItem="{ item }"
                                ><a-list-item
                                    ><div class="list-row">
                                        <CheckCircleOutlined
                                            class="green"
                                        /><span>{{ item }}</span>
                                    </div></a-list-item
                                ></template
                            ></a-list
                        ></a-card
                    >
                </a-col></a-row
            >
        </main></AppShell
    >
</template>
<style scoped>
.mass-page {
    padding: 22px;
    background: #f5f7fa;
    min-height: calc(100vh - 64px);
}
.hero {
    margin-bottom: 18px;
    border-radius: 12px;
    padding: 17px 20px;
}
.hero b {
    font-size: 22px;
    color: #1677ff;
}
.panel,
.side {
    border-radius: 12px;
    box-shadow: 0 2px 12px #0f172a0f;
}
.progress-card,
.side {
    margin-top: 18px;
}
.orders {
    font-family: Consolas, monospace;
    line-height: 1.7;
}
.meta,
.counts {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.meta {
    color: #8c8c8c;
}
.counts {
    gap: 18px;
    margin: 8px 0 14px;
    font-weight: 600;
}
.log {
    height: 260px;
    overflow: auto;
    padding: 14px;
    border: 1px solid #eef0f3;
    background: #fafafa;
    border-radius: 9px;
    font:
        13px/1.65 Consolas,
        monospace;
}
.log-line {
    padding: 4px 0;
    color: #16a34a;
    border-bottom: 1px dashed #eee;
}
.log-line span {
    color: #8c8c8c;
}
.log-line.error,
.red {
    color: #ef4444;
}
.log-line.warning {
    color: #d97706;
}
.blue {
    color: #1677ff;
}
.green {
    color: #22a447;
}
.warning :deep(.ant-card-head-title) {
    color: #ef4444;
}
.side :deep(.ant-list-item) {
    padding: 12px 0;
}
.list-row {
    width: 100%;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    line-height: 1.5;
}
.list-row .anticon {
    flex: 0 0 18px;
    margin-top: 3px;
    font-size: 16px;
}
.list-row span:last-child {
    flex: 1;
}
.side :deep(.ant-card-body) {
    padding: 8px 20px 16px;
}
.format {
    margin-bottom: 10px;
}
.format code {
    color: #0958d9;
}
@media (max-width: 767px) {
    .mass-page {
        padding: 12px;
    }
    .counts {
        gap: 8px;
        flex-wrap: wrap;
        font-size: 12px;
    }
}
</style>
