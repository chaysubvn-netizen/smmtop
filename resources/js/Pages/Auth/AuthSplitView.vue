<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    Form as AForm,
    FormItem as AFormItem,
    Input as AInput,
    InputPassword as AInputPassword,
    Button as AButton,
    Checkbox as ACheckbox,
    Alert as AAlert,
    ConfigProvider as AConfigProvider,
    message,
} from 'ant-design-vue';
import {
    SafetyCertificateOutlined,
    ThunderboltOutlined,
    ReloadOutlined,
    CheckCircleOutlined,
    ScanOutlined,
    KeyOutlined,
} from '@ant-design/icons-vue';
import AuthIllustration from './AuthIllustration.vue';
import SocialLogin from '../../Components/SocialLogin.vue';

const props = defineProps({
    site: { type: Object, default: () => ({}) },
    siteName: { type: String, default: '' },
    seoTitle: { type: String, default: '' },
    logoUrl: { type: String, default: '' },
    initialMode: { type: String, default: 'login' },
    showGoogleLogin: { type: Boolean, default: false },
    showZaloLogin: { type: Boolean, default: false },
    googleClientId: { type: String, default: '' },
    recaptchaEnabled: { type: Boolean, default: false },
    recaptchaSiteKey: { type: String, default: '' },
    referralCode: { type: String, default: '' },
    referrer: { type: Object, default: null },
    verified: { type: Boolean, default: false },
    loginConfig: { type: Object, default: () => ({}) },
    registerConfig: { type: Object, default: () => ({}) },
});

const siteTitle = computed(() => {
    return props.siteName || props.site?.site_name || props.site?.title || props.site?.name || 'Top1SMM';
});

const isSignUp = ref(props.initialMode === 'register');
const is2FA = ref(false);
const twoFaMethod = ref('authenticator');
const twoFaMessage = ref('');
const submitting = ref(false);
const errorMessage = ref('');
const successMessage = ref(props.verified ? 'Xác thực tài khoản thành công! Bạn có thể đăng nhập.' : '');

// Lấy mã giới thiệu từ URL query hoặc props
const queryRef = typeof window !== 'undefined'
    ? (new URLSearchParams(window.location.search).get('ref') || new URLSearchParams(window.location.search).get('code') || '')
    : '';

const loginForm = reactive({
    username: '',
    password: '',
    remember: true,
    two_factor_code: '',
    'g-recaptcha-response': '',
});

const registerForm = reactive({
    name: '',
    username: '',
    phone: '',
    email: '',
    password: '',
    password_confirmation: '',
    ref: props.referralCode || queryRef || '',
    'g-recaptcha-response': '',
});

const formErrors = reactive({
    login: {},
    register: {},
});

const clearErrors = () => {
    errorMessage.value = '';
    formErrors.login = {};
    formErrors.register = {};
};

const handlePopState = () => {
    const isReg = window.location.pathname.includes('register');
    isSignUp.value = isReg;
    clearErrors();
};

onMounted(() => {
    window.addEventListener('popstate', handlePopState);
    if (props.recaptchaEnabled && props.recaptchaSiteKey) {
        if (!window.grecaptcha) {
            const s = document.createElement('script');
            s.src = `https://www.google.com/recaptcha/api.js?render=${props.recaptchaSiteKey}`;
            s.async = true;
            document.head.appendChild(s);
        }
    }
});

onUnmounted(() => {
    window.removeEventListener('popstate', handlePopState);
});

const switchToRegister = () => {
    isSignUp.value = true;
    clearErrors();
    window.history.pushState(null, '', '/auth/register');
    document.title = `Đăng ký tài khoản - ${siteTitle.value}`;
};

const switchToLogin = () => {
    isSignUp.value = false;
    clearErrors();
    window.history.pushState(null, '', '/auth/login');
    document.title = `Đăng nhập Tài khoản - ${siteTitle.value}`;
};

const getRecaptchaToken = async (actionName = 'login') => {
    if (!props.recaptchaEnabled || !props.recaptchaSiteKey) return '';
    try {
        if (window.grecaptcha?.execute) {
            return await window.grecaptcha.execute(props.recaptchaSiteKey, { action: actionName });
        }
        if (window.grecaptcha?.getResponse) {
            return window.grecaptcha.getResponse();
        }
    } catch (e) {
        console.warn('reCAPTCHA error:', e);
    }
    return '';
};

const handleLoginSubmit = async () => {
    clearErrors();
    if (!loginForm.username) {
        message.warning('Vui lòng nhập tên đăng nhập.');
        return;
    }
    if (!loginForm.password) {
        message.warning('Vui lòng nhập mật khẩu.');
        return;
    }
    if (is2FA.value && !loginForm.two_factor_code) {
        message.warning('Vui lòng nhập mã xác thực 2FA.');
        return;
    }

    submitting.value = true;
    try {
        loginForm['g-recaptcha-response'] = await getRecaptchaToken('login');
        const loginUrl = props.loginConfig?.loginUrl || '/auth/login';
        
        let targetUrl = loginUrl;
        let payload = {
            username: loginForm.username,
            password: loginForm.password,
            remember: loginForm.remember ? 1 : 0,
            'g-recaptcha-response': loginForm['g-recaptcha-response'],
        };

        if (is2FA.value) {
            targetUrl = props.loginConfig?.verify2faUrl || '/login/verify-2fa';
            payload = {
                code: loginForm.two_factor_code,
            };
        }

        const { data } = await window.axios.post(targetUrl, payload);

        if (data.status === '2fa_required') {
            is2FA.value = true;
            twoFaMethod.value = data.method || 'authenticator';
            twoFaMessage.value = data.message || 'Vui lòng nhập mã xác thực 2FA';
            message.info(twoFaMessage.value);
            submitting.value = false;
            return;
        }

        if (data.status === 'success' || data.redirect) {
            message.success('Đăng nhập thành công!');
            window.location.href = data.redirect || '/';
            return;
        }

        if (data.message) {
            errorMessage.value = data.message;
            message.error(data.message);
        }
    } catch (err) {
        const res = err.response?.data;
        if (res?.errors) {
            formErrors.login = res.errors;
            const first = Object.values(res.errors)[0];
            const msg = Array.isArray(first) ? first[0] : first;
            errorMessage.value = msg || 'Thông tin đăng nhập không chính xác.';
            message.error(errorMessage.value);
        } else if (res?.message) {
            errorMessage.value = res.message;
            message.error(res.message);
        } else {
            errorMessage.value = 'Đăng nhập thất bại. Vui lòng thử lại sau.';
            message.error(errorMessage.value);
        }
    } finally {
        submitting.value = false;
    }
};

const passkeyLoading = ref(false);

const decodeBase64Url = (value) => {
    if (!value) return new Uint8Array();
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const binary = atob(normalized + '='.repeat((4 - (normalized.length % 4)) % 4));
    return Uint8Array.from(binary, (char) => char.charCodeAt(0));
};

const encodeBase64Url = (buffer) => {
    if (!buffer) return '';
    const bytes = new Uint8Array(buffer);
    let binary = '';
    bytes.forEach((byte) => (binary += String.fromCharCode(byte)));
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
};

const handlePasskeyLogin = async () => {
    clearErrors();
    if (!window.PublicKeyCredential || !navigator.credentials?.get) {
        message.warning('Thiết bị hoặc trình duyệt của bạn không hỗ trợ Passkey.');
        return;
    }

    passkeyLoading.value = true;
    try {
        const { data: options } = await window.axios.post('/login/passkey/options');
        const publicKey = options.publicKey || options;

        if (publicKey.challenge) {
            publicKey.challenge = decodeBase64Url(publicKey.challenge);
        }
        if (publicKey.allowCredentials && Array.isArray(publicKey.allowCredentials)) {
            publicKey.allowCredentials.forEach((item) => {
                item.id = decodeBase64Url(item.id);
            });
        }

        const assertion = await navigator.credentials.get({ publicKey });
        if (!assertion) {
            throw new Error('Không nhận được dữ liệu xác thực từ Passkey.');
        }

        const payload = {
            id: encodeBase64Url(assertion.rawId),
            clientDataJSON: encodeBase64Url(assertion.response.clientDataJSON),
            authenticatorData: encodeBase64Url(assertion.response.authenticatorData),
            signature: encodeBase64Url(assertion.response.signature),
            userHandle: assertion.response.userHandle ? encodeBase64Url(assertion.response.userHandle) : null,
        };

        const { data } = await window.axios.post('/login/passkey', payload);

        if (data.status === '2fa_required') {
            is2FA.value = true;
            twoFaMethod.value = data.method || 'authenticator';
            twoFaMessage.value = data.message || 'Vui lòng hoàn tất xác thực hai yếu tố.';
            message.info(twoFaMessage.value);
            return;
        }

        if (data.redirect) {
            message.success('Đăng nhập bằng Passkey thành công!');
            window.location.href = data.redirect;
            return;
        }

        if (data.message) {
            errorMessage.value = data.message;
            message.error(data.message);
        }
    } catch (err) {
        if (err.name === 'NotAllowedError') {
            message.info('Đã hủy thao tác đăng nhập Passkey.');
        } else {
            const msg = err.response?.data?.message || err.message || 'Không thể đăng nhập bằng Passkey.';
            errorMessage.value = msg;
            message.error(msg);
        }
    } finally {
        passkeyLoading.value = false;
    }
};

const handleRegisterSubmit = async () => {
    clearErrors();
    if (!registerForm.name || !registerForm.username || !registerForm.email || !registerForm.phone || !registerForm.password) {
        message.warning('Vui lòng điền đầy đủ các thông tin bắt buộc.');
        return;
    }
    if (!/^[a-zA-Z0-9_]+$/.test(registerForm.username)) {
        message.error('Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới (_).');
        return;
    }
    if (registerForm.username.length < 3) {
        message.error('Tên đăng nhập tối thiểu 3 ký tự.');
        return;
    }
    if (registerForm.password.length < 6) {
        message.error('Mật khẩu tối thiểu 6 ký tự.');
        return;
    }
    if (registerForm.password !== registerForm.password_confirmation) {
        message.error('Mật khẩu xác nhận không khớp.');
        return;
    }

    submitting.value = true;
    try {
        registerForm['g-recaptcha-response'] = await getRecaptchaToken('register');
        const regUrl = props.registerConfig?.registerUrl || '/auth/register';

        const { data } = await window.axios.post(regUrl, {
            name: registerForm.name,
            username: registerForm.username,
            email: registerForm.email,
            phone: registerForm.phone,
            password: registerForm.password,
            password_confirmation: registerForm.password_confirmation,
            code: registerForm.ref,
            ref: registerForm.ref,
            referral_code: registerForm.ref,
            'g-recaptcha-response': registerForm['g-recaptcha-response'],
        });

        if (data.status === 'success' || data.redirect) {
            message.success(data.message || 'Đăng ký tài khoản thành công!');
            window.location.href = data.redirect || '/';
            return;
        }

        if (data.message) {
            errorMessage.value = data.message;
            message.error(data.message);
        }
    } catch (err) {
        const res = err.response?.data;
        if (res?.errors) {
            formErrors.register = res.errors;
            const first = Object.values(res.errors)[0];
            const msg = Array.isArray(first) ? first[0] : first;
            errorMessage.value = msg || 'Đăng ký thất bại. Vui lòng kiểm tra lại.';
            message.error(errorMessage.value);
        } else if (res?.message) {
            errorMessage.value = res.message;
            message.error(res.message);
        } else {
            errorMessage.value = 'Đăng ký thất bại. Vui lòng thử lại sau.';
            message.error(errorMessage.value);
        }
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <a-config-provider
        :theme="{
            token: {
                colorPrimary: '#2563eb',
                borderRadius: 6,
                fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif',
            },
        }"
    >
        <div :class="['auth-sliding-viewport', isSignUp ? 'mode-signup' : 'mode-signin']">
            <Head :title="`${isSignUp ? 'Đăng ký tài khoản' : 'Đăng nhập'} - ${siteTitle}`" />

            <!-- ============================================================== -->
            <!-- SLIDING BLUE BANNER / ILLUSTRATION PANE                        -->
            <!-- ============================================================== -->
            <div class="auth-sliding-banner">
                <!-- Header -->
                <div class="auth-banner-header">
                    <Link href="/" class="auth-banner-brand">
                        <img v-if="logoUrl" :src="logoUrl" :alt="siteTitle" class="auth-banner-logo" />
                        <div v-else class="auth-banner-text-logo">
                            <div class="auth-banner-logo-circle">⚡</div>
                            <span>{{ siteTitle }}</span>
                        </div>
                    </Link>
                </div>

                <!-- Center Graphic & Text -->
                <div class="auth-banner-center">
                    <div class="auth-banner-illustration">
                        <AuthIllustration />
                    </div>

                    <div class="auth-banner-copy">
                        <div class="auth-banner-tag">✣ Dịch vụ SMM số 1 Việt Nam</div>
                        <h1 class="auth-banner-headline">
                            <template v-if="isSignUp">
                                Khởi tạo tài khoản <br />
                                dễ dàng &amp; nhanh chóng.
                            </template>
                            <template v-else>
                                Tăng trưởng tiếp tục từ <br />
                                điểm bạn dừng lại.
                            </template>
                        </h1>
                        <p class="auth-banner-sub">
                            Dịch vụ Seeding Mạng Xã Hội hàng đầu Việt Nam — giá rẻ nhất, giao tức thì, hỗ trợ 24/7.
                        </p>

                        <!-- Features from Old Auth -->
                        <ul class="auth-features-list">
                            <li class="auth-feature-item">
                                <span class="auth-feature-icon"><ThunderboltOutlined /></span>
                                <div><b>Giao hàng trong 60 giây</b> — Hệ thống tự động kích hoạt tức thì</div>
                            </li>
                            <li class="auth-feature-item">
                                <span class="auth-feature-icon"><SafetyCertificateOutlined /></span>
                                <div><b>Bảo mật &amp; ẩn danh tuyệt đối</b> — Không yêu cầu mật khẩu MXH</div>
                            </li>
                            <li class="auth-feature-item">
                                <span class="auth-feature-icon"><ReloadOutlined /></span>
                                <div><b>Bảo hành refill trọn đời</b> — Cam kết bù tụt tự động, hỗ trợ tận tâm</div>
                            </li>
                        </ul>

                        <!-- Testimonial from Old Auth -->
                        <div class="auth-testimonial">
                            <div class="auth-testimonial-stars">★★★★★</div>
                            <p class="auth-testimonial-quote">“Dịch vụ thật sự đáng tin cậy, tốc độ xử lý siêu nhanh và đội ngũ hỗ trợ nhiệt tình 24/7!”</p>
                            <span class="auth-testimonial-author">— Khách hàng thân thiết {{ siteTitle }}</span>
                        </div>

                        <!-- Stats from Old Auth -->
                        <div class="auth-stats-grid">
                            <div class="auth-stat-col">
                                <span class="auth-stat-val">50K+</span>
                                <span class="auth-stat-lbl">Khách hàng</span>
                            </div>
                            <div class="auth-stat-col">
                                <span class="auth-stat-val">1.2M+</span>
                                <span class="auth-stat-lbl">Đơn đã giao</span>
                            </div>
                            <div class="auth-stat-col">
                                <span class="auth-stat-val">99.9%</span>
                                <span class="auth-stat-lbl">Uptime ổn định</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                
            </div>

            <!-- ============================================================== -->
            <!-- LOGIN FORM PANE (Right side in Sign In mode)                   -->
            <!-- ============================================================== -->
            <div class="auth-form-slot auth-slot-login">
                <div class="auth-form-inner">
                    <div class="auth-form-top">
                        <h2 class="auth-form-title">Đăng nhập</h2>
                        <p class="auth-form-desc">
                            Chào mừng bạn quay lại, vui lòng điền thông tin để đăng nhập.
                        </p>
                    </div>

                    <a-alert
                        v-if="!isSignUp && errorMessage"
                        :message="errorMessage"
                        type="error"
                        show-icon
                        closable
                        style="margin-bottom: 16px;"
                        @close="errorMessage = ''"
                    />

                    <a-alert
                        v-if="!isSignUp && successMessage"
                        :message="successMessage"
                        type="success"
                        show-icon
                        closable
                        style="margin-bottom: 16px;"
                        @close="successMessage = ''"
                    />

                    <!-- Social Login (Google / Zalo) -->
                    <div v-if="!isSignUp && (showGoogleLogin || showZaloLogin)" class="auth-social-wrap">
                        <SocialLogin
                            :google="showGoogleLogin"
                            :zalo="showZaloLogin"
                            :google-client-id="googleClientId"
                            :google-url="loginConfig?.loginGoogleUrl || '/login/google'"
                        />
                    </div>

                    <a-form
                        layout="vertical"
                        :model="loginForm"
                        :required-mark="false"
                        size="large"
                        class="auth-standard-form"
                        @finish="handleLoginSubmit"
                    >
                        <a-form-item
                            label="Tên đăng nhập"
                            :validate-status="formErrors.login.username ? 'error' : ''"
                            :help="formErrors.login.username ? formErrors.login.username[0] : ''"
                        >
                            <a-input
                                v-model:value="loginForm.username"
                                placeholder="Nhập tài khoản"
                                :autofocus="!isSignUp"
                            />
                        </a-form-item>

                        <a-form-item
                            label="Mật khẩu"
                            :validate-status="formErrors.login.password ? 'error' : ''"
                            :help="formErrors.login.password ? formErrors.login.password[0] : ''"
                        >
                            <a-input-password
                                v-model:value="loginForm.password"
                                placeholder="••••••••••••"
                            />
                        </a-form-item>

                        <!-- 2FA Input -->
                        <a-form-item
                            v-if="is2FA"
                            label="Mã bảo mật 2FA (Google Authenticator)"
                            :validate-status="formErrors.login.code ? 'error' : ''"
                            :help="formErrors.login.code ? formErrors.login.code[0] : ''"
                        >
                            <a-input
                                v-model:value="loginForm.two_factor_code"
                                placeholder="Nhập 6 số từ ứng dụng 2FA"
                                :maxlength="6"
                                autofocus
                            >
                                <template #prefix>
                                    <SafetyCertificateOutlined style="color: #f59e0b;" />
                                </template>
                            </a-input>
                        </a-form-item>

                        <div class="auth-form-row-between">
                            <a-checkbox v-model:checked="loginForm.remember">
                                Ghi nhớ đăng nhập
                            </a-checkbox>

                            <a href="/password/forgot" class="auth-forgot-btn">
                                Quên mật khẩu?
                            </a>
                        </div>

                        <a-button
                            type="primary"
                            html-type="submit"
                            :loading="submitting"
                            block
                            class="auth-primary-btn"
                        >
                            {{ is2FA ? 'Xác thực & Đăng nhập' : 'Đăng nhập' }}
                        </a-button>

                        <div v-if="!is2FA" class="auth-or-divider">
                            <span>HOẶC</span>
                        </div>

                        <a-button
                            v-if="!is2FA"
                            type="default"
                            block
                            :loading="passkeyLoading"
                            class="auth-passkey-btn"
                            @click="handlePasskeyLogin"
                        >
                            <ScanOutlined class="passkey-icon" /> Đăng nhập bằng Passkey (Face ID / Vân tay)
                        </a-button>
                    </a-form>

                    <div class="auth-switch-prompt">
                        <span>Chưa có tài khoản?</span>
                        <button
                            type="button"
                            class="auth-inline-switch-btn"
                            @click="switchToRegister"
                        >
                            Đăng ký ngay
                        </button>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- REGISTER FORM PANE (Left side in Sign Up mode)                 -->
            <!-- ============================================================== -->
            <div class="auth-form-slot auth-slot-register">
                <div class="auth-form-inner">
                    <div class="auth-form-top">
                        <h2 class="auth-form-title">Tạo tài khoản</h2>
                        <p class="auth-form-desc">
                            Điền các thông tin dưới đây để đăng ký tài khoản mới.
                        </p>
                    </div>

                    <a-alert
                        v-if="isSignUp && errorMessage"
                        :message="errorMessage"
                        type="error"
                        show-icon
                        closable
                        style="margin-bottom: 16px;"
                        @close="errorMessage = ''"
                    />

                    <!-- Social Login (Google / Zalo) -->
                    <div v-if="isSignUp && (showGoogleLogin || showZaloLogin)" class="auth-social-wrap">
                        <SocialLogin
                            :google="showGoogleLogin"
                            :zalo="showZaloLogin"
                            :google-client-id="googleClientId"
                            :google-url="registerConfig?.loginGoogleUrl || '/login/google'"
                        />
                    </div>

                    <a-form
                        layout="vertical"
                        :model="registerForm"
                        :required-mark="false"
                        size="large"
                        class="auth-standard-form"
                        @finish="handleRegisterSubmit"
                    >
                        <div class="auth-grid-2">
                            <a-form-item
                                label="Họ và tên"
                                :validate-status="formErrors.register.name ? 'error' : ''"
                                :help="formErrors.register.name ? formErrors.register.name[0] : ''"
                            >
                                <a-input
                                    v-model:value="registerForm.name"
                                    placeholder="Nguyễn Văn A"
                                    :autofocus="isSignUp"
                                />
                            </a-form-item>

                            <a-form-item
                                label="Tên đăng nhập"
                                :validate-status="formErrors.register.username ? 'error' : ''"
                                :help="formErrors.register.username ? formErrors.register.username[0] : ''"
                            >
                                <a-input
                                    v-model:value="registerForm.username"
                                    placeholder="username (a-z, 0-9, _)"
                                />
                            </a-form-item>
                        </div>

                        <div class="auth-grid-2">
                            <a-form-item
                                label="Số điện thoại"
                                :validate-status="formErrors.register.phone ? 'error' : ''"
                                :help="formErrors.register.phone ? formErrors.register.phone[0] : ''"
                            >
                                <a-input
                                    v-model:value="registerForm.phone"
                                    placeholder="0912345678"
                                />
                            </a-form-item>

                            <a-form-item
                                label="Email"
                                :validate-status="formErrors.register.email ? 'error' : ''"
                                :help="formErrors.register.email ? formErrors.register.email[0] : ''"
                            >
                                <a-input
                                    v-model:value="registerForm.email"
                                    type="email"
                                    placeholder="name@example.com"
                                />
                            </a-form-item>
                        </div>

                        <div class="auth-grid-2">
                            <a-form-item
                                label="Mật khẩu"
                                :validate-status="formErrors.register.password ? 'error' : ''"
                                :help="formErrors.register.password ? formErrors.register.password[0] : ''"
                            >
                                <a-input-password
                                    v-model:value="registerForm.password"
                                    placeholder="Tối thiểu 8 ký tự (hoa, thường, số, ký tự đặc biệt)"
                                />
                            </a-form-item>

                            <a-form-item
                                label="Xác nhận mật khẩu"
                                :validate-status="formErrors.register.password_confirmation ? 'error' : ''"
                                :help="formErrors.register.password_confirmation ? formErrors.register.password_confirmation[0] : ''"
                            >
                                <a-input-password
                                    v-model:value="registerForm.password_confirmation"
                                    placeholder="Nhập lại mật khẩu"
                                />
                            </a-form-item>
                        </div>

                        <a-form-item
                            label="Mã giới thiệu (không bắt buộc)"
                            :validate-status="formErrors.register.code ? 'error' : ''"
                            :help="formErrors.register.code ? formErrors.register.code[0] : ''"
                        >
                            <a-input
                                v-model:value="registerForm.ref"
                                placeholder="Nhập mã nếu có"
                            />
                        </a-form-item>

                        <p class="auth-terms-small">
                            Bằng cách đăng ký, bạn đồng ý với
                            <a href="/terms" target="_blank" class="auth-terms-link">
                                Điều khoản sử dụng
                            </a>
                            của hệ thống.
                        </p>

                        <a-button
                            type="primary"
                            html-type="submit"
                            :loading="submitting"
                            block
                            class="auth-primary-btn"
                        >
                            Tạo tài khoản
                        </a-button>
                    </a-form>

                    <div class="auth-switch-prompt">
                        <span>Đã có tài khoản?</span>
                        <button
                            type="button"
                            class="auth-inline-switch-btn"
                            @click="switchToLogin"
                        >
                            Đăng nhập ngay
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </a-config-provider>
</template>

<style scoped>
.auth-sliding-viewport {
    position: relative;
    width: 100vw;
    min-height: 100vh;
    overflow-x: hidden;
    overflow-y: auto;
    background: #ffffff;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* 50% Sliding Blue Banner */
.auth-sliding-banner {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 50%;
    min-height: 100vh;
    background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 48px 56px;
    box-sizing: border-box;
    z-index: 20;
    transition: transform 0.65s cubic-bezier(0.65, 0, 0.35, 1);
    box-shadow: 0 0 40px rgba(0, 0, 0, 0.15);
}

/* Mode Switch Transforms */
.auth-sliding-viewport.mode-signin .auth-sliding-banner {
    transform: translateX(0%);
}

.auth-sliding-viewport.mode-signup .auth-sliding-banner {
    transform: translateX(100%);
}

/* Banner Details */
.auth-banner-header {
    position: relative;
    z-index: 2;
}

.auth-banner-brand {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
}

.auth-banner-logo {
    max-height: 48px;
    max-width: 220px;
    object-fit: contain;
}

.auth-banner-text-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #ffffff;
    font-size: 22px;
    font-weight: 700;
}

.auth-banner-logo-circle {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #059669;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.auth-banner-center {
    position: relative;
    z-index: 2;
    margin: auto 0;
    padding: 24px 0;
}

.auth-banner-illustration {
    margin-bottom: 24px;
}

.auth-banner-copy {
    max-width: 440px;
}

.auth-banner-headline {
    font-size: 32px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 12px;
    line-height: 1.25;
    letter-spacing: -0.3px;
    transition: all 0.3s ease;
}

.auth-banner-sub {
    font-size: 14.5px;
    color: rgba(255, 255, 255, 0.9);
    margin: 0 0 16px;
    line-height: 1.55;
    font-weight: 400;
}

.auth-banner-tag {
    display: inline-block;
    padding: 4px 12px;
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    color: #ffffff;
    margin-bottom: 12px;
    letter-spacing: 0.3px;
}

.auth-features-list {
    list-style: none;
    padding: 0;
    margin: 16px 0 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.auth-feature-item {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.95);
    line-height: 1.4;
}

.auth-feature-item b {
    color: #ffffff;
}

.auth-feature-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.28);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex: 0 0 32px;
    color: #ffffff;
}

.auth-testimonial {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 12px;
    padding: 14px 16px;
    margin: 16px 0;
    backdrop-filter: blur(8px);
}

.auth-testimonial-stars {
    color: #facc15;
    font-size: 13px;
    letter-spacing: 2px;
    margin-bottom: 4px;
}

.auth-testimonial-quote {
    font-size: 13px;
    font-style: italic;
    color: rgba(255, 255, 255, 0.95);
    line-height: 1.45;
    margin: 0 0 4px;
}

.auth-testimonial-author {
    font-size: 11.5px;
    color: rgba(255, 255, 255, 0.75);
    font-weight: 500;
}

.auth-stats-grid {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.18);
    margin-top: 16px;
}

.auth-stat-col {
    display: flex;
    flex-direction: column;
}

.auth-stat-val {
    font-size: 22px;
    font-weight: 800;
    color: #ffffff;
    line-height: 1.1;
}

.auth-stat-lbl {
    font-size: 10.5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: rgba(255, 255, 255, 0.75);
    margin-top: 4px;
    font-weight: 600;
}

.auth-banner-footer {
    position: relative;
    z-index: 2;
    font-size: 12px;
    color: rgba(255, 255, 255, 0.7);
}

/* Form Slots */
.auth-form-slot {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 50%;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 48px;
    box-sizing: border-box;
    background: #ffffff;
    transition: opacity 0.45s ease, transform 0.5s ease;
}

.auth-form-inner {
    width: 100%;
    max-width: 420px;
    margin: auto;
}

/* Login Slot: Right Side */
.auth-slot-login {
    right: 0;
    left: auto;
}

.auth-sliding-viewport.mode-signin .auth-slot-login {
    opacity: 1;
    pointer-events: auto;
    transform: translateX(0);
    z-index: 5;
    transition: opacity 0.45s ease 0.2s, transform 0.5s ease 0.15s;
}

.auth-sliding-viewport.mode-signup .auth-slot-login {
    opacity: 0;
    pointer-events: none;
    transform: translateX(40px);
    z-index: 1;
}

/* Register Slot: Left Side */
.auth-slot-register {
    left: 0;
    right: auto;
}

.auth-sliding-viewport.mode-signup .auth-slot-register {
    opacity: 1;
    pointer-events: auto;
    transform: translateX(0);
    z-index: 5;
    transition: opacity 0.45s ease 0.2s, transform 0.5s ease 0.15s;
}

.auth-sliding-viewport.mode-signin .auth-slot-register {
    opacity: 0;
    pointer-events: none;
    transform: translateX(-40px);
    z-index: 1;
}

/* Form Elements */
.auth-form-top {
    margin-bottom: 22px;
}

.auth-form-title {
    font-size: 26px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 6px;
    letter-spacing: -0.3px;
}

.auth-form-desc {
    font-size: 14px;
    color: #64748b;
    margin: 0;
    line-height: 1.5;
}

.auth-social-wrap {
    margin-bottom: 16px;
}

.auth-standard-form :deep(.ant-form-item) {
    margin-bottom: 15px;
}

.auth-standard-form :deep(.ant-form-item-label > label) {
    font-size: 13.5px !important;
    font-weight: 500 !important;
    color: #334155 !important;
}

.auth-standard-form :deep(.ant-input),
.auth-standard-form :deep(.ant-input-affix-wrapper) {
    height: 42px !important;
    border-radius: 6px !important;
    border: 1px solid #d1d5db !important;
    background: #ffffff !important;
    padding: 0 12px !important;
    font-size: 14px !important;
    color: #0f172a !important;
    box-shadow: none !important;
    transition: border-color 0.15s ease !important;
}

.auth-standard-form :deep(.ant-input:hover),
.auth-standard-form :deep(.ant-input-affix-wrapper:hover) {
    border-color: #2563eb !important;
}

.auth-standard-form :deep(.ant-input:focus),
.auth-standard-form :deep(.ant-input-affix-wrapper-focused) {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15) !important;
    outline: none !important;
}

.auth-standard-form :deep(.ant-input-affix-wrapper .ant-input) {
    border: none !important;
    box-shadow: none !important;
    background: transparent !important;
    height: 100% !important;
    padding: 0 !important;
}

.auth-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0 12px;
}

.auth-form-row-between {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 6px 0 18px;
    font-size: 13px;
}

.auth-forgot-btn {
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
}

.auth-forgot-btn:hover {
    color: #1d4ed8;
    text-decoration: underline;
}

.auth-primary-btn.ant-btn {
    height: 42px !important;
    border-radius: 6px !important;
    background: #2563eb !important;
    border: 1px solid #2563eb !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    padding: 0 16px !important;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2) !important;
    transition: all 0.15s ease !important;
}

.auth-primary-btn.ant-btn:hover {
    background: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
}

.auth-or-divider {
    display: flex;
    align-items: center;
    margin: 14px 0;
    text-align: center;
}

.auth-or-divider::before,
.auth-or-divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #e2e8f0;
}

.auth-or-divider span {
    padding: 0 10px;
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
    letter-spacing: 0.5px;
}

.auth-passkey-btn.ant-btn {
    height: 42px !important;
    border-radius: 6px !important;
    background: #ffffff !important;
    border: 1.5px solid #0284c7 !important;
    color: #0284c7 !important;
    font-weight: 600 !important;
    font-size: 13.5px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    transition: all 0.2s ease !important;
}

.auth-passkey-btn.ant-btn:hover {
    background: #f0f9ff !important;
    border-color: #0369a1 !important;
    color: #0369a1 !important;
}

.passkey-icon {
    font-size: 16px !important;
}

.auth-terms-small {
    font-size: 12px;
    color: #64748b;
    margin: 8px 0 16px;
    line-height: 1.45;
}

.auth-terms-link {
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
}

.auth-terms-link:hover {
    text-decoration: underline;
}

.auth-switch-prompt {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 22px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
    font-size: 14px;
    color: #64748b;
}

.auth-inline-switch-btn {
    background: none;
    border: none;
    padding: 0;
    color: #2563eb;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
    font-family: inherit;
    transition: color 0.15s ease;
}

.auth-inline-switch-btn:hover {
    color: #1d4ed8;
    text-decoration: underline;
}

/* Mobile / Small Screens (< 992px) */
@media (max-width: 991px) {
    .auth-sliding-viewport {
        background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
        box-sizing: border-box;
    }

    .auth-sliding-banner {
        display: none !important;
    }

    .auth-form-slot {
        position: relative !important;
        width: 100% !important;
        min-height: auto !important;
        background: transparent !important;
        padding: 0 !important;
    }

    .auth-form-inner {
        background: #ffffff;
        border-radius: 14px;
        padding: 32px 22px 28px;
        box-shadow: 0 10px 35px rgba(0, 0, 0, 0.15);
        max-width: 440px;
    }

    .auth-sliding-viewport.mode-signin .auth-slot-register {
        display: none !important;
    }

    .auth-sliding-viewport.mode-signup .auth-slot-login {
        display: none !important;
    }

    .auth-grid-2 {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>
