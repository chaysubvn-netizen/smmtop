<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    BankOutlined,
    CheckCircleOutlined,
    CopyOutlined,
    DollarOutlined,
    GiftOutlined,
    HistoryOutlined,
    LinkOutlined,
    RiseOutlined,
    SearchOutlined,
    ShareAltOutlined,
    TeamOutlined,
    UserAddOutlined,
    WalletOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import AntPagination from '../../Components/AntPagination.vue';
import { i18n } from '../../i18n';

const props = defineProps({
    user: { type: Object, default: () => ({}) },
    config: { type: Object, default: () => ({}) },
    selectedCurrency: { type: Object, default: () => null },
    referralsCount: { type: Number, default: 0 },
    totalEarned: { type: Number, default: 0 },
    totalWithdrawn: { type: Number, default: 0 },
    affiliateBalance: { type: Number, default: 0 },
    clicks: { type: Number, default: 0 },
    firstPercentDisplay: { type: String, default: '0' },
    regularPercentDisplay: { type: String, default: '0' },
    firstDepositMaxFormatted: { type: String, default: '0' },
    referrals: { type: Array, default: () => [] },
    commissions: { type: Object, default: () => ({ data: [], links: [] }) },
    withdrawals: { type: Object, default: () => ({ data: [], links: [] }) },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const activeTab = ref('overview'); // 'overview' | 'referrals' | 'commissions' | 'withdraw'
const withdrawing = ref(false);
const referralSearch = ref('');

const referralLink = computed(() => {
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    return `${origin}/ref?code=${props.user?.referral_code || ''}`;
});

const withdrawForm = reactive({
    type: '1',
    amount: undefined,
    bank_name: undefined,
    account_number: '',
    account_name: '',
    note: '',
});

const currency = computed(() => props.selectedCurrency || { code: 'VND' });

const formatMoney = (amount) => {
    let value = Number(amount || 0);
    if (currency.value.code !== 'VND') {
        value /= Number(currency.value.rate_to_vnd || 1);
    }
    const decimals = currency.value.code === 'VND' ? 0 : Math.max(2, Number(currency.value.decimal_places || 2));
    const formatted = new Intl.NumberFormat('vi-VN', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(value);
    return currency.value.code === 'VND'
        ? `${formatted}₫`
        : `${formatted} ${currency.value.symbol || currency.value.code}`;
};

// Format "d/m/Y H:i" -> "H:i d/m/y" (e.g. 01:35 26/11/26)
const formatShortDateTime = (raw) => {
    if (!raw) return '-';
    const match = String(raw).match(/^(\d{2})\/(\d{2})\/\d{2}(\d{2})\s+(\d{2}:\d{2})/);
    if (match) {
        return `${match[4]} ${match[1]}/${match[2]}/${match[3]}`;
    }
    return raw;
};

const copyText = async (text, label) => {
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
        message.success(tr(`Đã sao chép ${label}!`, `Copied ${label}!`));
    } catch {
        message.error(tr('Không thể sao chép tự động.', 'Unable to copy automatically.'));
    }
};

const fillMaxWithdraw = () => {
    const maxVal = Math.floor(Number(props.affiliateBalance || 0));
    if (maxVal > 0) {
        withdrawForm.amount = maxVal;
    }
};

const statusMeta = (status, fallback) => {
    if (status === 'completed') return { label: tr('Hoàn thành', 'Completed'), tone: 'success' };
    if (status === 'pending') return { label: tr('Đang chờ', 'Pending'), tone: 'warning' };
    if (status === 'rejected') return { label: tr('Từ chối', 'Rejected'), tone: 'danger' };
    return { label: fallback || status || '-', tone: 'neutral' };
};

const commissionTypeMeta = (type) => {
    if (type === 'first_deposit') {
        return { label: tr('Nạp lần đầu', 'First Deposit'), tone: 'primary' };
    }
    return { label: tr('Nạp thường', 'Regular Deposit'), tone: 'info' };
};

const filteredReferrals = computed(() => {
    const list = props.referrals || [];
    const q = referralSearch.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((r) =>
        `${r.username || ''} ${r.name || ''} ${r.email || ''}`.toLowerCase().includes(q),
    );
});

const statCards = computed(() => [
    {
        key: 'clicks',
        tab: null,
        label: tr('Lượt nhấp link', 'Link Clicks'),
        value: Number(props.clicks || 0).toLocaleString('vi-VN'),
        icon: LinkOutlined,
        tone: 'blue',
    },
    {
        key: 'referrals',
        tab: 'referrals',
        label: tr('Thành viên giới thiệu', 'Referred Users'),
        value: Number(props.referralsCount || 0).toLocaleString('vi-VN'),
        icon: TeamOutlined,
        tone: 'purple',
    },
    {
        key: 'balance',
        tab: 'withdraw',
        label: tr('Số dư hoa hồng', 'Commission Balance'),
        value: formatMoney(props.affiliateBalance),
        icon: WalletOutlined,
        tone: 'green',
    },
    {
        key: 'earned',
        tab: 'commissions',
        label: tr('Tổng hoa hồng nhận', 'Total Earned'),
        value: formatMoney(props.totalEarned),
        sub: `${tr('Đã rút', 'Withdrawn')}: ${formatMoney(props.totalWithdrawn)}`,
        icon: RiseOutlined,
        tone: 'amber',
    },
]);

const tabs = computed(() => [
    { key: 'overview', label: tr('Tổng quan', 'Overview'), icon: GiftOutlined },
    { key: 'referrals', label: tr('Người giới thiệu', 'Referrals'), icon: TeamOutlined, count: props.referralsCount },
    { key: 'commissions', label: tr('Lịch sử hoa hồng', 'Commissions'), icon: HistoryOutlined },
    { key: 'withdraw', label: tr('Rút hoa hồng', 'Withdraw'), icon: WalletOutlined },
]);

const submitWithdraw = async () => {
    withdrawing.value = true;
    try {
        const { data } = await window.axios.post('/client/affiliate/withdraw', withdrawForm, {
            headers: { Accept: 'application/json' },
        });
        message.success(data.message || tr('Gửi yêu cầu rút hoa hồng thành công!', 'Withdrawal request submitted!'));
        Object.assign(withdrawForm, {
            type: '1',
            amount: undefined,
            bank_name: undefined,
            account_number: '',
            account_name: '',
            note: '',
        });
        router.reload();
    } catch (error) {
        const errors = error.response?.data?.errors;
        message.error(
            error.response?.data?.message ||
                (errors ? Object.values(errors).flat()[0] : null) ||
                tr('Không thể gửi yêu cầu rút tiền.', 'Unable to submit withdrawal request.'),
        );
    } finally {
        withdrawing.value = false;
    }
};
</script>

<template>
    <Head :title="tr('Tiếp thị liên kết', 'Affiliate Program')" />
    <AppShell>
        <main class="af-page">
            <!-- Header -->
            <section class="af-header">
                <div class="af-header-left">
                    <div class="af-header-icon">
                        <ShareAltOutlined />
                    </div>
                    <div>
                        <h1 class="af-title">{{ tr('Tiếp thị liên kết (Affiliate)', 'Affiliate Program') }}</h1>
                        <p class="af-subtitle">
                            {{
                                tr(
                                    'Chia sẻ liên kết giới thiệu bạn bè và nhận hoa hồng tự động trên mỗi giao dịch nạp tiền.',
                                    'Share your referral link and earn automatic commissions on every friend deposit.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="af-header-right">
                    <div class="af-rate-pill">
                        <GiftOutlined />
                        <span>
                            {{ tr('Hoa hồng lên đến', 'Commission up to') }}
                            <strong>{{ firstPercentDisplay }}%</strong>
                        </span>
                    </div>
                    <a-button type="primary" class="af-withdraw-cta" @click="activeTab = 'withdraw'">
                        <template #icon><WalletOutlined /></template>
                        {{ tr('Rút hoa hồng', 'Withdraw') }}
                    </a-button>
                </div>
            </section>

            <!-- 4 Stat Cards -->
            <section class="af-stats-grid">
                <div
                    v-for="card in statCards"
                    :key="card.key"
                    class="af-stat-card"
                    :class="[card.tone, { clickable: !!card.tab }]"
                    @click="card.tab && (activeTab = card.tab)"
                >
                    <div class="af-stat-icon" :class="card.tone">
                        <component :is="card.icon" />
                    </div>
                    <div class="af-stat-meta">
                        <span class="af-stat-label">{{ card.label }}</span>
                        <strong class="af-stat-value">{{ card.value }}</strong>
                        <span v-if="card.sub" class="af-stat-sub">{{ card.sub }}</span>
                    </div>
                </div>
            </section>

            <!-- Segmented Tabs -->
            <section class="af-tabs-bar">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="af-tab-btn"
                    :class="{ active: activeTab === tab.key }"
                    @click="activeTab = tab.key"
                >
                    <component :is="tab.icon" />
                    <span>{{ tab.label }}</span>
                    <span v-if="tab.count !== undefined" class="af-tab-count">
                        {{ Number(tab.count || 0).toLocaleString('vi-VN') }}
                    </span>
                </button>
            </section>

            <!-- TAB 1: OVERVIEW -->
            <section v-if="activeTab === 'overview'" class="af-overview-grid">
                <!-- Invite & Share Card -->
                <div class="af-card">
                    <div class="af-card-head">
                        <div class="af-card-title">
                            <LinkOutlined class="af-title-ico blue" />
                            <span>{{ tr('Liên kết & Mã giới thiệu của bạn', 'Your Referral Link & Code') }}</span>
                        </div>
                    </div>
                    <div class="af-card-body">
                        <p class="af-intro-text">
                            {{ tr('Nhận ngay', 'Earn') }}
                            <strong class="af-highlight-green">{{ firstPercentDisplay }}%</strong>
                            {{ tr('cho lần nạp đầu tiên và', 'on the first deposit and') }}
                            <strong class="af-highlight-blue">{{ regularPercentDisplay }}%</strong>
                            {{ tr('cho mọi lần nạp tiếp theo từ thành viên bạn giới thiệu.', 'on every subsequent deposit from your referrals.') }}
                        </p>

                        <div class="af-copy-group">
                            <label>{{ tr('Link giới thiệu', 'Referral Link') }}</label>
                            <div class="af-copy-row">
                                <a-input :value="referralLink" readonly size="large" class="af-readonly-input" />
                                <a-button
                                    type="primary"
                                    size="large"
                                    @click="copyText(referralLink, tr('link giới thiệu', 'referral link'))"
                                >
                                    <CopyOutlined /> {{ tr('Sao chép', 'Copy') }}
                                </a-button>
                            </div>
                        </div>

                        <div class="af-copy-group">
                            <label>{{ tr('Mã giới thiệu', 'Referral Code') }}</label>
                            <div class="af-copy-row">
                                <a-input :value="user?.referral_code" readonly size="large" class="af-readonly-input code" />
                                <a-button
                                    size="large"
                                    @click="copyText(user?.referral_code, tr('mã giới thiệu', 'referral code'))"
                                >
                                    <CopyOutlined /> {{ tr('Sao chép', 'Copy') }}
                                </a-button>
                            </div>
                        </div>

                        <!-- 3 Steps Mini Guide -->
                        <div class="af-steps">
                            <div class="af-step">
                                <div class="af-step-num">1</div>
                                <div>
                                    <strong>{{ tr('Chia sẻ link', 'Share Link') }}</strong>
                                    <span>{{ tr('Gửi link hoặc mã cho bạn bè', 'Send your link or code to friends') }}</span>
                                </div>
                            </div>
                            <div class="af-step">
                                <div class="af-step-num">2</div>
                                <div>
                                    <strong>{{ tr('Đăng ký & Nạp tiền', 'Sign Up & Deposit') }}</strong>
                                    <span>{{ tr('Bạn bè tạo tài khoản và nạp ví', 'Friends register & top up balance') }}</span>
                                </div>
                            </div>
                            <div class="af-step">
                                <div class="af-step-num">3</div>
                                <div>
                                    <strong>{{ tr('Nhận hoa hồng', 'Earn Rewards') }}</strong>
                                    <span>{{ tr('Tự động cộng tiền & rút dễ dàng', 'Auto-credited & easy withdrawal') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Policy Card -->
                <div class="af-card">
                    <div class="af-card-head">
                        <div class="af-card-title">
                            <DollarOutlined class="af-title-ico green" />
                            <span>{{ tr('Chính sách hoa hồng', 'Commission Policy') }}</span>
                        </div>
                    </div>
                    <div class="af-card-body">
                        <div class="af-policy-list">
                            <div class="af-policy-row">
                                <span>{{ tr('Hoa hồng nạp lần đầu', 'First deposit commission') }}</span>
                                <strong class="af-policy-val green">{{ firstPercentDisplay }}%</strong>
                            </div>
                            <div class="af-policy-row">
                                <span>{{ tr('Hoa hồng các lần nạp sau', 'Recurring deposit commission') }}</span>
                                <strong class="af-policy-val blue">{{ regularPercentDisplay }}%</strong>
                            </div>
                            <div class="af-policy-row">
                                <span>{{ tr('Thưởng tối đa nạp đầu', 'Max first deposit bonus') }}</span>
                                <strong class="af-policy-val">{{ firstDepositMaxFormatted }}₫</strong>
                            </div>
                            <div class="af-policy-row">
                                <span>{{ tr('Hạn mức rút tối thiểu', 'Minimum withdrawal') }}</span>
                                <strong class="af-policy-val">{{ formatMoney(config?.min_withdraw_amount) }}</strong>
                            </div>
                        </div>

                        <a-alert
                            v-if="config?.note"
                            type="info"
                            show-icon
                            class="af-note-alert"
                            :message="config.note"
                        />
                    </div>
                </div>
            </section>

            <!-- TAB 2: REFERRALS -->
            <section v-else-if="activeTab === 'referrals'" class="af-card">
                <div class="af-card-head between">
                    <div class="af-card-title">
                        <TeamOutlined class="af-title-ico purple" />
                        <span>{{ tr('Danh sách người giới thiệu', 'Referred Members') }}</span>
                    </div>
                    <a-input
                        v-model:value="referralSearch"
                        allow-clear
                        :placeholder="tr('Tìm theo username, email...', 'Search username, email...')"
                        class="af-search-input"
                    >
                        <template #prefix><SearchOutlined class="af-muted-ico" /></template>
                    </a-input>
                </div>
                <div class="af-table-wrap">
                    <a-table
                        :data-source="filteredReferrals"
                        :pagination="false"
                        row-key="id"
                        :scroll="{ x: 720 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="af-empty">
                                <a-empty :description="tr('Chưa có thành viên nào được giới thiệu', 'No referred members yet')" />
                            </div>
                        </template>
                        <a-table-column :title="tr('Thành viên', 'Member')" key="member">
                            <template #default="{ record }">
                                <div class="af-member-cell">
                                    <div class="af-avatar">
                                        {{ (record.username || record.name || 'U')[0].toUpperCase() }}
                                    </div>
                                    <div class="af-member-info">
                                        <strong>{{ record.username || record.name }}</strong>
                                        <span>{{ record.email || '-' }}</span>
                                    </div>
                                </div>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Tổng hoa hồng', 'Total Commission')" key="commission" align="right">
                            <template #default="{ record }">
                                <strong class="af-money-green">{{ formatMoney(record.total_commission) }}</strong>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Số giao dịch', 'Transactions')" key="count" align="center" width="140">
                            <template #default="{ record }">
                                <span class="af-count-pill">{{ record.commission_count || 0 }}</span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Ngày tham gia', 'Joined Date')" data-index="created_at" align="right" width="150" />
                    </a-table>
                </div>
            </section>

            <!-- TAB 3: COMMISSIONS -->
            <section v-else-if="activeTab === 'commissions'" class="af-card">
                <div class="af-card-head">
                    <div class="af-card-title">
                        <HistoryOutlined class="af-title-ico blue" />
                        <span>{{ tr('Lịch sử nhận hoa hồng', 'Commission History') }}</span>
                    </div>
                </div>
                <div class="af-table-wrap">
                    <a-table
                        :data-source="commissions?.data || []"
                        :pagination="false"
                        row-key="id"
                        :scroll="{ x: 760 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="af-empty">
                                <a-empty :description="tr('Chưa có lịch sử hoa hồng', 'No commission history yet')" />
                            </div>
                        </template>
                        <a-table-column :title="tr('Mã', 'ID')" data-index="id" width="95">
                            <template #default="{ text }">
                                <span class="af-id-badge">#{{ text }}</span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Thành viên', 'Member')" data-index="member" />
                        <a-table-column :title="tr('Loại', 'Type')" key="type" width="160">
                            <template #default="{ record }">
                                <span class="af-badge" :class="commissionTypeMeta(record.type).tone">
                                    {{ commissionTypeMeta(record.type).label }}
                                </span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Hoa hồng', 'Commission')" key="amount" align="right" width="160">
                            <template #default="{ record }">
                                <span class="af-amount-pill">+{{ formatMoney(record.amount) }}</span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Thời gian', 'Time')" key="time" align="right" width="145">
                            <template #default="{ record }">
                                <a-tooltip :title="record.created_at">
                                    <span class="af-time-inline">{{ formatShortDateTime(record.created_at) }}</span>
                                </a-tooltip>
                            </template>
                        </a-table-column>
                    </a-table>
                </div>
                <div class="af-pagination-wrap">
                    <AntPagination
                        :links="commissions?.links"
                        :from="commissions?.from"
                        :to="commissions?.to"
                        :total="commissions?.total"
                        :current-page="commissions?.current_page"
                        :per-page="commissions?.per_page"
                    />
                </div>
            </section>

            <!-- TAB 4: WITHDRAW -->
            <section v-else class="af-withdraw-grid">
                <!-- Withdraw Form -->
                <div class="af-card">
                    <div class="af-card-head">
                        <div class="af-card-title">
                            <WalletOutlined class="af-title-ico green" />
                            <span>{{ tr('Tạo yêu cầu rút tiền', 'Request Withdrawal') }}</span>
                        </div>
                    </div>
                    <div class="af-card-body">
                        <div class="af-balance-banner">
                            <div>
                                <small>{{ tr('Số dư khả dụng', 'Available Balance') }}</small>
                                <strong>{{ formatMoney(affiliateBalance) }}</strong>
                            </div>
                            <button
                                v-if="Number(affiliateBalance) > 0"
                                type="button"
                                class="af-max-btn"
                                @click="fillMaxWithdraw"
                            >
                                {{ tr('Rút tối đa', 'Max') }}
                            </button>
                        </div>

                        <a-form layout="vertical" @finish="submitWithdraw">
                            <a-form-item :label="tr('Phương thức nhận tiền', 'Withdrawal Method')">
                                <a-radio-group v-model:value="withdrawForm.type" button-style="solid" class="af-radio-full">
                                    <a-radio-button value="1">{{ tr('Cộng số dư ví', 'Add to Wallet') }}</a-radio-button>
                                    <a-radio-button value="2">{{ tr('Rút ngân hàng', 'Bank Transfer') }}</a-radio-button>
                                </a-radio-group>
                            </a-form-item>

                            <a-form-item :label="tr('Số tiền rút (VNĐ)', 'Withdrawal Amount (VND)')">
                                <a-input-number
                                    v-model:value="withdrawForm.amount"
                                    :min="Number(config?.min_withdraw_amount || 0)"
                                    :max="Number(affiliateBalance || 0)"
                                    :precision="0"
                                    size="large"
                                    style="width: 100%"
                                    :placeholder="tr('Nhập số tiền muốn rút...', 'Enter amount...')"
                                />
                                <div class="af-field-hint">
                                    {{ tr('Tối thiểu:', 'Minimum:') }}
                                    <strong>{{ formatMoney(config?.min_withdraw_amount) }}</strong>
                                </div>
                            </a-form-item>

                            <template v-if="withdrawForm.type === '2'">
                                <a-form-item :label="tr('Ngân hàng', 'Bank Name')">
                                    <a-select
                                        v-model:value="withdrawForm.bank_name"
                                        size="large"
                                        :placeholder="tr('Chọn ngân hàng...', 'Select bank...')"
                                        :options="(config?.withdraw_methods || []).map((v) => ({ value: v, label: v }))"
                                    />
                                </a-form-item>
                                <a-form-item :label="tr('Số tài khoản', 'Account Number')">
                                    <a-input
                                        v-model:value="withdrawForm.account_number"
                                        size="large"
                                        :placeholder="tr('Nhập số tài khoản...', 'Enter account number...')"
                                    />
                                </a-form-item>
                                <a-form-item :label="tr('Tên chủ tài khoản', 'Account Holder Name')">
                                    <a-input
                                        v-model:value="withdrawForm.account_name"
                                        size="large"
                                        :placeholder="tr('Nhập họ tên in hoa...', 'Enter full name...')"
                                    />
                                </a-form-item>
                            </template>

                            <a-form-item :label="tr('Ghi chú (tùy chọn)', 'Note (optional)')">
                                <a-textarea
                                    v-model:value="withdrawForm.note"
                                    :rows="2"
                                    :placeholder="tr('Nhập ghi chú thêm nếu cần...', 'Optional note...')"
                                />
                            </a-form-item>

                            <a-button type="primary" html-type="submit" block size="large" :loading="withdrawing">
                                <CheckCircleOutlined /> {{ tr('Xác nhận rút hoa hồng', 'Submit Withdrawal') }}
                            </a-button>
                        </a-form>
                    </div>
                </div>

                <!-- Withdrawal History -->
                <div class="af-card">
                    <div class="af-card-head">
                        <div class="af-card-title">
                            <BankOutlined class="af-title-ico blue" />
                            <span>{{ tr('Lịch sử rút hoa hồng', 'Withdrawal History') }}</span>
                        </div>
                    </div>
                    <div class="af-table-wrap">
                        <a-table
                            :data-source="withdrawals?.data || []"
                            :pagination="false"
                            row-key="id"
                            :scroll="{ x: 700 }"
                            size="middle"
                        >
                            <template #emptyText>
                                <div class="af-empty">
                                    <a-empty :description="tr('Chưa có yêu cầu rút tiền nào', 'No withdrawal requests yet')" />
                                </div>
                            </template>
                            <a-table-column :title="tr('Mã GD', 'TX ID')" data-index="transaction_id" width="130">
                                <template #default="{ text }">
                                    <span class="af-id-badge">{{ text || '-' }}</span>
                                </template>
                            </a-table-column>
                            <a-table-column :title="tr('Phương thức', 'Method')" key="type">
                                <template #default="{ record }">
                                    <div class="af-method-cell">
                                        <strong>
                                            {{ record.type === 'balance' ? tr('Cộng số dư ví', 'Wallet Balance') : (record.bank_name || '-') }}
                                        </strong>
                                        <span v-if="record.type !== 'balance' && record.account_number">
                                            {{ record.account_number }} • {{ record.account_name }}
                                        </span>
                                    </div>
                                </template>
                            </a-table-column>
                            <a-table-column :title="tr('Số tiền', 'Amount')" key="amount" align="right" width="140">
                                <template #default="{ record }">
                                    <strong class="af-money-dark">{{ formatMoney(record.amount) }}</strong>
                                </template>
                            </a-table-column>
                            <a-table-column :title="tr('Trạng thái', 'Status')" key="status" align="center" width="125">
                                <template #default="{ record }">
                                    <a-tooltip :title="record.reason || ''">
                                        <span class="af-badge" :class="statusMeta(record.status, record.status_text).tone">
                                            {{ statusMeta(record.status, record.status_text).label }}
                                        </span>
                                    </a-tooltip>
                                </template>
                            </a-table-column>
                            <a-table-column :title="tr('Thời gian', 'Time')" key="time" align="right" width="135">
                                <template #default="{ record }">
                                    <a-tooltip :title="record.created_at">
                                        <span class="af-time-inline">{{ formatShortDateTime(record.created_at) }}</span>
                                    </a-tooltip>
                                </template>
                            </a-table-column>
                        </a-table>
                    </div>
                    <div class="af-pagination-wrap">
                        <AntPagination
                            :links="withdrawals?.links"
                            :from="withdrawals?.from"
                            :to="withdrawals?.to"
                            :total="withdrawals?.total"
                            :current-page="withdrawals?.current_page"
                            :per-page="withdrawals?.per_page"
                        />
                    </div>
                </div>
            </section>
        </main>
    </AppShell>
</template>

<style scoped>
.af-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 36px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.af-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.af-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.af-header-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 22px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.af-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.af-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.af-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.af-rate-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #059669;
    font-size: 13px;
}
.af-rate-pill strong {
    font-weight: 800;
}
.af-withdraw-cta {
    border-radius: 10px;
    font-weight: 600;
}

/* 4 Stat Cards */
.af-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
.af-stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    background: #ffffff;
    border: 1.5px solid #e8edf5;
    border-radius: 14px;
    transition: all 0.18s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.af-stat-card.clickable {
    cursor: pointer;
}
.af-stat-card.clickable:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.07);
    border-color: #cbd5e1;
}
.af-stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}
.af-stat-icon.blue { color: #2563eb; background: #eff6ff; }
.af-stat-icon.purple { color: #7c3aed; background: #f5f3ff; }
.af-stat-icon.green { color: #16a34a; background: #ecfdf5; }
.af-stat-icon.amber { color: #d97706; background: #fffbeb; }

.af-stat-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.af-stat-label {
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
}
.af-stat-value {
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.af-stat-sub {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 2px;
}

/* Tabs Bar */
.af-tabs-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    padding: 8px;
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 14px;
    margin-bottom: 18px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
}
.af-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    border: none;
    border-radius: 10px;
    background: transparent;
    color: #475569;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.16s ease;
}
.af-tab-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.af-tab-btn.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
}
.af-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.08);
    color: inherit;
}
.af-tab-btn.active .af-tab-count {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

/* Cards */
.af-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.af-card-head {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.af-card-head.between {
    justify-content: space-between;
}
.af-card-title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 750;
    color: #0f172a;
}
.af-title-ico {
    font-size: 17px;
}
.af-title-ico.blue { color: #2563eb; }
.af-title-ico.green { color: #16a34a; }
.af-title-ico.purple { color: #7c3aed; }
.af-card-body {
    padding: 20px;
}

/* Overview Grid */
.af-overview-grid {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 18px;
    align-items: start;
}
.af-intro-text {
    margin: 0 0 16px;
    font-size: 13.5px;
    color: #475569;
    line-height: 1.65;
}
.af-highlight-green { color: #059669; }
.af-highlight-blue { color: #2563eb; }

.af-copy-group {
    margin-bottom: 14px;
}
.af-copy-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.af-copy-row {
    display: flex;
    gap: 8px;
}
.af-readonly-input {
    background: #f8fafc;
    font-weight: 500;
}
.af-readonly-input.code :deep(input) {
    font-weight: 800;
    letter-spacing: 0.06em;
    color: #2563eb;
}

/* 3 Steps */
.af-steps {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px dashed #e2e8f0;
}
.af-step {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
}
.af-step-num {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    background: #2563eb;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.af-step strong {
    display: block;
    font-size: 12.5px;
    color: #0f172a;
}
.af-step span {
    display: block;
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
    line-height: 1.4;
}

/* Policy */
.af-policy-list {
    display: flex;
    flex-direction: column;
}
.af-policy-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13.5px;
    color: #475569;
}
.af-policy-row:last-child {
    border-bottom: none;
}
.af-policy-val {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.af-policy-val.green { color: #059669; }
.af-policy-val.blue { color: #2563eb; }
.af-note-alert {
    margin-top: 14px;
    border-radius: 10px;
}

/* Tables */
.af-search-input {
    width: 250px;
}
.af-muted-ico {
    color: #94a3b8;
}
.af-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.af-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.af-table-wrap :deep(.ant-table-tbody > tr:hover > td) {
    background: #f8fbff !important;
}

.af-member-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}
.af-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.af-member-info {
    display: flex;
    flex-direction: column;
}
.af-member-info strong {
    font-size: 13.5px;
    color: #0f172a;
}
.af-member-info span {
    font-size: 12px;
    color: #64748b;
}

.af-count-pill {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #334155;
    font-weight: 700;
    font-size: 12px;
}
.af-id-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 6px;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.af-money-green {
    color: #059669;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.af-money-dark {
    color: #0f172a;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.af-amount-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 8px;
    background: #ecfdf5;
    color: #059669;
    font-weight: 800;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
}
.af-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.af-badge.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.af-badge.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.af-badge.danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.af-badge.primary { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
.af-badge.info { background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd; }
.af-badge.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

.af-time-inline {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.af-method-cell {
    display: flex;
    flex-direction: column;
}
.af-method-cell strong {
    font-size: 13px;
    color: #0f172a;
}
.af-method-cell span {
    font-size: 12px;
    color: #64748b;
}

.af-empty {
    padding: 36px 0;
}
.af-pagination-wrap {
    padding: 14px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* Withdraw Grid */
.af-withdraw-grid {
    display: grid;
    grid-template-columns: minmax(320px, 0.85fr) minmax(0, 1.45fr);
    gap: 18px;
    align-items: start;
}
.af-balance-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    background: linear-gradient(135deg, #eff6ff, #eef2ff);
    border: 1px solid #bfdbfe;
    margin-bottom: 18px;
}
.af-balance-banner small {
    display: block;
    font-size: 12px;
    color: #475569;
}
.af-balance-banner strong {
    display: block;
    font-size: 20px;
    font-weight: 800;
    color: #1d4ed8;
    font-variant-numeric: tabular-nums;
}
.af-max-btn {
    padding: 5px 12px;
    border-radius: 8px;
    border: 1px solid #93c5fd;
    background: #ffffff;
    color: #2563eb;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.af-max-btn:hover {
    background: #2563eb;
    color: #ffffff;
}
.af-radio-full {
    display: flex;
    width: 100%;
}
.af-radio-full :deep(.ant-radio-button-wrapper) {
    flex: 1;
    text-align: center;
}
.af-field-hint {
    margin-top: 5px;
    font-size: 12px;
    color: #64748b;
}

/* Responsive */
@media (max-width: 1150px) {
    .af-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .af-overview-grid,
    .af-withdraw-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 700px) {
    .af-page {
        padding: 14px 12px 24px;
    }
    .af-stats-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .af-steps {
        grid-template-columns: 1fr;
    }
    .af-search-input {
        width: 100%;
    }
}
</style>
