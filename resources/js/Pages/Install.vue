<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import { message, Modal } from "ant-design-vue";
import {
    ArrowRightOutlined,
    GlobalOutlined,
    KeyOutlined,
    LockOutlined,
    MailOutlined,
    PhoneOutlined,
    UserOutlined,
} from "@ant-design/icons-vue";
import AuthLayout from "../Layouts/AuthLayout.vue";

const props = defineProps({
    currentDomain: String,
    mainSiteDomain: String,
    isChild: Boolean,
    error: String,
    installUrl: { type: String, default: "/install" },
});

const form = reactive({
    activation_key: "",
    name: "Quản Trị Viên",
    username: "admin",
    email: "admin@gmail.com",
    phone: "",
    password: "",
    password_confirmation: "",
});
const busy = ref(false);
const errors = reactive({});

const passwordScore = computed(() => {
    const value = form.password;
    if (!value) return 0;
    return Number(value.length >= 8) + Number(/[a-z]/.test(value) && /[A-Z]/.test(value)) + Number(/\d/.test(value)) + Number(/[@$!%*?&]/.test(value));
});
const strengthLabel = computed(() => ["Chưa nhập mật khẩu", "Mật khẩu yếu", "Mật khẩu trung bình", "Mật khẩu khá", "Mật khẩu mạnh"][passwordScore.value]);

const install = async () => {
    Object.keys(errors).forEach((key) => delete errors[key]);
    if (form.password !== form.password_confirmation) {
        errors.password_confirmation = ["Mật khẩu xác nhận không khớp."];
        return;
    }
    busy.value = true;
    try {
        const { data } = await window.axios.post(props.installUrl, form, { headers: { Accept: "application/json" } });
        Modal.success({
            title: "Cài đặt thành công",
            content: data.message || "Website đã sẵn sàng để sử dụng.",
            okText: "Đăng nhập",
            onOk: () => window.location.assign(data.redirect || "/auth/login"),
        });
    } catch (error) {
        if (error.response?.data?.errors) Object.assign(errors, error.response.data.errors);
        message.error(error.response?.data?.message || "Không thể hoàn tất cài đặt.");
    } finally {
        busy.value = false;
    }
};
</script>

<template>

    <Head title="Cài đặt hệ thống" />
    <AuthLayout title="Cấu Hình Website" subtitle="Tạo tài khoản quản trị để bắt đầu sử dụng." site-name="SMM Panel"
        badge="CÀI ĐẶT AN TOÀN">
        <a-alert v-if="error" type="error" show-icon :message="error" class="install-alert" />
        <a-alert v-else :type="isChild ? 'info' : 'success'" show-icon
            :message="isChild ? 'Cài đặt Website Con' : 'Cài đặt Website Chính'"
            :description="isChild ? 'Nhập mã kích hoạt được cấp từ website mẹ.' : 'Hệ thống đã nhận diện đúng tên miền chính.'"
            class="install-alert" />

        <a-form layout="vertical" :model="form" @finish="install">
            <div class="install-grid">
                <a-form-item label="TÊN MIỀN HIỆN TẠI" class="full">
                    <a-input :value="currentDomain" size="large" readonly><template #prefix>
                            <GlobalOutlined />
                        </template></a-input>
                </a-form-item>

                <a-form-item v-if="isChild" label="MÃ KÍCH HOẠT" name="activation_key" class="full"
                    :validate-status="errors.activation_key ? 'error' : ''" :help="errors.activation_key?.[0]"
                    :rules="[{ required: true, message: 'Nhập mã kích hoạt' }]">
                    <a-input v-model:value="form.activation_key" size="large"
                        placeholder="API Key từ website mẹ"><template #prefix>
                            <KeyOutlined />
                        </template></a-input>
                </a-form-item>

                <a-form-item label="HỌ VÀ TÊN" name="name" :validate-status="errors.name ? 'error' : ''"
                    :help="errors.name?.[0]" :rules="[{ required: true, message: 'Nhập họ và tên' }]">
                    <a-input v-model:value="form.name" size="large"><template #prefix>
                            <UserOutlined />
                        </template></a-input>
                </a-form-item>
                <a-form-item label="TÊN ĐĂNG NHẬP" name="username" :validate-status="errors.username ? 'error' : ''"
                    :help="errors.username?.[0]" :rules="[{ required: true, message: 'Nhập tên đăng nhập' }]">
                    <a-input v-model:value="form.username" size="large"><template #prefix>
                            <UserOutlined />
                        </template></a-input>
                </a-form-item>
                <a-form-item label="EMAIL QUẢN TRỊ" name="email" :validate-status="errors.email ? 'error' : ''"
                    :help="errors.email?.[0]"
                    :rules="[{ required: true, type: 'email', message: 'Nhập email hợp lệ' }]">
                    <a-input v-model:value="form.email" size="large"><template #prefix>
                            <MailOutlined />
                        </template></a-input>
                </a-form-item>
                <a-form-item label="SỐ ĐIỆN THOẠI" name="phone" :validate-status="errors.phone ? 'error' : ''"
                    :help="errors.phone?.[0]" :rules="[{ required: true, message: 'Nhập số điện thoại' }]">
                    <a-input v-model:value="form.phone" size="large"><template #prefix>
                            <PhoneOutlined />
                        </template></a-input>
                </a-form-item>
                <a-form-item label="MẬT KHẨU" name="password" :validate-status="errors.password ? 'error' : ''"
                    :help="errors.password?.[0]"
                    :rules="[{ required: true, min: 8, message: 'Mật khẩu tối thiểu 8 ký tự' }]">
                    <a-input-password v-model:value="form.password" size="large" placeholder="••••••••"><template
                            #prefix>
                            <LockOutlined />
                        </template></a-input-password>
                    <div class="strength" :class="`level-${passwordScore}`"><i v-for="n in 4" :key="n"></i><small>{{
                            strengthLabel
                            }}</small></div>
                </a-form-item>
                <a-form-item label="XÁC NHẬN MẬT KHẨU" name="password_confirmation"
                    :validate-status="errors.password_confirmation ? 'error' : ''"
                    :help="errors.password_confirmation?.[0]"
                    :rules="[{ required: true, message: 'Nhập lại mật khẩu' }]">
                    <a-input-password v-model:value="form.password_confirmation" size="large"
                        placeholder="••••••••"><template #prefix>
                            <LockOutlined />
                        </template></a-input-password>
                </a-form-item>
            </div>
            <a-button class="submit-btn" type="primary" html-type="submit" size="large" block :loading="busy"
                :disabled="!!error">
                Bắt đầu cài đặt
                <ArrowRightOutlined />
            </a-button>
            <p class="install-note">Quá trình cài đặt có thể mất vài giây.</p>
        </a-form>
    </AuthLayout>
</template>

<style scoped>
.install-alert {
    margin-bottom: 18px;
    text-align: left;
}

.install-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 14px;
}

.install-grid .full {
    grid-column: 1 / -1;
}

.install-grid :deep(.ant-form-item) {
    margin-bottom: 14px;
}

.install-grid :deep(.ant-form-item-label > label) {
    font-size: 11px;
    font-weight: 700;
}

.install-grid :deep(.ant-input-affix-wrapper) {
    min-height: 45px;
}

.submit-btn {
    height: 49px;
    margin-top: 4px;
    border: 0;
    background: linear-gradient(90deg, #12afd0, #347df2);
    font-weight: 700;
}

.install-note {
    margin: 10px 0 0;
    color: #8490a2;
    font-size: 10px;
    text-align: center;
}

.strength {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 4px;
    margin-top: 7px;
}

.strength i {
    height: 3px;
    border-radius: 4px;
    background: #e5e9ef;
}

.strength small {
    grid-column: 1 / -1;
    color: #8490a2;
    font-size: 9px;
}

.strength.level-1 i:nth-child(-n+1) {
    background: #ef4444;
}

.strength.level-2 i:nth-child(-n+2) {
    background: #f59e0b;
}

.strength.level-3 i:nth-child(-n+3) {
    background: #3b82f6;
}

.strength.level-4 i {
    background: #22c55e;
}

@media (max-width: 560px) {
    .install-grid {
        grid-template-columns: 1fr;
    }

    .install-grid .full {
        grid-column: auto;
    }
}
</style>