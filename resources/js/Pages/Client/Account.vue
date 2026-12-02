<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { message, Modal } from 'ant-design-vue';
import {
    CameraOutlined,
    CheckCircleOutlined,
    ClockCircleOutlined,
    CopyOutlined,
    DeleteOutlined,
    DesktopOutlined,
    EnvironmentOutlined,
    HistoryOutlined,
    KeyOutlined,
    LockOutlined,
    MailOutlined,
    PlusOutlined,
    QrcodeOutlined,
    SafetyCertificateOutlined,
    SaveOutlined,
    ScanOutlined,
    SendOutlined,
    UserOutlined,
    WalletOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';
import { i18n } from '../../i18n';

const props = defineProps({
    user: { type: Object, required: true },
    activities: { type: Array, default: () => [] },
    paymentPinRequired: { type: Boolean, default: true },
    hasPaymentPin: { type: Boolean, default: false },
    passkeys: { type: Array, default: () => [] },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const initialTab = () => {
    if (typeof window === 'undefined') return 'profile';
    const tab = new URLSearchParams(window.location.search).get('tab');
    return ['profile', 'security', 'passkeys', 'activity'].includes(tab) ? tab : 'profile';
};

const activeTab = ref(initialTab());
const avatarInput = ref(null);
const avatarUrl = ref(props.user.avatar || '/images/avt.png');

const savingInfo = ref(false);
const savingPasskey = ref(false);
const passkeyModalOpen = ref(false);
const newPasskeyName = ref('');
const passkeyItems = ref([...props.passkeys]);
const resendingEmail = ref(false);
const savingPassword = ref(false);
const savingPin = ref(false);
const savingTwoFactor = ref(false);

const twoFactorEnabled = ref(Boolean(props.user.two_factor_enabled));
const twoFactorSetup = reactive({ secret: '', url: '', code: '' });
const disableCode = ref('');
const telegramLinked = ref(Boolean(props.user.telegram_chat_id));
const telegramUsername = ref(props.user.telegram_username || '');
const telegramCode = ref('');
const telegramLoading = ref(false);
const twoFactorMethod = ref(props.user.two_factor_method || 'authenticator');

const info = reactive({
    name: props.user.name || '',
    email: props.user.email || '',
    phone: props.user.phone || '',
    birthday: props.user.birthday ? String(props.user.birthday).slice(0, 10) : '',
});

const password = reactive({ current_password: '', new_password: '', confirm_password: '' });
const pin = reactive({ current_pin: '', new_pin: '', confirm_pin: '' });
const hasPin = ref(props.hasPaymentPin);

const initials = computed(() => (props.user.name || props.user.username || 'U').slice(0, 1).toUpperCase());
const emailVerified = computed(() => Boolean(props.user.email_verified_at));
const formattedBalance = computed(() => `${new Intl.NumberFormat('vi-VN').format(Number(props.user.balance || 0))}₫`);
const qrImage = computed(() =>
    twoFactorSetup.url
        ? `https://api.qrserver.com/v1/create-qr-code/?data=${encodeURIComponent(twoFactorSetup.url)}&size=210x210&ecc=M`
        : '',
);

const tabs = computed(() => [
    { key: 'profile', label: tr('Thông tin cá nhân', 'Profile'), icon: UserOutlined },
    { key: 'security', label: tr('Bảo mật & 2FA', 'Security & 2FA'), icon: SafetyCertificateOutlined },
    { key: 'passkeys', label: tr('Khóa truy cập', 'Passkeys'), icon: ScanOutlined, count: passkeyItems.value.length },
    { key: 'activity', label: tr('Lịch sử hoạt động', 'Activity Log'), icon: HistoryOutlined, count: props.activities?.length || 0 },
]);

const formatShortDateTime = (raw) => {
    if (!raw) return '-';
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return String(raw);
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getHours())}:${pad(d.getMinutes())} ${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${String(d.getFullYear()).slice(-2)}`;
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

const errorText = (error) => {
    const errors = error.response?.data?.errors;
    const first = errors && Object.values(errors)[0];
    return (Array.isArray(first) ? first[0] : first) || error.response?.data?.message || tr('Có lỗi xảy ra, vui lòng thử lại.', 'Something went wrong, please try again.');
};

const post = async (url, data, loading) => {
    loading.value = true;
    try {
        const response = await window.axios.post(url, data);
        message.success(response.data?.message || tr('Cập nhật thành công!', 'Updated successfully!'));
        return response.data;
    } catch (error) {
        message.error(errorText(error));
        throw error;
    } finally {
        loading.value = false;
    }
};

const saveInfo = async () => {
    if (!info.name.trim()) return message.warning(tr('Vui lòng nhập họ tên.', 'Please enter your name.'));
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(info.email)) return message.warning(tr('Email không hợp lệ.', 'Invalid email address.'));
    if (info.phone && !/^\d{10,11}$/.test(info.phone)) return message.warning(tr('Số điện thoại phải gồm 10-11 chữ số.', 'Phone must be 10-11 digits.'));
    try {
        await post('/client/account/update-info', { ...info }, savingInfo);
        router.reload({ only: ['user'], preserveScroll: true });
    } catch {}
};

const uploadAvatar = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) return message.error(tr('Ảnh đại diện tối đa 2MB.', 'Max avatar size is 2MB.'));
    const preview = URL.createObjectURL(file);
    avatarUrl.value = preview;
    const body = new FormData();
    body.append('avatar', file);
    const hide = message.loading(tr('Đang tải ảnh lên...', 'Uploading avatar...'), 0);
    try {
        const { data } = await window.axios.post('/client/account/update-avatar', body, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        avatarUrl.value = data.avatar;
        message.success(data.message || tr('Cập nhật ảnh đại diện thành công!', 'Avatar updated!'));
    } catch (error) {
        avatarUrl.value = props.user.avatar || '/images/avt.png';
        message.error(errorText(error));
    } finally {
        hide();
        event.target.value = '';
    }
};

const resendVerification = async () => {
    resendingEmail.value = true;
    try {
        const { data } = await window.axios.post('/email/verification-notification');
        message.success(data?.message || tr('Đã gửi lại email xác thực!', 'Verification email sent!'));
    } catch (error) {
        message.error(errorText(error));
    } finally {
        resendingEmail.value = false;
    }
};

const changePassword = async () => {
    if (!password.current_password) {
        return message.warning(tr('Vui lòng nhập mật khẩu hiện tại.', 'Please enter your current password.'));
    }
    if (!password.new_password) {
        return message.warning(tr('Vui lòng nhập mật khẩu mới.', 'Please enter a new password.'));
    }
    if (password.new_password !== password.confirm_password) {
        return message.warning(tr('Mật khẩu xác nhận không khớp.', 'Password confirmation does not match.'));
    }
    try {
        await post('/client/account/change-password', { ...password }, savingPassword);
        password.current_password = '';
        password.new_password = '';
        password.confirm_password = '';
    } catch {}
};

const savePin = async () => {
    if (hasPin.value && !pin.current_pin) {
        return message.warning(tr('Vui lòng nhập mã PIN hiện tại.', 'Please enter your current PIN.'));
    }
    if (!/^\d{6}$/.test(pin.new_pin || '')) {
        return message.warning(tr('Mã PIN mới phải gồm đúng 6 chữ số.', 'New PIN must be exactly 6 digits.'));
    }
    if (pin.new_pin !== pin.confirm_pin) {
        return message.warning(tr('Mã PIN xác nhận không khớp.', 'PIN confirmation does not match.'));
    }
    try {
        await post('/client/account/set-payment-pin', { ...pin }, savingPin);
        pin.current_pin = '';
        pin.new_pin = '';
        pin.confirm_pin = '';
        hasPin.value = true;
    } catch {}
};

const generateTwoFactor = async () => {
    savingTwoFactor.value = true;
    try {
        const { data } = await window.axios.post('/client/account/generate-2fa');
        twoFactorSetup.secret = data.secret;
        twoFactorSetup.url = data.qr_code_url;
        message.success(tr('Đã tạo mã QR 2FA!', '2FA QR code generated!'));
    } catch (error) {
        message.error(errorText(error));
    } finally {
        savingTwoFactor.value = false;
    }
};

const enableTwoFactor = async () => {
    try {
        await post(
            '/client/account/enable-2fa',
            { twofactor_method: 'googleAuthenticator', authentication_code: twoFactorSetup.code },
            savingTwoFactor,
        );
        twoFactorEnabled.value = true;
        twoFactorMethod.value = 'authenticator';
        twoFactorSetup.code = '';
    } catch {}
};

const disableTwoFactor = async () => {
    try {
        await post('/client/account/disable-2fa', { authentication_code: disableCode.value }, savingTwoFactor);
        twoFactorEnabled.value = false;
        disableCode.value = '';
    } catch {}
};

const startTelegramLink = async () => {
    telegramLoading.value = true;
    try {
        const { data } = await window.axios.post('/client/account/telegram/link');
        window.open(data.url, '_blank', 'noopener');
        message.info(tr('Vui lòng xác nhận liên kết trên Telegram bot...', 'Please confirm linking in Telegram bot...'));
        const timer = window.setInterval(async () => {
            const { data: status } = await window.axios.get('/client/account/telegram/status');
            if (status.linked) {
                window.clearInterval(timer);
                telegramLinked.value = true;
                telegramUsername.value = status.username || '';
                telegramLoading.value = false;
                message.success(tr('Liên kết Telegram thành công!', 'Telegram linked successfully!'));
            }
        }, 2000);
        window.setTimeout(() => {
            window.clearInterval(timer);
            telegramLoading.value = false;
        }, 120000);
    } catch (error) {
        telegramLoading.value = false;
        message.error(errorText(error));
    }
};

const sendTelegramCode = async () => {
    try {
        await post('/client/account/telegram/send-otp', {}, telegramLoading);
    } catch {}
};

const enableTelegramTwoFactor = async () => {
    try {
        await post(
            '/client/account/enable-2fa',
            { twofactor_method: 'telegram', authentication_code: telegramCode.value },
            telegramLoading,
        );
        twoFactorEnabled.value = true;
        twoFactorMethod.value = 'telegram';
        telegramCode.value = '';
    } catch {}
};

const unlinkTelegram = async () => {
    try {
        await post('/client/account/telegram/unlink', {}, telegramLoading);
        telegramLinked.value = false;
        telegramUsername.value = '';
    } catch {}
};

const decodeBase64Url = (value) => {
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const binary = atob(normalized + '='.repeat((4 - (normalized.length % 4)) % 4));
    return Uint8Array.from(binary, (char) => char.charCodeAt(0));
};

const encodeBase64Url = (buffer) => {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    bytes.forEach((byte) => (binary += String.fromCharCode(byte)));
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
};

const passkeyError = (error) =>
    error.response?.data?.message || error.message || tr('Thao tác Passkey thất bại.', 'Passkey operation failed.');

const openPasskeyModal = () => {
    newPasskeyName.value = `Passkey ${passkeyItems.value.length + 1}`;
    passkeyModalOpen.value = true;
};

const addPasskey = async () => {
    if (!window.PublicKeyCredential || !navigator.credentials?.create) {
        return message.error(tr('Trình duyệt không hỗ trợ Passkey.', 'Passkeys are not supported on this browser.'));
    }
    const name = newPasskeyName.value.trim();
    if (!name) return message.warning(tr('Vui lòng nhập tên khóa truy cập.', 'Please enter a passkey name.'));
    savingPasskey.value = true;
    try {
        const { data: options } = await window.axios.post('/client/account/passkeys/options', { name });
        const publicKey = options.publicKey;
        publicKey.challenge = decodeBase64Url(publicKey.challenge);
        publicKey.user.id = decodeBase64Url(publicKey.user.id);
        (publicKey.excludeCredentials || []).forEach((item) => {
            item.id = decodeBase64Url(item.id);
        });
        const credential = await navigator.credentials.create({ publicKey });
        await window.axios.post('/client/account/passkeys', {
            clientDataJSON: encodeBase64Url(credential.response.clientDataJSON),
            attestationObject: encodeBase64Url(credential.response.attestationObject),
        });
        const { data: refreshed } = await window.axios.get('/client/account/passkeys/list');
        passkeyItems.value = refreshed.passkeys || [];
        passkeyModalOpen.value = false;
        message.success(tr('Đã thêm khóa truy cập thành công!', 'Passkey added successfully!'));
    } catch (error) {
        message.error(passkeyError(error));
    } finally {
        savingPasskey.value = false;
    }
};

const removePasskey = (item) => {
    Modal.confirm({
        title: tr(`Xóa khóa "${item.name}"?`, `Remove passkey "${item.name}"?`),
        content: tr('Bạn sẽ không thể đăng nhập bằng khóa này nữa.', 'You will no longer be able to sign in with this passkey.'),
        okText: tr('Xóa khóa', 'Remove'),
        okType: 'danger',
        cancelText: tr('Hủy', 'Cancel'),
        async onOk() {
            try {
                await window.axios.delete(`/client/account/passkeys/${item.id}`);
                passkeyItems.value = passkeyItems.value.filter((key) => key.id !== item.id);
                message.success(tr('Đã xóa khóa truy cập.', 'Passkey removed.'));
            } catch (error) {
                message.error(passkeyError(error));
            }
        },
    });
};

const activityTitle = (item) => item.title || item.description || item.action || tr('Hoạt động tài khoản', 'Account activity');
</script>

<template>
    <Head :title="tr('Quản lý tài khoản', 'Account Settings')" />
    <AppShell>
        <main class="ac-page">
            <!-- Profile Summary Banner -->
            <section class="ac-profile-banner">
                <div class="ac-profile-left">
                    <div class="ac-avatar-wrap" @click="avatarInput?.click()">
                        <img
                            v-if="avatarUrl"
                            :src="avatarUrl"
                            :alt="user.name"
                            class="ac-avatar-img"
                            @error="avatarUrl = ''"
                        />
                        <div v-else class="ac-avatar-fallback">{{ initials }}</div>
                        <div class="ac-avatar-overlay">
                            <CameraOutlined />
                        </div>
                        <input
                            ref="avatarInput"
                            type="file"
                            accept="image/*"
                            class="ac-hidden-input"
                            @change="uploadAvatar"
                        />
                    </div>
                    <div class="ac-identity">
                        <div class="ac-name-row">
                            <h1>{{ user.name || user.username }}</h1>
                            <span v-if="emailVerified" class="ac-pill success">
                                <CheckCircleOutlined /> {{ tr('Đã xác thực', 'Verified') }}
                            </span>
                            <span v-else class="ac-pill warning">
                                {{ tr('Chưa xác thực Email', 'Unverified Email') }}
                            </span>
                        </div>
                        <p class="ac-handle">@{{ user.username }} • {{ user.email }}</p>
                        <div class="ac-security-pills">
                            <span class="ac-mini-pill" :class="twoFactorEnabled ? 'on' : 'off'">
                                <SafetyCertificateOutlined /> 2FA: {{ twoFactorEnabled ? tr('Đang bật', 'ON') : tr('Chưa bật', 'OFF') }}
                            </span>
                            <span class="ac-mini-pill" :class="hasPin ? 'on' : 'off'">
                                <KeyOutlined /> PIN: {{ hasPin ? tr('Đã đặt', 'Set') : tr('Chưa đặt', 'Not set') }}
                            </span>
                            <span class="ac-mini-pill" :class="passkeyItems.length ? 'on' : 'off'">
                                <ScanOutlined /> Passkeys: {{ passkeyItems.length }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="ac-profile-right">
                    <div class="ac-balance-box">
                        <small>{{ tr('Số dư hiện tại', 'Current Balance') }}</small>
                        <strong>{{ formattedBalance }}</strong>
                    </div>
                    <Link href="/client/deposit" class="ant-btn ant-btn-primary ac-deposit-btn">
                        <WalletOutlined />
                        <span>{{ tr('Nạp tiền', 'Deposit') }}</span>
                    </Link>
                </div>
            </section>

            <!-- Navigation Tabs -->
            <section class="ac-tabs-bar">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="ac-tab-btn"
                    :class="{ active: activeTab === tab.key }"
                    @click="activeTab = tab.key"
                >
                    <component :is="tab.icon" />
                    <span>{{ tab.label }}</span>
                    <span v-if="tab.count !== undefined" class="ac-tab-count">{{ tab.count }}</span>
                </button>
            </section>

            <!-- TAB 1: PROFILE -->
            <section v-if="activeTab === 'profile'" class="ac-grid-2">
                <div class="ac-card">
                    <div class="ac-card-head">
                        <div class="ac-card-title">
                            <UserOutlined class="ac-ico blue" />
                            <span>{{ tr('Thông tin cá nhân', 'Personal Information') }}</span>
                        </div>
                    </div>
                    <div class="ac-card-body">
                        <a-form :model="info" layout="vertical" @submit.prevent="saveInfo">
                            <div class="ac-form-grid">
                                <a-form-item :label="tr('Họ và tên', 'Full Name')">
                                    <a-input v-model:value="info.name" size="large" :placeholder="tr('Nhập họ tên...', 'Enter full name...')" />
                                </a-form-item>
                                <a-form-item :label="tr('Tên đăng nhập', 'Username')">
                                    <a-input :value="user.username" size="large" disabled />
                                </a-form-item>
                                <a-form-item label="Email">
                                    <a-input v-model:value="info.email" size="large" type="email" />
                                </a-form-item>
                                <a-form-item :label="tr('Số điện thoại', 'Phone Number')">
                                    <a-input v-model:value="info.phone" size="large" :placeholder="tr('Nhập số điện thoại...', 'Enter phone...')" />
                                </a-form-item>
                                <a-form-item :label="tr('Ngày sinh', 'Birthday')">
                                    <a-input v-model:value="info.birthday" size="large" type="date" />
                                </a-form-item>
                            </div>

                            <div class="ac-form-actions">
                                <a-button type="primary" html-type="button" size="large" :loading="savingInfo" @click="saveInfo">
                                    <SaveOutlined /> {{ tr('Lưu thay đổi', 'Save Changes') }}
                                </a-button>
                            </div>
                        </a-form>
                    </div>
                </div>

                <div class="ac-side-stack">
                    <!-- Email Verification Card -->
                    <div class="ac-card">
                        <div class="ac-card-head">
                            <div class="ac-card-title">
                                <MailOutlined class="ac-ico green" />
                                <span>{{ tr('Trạng thái Email', 'Email Status') }}</span>
                            </div>
                        </div>
                        <div class="ac-card-body">
                            <div v-if="emailVerified" class="ac-status-box success">
                                <CheckCircleOutlined />
                                <div>
                                    <strong>{{ tr('Email đã được xác thực', 'Email Verified') }}</strong>
                                    <span>{{ user.email }}</span>
                                </div>
                            </div>
                            <div v-else class="ac-status-box warning">
                                <MailOutlined />
                                <div>
                                    <strong>{{ tr('Email chưa xác thực', 'Email Not Verified') }}</strong>
                                    <span>{{ tr('Xác thực email để bảo vệ tài khoản tốt hơn.', 'Verify your email to secure your account.') }}</span>
                                </div>
                            </div>
                            <a-button
                                v-if="!emailVerified"
                                block
                                class="mt-3"
                                :loading="resendingEmail"
                                @click="resendVerification"
                            >
                                {{ tr('Gửi lại email xác thực', 'Resend Verification Email') }}
                            </a-button>
                        </div>
                    </div>

                    <!-- Quick Security Checklist -->
                    <div class="ac-card">
                        <div class="ac-card-head">
                            <div class="ac-card-title">
                                <SafetyCertificateOutlined class="ac-ico blue" />
                                <span>{{ tr('Tổng quan bảo mật', 'Security Overview') }}</span>
                            </div>
                        </div>
                        <div class="ac-card-body">
                            <div class="ac-check-list">
                                <div class="ac-check-row">
                                    <span>{{ tr('Xác thực 2 bước (2FA)', 'Two-Factor Auth (2FA)') }}</span>
                                    <span class="ac-pill" :class="twoFactorEnabled ? 'success' : 'neutral'">
                                        {{ twoFactorEnabled ? tr('Đã bật', 'Enabled') : tr('Chưa bật', 'Off') }}
                                    </span>
                                </div>
                                <div class="ac-check-row">
                                    <span>{{ tr('Mã PIN thanh toán', 'Payment PIN') }}</span>
                                    <span class="ac-pill" :class="hasPin ? 'success' : 'warning'">
                                        {{ hasPin ? tr('Đã thiết lập', 'Set') : tr('Chưa đặt', 'Not set') }}
                                    </span>
                                </div>
                                <div class="ac-check-row">
                                    <span>Telegram</span>
                                    <span class="ac-pill" :class="telegramLinked ? 'success' : 'neutral'">
                                        {{ telegramLinked ? (telegramUsername ? `@${telegramUsername}` : tr('Đã liên kết', 'Linked')) : tr('Chưa liên kết', 'Unlinked') }}
                                    </span>
                                </div>
                            </div>
                            <a-button block class="mt-3" @click="activeTab = 'security'">
                                {{ tr('Cài đặt bảo mật ngay →', 'Manage Security →') }}
                            </a-button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 2: SECURITY & 2FA -->
            <section v-else-if="activeTab === 'security'" class="ac-security-layout">
                <!-- Row 1: Password & PIN -->
                <div class="ac-grid-equal">
                    <!-- Change Password -->
                    <div class="ac-card">
                        <div class="ac-card-head">
                            <div class="ac-card-title">
                                <LockOutlined class="ac-ico blue" />
                                <span>{{ tr('Đổi mật khẩu', 'Change Password') }}</span>
                            </div>
                        </div>
                        <div class="ac-card-body">
                            <a-form :model="password" layout="vertical" @submit.prevent="changePassword">
                                <a-form-item :label="tr('Mật khẩu hiện tại', 'Current Password')">
                                    <a-input-password v-model:value="password.current_password" size="large" @pressEnter="changePassword" />
                                </a-form-item>
                                <a-form-item
                                    :label="tr('Mật khẩu mới', 'New Password')"
                                    :extra="tr('Gồm chữ hoa, chữ thường, số và ký tự đặc biệt (@$!%*?&#).', 'Include uppercase, lowercase, number and special character (@$!%*?&#).')"
                                >
                                    <a-input-password v-model:value="password.new_password" size="large" @pressEnter="changePassword" />
                                </a-form-item>
                                <a-form-item :label="tr('Xác nhận mật khẩu mới', 'Confirm New Password')">
                                    <a-input-password v-model:value="password.confirm_password" size="large" @pressEnter="changePassword" />
                                </a-form-item>
                                <a-button type="primary" html-type="button" block size="large" :loading="savingPassword" @click="changePassword">
                                    <LockOutlined /> {{ tr('Cập nhật mật khẩu', 'Update Password') }}
                                </a-button>
                            </a-form>
                        </div>
                    </div>

                    <!-- Payment PIN -->
                    <div class="ac-card">
                        <div class="ac-card-head between">
                            <div class="ac-card-title">
                                <KeyOutlined class="ac-ico amber" />
                                <span>{{ tr('Mã PIN thanh toán (6 số)', 'Payment PIN (6 digits)') }}</span>
                            </div>
                            <span class="ac-pill" :class="hasPin ? 'success' : 'warning'">
                                {{ hasPin ? tr('Đã đặt', 'Set') : tr('Chưa đặt', 'Not set') }}
                            </span>
                        </div>
                        <div class="ac-card-body">
                            <a-form :model="pin" layout="vertical" @submit.prevent="savePin">
                                <a-form-item v-if="hasPin" :label="tr('Mã PIN hiện tại', 'Current PIN')">
                                    <a-input-password v-model:value="pin.current_pin" size="large" :maxlength="6" @pressEnter="savePin" />
                                </a-form-item>
                                <a-form-item :label="tr('Mã PIN mới (6 chữ số)', 'New PIN (6 digits)')">
                                    <a-input-password v-model:value="pin.new_pin" size="large" :maxlength="6" @pressEnter="savePin" />
                                </a-form-item>
                                <a-form-item :label="tr('Nhập lại mã PIN mới', 'Confirm New PIN')">
                                    <a-input-password v-model:value="pin.confirm_pin" size="large" :maxlength="6" @pressEnter="savePin" />
                                </a-form-item>
                                <a-button type="primary" html-type="button" block size="large" :loading="savingPin" @click="savePin">
                                    <KeyOutlined /> {{ hasPin ? tr('Đổi mã PIN', 'Change PIN') : tr('Thiết lập mã PIN', 'Set Payment PIN') }}
                                </a-button>
                            </a-form>
                        </div>
                    </div>
                </div>

                <!-- Row 2: 2FA & Telegram -->
                <div class="ac-grid-equal">
                    <!-- Google Authenticator 2FA -->
                    <div class="ac-card">
                        <div class="ac-card-head between">
                            <div class="ac-card-title">
                                <QrcodeOutlined class="ac-ico green" />
                                <span>{{ tr('Xác thực 2 bước (Authenticator)', '2FA (Google Authenticator)') }}</span>
                            </div>
                            <span class="ac-pill" :class="twoFactorEnabled ? 'success' : 'neutral'">
                                {{ twoFactorEnabled ? tr('Đang bật', 'Enabled') : tr('Đang tắt', 'Disabled') }}
                            </span>
                        </div>
                        <div class="ac-card-body">
                            <template v-if="twoFactorEnabled">
                                <a-alert
                                    type="success"
                                    show-icon
                                    class="mb-3"
                                    :message="tr('Tài khoản của bạn đang được bảo vệ bằng 2FA.', 'Your account is protected with 2FA.')"
                                />
                                <a-form :model="{ disableCode }" layout="vertical" @submit.prevent="disableTwoFactor">
                                    <a-form-item :label="tr('Nhập mã OTP để tắt 2FA', 'Enter OTP code to disable 2FA')">
                                        <a-input v-model:value="disableCode" size="large" placeholder="000000" :maxlength="6" @pressEnter="disableTwoFactor" />
                                    </a-form-item>
                                    <a-button danger block size="large" html-type="button" :loading="savingTwoFactor" @click="disableTwoFactor">
                                        {{ tr('Tắt xác thực 2 bước', 'Disable 2FA') }}
                                    </a-button>
                                </a-form>
                            </template>

                            <template v-else>
                                <p class="ac-desc">
                                    {{
                                        tr(
                                            'Quét mã QR bằng Google Authenticator hoặc Authy để tăng cường bảo mật khi đăng nhập.',
                                            'Scan the QR code with Google Authenticator or Authy for extra login security.',
                                        )
                                    }}
                                </p>
                                <a-button
                                    v-if="!twoFactorSetup.secret"
                                    type="primary"
                                    block
                                    size="large"
                                    :loading="savingTwoFactor"
                                    @click="generateTwoFactor"
                                >
                                    <QrcodeOutlined /> {{ tr('Tạo mã QR thiết lập 2FA', 'Generate 2FA QR Code') }}
                                </a-button>

                                <div v-else class="ac-qr-box">
                                    <img :src="qrImage" alt="2FA QR" class="ac-qr-img" />
                                    <div class="ac-secret-row">
                                        <code>{{ twoFactorSetup.secret }}</code>
                                        <a-button size="small" @click="copyText(twoFactorSetup.secret, 'Secret Key')">
                                            <CopyOutlined />
                                        </a-button>
                                    </div>
                                    <a-input
                                        v-model:value="twoFactorSetup.code"
                                        size="large"
                                        :placeholder="tr('Nhập mã 6 số từ ứng dụng...', 'Enter 6-digit app code...')"
                                        :maxlength="6"
                                    />
                                    <a-button type="primary" block size="large" :loading="savingTwoFactor" @click="enableTwoFactor">
                                        {{ tr('Kích hoạt 2FA', 'Activate 2FA') }}
                                    </a-button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Telegram Integration -->
                    <div class="ac-card">
                        <div class="ac-card-head between">
                            <div class="ac-card-title">
                                <SendOutlined class="ac-ico blue" />
                                <span>{{ tr('Liên kết Telegram', 'Telegram Integration') }}</span>
                            </div>
                            <span class="ac-pill" :class="telegramLinked ? 'success' : 'neutral'">
                                {{ telegramLinked ? tr('Đã liên kết', 'Linked') : tr('Chưa liên kết', 'Not Linked') }}
                            </span>
                        </div>
                        <div class="ac-card-body">
                            <template v-if="!telegramLinked">
                                <p class="ac-desc">
                                    {{
                                        tr(
                                            'Liên kết Telegram để nhận thông báo đơn hàng, biến động số dư và mã OTP bảo mật tức thì.',
                                            'Link Telegram to receive instant order alerts, balance updates and OTP codes.',
                                        )
                                    }}
                                </p>
                                <a-button type="primary" block size="large" :loading="telegramLoading" @click="startTelegramLink">
                                    <SendOutlined /> {{ tr('Liên kết Telegram ngay', 'Link Telegram Now') }}
                                </a-button>
                            </template>

                            <template v-else>
                                <div class="ac-status-box success mb-3">
                                    <CheckCircleOutlined />
                                    <div>
                                        <strong>{{ tr('Đã kết nối Telegram', 'Telegram Connected') }}</strong>
                                        <span>{{ telegramUsername ? `@${telegramUsername}` : 'Bot Active' }}</span>
                                    </div>
                                </div>

                                <div v-if="!twoFactorEnabled" class="ac-tg-otp">
                                    <a-button block :loading="telegramLoading" @click="sendTelegramCode">
                                        {{ tr('Gửi mã OTP về Telegram', 'Send OTP to Telegram') }}
                                    </a-button>
                                    <a-input
                                        v-model:value="telegramCode"
                                        size="large"
                                        :placeholder="tr('Nhập mã OTP từ Telegram...', 'Enter Telegram OTP...')"
                                        :maxlength="6"
                                    />
                                    <a-button type="primary" block :loading="telegramLoading" @click="enableTelegramTwoFactor">
                                        {{ tr('Bật 2FA qua Telegram', 'Enable Telegram 2FA') }}
                                    </a-button>
                                </div>

                                <a-button danger ghost block class="mt-3" :loading="telegramLoading" @click="unlinkTelegram">
                                    {{ tr('Hủy liên kết Telegram', 'Unlink Telegram') }}
                                </a-button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: PASSKEYS -->
            <section v-else-if="activeTab === 'passkeys'" class="ac-card">
                <div class="ac-card-head between">
                    <div class="ac-card-title">
                        <ScanOutlined class="ac-ico purple" />
                        <span>{{ tr('Khóa truy cập (Passkeys / Sinh trắc học)', 'Passkeys & Biometrics') }}</span>
                    </div>
                    <a-button type="primary" @click="openPasskeyModal">
                        <PlusOutlined /> {{ tr('Thêm khóa mới', 'Add Passkey') }}
                    </a-button>
                </div>
                <div class="ac-card-body">
                    <div v-if="passkeyItems.length" class="ac-passkey-list">
                        <div v-for="item in passkeyItems" :key="item.id" class="ac-passkey-item">
                            <div class="ac-pk-left">
                                <div class="ac-pk-ico"><ScanOutlined /></div>
                                <div>
                                    <strong>{{ item.name }}</strong>
                                    <span>{{ tr('Tạo lúc:', 'Added:') }} {{ formatShortDateTime(item.created_at) }}</span>
                                </div>
                            </div>
                            <a-button danger type="text" @click="removePasskey(item)">
                                <DeleteOutlined /> {{ tr('Xóa', 'Remove') }}
                            </a-button>
                        </div>
                    </div>
                    <div v-else class="ac-empty">
                        <a-empty :description="tr('Bạn chưa đăng ký Passkey nào', 'No passkeys registered yet')" />
                        <a-button type="primary" class="mt-3" @click="openPasskeyModal">
                            <PlusOutlined /> {{ tr('Thêm khóa truy cập đầu tiên', 'Add Your First Passkey') }}
                        </a-button>
                    </div>
                </div>
            </section>

            <!-- TAB 4: ACTIVITY LOG -->
            <section v-else class="ac-card">
                <div class="ac-card-head">
                    <div class="ac-card-title">
                        <HistoryOutlined class="ac-ico blue" />
                        <span>{{ tr('Lịch sử hoạt động tài khoản', 'Recent Account Activity') }}</span>
                    </div>
                </div>
                <div class="ac-table-wrap">
                    <a-table
                        :data-source="activities || []"
                        :pagination="{ pageSize: 15, hideOnSinglePage: true }"
                        row-key="id"
                        :scroll="{ x: 760 }"
                        size="middle"
                    >
                        <template #emptyText>
                            <div class="ac-empty">
                                <a-empty :description="tr('Chưa có lịch sử hoạt động nào', 'No activity logs yet')" />
                            </div>
                        </template>
                        <a-table-column :title="tr('Hoạt động', 'Activity')" key="activity">
                            <template #default="{ record }">
                                <div class="ac-act-title">{{ activityTitle(record) }}</div>
                                <span v-if="record.activity_type_label" class="ac-act-sub">{{ record.activity_type_label }}</span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Thiết bị', 'Device')" key="device" width="210">
                            <template #default="{ record }">
                                <span class="ac-device-pill">
                                    <DesktopOutlined />
                                    <span>{{ record.device_label || record.device || '-' }}</span>
                                </span>
                            </template>
                        </a-table-column>
                        <a-table-column title="IP" key="ip" width="150">
                            <template #default="{ record }">
                                <span class="ac-ip-code">{{ record.ip_address || '-' }}</span>
                            </template>
                        </a-table-column>
                        <a-table-column :title="tr('Thời gian', 'Time')" key="time" align="right" width="140">
                            <template #default="{ record }">
                                <span class="ac-time-inline">{{ formatShortDateTime(record.created_at) }}</span>
                            </template>
                        </a-table-column>
                    </a-table>
                </div>
            </section>

            <!-- Add Passkey Modal -->
            <a-modal
                v-model:open="passkeyModalOpen"
                :title="tr('Thêm khóa truy cập (Passkey)', 'Add New Passkey')"
                :confirm-loading="savingPasskey"
                :ok-text="tr('Đăng ký ngay', 'Register Passkey')"
                :cancel-text="tr('Hủy', 'Cancel')"
                centered
                @ok="addPasskey"
            >
                <a-form layout="vertical" class="mt-2">
                    <a-form-item :label="tr('Tên gợi nhớ cho thiết bị này', 'Passkey Name')">
                        <a-input
                            v-model:value="newPasskeyName"
                            size="large"
                            :placeholder="tr('VD: MacBook Pro, iPhone 15...', 'e.g. MacBook Pro, iPhone...')"
                            @pressEnter="addPasskey"
                        />
                    </a-form-item>
                </a-form>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.ac-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 36px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Profile Banner */
.ac-profile-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    padding: 22px 24px;
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    margin-bottom: 18px;
}
.ac-profile-left {
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
}
.ac-avatar-wrap {
    position: relative;
    width: 72px;
    height: 72px;
    border-radius: 18px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid #dbeafe;
    background: #eff6ff;
    flex-shrink: 0;
}
.ac-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.ac-avatar-fallback {
    width: 100%;
    height: 100%;
    display: grid;
    place-items: center;
    font-size: 26px;
    font-weight: 800;
    color: #2563eb;
}
.ac-avatar-overlay {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 20px;
    opacity: 0;
    transition: opacity 0.16s ease;
}
.ac-avatar-wrap:hover .ac-avatar-overlay {
    opacity: 1;
}
.ac-hidden-input {
    display: none;
}

.ac-identity {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ac-name-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.ac-name-row h1 {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
}
.ac-handle {
    margin: 0;
    font-size: 13px;
    color: #64748b;
}
.ac-security-pills {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    margin-top: 4px;
}
.ac-mini-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
}
.ac-mini-pill.on {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.ac-mini-pill.off {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
}

.ac-profile-right {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.ac-balance-box {
    padding: 10px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    text-align: right;
}
.ac-balance-box small {
    display: block;
    font-size: 11.5px;
    color: #64748b;
}
.ac-balance-box strong {
    display: block;
    font-size: 18px;
    font-weight: 800;
    color: #2563eb;
    font-variant-numeric: tabular-nums;
}
.ac-deposit-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
}

/* Tabs */
.ac-tabs-bar {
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
.ac-tab-btn {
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
.ac-tab-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.ac-tab-btn.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
}
.ac-tab-count {
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.08);
    color: inherit;
}
.ac-tab-btn.active .ac-tab-count {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

/* Grids & Cards */
.ac-grid-2 {
    display: grid;
    grid-template-columns: 1.4fr 0.8fr;
    gap: 18px;
    align-items: start;
}
.ac-side-stack {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ac-security-layout {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ac-grid-equal {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    align-items: start;
}

.ac-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.ac-card-head {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.ac-card-head.between {
    justify-content: space-between;
}
.ac-card-title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 750;
    color: #0f172a;
}
.ac-ico { font-size: 17px; }
.ac-ico.blue { color: #2563eb; }
.ac-ico.green { color: #16a34a; }
.ac-ico.amber { color: #d97706; }
.ac-ico.purple { color: #7c3aed; }

.ac-card-body {
    padding: 20px;
}

.ac-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 16px;
}
.ac-form-actions {
    display: flex;
    justify-content: flex-end;
    padding-top: 4px;
}

/* Status Boxes & Pills */
.ac-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
}
.ac-pill.success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.ac-pill.warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.ac-pill.neutral { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

.ac-status-box {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border-radius: 12px;
    font-size: 20px;
}
.ac-status-box.success {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #059669;
}
.ac-status-box.warning {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #d97706;
}
.ac-status-box div {
    display: flex;
    flex-direction: column;
}
.ac-status-box strong {
    font-size: 13.5px;
    color: #0f172a;
}
.ac-status-box span {
    font-size: 12px;
    color: #64748b;
}

.ac-check-list {
    display: flex;
    flex-direction: column;
}
.ac-check-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #475569;
}
.ac-check-row:last-child {
    border-bottom: none;
}

.ac-desc {
    margin: 0 0 16px;
    font-size: 13px;
    color: #64748b;
    line-height: 1.55;
}
.ac-qr-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
}
.ac-qr-img {
    width: 190px;
    height: 190px;
    padding: 8px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
}
.ac-secret-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.ac-secret-row code {
    font-size: 13px;
    font-weight: 700;
    color: #2563eb;
    letter-spacing: 0.05em;
}
.ac-tg-otp {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Passkeys */
.ac-passkey-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ac-passkey-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.ac-pk-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.ac-pk-ico {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f5f3ff;
    color: #7c3aed;
    display: grid;
    place-items: center;
    font-size: 18px;
}
.ac-pk-left strong {
    display: block;
    font-size: 14px;
    color: #0f172a;
}
.ac-pk-left span {
    display: block;
    font-size: 12px;
    color: #64748b;
}

/* Activity Table */
.ac-table-wrap :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    border-bottom: 1px solid #e2e8f0;
}
.ac-table-wrap :deep(.ant-table-tbody > tr > td) {
    vertical-align: middle;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.ac-act-title {
    font-size: 13.5px;
    font-weight: 600;
    color: #0f172a;
}
.ac-act-sub {
    font-size: 11.5px;
    color: #64748b;
}
.ac-device-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
}
.ac-ip-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 12.5px;
    color: #475569;
}
.ac-time-inline {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.ac-empty {
    padding: 36px 0;
    text-align: center;
}
.mt-2 { margin-top: 8px; }
.mt-3 { margin-top: 12px; }
.mb-3 { margin-bottom: 12px; }

/* Responsive */
@media (max-width: 1050px) {
    .ac-grid-2,
    .ac-grid-equal {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 700px) {
    .ac-page {
        padding: 14px 12px 24px;
    }
    .ac-form-grid {
        grid-template-columns: 1fr;
    }
    .ac-profile-right {
        width: 100%;
        justify-content: space-between;
    }
}
</style>
