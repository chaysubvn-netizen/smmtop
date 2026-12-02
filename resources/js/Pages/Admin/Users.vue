<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { CheckCircleOutlined, DeleteOutlined, DollarOutlined, DownloadOutlined, EditOutlined, FilterOutlined, KeyOutlined, LockOutlined, LogoutOutlined, MoreOutlined, ReloadOutlined, SafetyCertificateOutlined, StopOutlined, TeamOutlined, UserOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';

const props = defineProps({ users: Object, levels: Array, stats: Object, filters: Object, options: Object, config: Object });
const rows = computed(() => props.users?.data || []), filter = reactive({ ...props.filters });
const loading = ref(false), modalOpen = ref(false), saving = ref(false), mode = ref('edit'), current = ref(null);
const editForm = reactive({ name: '', email: '', phone: '', role: 'member', password: '' });
const balanceForm = reactive({ type: 'add', amount: null, note: '' });
const levelForm = reactive({ level: '' });
const money = v => `${new Intl.NumberFormat('vi-VN').format(Number(v || 0))}đ`, number = v => new Intl.NumberFormat('vi-VN').format(Number(v || 0));
const url = (tpl, id) => tpl.replace('__ID__', id);
const apply = () => { loading.value = true; const params = Object.fromEntries(Object.entries(filter).filter(([, v]) => v !== '' && v != null)); params.page = 1; router.get(props.config.baseUrl, params, { preserveState: true, replace: true, onFinish: () => loading.value = false }); };
const reset = () => router.visit(props.config.baseUrl);
const openEdit = row => { current.value = row; mode.value = 'edit'; Object.assign(editForm, { name: row.name || '', email: row.email || '', phone: row.phone || '', role: row.role || 'member', password: '' }); modalOpen.value = true; };
const openBalance = row => { current.value = row; mode.value = 'balance'; Object.assign(balanceForm, { type: 'add', amount: null, note: '' }); modalOpen.value = true; };
const openLevel = row => { current.value = row; mode.value = 'level'; levelForm.level = row.level || ''; modalOpen.value = true; };
const save = async () => { saving.value = true; try { let response; if (mode.value === 'edit') response = await window.axios.put(url(props.config.updateUrl, current.value.id), editForm); if (mode.value === 'balance') response = await window.axios.post(url(props.config.balanceUrl, current.value.id), balanceForm); if (mode.value === 'level') response = await window.axios.post(url(props.config.levelUrl, current.value.id), levelForm); message.success(response.data?.message || 'Cập nhật thành công'); modalOpen.value = false; router.reload({ only: ['users', 'stats'] }); } catch (e) { message.error(e.response?.data?.message || Object.values(e.response?.data?.errors || {})?.[0]?.[0] || 'Không thể cập nhật'); } finally { saving.value = false; } };
const confirmAction = (title, content, endpoint, method = 'post') => Modal.confirm({ title, content, okText: 'Xác nhận', cancelText: 'Quay lại', okType: method === 'delete' ? 'danger' : 'primary', onOk: async () => { try { const { data } = method === 'delete' ? await window.axios.delete(endpoint) : await window.axios.post(endpoint); message.success(data.message || 'Thao tác thành công'); router.reload({ only: ['users', 'stats'] }); } catch (e) { message.error(e.response?.data?.message || 'Thao tác thất bại'); } } });
const toggleBan = row => confirmAction(row.is_banned ? 'Gỡ ban thành viên' : 'Ban thành viên', `${row.is_banned ? 'Mở lại' : 'Khóa'} tài khoản ${row.username}?`, url(props.config.toggleBanUrl, row.id));
const disable2fa = row => confirmAction('Tắt xác thực 2FA', `Tắt 2FA của ${row.username}?`, url(props.config.disable2faUrl, row.id));
const resetPin = row => confirmAction('Reset PIN thanh toán', `Xóa PIN thanh toán của ${row.username}?`, url(props.config.resetPinUrl, row.id));
const remove = row => confirmAction('Xóa thành viên', `Xóa vĩnh viễn tài khoản ${row.username}?`, url(props.config.destroyUrl, row.id), 'delete');
const globalAction = (type) => { const isLogout = type === 'logout'; confirmAction(isLogout ? 'Đăng xuất toàn bộ' : 'Tạo lại API Key', isLogout ? 'Đăng xuất toàn bộ thành viên khỏi hệ thống?' : 'API key hiện tại của tất cả thành viên sẽ mất hiệu lực.', isLogout ? props.config.logoutAllUrl : props.config.regenerateKeysUrl); };
const statCards = computed(() => [
    { label: 'Tổng thành viên', value: props.stats?.total, icon: TeamOutlined, color: 'blue', role: 'all', ban: 'all' },
    { label: 'Hoạt động', value: props.stats?.active, icon: CheckCircleOutlined, color: 'green', role: 'all', ban: 'active' },
    { label: 'Bị ban', value: props.stats?.banned, icon: StopOutlined, color: 'red', role: 'all', ban: 'banned' },
    { label: 'Quản trị viên', value: props.stats?.admin, icon: SafetyCertificateOutlined, color: 'purple', role: 'admin', ban: 'all' },
]);
const clickStat = card => { filter.role = card.role; filter.is_banned = card.ban; apply(); };
</script>

<template>

    <Head title="Quản lý thành viên" />
    <AppShell admin>
        <main class="users-admin">
            <div class="page-head">
                <div><span>ADMIN / THÀNH VIÊN</span>
                    <h1>Quản lý thành viên</h1>
                    <p>Quản lý tài khoản, số dư, cấp bậc và bảo mật thành viên.</p>
                </div>
                <div class="head-actions"><a-button type="primary" :href="config.addBalanceUrl">
                        <WalletOutlined /> Điều chỉnh quỹ
                    </a-button><a-button :href="config.exportUrl">
                        <DownloadOutlined /> Xuất email
                    </a-button><a-dropdown><a-button>
                            <MoreOutlined /> Công cụ
                        </a-button><template #overlay><a-menu><a-menu-item @click="globalAction('logout')">
                                    <LogoutOutlined /> Đăng xuất tất cả
                                </a-menu-item><a-menu-item @click="globalAction('keys')">
                                    <KeyOutlined /> Tạo lại API key
                                </a-menu-item></a-menu></template></a-dropdown>
                </div>
            </div>
            <div class="stats"><button v-for="card in statCards" :key="card.label" class="stat-card" :class="card.color"
                    @click="clickStat(card)"><span class="stat-icon">
                        <component :is="card.icon" />
                    </span><span><small>{{ card.label }}</small><b>{{ number(card.value) }}</b></span></button></div>
            <a-card class="filter-card" :bordered="false"><a-form layout="vertical" @finish="apply">
                    <div class="filter-grid"><a-form-item label="Tìm kiếm"><a-input v-model:value="filter.search"
                                allow-clear placeholder="Username, tên, email, SĐT..."
                                @press-enter="apply" /></a-form-item><a-form-item label="Vai trò"><a-select
                                v-model:value="filter.role"><a-select-option v-for="o in options?.roles || []"
                                    :key="o.value"
                                    :value="o.value">{{ o.label }}</a-select-option></a-select></a-form-item><a-form-item
                            label="Trạng thái"><a-select v-model:value="filter.is_banned"><a-select-option
                                    v-for="o in options?.statuses || []" :key="o.value"
                                    :value="o.value">{{ o.label }}</a-select-option></a-select></a-form-item><a-form-item
                            label="Hiển thị"><a-select v-model:value="filter.per_page"><a-select-option
                                    v-for="o in options?.perPage || []" :key="o.value"
                                    :value="Number(o.value)">{{ o.label }}</a-select-option></a-select></a-form-item>
                    </div>
                    <div class="filter-actions"><a-button @click="reset">
                            <ReloadOutlined /> Đặt lại
                        </a-button><a-button type="primary" html-type="button" :loading="loading" @click="apply">
                            <FilterOutlined /> Áp dụng bộ lọc
                        </a-button></div>
                </a-form></a-card>
            <a-card class="table-card" :bordered="false">
                <div class="table-title">
                    <div>
                        <h2>Danh sách thành viên</h2>
                        <p>{{ users?.total || 0 }} kết quả</p>
                    </div>
                </div><a-table :data-source="rows" :pagination="false" :row-key="r => r.id" :scroll="{ x: 1100 }"
                    size="small">
                    <a-table-column title="Thành viên / Thông tin" :width="300"><template #default="{ record }">
                            <div class="user-cell"><a-avatar :class="record.is_banned ? 'banned-avatar' : ''">
                                    <UserOutlined />
                                </a-avatar><span><b>{{ record.username }}
                                        <em>#{{ record.id }}</em></b><small>{{ record.name || '—' }}</small><a
                                        :href="`mailto:${record.email}`">{{ record.email }}</a><small
                                        v-if="record.phone">{{ record.phone }}</small></span></div>
                        </template></a-table-column>
                    <a-table-column title="Vai trò & cấp bậc" :width="190"><template #default="{ record }">
                            <div class="tags"><a-tag
                                    :color="record.role === 'admin' ? 'red' : 'blue'">{{ record.role === 'admin' ? 'Admin' : 'Thành viên' }}</a-tag><a-tag color="cyan">{{ record.level_name || 'Mặc định' }}</a-tag><a-tag>{{ record.registration_source === 'google' ? 'Google' : record.registration_source === 'zalo' ? 'Zalo' : 'Web' }}</a-tag>
                            </div>
                        </template></a-table-column>
                    <a-table-column title="Số dư / Tổng nạp" :width="180" align="right"><template #default="{ record }">
                            <div class="balance"><b>{{ money(record.balance) }}</b><small>Nạp:
                                    {{ money(record.total_deposit) }}</small></div>
                        </template></a-table-column>
                    <a-table-column title="Trạng thái" :width="170" align="center"><template #default="{ record }"><a-tag
                                :color="record.is_banned ? 'error' : 'success'">{{ record.is_banned ? 'Bị ban' : 'Hoạt động' }}</a-tag><a-tag v-if="record.two_factor_enabled" color="green">2FA</a-tag><small
                                class="joined">{{ record.created_at }}</small></template></a-table-column>
                    <a-table-column title="Thao tác" :width="145" fixed="right" align="center"><template
                            #default="{ record }"><a-space><a-tooltip title="Sửa thông tin"><a-button shape="circle"
                                        type="primary" @click="openEdit(record)">
                                        <EditOutlined />
                                    </a-button></a-tooltip><a-dropdown><a-button shape="circle">
                                        <MoreOutlined />
                                    </a-button><template #overlay><a-menu><a-menu-item @click="openBalance(record)">
                                                <WalletOutlined /> Cộng/Trừ tiền
                                            </a-menu-item><a-menu-item @click="openLevel(record)">
                                                <SafetyCertificateOutlined /> Cấp bậc
                                            </a-menu-item><a-menu-item v-if="record.two_factor_enabled"
                                                @click="disable2fa(record)">
                                                <LockOutlined /> Tắt 2FA
                                            </a-menu-item><a-menu-item v-if="record.has_payment_pin"
                                                @click="resetPin(record)">
                                                <KeyOutlined /> Reset PIN
                                            </a-menu-item><a-menu-divider v-if="record.role !== 'admin'" /><a-menu-item
                                                v-if="record.role !== 'admin'" :danger="!record.is_banned"
                                                @click="toggleBan(record)">
                                                <StopOutlined /> {{ record.is_banned ? 'Gỡ ban' : 'Ban tài khoản' }}
                                            </a-menu-item><a-menu-item v-if="record.role !== 'admin'" danger
                                                @click="remove(record)">
                                                <DeleteOutlined /> Xóa thành viên
                                            </a-menu-item></a-menu></template></a-dropdown></a-space></template></a-table-column>
                </a-table>
                <AntPagination :links="users?.links" :from="users?.from" :to="users?.to" :total="users?.total"
                    :current-page="users?.current_page" :per-page="users?.per_page" />
            </a-card>
            <a-modal v-model:open="modalOpen"
                :title="mode === 'edit' ? 'Sửa thông tin thành viên' : mode === 'balance' ? 'Cộng / Trừ tiền' : 'Cập nhật cấp bậc'"
                :confirm-loading="saving" ok-text="Lưu thay đổi" cancel-text="Đóng" @ok="save"><a-form
                    v-if="mode === 'edit'" layout="vertical"><a-form-item label="Họ tên" required><a-input
                            v-model:value="editForm.name" /></a-form-item><a-form-item label="Email" required><a-input
                            v-model:value="editForm.email" type="email" /></a-form-item>
                    <div class="form-two"><a-form-item label="Số điện thoại"><a-input
                                v-model:value="editForm.phone" /></a-form-item><a-form-item label="Vai trò"><a-select
                                v-model:value="editForm.role"><a-select-option value="member">Thành
                                    viên</a-select-option><a-select-option value="admin">Quản trị
                                    viên</a-select-option></a-select></a-form-item></div><a-form-item
                        label="Mật khẩu mới"><a-input-password v-model:value="editForm.password"
                            placeholder="Để trống nếu không đổi" /></a-form-item>
                </a-form><a-form v-else-if="mode === 'balance'" layout="vertical">
                    <div class="balance-current">Số dư hiện tại <b>{{ money(current?.balance) }}</b></div><a-form-item
                        label="Thao tác"><a-radio-group v-model:value="balanceForm.type"
                            button-style="solid"><a-radio-button value="add">Cộng tiền</a-radio-button><a-radio-button
                                value="subtract">Trừ
                                tiền</a-radio-button></a-radio-group></a-form-item><a-form-item label="Số tiền"
                        required><a-input-number v-model:value="balanceForm.amount" :min="1"
                            :formatter="v => `${v}`.replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                            style="width:100%" /></a-form-item><a-form-item label="Nội dung"><a-textarea
                            v-model:value="balanceForm.note" :rows="3" /></a-form-item>
                </a-form><a-form v-else layout="vertical"><a-form-item label="Cấp bậc"><a-select
                            v-model:value="levelForm.level"><a-select-option v-for="l in levels || []" :key="l.name"
                                :value="l.name">{{ l.label }}</a-select-option></a-select></a-form-item></a-form></a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.users-admin {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb
}

.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px
}

.page-head span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800
}

.page-head h1 {
    margin: 4px 0;
    font-size: 25px
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px
}

.head-actions {
    display: flex;
    gap: 8px
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 11px;
    margin-bottom: 13px
}

.stat-card {
    --accent: #1677ff;
    --soft: #eaf3ff;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 82px;
    padding: 14px;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    text-align: left;
    background: #fff;
    box-shadow: 0 4px 15px #17203309;
    cursor: pointer;
    transition: .18s
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 24px #17203315
}

.stat-card.green {
    --accent: #16a34a;
    --soft: #eaf9ef
}

.stat-card.red {
    --accent: #ef4444;
    --soft: #fff0f0
}

.stat-card.purple {
    --accent: #8b5cf6;
    --soft: #f3edff
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 11px;
    color: var(--accent);
    background: var(--soft);
    font-size: 19px
}

.stat-card>span:last-child {
    display: grid
}

.stat-card small {
    color: #7d899b;
    font-size: 9px
}

.stat-card b {
    margin-top: 4px;
    font-size: 19px
}

.filter-card,
.table-card {
    margin-bottom: 13px;
    border-radius: 11px;
    box-shadow: none
}

.filter-card :deep(.ant-card-body) {
    padding: 14px
}

.filter-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 10px
}

.filter-grid :deep(.ant-form-item) {
    margin: 0
}

.filter-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #edf1f5
}

.table-card :deep(.ant-card-body) {
    padding: 0
}

.table-title {
    padding: 14px 16px;
    border-bottom: 1px solid #edf1f5
}

.table-title h2 {
    margin: 0;
    font-size: 14px
}

.table-title p {
    margin: 3px 0 0;
    color: #8b96a7;
    font-size: 9px
}

.user-cell {
    display: flex;
    align-items: center;
    gap: 10px
}

.user-cell>span {
    display: grid;
    min-width: 0
}

.user-cell b {
    font-size: 11px
}

.user-cell em {
    color: #97a2b2;
    font-size: 9px;
    font-style: normal
}

.user-cell small,
.user-cell a {
    margin-top: 2px;
    font-size: 9px
}

.banned-avatar {
    color: #ef4444;
    background: #fff0f0
}

.tags {
    display: flex;
    flex-wrap: wrap;
    gap: 4px
}

.tags :deep(.ant-tag) {
    margin: 0
}

.balance {
    display: grid
}

.balance b {
    color: #16a34a;
    font-size: 12px
}

.balance small,
.joined {
    margin-top: 4px;
    color: #8994a5;
    font-size: 9px
}

.joined {
    display: block
}

.form-two {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px
}

.balance-current {
    display: flex;
    justify-content: space-between;
    margin-bottom: 16px;
    padding: 12px;
    border-radius: 9px;
    background: #f4f8ff
}

.balance-current b {
    color: #1677ff
}

:deep(.ant-table) {
    font-size: 11px
}

:deep(.ant-table-thead>tr>th) {
    background: #f8fafc;
    font-size: 10px;
    text-transform: uppercase
}

@media(max-width:900px) {
    .stats {
        grid-template-columns: 1fr 1fr
    }

    .filter-grid {
        grid-template-columns: 1fr 1fr
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column
    }
}

@media(max-width:600px) {
    .users-admin {
        padding: 12px
    }

    .stats,
    .filter-grid,
    .form-two {
        grid-template-columns: 1fr
    }

    .head-actions {
        width: 100%;
        flex-wrap: wrap
    }
}
</style>