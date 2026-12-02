<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { message } from "ant-design-vue";
import AppShell from "@/Layouts/AppShell.vue";
import {
    ApiOutlined,
    KeyOutlined,
    CopyOutlined,
    SyncOutlined,
    SaveOutlined,
    CodeOutlined
} from "@ant-design/icons-vue";

const page = usePage();
const site = computed(() => page.props.site || {});

const form = useForm({
    admin_api_key: site.value.admin_api_key || '',
});

const regenerateForm = useForm({
    regenerate: true
});

const copyApiKey = async () => {
    try {
        await navigator.clipboard.writeText(form.admin_api_key);
        message.success("Đã copy API Key");
    } catch(e) {
        message.error("Không thể copy");
    }
};

const updateKey = () => {
    form.post('/admin/api-tool/update-key', {
        preserveScroll: true,
        onSuccess: () => {
            message.success("Cập nhật Admin API Key thành công!");
        }
    });
};

const regenerateKey = () => {
    regenerateForm.post('/admin/api-tool/update-key', {
        preserveScroll: true,
        onSuccess: () => {
            message.success("Đã tạo mới Admin API Key!");
            form.admin_api_key = page.props.site.admin_api_key;
        }
    });
};
</script>

<template>
    <Head title="API Tool" />
    <AppShell admin>
        <main class="api-page">
            <header class="page-header">
                <h2><ApiOutlined /> Admin API Tool</h2>
                <p>Tài liệu API và cấu hình khóa xác thực cho hệ thống Admin</p>
            </header>

            <div class="api-layout">
                <section class="api-config-card">
                    <h3><KeyOutlined /> Xác thực (Authentication)</h3>
                    <p>Sử dụng Header <code>X-Api-Key</code> để xác thực các yêu cầu API của bạn.</p>
                    
                    <div class="api-key-box">
                        <span class="key-label">API KEY HIỆN TẠI</span>
                        <div class="key-display">
                            <code>{{ form.admin_api_key || 'CHƯA_CÓ_KEY' }}</code>
                            <a-button type="primary" size="small" @click="copyApiKey">
                                <CopyOutlined /> Copy
                            </a-button>
                        </div>
                    </div>

                    <a-divider />

                    <h4>Thay đổi API Key</h4>
                    <form @submit.prevent="updateKey" class="update-form">
                        <a-input v-model:value="form.admin_api_key" placeholder="Nhập API Key mới..." />
                        <a-button type="primary" html-type="submit" :loading="form.processing">
                            <SaveOutlined /> Lưu thay đổi
                        </a-button>
                        <a-button @click="regenerateKey" :loading="regenerateForm.processing">
                            <SyncOutlined /> Tạo tự động
                        </a-button>
                    </form>
                </section>

                <section class="api-docs-card">
                    <h3><CodeOutlined /> Tài liệu v2</h3>
                    <p>Mã nguồn API v2 đang được xây dựng theo chuẩn RESTful.</p>
                    <a-alert
                        message="Lưu ý"
                        description="Phần tài liệu đang được chuyển đổi. Vui lòng tham khảo mã nguồn Laravel để biết các params hỗ trợ."
                        type="info"
                        show-icon
                    />
                    <div class="manual-api-docs">
                        <h4>API đơn tay cho Tool</h4>
                        <p>API nội bộ dành riêng cho tool Admin. Không dùng API key user.</p>
                        <div class="endpoint"><b>GET /admin/api-tool/manual-orders</b><pre>GET /admin/api-tool/manual-orders?order=123&amp;limit=100

Cookie: phiên đăng nhập Admin
{{ '}' }}</pre></div>
                        <div class="endpoint"><b>POST /admin/api-tool/manual-update</b><pre>{{ '{' }}
  "order": 123,
  "status": "Completed",
  "start_count": 100,
  "remains": 0,
  "charge": 2500,
  "cancel_note": ""
{{ '}' }}</pre></div>
                        <a-alert type="warning" show-icon message="Chỉ admin đăng nhập mới gọi được các endpoint này." />
                    </div>
                </section>
            </div>
        </main>
    </AppShell>
</template>

<style scoped>
.api-page {
    padding: 24px;
    max-width: 1000px;
}
.page-header {
    margin-bottom: 24px;
}
.page-header h2 {
    font-size: 24px;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.api-layout {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.api-config-card, .api-docs-card {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    border: 1px solid #f0f0f0;
}
.api-config-card h3, .api-docs-card h3 {
    font-size: 18px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.api-key-box {
    background: #f7f9fc;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 24px;
    border-left: 4px solid #1677ff;
}
.key-label {
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
}
.key-display {
    display: flex;
    align-items: center;
    gap: 12px;
}
.key-display code {
    background: #fff;
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    flex: 1;
    font-size: 15px;
    color: #0f172a;
}
.update-form {
    display: flex;
    gap: 12px;
}
.update-form :deep(.ant-input) {
    max-width: 300px;
}
.manual-api-docs{margin-top:24px;padding-top:20px;border-top:1px solid #edf0f4}.manual-api-docs h4{margin:0 0 8px;font-size:16px}.manual-api-docs p{color:#64748b;font-size:13px}.endpoint{margin-top:16px}.endpoint>b{display:block;margin-bottom:7px;color:#1677ff;font-family:monospace}.endpoint pre{margin:0;padding:14px;overflow:auto;border-radius:8px;background:#0f172a;color:#dbeafe;font:12px/1.6 monospace}
</style>
