<script setup>
import { i18n } from '../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import {
    CheckCircleOutlined,
    ClockCircleOutlined,
    CloseCircleOutlined,
    EyeOutlined,
    HistoryOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    SyncOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
import AntPagination from "../../Components/AntPagination.vue";

const props = defineProps({
    refills: Object,
    stats: Object,
    status: String,
    perPage: [String, Number],
    refillStatusButtons: Array,
});
const filters = reactive({
    status: props.status === "all" ? "" : props.status || "",
    per_page: Number(props.perPage || 20),
});
const detail = ref(null),
    detailOpen = ref(false);
const rows = computed(() => props.refills?.data || []);
const apply = () =>
    router.get("/client/refills", filters, {
        preserveState: true,
        replace: true,
    });
const setStatus = (value) => {
    filters.status = value;
    apply();
};
const translateRefillStatus = (record) => {
    const status = record?.status || record?.status_label;
    const key = ({
        Pending: "0469d7bc7ec4", "Đang chờ": "0469d7bc7ec4",
        Processing: "39fc93345592", "Đang xử lý": "39fc93345592",
        "In progress": "b091a3002a71", "Đang chạy": "b091a3002a71",
        Completed: "58f8d6d2c457", "Hoàn thành": "58f8d6d2c457",
        Canceled: "fe90dc3bca71", Cancelled: "fe90dc3bca71", "Đã hủy": "fe90dc3bca71",
        Rejected: "e64b7838030e", "Từ chối": "e64b7838030e",
    })[status];
    return key ? i18n.global.t(`client.${key}`) : status;
};
const reset = () => router.get("/client/refills");
const date = (value) =>
    value
        ? new Intl.DateTimeFormat("vi-VN", {
              day: "2-digit",
              month: "2-digit",
              year: "numeric",
              hour: "2-digit",
              minute: "2-digit",
          }).format(new Date(value))
        : "-";
const badgeColor = (value) =>
    ({
        success: "success",
        warning: "warning",
        info: "processing",
        primary: "processing",
        danger: "error",
        secondary: "default",
        pending: "warning",
        in_progress: "processing",
        completed: "success",
        rejected: "error",
    })[value] || "default";
const serviceOf = (row) => row.order?.service || {};
const platformOf = (row) =>
    row.platform || serviceOf(row)?.category?.platform || {};
const columns = [
    { title: i18n.global.t('client.c04946235f67'), key: "refill", width: 150, fixed: "left" },
    { title: i18n.global.t('client.0aba562fe097'), key: "order", width: 145 },
    { title: i18n.global.t('client.2c50939960ad'), key: "service", width: 330 },
    { title: i18n.global.t('client.e03c1401e314'), key: "status", width: 145 },
    { title: i18n.global.t('client.be0b670ea899'), key: "created", width: 170 },
    { title: i18n.global.t('client.8f92d9663d1e'), key: "updated", width: 170 },
    { title: i18n.global.t('client.d72a6317ec65'), key: "action", width: 90, fixed: "right" },
];
const statusItems = computed(() => [
    {
        key: "",
        label: i18n.global.t('client.f7a578dcbdca'),
        count: props.stats?.total || 0,
        icon: HistoryOutlined,
        color: "default",
    },
    {
        key: "pending",
        label: i18n.global.t('client.f25fe5b23d30'),
        count: props.stats?.pending || 0,
        icon: ClockCircleOutlined,
        color: "warning",
    },
    {
        key: "in_progress",
        label: i18n.global.t('client.39fc93345592'),
        count: props.stats?.in_progress || 0,
        icon: SyncOutlined,
        color: "processing",
    },
    {
        key: "completed",
        label: i18n.global.t('client.58f8d6d2c457'),
        count: props.stats?.completed || 0,
        icon: CheckCircleOutlined,
        color: "success",
    },
    {
        key: "rejected",
        label: i18n.global.t('client.63bbfd75f684'),
        count: props.stats?.rejected || 0,
        icon: CloseCircleOutlined,
        color: "error",
    },
]);
</script>

<template>
    <Head :title="$t('client.9a3782b7c22c')" /><AppShell
        ><main class="refill-page">
            <div class="page-head">
                <div>
                    <h1>{{ $t('client.9a3782b7c22c') }}</h1>
                    <p>{{ $t('client.274b61b25d13') }}</p>
                </div>
                <a-button href="/client/orders" size="large"
                    ><HistoryOutlined /> {{ $t('client.91150f4e5140') }}</a-button
                >
            </div>
            <a-row :gutter="[14, 14]" class="stats">
                <a-col :xs="12" :md="6"
                    ><a-card
                        ><a-statistic
                            :title="$t('client.f25fe5b23d30')"
                            :value="stats?.pending || 0"
                            ><template #prefix
                                ><ClockCircleOutlined
                                    class="orange" /></template></a-statistic></a-card
                ></a-col>
                <a-col :xs="12" :md="6"
                    ><a-card
                        ><a-statistic
                            :title="$t('client.39fc93345592')"
                            :value="stats?.in_progress || 0"
                            ><template #prefix
                                ><SyncOutlined
                                    class="blue" /></template></a-statistic></a-card
                ></a-col>
                <a-col :xs="12" :md="6"
                    ><a-card
                        ><a-statistic
                            :title="$t('client.58f8d6d2c457')"
                            :value="stats?.completed || 0"
                            ><template #prefix
                                ><CheckCircleOutlined
                                    class="green" /></template></a-statistic></a-card
                ></a-col>
                <a-col :xs="12" :md="6"
                    ><a-card
                        ><a-statistic
                            :title="$t('client.63bbfd75f684')"
                            :value="stats?.rejected || 0"
                            ><template #prefix
                                ><CloseCircleOutlined
                                    class="red" /></template></a-statistic></a-card
                ></a-col>
            </a-row>

            <a-card class="main-card" :bordered="false"
                ><template #title
                    ><SafetyCertificateOutlined class="blue" /> {{ $t('client.67a7d39f9471') }}</template
                ><template #extra
                    ><a-space
                        ><a-select
                            v-model:value="filters.per_page"
                            style="width: 105px"
                            @change="apply"
                            ><a-select-option :value="10"
                                >{{ $t('client.69dc4f69cefa') }}</a-select-option
                            ><a-select-option :value="20"
                                >{{ $t('client.7344c6b3de1b') }}</a-select-option
                            ><a-select-option :value="25"
                                >{{ $t('client.6476e0fdb565') }}</a-select-option
                            ><a-select-option :value="50"
                                >{{ $t('client.c3a5ae7306a1') }}</a-select-option
                            ><a-select-option :value="100"
                                >{{ $t('client.53c598cd849d') }}</a-select-option
                            ></a-select
                        ><a-button @click="reset"
                            ><ReloadOutlined /> {{ $t('client.38f5bb9b4587') }}</a-button
                        ></a-space
                    ></template
                >
                <div class="status-filter">
                    <button
                        v-for="item in statusItems"
                        :key="item.key"
                        :class="{ active: String(filters.status) === item.key }"
                        @click="setStatus(item.key)"
                    >
                        <component :is="item.icon" /><span>{{
                            item.label
                        }}</span
                        ><a-badge
                            :count="item.count"
                            :number-style="{
                                backgroundColor:
                                    String(filters.status) === item.key
                                        ? '#1677ff'
                                        : '#94a3b8',
                            }"
                        />
                    </button>
                </div>
                <a-table
                    :columns="columns"
                    :data-source="rows"
                    :row-key="(row) => row.id || row.refill_id"
                    :pagination="false"
                    :scroll="{ x: 1100 }"
                >
                    <template #emptyText
                        ><a-empty :description="$t('client.e6ab18ef12c7')"
                            ><a-button type="primary" href="/client/orders"
                                >{{ $t('client.8d8335571363') }}</a-button
                            ></a-empty
                        ></template
                    >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'refill'"
                            ><a-tag color="blue"
                                >#{{ record.refill_id }}</a-tag
                            ></template
                        >
                        <template v-else-if="column.key === 'order'"
                            ><a-button
                                type="link"
                                :href="
                                    '/client/orders?id=' +
                                    record.order?.order_id
                                "
                                >#{{ record.order?.order_id || "-" }}</a-button
                            ></template
                        >
                        <template v-else-if="column.key === 'service'"
                            ><div class="service">
                                <a-avatar
                                    :src="platformOf(record)?.icon"
                                    :size="34"
                                    ><SafetyCertificateOutlined
                                /></a-avatar>
                                <div>
                                    <b
                                        >#{{
                                            serviceOf(record)?.service_id ||
                                            serviceOf(record)?.id ||
                                            "-"
                                        }}
                                        —
                                        {{ serviceOf(record)?.name || "-" }}</b
                                    ><small>{{
                                        platformOf(record)?.name ||
                                        "Dịch vụ mạng xã hội"
                                    }}</small>
                                </div>
                            </div></template
                        >
                        <template v-else-if="column.key === 'status'"
                            ><a-tag
                                :color="
                                    badgeColor(
                                        record.status_badge || record.status,
                                    )
                                "
                                >{{
                                    translateRefillStatus(record)
                                }}</a-tag
                            ></template
                        >
                        <template v-else-if="column.key === 'created'">{{
                            date(record.created_at)
                        }}</template>
                        <template v-else-if="column.key === 'updated'">{{
                            date(record.updated_at)
                        }}</template>
                        <template v-else-if="column.key === 'action'"
                            ><a-tooltip :title="$t('client.e30c9371699e')"
                                ><a-button
                                    shape="circle"
                                    @click="
                                        detail = record;
                                        detailOpen = true;
                                    "
                                    ><EyeOutlined /></a-button></a-tooltip
                        ></template>
                    </template>
                </a-table>
                <AntPagination
                    :links="refills?.links"
                    :from="refills?.from"
                    :to="refills?.to"
                    :total="refills?.total"
                    :current-page="refills?.current_page"
                    :per-page="refills?.per_page"
                />
            </a-card>

            <a-modal
                v-model:open="detailOpen"
                :title="$t('client.b5b3034b6a41')"
                :footer="null"
                width="620px"
                ><a-descriptions v-if="detail" bordered :column="1" size="small"
                    ><a-descriptions-item :label="$t('client.c04946235f67')"
                        >#{{ detail.refill_id }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.0aba562fe097')"
                        ><a
                            :href="
                                '/client/orders?id=' + detail.order?.order_id
                            "
                            >#{{ detail.order?.order_id }}</a
                        ></a-descriptions-item
                    ><a-descriptions-item :label="$t('client.4676be0dabe4')">{{
                        platformOf(detail)?.name || "-"
                    }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.2c50939960ad')"
                        >#{{
                            serviceOf(detail)?.service_id ||
                            serviceOf(detail)?.id
                        }}
                        — {{ serviceOf(detail)?.name }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.e03c1401e314')"
                        ><a-tag
                            :color="
                                badgeColor(detail.status_badge || detail.status)
                            "
                            >{{ translateRefillStatus(detail) }}</a-tag
                        ></a-descriptions-item
                    ><a-descriptions-item :label="$t('client.be0b670ea899')">{{
                        date(detail.created_at)
                    }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.8f92d9663d1e')">{{
                        date(detail.updated_at)
                    }}</a-descriptions-item></a-descriptions
                ></a-modal
            >
        </main></AppShell
    >
</template>

<style scoped>
.refill-page {
    padding: 22px;
    background: #f5f7fa;
    min-height: calc(100vh - 64px);
}
.page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}
.page-head h1 {
    font-size: 26px;
    margin: 0;
    color: #172033;
}
.page-head p {
    margin: 5px 0 0;
    color: #7c8799;
}
.stats {
    margin-bottom: 16px;
}
.stats :deep(.ant-card) {
    height: 100%;
    border: 0;
    border-radius: 12px;
    box-shadow: 0 2px 10px #0f172a0d;
}
.stats :deep(.ant-statistic-content) {
    font-size: 22px;
    font-weight: 700;
}
.main-card {
    border-radius: 12px;
    box-shadow: 0 2px 12px #0f172a0d;
}
.status-filter {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 10px;
    margin-bottom: 18px;
}
.status-filter button {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 11px 13px;
    border: 1px solid #e5e7eb;
    background: #fff;
    border-radius: 9px;
    cursor: pointer;
    color: #64748b;
}
.status-filter button span:nth-child(2) {
    flex: 1;
    text-align: left;
    font-weight: 600;
}
.status-filter button.active {
    border-color: #1677ff;
    color: #1677ff;
    background: #eff6ff;
    box-shadow: 0 0 0 2px #1677ff16;
}
.service {
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 310px;
}
.service b {
    display: block;
    line-height: 1.4;
}
.service small {
    display: block;
    color: #8c8c8c;
    margin-top: 3px;
}
.blue {
    color: #1677ff;
}
.orange {
    color: #fa8c16;
}
.green {
    color: #22a447;
}
.red {
    color: #ef4444;
}
@media (max-width: 850px) {
    .refill-page {
        padding: 12px;
    }
    .status-filter {
        display: flex;
        overflow-x: auto;
        padding-bottom: 5px;
    }
    .status-filter button {
        min-width: 145px;
    }
    .page-head {
        align-items: flex-start;
    }
    .page-head h1 {
        font-size: 21px;
    }
    .page-head p {
        font-size: 13px;
    }
    .main-card :deep(.ant-card-head) {
        padding: 0 12px;
    }
    .main-card :deep(.ant-card-body) {
        padding: 12px;
    }
}
</style>
