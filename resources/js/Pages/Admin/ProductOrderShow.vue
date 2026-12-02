<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    CheckCircleOutlined,
    CopyOutlined,
    DeleteOutlined,
    LockOutlined,
    SaveOutlined,
    SendOutlined,
    ShoppingOutlined,
    ThunderboltOutlined,
    UserOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({
    order: Object,
    config: Object,
});

const status = ref(props.order.status);
const saving = ref(false);
const deliveryNote = ref(props.order.delivery_note || '');
const savingNote = ref(false);

const number = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const money = (value) => number(value) + '₫';
const statusMeta = (value) =>
    ({
        pending: ['Đang chờ', 'orange'],
        completed: ['Hoàn thành', 'green'],
        cancelled: ['Đã hủy', 'red'],
    }[value] || ['Không xác định', 'default']);

async function copy(value) {
    try {
        await navigator.clipboard.writeText(value || '');
        message.success('Đã sao chép vào bộ nhớ tạm.');
    } catch {
        message.error('Không thể sao chép.');
    }
}

const templates = {
    google_family: `đơn hàng đã được giao thành công qua lời mời tham gia gia đình, vui lòng check hòm thư gmail bấm tham gia gia đình\nnếu chưa thấy lời mời truy cập: https://families.google.com/\nđể bấm tham gia gia đình\nnếu có vấn đề trong khi sử dụng liên hệ zalo hỗ trợ\nfam chủ mời: `,
    completed_generic: `Đơn hàng của bạn đã được kích hoạt thành công. Cảm ơn bạn đã tin tưởng và sử dụng dịch vụ!\nMọi thông tin bảo hành xin vui lòng liên hệ bộ phận hỗ trợ trực tuyến.`,
    zalo_support: `Nếu có vấn đề trong khi sử dụng vui lòng liên hệ Zalo Admin để được hỗ trợ và bảo hành nhanh chóng.`,
};

function applyTemplate(key) {
    if (templates[key]) {
        deliveryNote.value = deliveryNote.value
            ? `${deliveryNote.value}\n${templates[key]}`
            : templates[key];
    }
}

async function performStatus() {
    saving.value = true;
    try {
        await window.axios.post(props.config.updateStatusUrl, {
            status: status.value,
            delivery_note: deliveryNote.value,
        });
        message.success('Đã cập nhật đơn hàng thành công.');
        router.reload({ only: ['order'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Không thể cập nhật trạng thái.');
    } finally {
        saving.value = false;
    }
}

function saveStatus() {
    if (status.value === 'cancelled' && props.order.status !== 'cancelled') {
        Modal.confirm({
            title: 'Hủy đơn và hoàn tiền?',
            content: `Khách hàng sẽ được hoàn ${money(props.order.total_price)} và dữ liệu sản phẩm được trả về kho.`,
            okText: 'Hủy đơn và hoàn tiền',
            cancelText: 'Quay lại',
            okType: 'danger',
            onOk: performStatus,
        });
        return;
    }
    performStatus();
}

async function saveDeliveryNote() {
    savingNote.value = true;
    try {
        await window.axios.post(props.config.updateStatusUrl, {
            status: status.value,
            delivery_note: deliveryNote.value,
        });
        message.success('Đã lưu nội dung gửi khách hàng thành công!');
        router.reload({ only: ['order'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Không thể lưu nội dung gửi khách.');
    } finally {
        savingNote.value = false;
    }
}

async function completeAndSend() {
    status.value = 'completed';
    savingNote.value = true;
    try {
        await window.axios.post(props.config.updateStatusUrl, {
            status: 'completed',
            delivery_note: deliveryNote.value,
        });
        message.success('Đã hoàn thành đơn hàng và lưu thông tin gửi khách!');
        router.reload({ only: ['order'] });
    } catch (error) {
        message.error(error.response?.data?.message || 'Không thể hoàn thành đơn hàng.');
    } finally {
        savingNote.value = false;
    }
}

function remove() {
    Modal.confirm({
        title: 'Xóa đơn hàng vĩnh viễn?',
        content:
            props.order.status === 'cancelled'
                ? 'Đơn đã hủy sẽ bị xóa khỏi hệ thống.'
                : `Khách hàng sẽ được hoàn ${money(props.order.total_price)} trước khi xóa đơn.`,
        okText: 'Xóa đơn hàng',
        cancelText: 'Quay lại',
        okType: 'danger',
        async onOk() {
            try {
                const { data } = await window.axios.delete(props.config.deleteUrl);
                message.success(data.message || 'Đã xóa đơn hàng.');
                router.visit(props.config.indexUrl);
            } catch (error) {
                message.error(error.response?.data?.message || 'Không thể xóa đơn hàng.');
            }
        },
    });
}
</script>

<template>
    <Head :title="`Chi tiết đơn #${order.id}`" />
    <AppShell admin>
        <main class="show-page">
            <header class="page-head">
                <div class="title">
                    <a-button shape="circle" :href="config.indexUrl">
                        <ArrowLeftOutlined />
                    </a-button>
                    <div>
                        <span>ADMIN / ĐƠN SẢN PHẨM #{{ order.id }}</span>
                        <h1>Chi tiết đơn hàng</h1>
                        <p>Đặt lúc {{ order.created_at }}</p>
                    </div>
                </div>
                <div class="actions">
                    <a-tag :color="statusMeta(order.status)[1]">{{ statusMeta(order.status)[0] }}</a-tag>
                    <a-button danger @click="remove">
                        <DeleteOutlined /> Xóa đơn
                    </a-button>
                </div>
            </header>

            <section class="summary">
                <div>
                    <ShoppingOutlined />
                    <span>
                        <small>Sản phẩm</small>
                        <b>{{ order.product_name || 'Sản phẩm đã xóa' }}</b>
                    </span>
                </div>
                <div>
                    <CheckCircleOutlined />
                    <span>
                        <small>Số lượng</small>
                        <b>{{ number(order.quantity) }}</b>
                    </span>
                </div>
                <div>
                    <span class="currency">₫</span>
                    <span>
                        <small>Tổng thanh toán</small>
                        <b class="money">{{ money(order.total_price) }}</b>
                    </span>
                </div>
            </section>

            <div class="layout">
                <section class="main-column">
                    <!-- Thông tin đơn hàng -->
                    <a-card :bordered="false" class="panel">
                        <template #title>
                            <ShoppingOutlined /> Thông tin đơn hàng
                        </template>
                        <dl>
                            <dt>Mã đơn hàng</dt>
                            <dd>#{{ order.id }}</dd>
                            <dt>Sản phẩm</dt>
                            <dd>{{ order.product_name || '—' }}</dd>
                            <dt>Danh mục</dt>
                            <dd>{{ order.category_name || '—' }}</dd>
                            <dt>Phương thức giao</dt>
                            <dd>
                                <a-tag :color="order.delivery_type === 'auto' ? 'green' : 'blue'">
                                    {{ order.delivery_type === 'auto' ? 'Tự động' : 'Thủ công' }}
                                </a-tag>
                            </dd>
                            <dt>Số lượng</dt>
                            <dd>{{ number(order.quantity) }}</dd>
                            <dt>Tổng tiền</dt>
                            <dd class="money">{{ money(order.total_price) }}</dd>
                            <dt>Trạng thái</dt>
                            <dd><a-tag :color="statusMeta(order.status)[1]">{{ statusMeta(order.status)[0] }}</a-tag></dd>
                            <dt>Ngày đặt</dt>
                            <dd>{{ order.created_at }}</dd>
                        </dl>
                    </a-card>

                    <!-- Chi tiết giao hàng & Gửi thông tin cho khách -->
                    <a-card :bordered="false" class="panel delivery">
                        <template #title>
                            <LockOutlined /> Chi tiết giao hàng
                        </template>

                        <!-- Thông tin khách hàng đã cung cấp (Image 1 style) -->
                        <div v-if="order.contact_info" class="delivery-block contact-block">
                            <div class="contact-header">
                                <small>THÔNG TIN LIÊN HỆ</small>
                                <a-button size="small" type="default" @click="copy(order.contact_info)">
                                    <CopyOutlined /> Sao chép
                                </a-button>
                            </div>
                            <p class="contact-value">{{ order.contact_info }}</p>
                        </div>

                        <!-- Dữ liệu tự động nếu có -->
                        <div v-if="order.item" class="delivery-block secret">
                            <small>DỮ LIỆU ĐÃ GIAO TỰ ĐỘNG</small>
                            <div>
                                <span>Username</span>
                                <code>{{ order.item.username }}</code>
                                <a-button size="small" @click="copy(order.item.username)"><CopyOutlined /></a-button>
                                <span>Password</span>
                                <code>{{ order.item.password }}</code>
                                <a-button size="small" @click="copy(order.item.password)"><CopyOutlined /></a-button>
                                <template v-if="order.item.two_factor">
                                    <span>2FA</span>
                                    <code>{{ order.item.two_factor }}</code>
                                    <a-button size="small" @click="copy(order.item.two_factor)"><CopyOutlined /></a-button>
                                </template>
                            </div>
                        </div>

                        <!-- Ô nhập thông tin gửi cho khách hàng (Image 2 response editor) -->
                        <div class="delivery-block note-editor-block">
                            <div class="editor-title-row">
                                <div class="editor-label">
                                    <SendOutlined class="send-icon" />
                                    <b>THÔNG TIN TÀI KHOẢN / NỘI DUNG GỬI CHO KHÁCH HÀNG</b>
                                </div>
                                <span class="editor-badge">Hiển thị cho khách xem</span>
                            </div>
                            <p class="editor-desc">
                                Nhập thông tin tài khoản, link kích hoạt gia đình, mật khẩu hoặc hướng dẫn sử dụng. Khách hàng sẽ thấy nội dung này trong trang chi tiết đơn hàng của họ kèm nút sao chép.
                            </p>

                            <!-- Mẫu sẵn nhanh -->
                            <div class="templates-row">
                                <span class="tpl-lead">Mẫu nhanh:</span>
                                <span class="tpl-chip" @click="applyTemplate('google_family')">
                                    + Google Gia Đình
                                </span>
                                <span class="tpl-chip" @click="applyTemplate('completed_generic')">
                                    + Hoàn tất kích hoạt
                                </span>
                                <span class="tpl-chip" @click="applyTemplate('zalo_support')">
                                    + Zalo hỗ trợ
                                </span>
                            </div>

                            <a-textarea
                                v-model:value="deliveryNote"
                                :rows="6"
                                placeholder="Ví dụ: Đơn hàng đã được giao thành công qua lời mời gia đình, vui lòng check hòm thư gmail bấm tham gia gia đình... Hoặc nhập username|password"
                                class="note-textarea"
                            />

                            <div class="editor-footer">
                                <a-space>
                                    <a-button
                                        type="primary"
                                        :loading="savingNote"
                                        @click="saveDeliveryNote"
                                    >
                                        <SaveOutlined /> Lưu nội dung gửi khách
                                    </a-button>

                                    <a-button
                                        v-if="order.status !== 'completed'"
                                        type="default"
                                        class="btn-complete-send"
                                        :loading="savingNote"
                                        @click="completeAndSend"
                                    >
                                        <CheckCircleOutlined /> Hoàn thành đơn & Gửi khách
                                    </a-button>
                                </a-space>
                            </div>
                        </div>
                    </a-card>
                </section>

                <aside>
                    <!-- Khách hàng -->
                    <a-card :bordered="false" class="panel">
                        <template #title>
                            <UserOutlined /> Khách hàng
                        </template>
                        <div class="customer">
                            <a-avatar :size="48">
                                <template #icon><UserOutlined /></template>
                            </a-avatar>
                            <span>
                                <b>{{ order.username || 'Không xác định' }}</b>
                                <small>{{ order.email }}</small>
                                <small>{{ order.customer_name || '' }}</small>
                            </span>
                        </div>
                    </a-card>

                    <!-- Cập nhật trạng thái -->
                    <a-card :bordered="false" class="panel status-card">
                        <template #title>
                            <SaveOutlined /> Cập nhật trạng thái
                        </template>
                        <a-alert
                            v-if="status === 'cancelled' && order.status !== 'cancelled'"
                            type="warning"
                            show-icon
                            message="Hủy đơn sẽ hoàn tiền và trả sản phẩm về kho."
                        />
                        <a-radio-group v-model:value="status" class="status-options">
                            <a-radio-button value="pending">Đang chờ</a-radio-button>
                            <a-radio-button value="completed">Hoàn thành</a-radio-button>
                            <a-radio-button value="cancelled">Đã hủy</a-radio-button>
                        </a-radio-group>
                        <a-button
                            type="primary"
                            block
                            size="large"
                            :loading="saving"
                            @click="saveStatus"
                        >
                            <SaveOutlined /> Cập nhật trạng thái
                        </a-button>
                    </a-card>
                </aside>
            </div>
        </main>
    </AppShell>
</template>

<style scoped>
.show-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb;
}

.page-head,
.title,
.actions {
    display: flex;
    align-items: center;
}

.page-head {
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}

.title {
    gap: 11px;
}

.title span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800;
}

.title h1 {
    margin: 3px 0;
    font-size: 24px;
}

.title p {
    margin: 0;
    color: #8390a2;
    font-size: 10px;
}

.actions {
    gap: 8px;
}

.summary {
    display: grid;
    grid-template-columns: 2fr 1fr 1.3fr;
    gap: 11px;
    margin-bottom: 13px;
}

.summary > div {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 15px;
    border: 1px solid #e4eaf1;
    border-radius: 12px;
    background: #fff;
    color: #1677ff;
    font-size: 20px;
}

.summary span {
    display: grid;
}

.summary small {
    color: #8793a4;
    font-size: 9px;
}

.summary b {
    color: #1c2735;
    font-size: 14px;
}

.summary .money {
    color: #16a34a;
}

.currency {
    display: grid !important;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 9px;
    background: #ecfdf3;
    color: #16a34a;
    font-weight: 800;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 13px;
    align-items: start;
}

.main-column,
aside {
    display: grid;
    gap: 13px;
}

.panel {
    border: 1px solid #e5eaf1;
    border-radius: 11px;
    box-shadow: none;
}

.panel :deep(.ant-card-head-title) {
    font-size: 13px;
    font-weight: 700;
}

dl {
    display: grid;
    grid-template-columns: 155px 1fr;
    margin: 0;
}

dt,
dd {
    padding: 10px 0;
    border-bottom: 1px solid #edf1f5;
    font-size: 11px;
}

dt {
    color: #7d899a;
}

dd {
    margin: 0;
    font-weight: 600;
}

.money {
    color: #1677ff;
}

.customer {
    display: flex;
    align-items: center;
    gap: 11px;
}

.customer > span {
    display: grid;
}

.customer b {
    font-size: 12px;
}

.customer small {
    margin-top: 3px;
    color: #8793a4;
    font-size: 9px;
}

/* Delivery blocks */
.delivery-block {
    padding: 16px;
    border-radius: 10px;
    margin-bottom: 16px;
}

.delivery-block:last-child {
    margin-bottom: 0;
}

/* Contact info block (Image 1 style) */
.contact-block {
    border: 1px dashed #91caff;
    background: #f0f7ff;
}

.contact-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

.contact-header small {
    color: #1677ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.contact-value {
    margin: 0;
    color: #0f172a;
    font-size: 14px;
    font-weight: 600;
    white-space: pre-wrap;
    word-break: break-word;
}

/* Secret data block */
.secret {
    border: 1px dashed #86efac;
    background: #f0fdf4;
}

.secret > small {
    color: #16a34a;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.secret > div {
    display: grid;
    grid-template-columns: 80px 1fr 32px;
    align-items: center;
    gap: 7px;
    margin-top: 10px;
}

.secret code {
    overflow: auto;
    padding: 7px;
    border-radius: 5px;
    background: #fff;
    color: #344054;
    font-size: 12.5px;
}

/* Editor block for Admin to write to customer */
.note-editor-block {
    border: 1px solid #e2e8f0;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}

.editor-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 4px;
}

.editor-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #0f172a;
    font-size: 12px;
}

.send-icon {
    color: #2563eb;
    font-size: 14px;
}

.editor-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 10px;
    font-weight: 700;
}

.editor-desc {
    margin: 0 0 10px;
    color: #64748b;
    font-size: 11.5px;
    line-height: 1.5;
}

.templates-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
}

.tpl-lead {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
}

.tpl-chip {
    cursor: pointer;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    transition: all 0.15s ease;
}

.tpl-chip:hover {
    background: #e2e8f0;
    color: #1e293b;
    border-color: #94a3b8;
}

.note-textarea {
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.5;
    font-family: inherit;
    margin-bottom: 12px;
}

.editor-footer {
    display: flex;
    justify-content: flex-end;
}

.btn-complete-send {
    background: #ecfdf5;
    border-color: #a7f3d0;
    color: #059669;
    font-weight: 600;
}

.btn-complete-send:hover {
    background: #d1fae5;
    border-color: #6ee7b7;
    color: #047857;
}

.status-options {
    display: grid;
    margin: 12px 0;
}

.status-options :deep(.ant-radio-button-wrapper) {
    text-align: center;
}

.status-card :deep(.ant-alert) {
    margin-bottom: 10px;
}

@media (max-width: 850px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .summary {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .show-page {
        padding: 12px;
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .secret > div {
        grid-template-columns: 65px 1fr 32px;
    }

    dl {
        grid-template-columns: 115px 1fr;
    }
}
</style>
