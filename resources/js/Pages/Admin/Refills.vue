<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { CheckCircleOutlined, ClockCircleOutlined, CloseCircleOutlined, ReloadOutlined, SafetyCertificateOutlined, SearchOutlined, SyncOutlined, UserOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';
const props = defineProps({ refills: Object, stats: Object, filters: Object });
const form = reactive({ search: props.filters?.search || '', status: props.filters?.status || 'all', per_page: Number(props.filters?.per_page || 20) });
const rows = computed(() => props.refills?.data || []);
const apply = () => router.get('/admin/refills', form, { preserveState: true, replace: true });
const reset = () => router.get('/admin/refills');
const date = v => v ? new Intl.DateTimeFormat('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(v)) : '-';
const color = v => ({ success: 'success', warning: 'warning', info: 'processing', primary: 'processing', danger: 'error', pending: 'warning', in_progress: 'processing', completed: 'success', rejected: 'error' }[v] || 'default');
const columns = [{ title: 'ID', key: 'id', width: 75 }, { title: 'Mã bảo hành', key: 'refill', width: 140 }, { title: 'Mã đơn', key: 'order', width: 125 }, { title: 'Thành viên', key: 'user', width: 220 }, { title: 'Dịch vụ', key: 'service', width: 330 }, { title: 'Trạng thái', key: 'status', width: 140 }, { title: 'Thời gian tạo', key: 'created', width: 165 }, { title: 'Cập nhật', key: 'updated', width: 165 }];
const cards = computed(() => [{ label: 'Tổng bảo hành', value: props.stats?.total || 0, icon: SafetyCertificateOutlined, tone: 'blue' }, { label: 'Đang chờ', value: props.stats?.pending || 0, icon: ClockCircleOutlined, tone: 'orange' }, { label: 'Đang xử lý', value: props.stats?.in_progress || 0, icon: SyncOutlined, tone: 'cyan' }, { label: 'Hoàn thành', value: props.stats?.completed || 0, icon: CheckCircleOutlined, tone: 'green' }, { label: 'Từ chối', value: props.stats?.rejected || 0, icon: CloseCircleOutlined, tone: 'red' }]);
</script>
<template>

    <Head title="Bảo hành dịch vụ - Admin" />
    <AppShell admin>
        <main class="page">
            <header>
                <h1>Bảo hành dịch vụ</h1>
                <p>Quản lý và xem chi tiết các đơn bảo hành</p>
            </header>
            <section class="stats"><a-card v-for="c in cards" :key="c.label" class="stat"><span class="stat-icon"
                        :class="c.tone">
                        <component :is="c.icon" />
                    </span>
                    <div><small>{{ c.label }}</small><strong>{{ Number(c.value).toLocaleString('vi-VN') }}</strong>
                    </div>
                </a-card></section>
            <a-card class="panel" :bordered="false"><template #title>
                    <SafetyCertificateOutlined class="blue-text" /> Danh sách đơn bảo hành
                </template>
                <div class="filters"><a-input v-model:value="form.search" allow-clear
                        placeholder="Mã bảo hành, mã đơn, tên/email..." @pressEnter="apply"><template #prefix>
                            <SearchOutlined />
                        </template></a-input><a-select v-model:value="form.status" @change="apply"><a-select-option
                            value="all">Tất cả trạng
                            thái</a-select-option><a-select-option value="pending">Đang
                            chờ</a-select-option><a-select-option value="in_progress">Đang xử
                            lý</a-select-option><a-select-option value="completed">Hoàn
                            thành</a-select-option><a-select-option value="rejected">Từ
                            chối</a-select-option></a-select><a-select v-model:value="form.per_page"
                        @change="apply"><a-select-option :value="20">20
                            dòng</a-select-option><a-select-option :value="50">50 dòng</a-select-option><a-select-option
                            :value="100">100 dòng</a-select-option></a-select><a-button type="primary" @click="apply">
                        <SearchOutlined /> Lọc
                    </a-button><a-button @click="reset">
                        <ReloadOutlined /> Làm mới
                    </a-button></div>
                <a-table :columns="columns" :data-source="rows" row-key="id" :pagination="false"
                    :scroll="{ x: 1370 }"><template #emptyText><a-empty
                            description="Chưa có đơn bảo hành nào" /></template><template
                        #bodyCell="{ column, record }">
                        <template v-if="column.key === 'id'"><a-tag>#{{ record.id }}</a-tag></template><template
                            v-else-if="column.key === 'refill'"><a-tag color="blue">#{{ record.refill_id
                                }}</a-tag></template><template v-else-if="column.key === 'order'"><a
                                :href="record.order ? `/admin/orders/${record.order.id}` : '#'">#{{
                                record.order?.order_id || '-' }}</a></template>
                        <template v-else-if="column.key === 'user'">
                            <div class="identity"><a-avatar>
                                    <UserOutlined />
                                </a-avatar>
                                <div><a :href="record.user ? `/admin/users/${record.user.id}` : '#'">{{
                                        record.user?.username || '-' }}</a><small>{{ record.user?.name ||
                                        record.user?.email || '-' }}</small>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'service'">
                            <div class="identity"><a-avatar :src="record.platform?.icon">
                                    <SafetyCertificateOutlined />
                                </a-avatar>
                                <div><b>ID:
                                        {{ record.order?.service?.service_id || '-' }}</b><small>{{
                                        record.order?.service?.name || '-' }}</small><small v-if="record.provider">{{
                                        record.platform?.name || 'Khác' }} ·
                                        {{ record.provider }}</small></div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'status'"><a-tag
                                :color="color(record.status_badge || record.status)">{{ record.status_label ||
                                record.status }}</a-tag></template><template v-else-if="column.key === 'created'">{{
                            date(record.created_at) }}</template><template v-else-if="column.key === 'updated'">{{
                            date(record.updated_at) }}</template>
                    </template></a-table>
                <AntPagination :links="refills?.links" :from="refills?.from" :to="refills?.to" :total="refills?.total"
                    :current-page="refills?.current_page" :per-page="refills?.per_page" />
            </a-card>
        </main>
    </AppShell>
</template>
<style scoped>
.page {
    padding: 22px;
    background: #f5f7fa;
    min-height: calc(100vh - 64px)
}

header {
    margin-bottom: 18px
}

h1 {
    font-size: 26px;
    margin: 0;
    color: #172033
}

header p {
    margin: 5px 0 0;
    color: #7c8799
}

.stats {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 14px;
    margin-bottom: 16px
}

.stat {
    border: 0;
    border-radius: 12px;
    box-shadow: 0 2px 10px #0f172a0d
}

.stat :deep(.ant-card-body) {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 18px
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    font-size: 22px
}

.blue {
    color: #1677ff;
    background: #eaf3ff
}

.orange {
    color: #fa8c16;
    background: #fff3e8
}

.cyan {
    color: #0891b2;
    background: #ecfeff
}

.green {
    color: #16a34a;
    background: #ecfdf3
}

.red {
    color: #ef4444;
    background: #fef2f2
}

.stat small {
    display: block;
    color: #7c8799
}

.stat strong {
    display: block;
    font-size: 22px;
    color: #172033
}

.panel {
    border-radius: 12px;
    box-shadow: 0 2px 12px #0f172a0d
}

.filters {
    display: grid;
    grid-template-columns: minmax(240px, 1fr) 190px 120px auto auto;
    gap: 10px;
    margin-bottom: 18px
}

.identity {
    display: flex;
    align-items: center;
    gap: 10px
}

.identity div {
    min-width: 0
}

.identity b,
.identity a,
.identity small {
    display: block
}

.identity small {
    color: #8c8c8c;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 270px
}

.blue-text {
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

    .stats {
        gap: 10px
    }

    .filters {
        grid-template-columns: 1fr
    }

    .stat :deep(.ant-card-body) {
        padding: 13px
    }

    .stat-icon {
        width: 38px;
        height: 38px
    }

    .stat strong {
        font-size: 18px
    }

    h1 {
        font-size: 21px
    }
}
</style>