<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    CaretRightOutlined,
    CheckCircleFilled,
    CheckOutlined,
    CloseCircleFilled,
    CopyOutlined,
    DatabaseOutlined,
    EditOutlined,
    EyeOutlined,
    FileTextOutlined,
    InfoCircleOutlined,
    PauseOutlined,
    PlusOutlined,
    SafetyCertificateOutlined,
    SaveOutlined,
    UploadOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    isChildSite: {
        type: Boolean,
        default: false,
    },
    config: {
        type: Object,
        default: () => ({}),
    },
});

const saving = ref(false);
const txtFile = ref(null);
const txtFileName = ref('');
const duplicatesResult = ref([]);
const errors = reactive({});

const form = reactive({
    items: '',
});

// Settings matching screenshots
const checkLiveType = ref(props.product?.check_live_type || 'clone_via_fb');
const sellingPriority = ref(props.product?.selling_priority || 'last_checked_live');

// Check live FB state
const isChecking = ref(false);
const shouldStop = ref(false);
const liveAccounts = ref([]);
const dieAccounts = ref([]);
const liveCount = ref(0);
const dieCount = ref(0);
const checkedCount = ref(0);
const totalToCheck = ref(0);
const showDieModal = ref(false);

const lineCount = computed(() => {
    if (!form.items) return 0;
    return form.items
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line.length > 0 && (line.includes('|') || line.includes('\t') || line.includes(':'))).length;
});

const progressPercent = computed(() => {
    if (totalToCheck.value <= 0) return 0;
    return Math.min(100, Math.floor((checkedCount.value / totalToCheck.value) * 100));
});

const money = (value) => `${new Intl.NumberFormat('vi-VN').format(Number(value || 0))}₫`;
const number = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0));

function chooseTxtFile(info) {
    const raw = info?.file?.originFileObj || info?.file || null;
    const file = raw instanceof File ? raw : (raw?.originFileObj instanceof File ? raw.originFileObj : null);
    
    txtFile.value = file;
    txtFileName.value = raw?.name || file?.name || '';

    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const content = e.target?.result;
            if (typeof content === 'string' && content.trim()) {
                const addedText = content.trim();
                if (form.items && form.items.trim()) {
                    form.items = form.items.trim() + '\n' + addedText;
                } else {
                    form.items = addedText;
                }
                const linesAdded = addedText.split('\n').filter((l) => l.trim()).length;
                message.success(`Đã đọc ${linesAdded} dòng từ file ${txtFileName.value}!`);
            }
        };
        reader.onerror = () => {
            message.error('Không thể đọc file đã chọn.');
        };
        reader.readAsText(file);
    }
}

function clearFile() {
    txtFile.value = null;
    txtFileName.value = '';
}

function clearErrors() {
    Object.keys(errors).forEach((key) => delete errors[key]);
}

/** Extract UID from clone account line */
function get_uid(line) {
    if (!line) return '';
    const trimmed = line.trim();
    const parts = trimmed.split(/[|\t:]/);
    const first = parts[0]?.trim() || '';
    const match = first.match(/\d{5,}/);
    return match ? match[0] : first;
}

/** Check a single account line */
async function checkSingleLine(line) {
    const uid = get_uid(line);
    if (!uid) {
        return { isLive: false, line };
    }

    const url = 'https://graph.facebook.com/' + uid + '/picture?type=normal';
    try {
        const response = await fetch(url, { redirect: 'follow' });
        if (/100x100/.test(response.url)) {
            return { isLive: true, line, uid };
        } else {
            return { isLive: false, line, uid };
        }
    } catch (e) {
        // Fallback to server proxy check if browser blocked fetch/cors
        try {
            const { data } = await window.axios.post(props.config.checkLiveUrl, { uid });
            const isLive = Boolean(data?.data?.is_live);
            return { isLive, line, uid };
        } catch (serverErr) {
            return { isLive: false, line, uid };
        }
    }
}

/** Start checking accounts live progress */
async function startCheckLive() {
    if (!form.items || !form.items.trim()) {
        message.warning('Vui lòng nhập danh sách tài khoản trước khi kiểm tra live.');
        return;
    }

    const rawLines = form.items
        .split('\n')
        .map((l) => l.trim())
        .filter((l) => l.length > 0 && (l.includes('|') || l.includes('\t') || l.includes(':')));

    if (rawLines.length === 0) {
        message.warning('Không tìm thấy tài khoản hợp lệ (định dạng: tk|mk|2fa).');
        return;
    }

    isChecking.value = true;
    shouldStop.value = false;
    liveAccounts.value = [];
    dieAccounts.value = [];
    liveCount.value = 0;
    dieCount.value = 0;
    checkedCount.value = 0;
    totalToCheck.value = rawLines.length;

    // Concurrency pool of 3 to speed up check while avoiding browser limits
    const concurrency = 3;
    let currentIndex = 0;

    async function worker() {
        while (currentIndex < rawLines.length && !shouldStop.value) {
            const idx = currentIndex++;
            const line = rawLines[idx];
            const result = await checkSingleLine(line);

            if (result.isLive) {
                liveCount.value++;
                liveAccounts.value.push(line);
            } else {
                dieCount.value++;
                dieAccounts.value.push(line);
            }
            checkedCount.value++;
        }
    }

    const workers = [];
    for (let w = 0; w < concurrency; w++) {
        workers.push(worker());
    }

    await Promise.all(workers);

    isChecking.value = false;
    if (shouldStop.value) {
        message.info(`Đã dừng kiểm tra. Đã kiểm tra: ${checkedCount.value}/${totalToCheck.value}`);
    } else {
        message.success(`Kiểm tra hoàn tất: ${liveCount.value} Live, ${dieCount.value} Die.`);
    }
}

function stopCheckLive() {
    shouldStop.value = true;
}

function applyOnlyLive() {
    if (liveAccounts.value.length === 0) {
        message.warning('Không có tài khoản Live nào.');
        return;
    }
    form.items = liveAccounts.value.join('\n');
    message.success(`Đã cập nhật danh sách gồm ${liveAccounts.value.length} tài khoản Live.`);
}

function copyDieAccounts() {
    if (dieAccounts.value.length === 0) return;
    navigator.clipboard.writeText(dieAccounts.value.join('\n'));
    message.success('Đã sao chép danh sách tài khoản Die vào bộ nhớ tạm.');
}

async function submit() {
    if (!form.items?.trim() && !txtFile.value) {
        message.warning('Vui lòng nhập danh sách tài khoản hoặc chọn file .txt!');
        return;
    }

    saving.value = true;
    clearErrors();
    duplicatesResult.value = [];

    try {
        const data = new FormData();
        data.append('items', form.items || '');
        data.append('check_live_type', checkLiveType.value || 'none');
        data.append('selling_priority', sellingPriority.value || 'last_checked_live');
        data.append('default_live_status', 'live');

        if (txtFile.value instanceof File) {
            data.append('file', txtFile.value);
        }

        const response = await window.axios.post(props.config.storeItemsUrl, data, {
            headers: { Accept: 'application/json' },
        });

        message.success(response.data?.message || 'Đã thêm sản phẩm vào kho thành công!');

        if (Array.isArray(response.data?.duplicates) && response.data.duplicates.length > 0) {
            duplicatesResult.value = response.data.duplicates;
            form.items = '';
            clearFile();
            router.reload({ only: ['product'] });
        } else {
            router.visit(response.data?.redirect || props.config.indexUrl);
        }
    } catch (error) {
        Object.assign(errors, error.response?.data?.errors || {});
        message.error(
            error.response?.data?.message ||
                Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
                'Không thể thêm sản phẩm vào kho.',
        );
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head :title="`Thêm vào kho: ${product.name} - Admin`" />
    <AppShell admin>
        <main class="add-items-page">
            <header class="page-head">
                <div>
                    <span>ADMIN / SẢN PHẨM / NHẬP KHO #{{ product.id }}</span>
                    <h1>Thêm sản phẩm vào: {{ product.name }}</h1>
                    <p>Nhập danh sách tài khoản sản phẩm theo định dạng <code>username|password|2fa</code>.</p>
                </div>
                <div class="head-actions">
                    <Link v-if="config.editUrl" :href="config.editUrl">
                        <a-button>
                            <EditOutlined /> Sửa sản phẩm
                        </a-button>
                    </Link>
                    <Link :href="config.indexUrl">
                        <a-button>
                            <ArrowLeftOutlined /> Quay lại danh sách
                        </a-button>
                    </Link>
                </div>
            </header>

            <div class="layout">
                <section class="main-column">
                    <a-card :bordered="false" class="form-card">
                        <template #title>
                            <PlusOutlined /> Nhập dữ liệu tài khoản vào kho
                        </template>

                        <a-form layout="vertical" @submit.prevent="submit">
                            <!-- Settings matching screenshots -->
                            <div class="grid-settings">
                                <a-form-item label="Check live tài khoản:">
                                    <a-select v-model:value="checkLiveType" class="wide" :disabled="isChildSite">
                                        <a-select-option value="clone_via_fb">Clone Via Facebook</a-select-option>
                                        <a-select-option value="none">Không check live</a-select-option>
                                    </a-select>
                                </a-form-item>

                                <a-form-item label="Tài khoản nào trong kho hàng được ưu tiên bán trước?">
                                    <a-select v-model:value="sellingPriority" class="wide" :disabled="isChildSite">
                                        <a-select-option value="last_checked_live">Check live gần nhất</a-select-option>
                                        <a-select-option value="fifo">Cũ nhất trước (FIFO)</a-select-option>
                                        <a-select-option value="lifo">Mới nhất trước (LIFO)</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </div>

                            <!-- Facebook Live Check Tool Box -->
                            <div v-if="checkLiveType === 'clone_via_fb'" class="live-check-box">
                                <div class="live-check-head">
                                    <div class="live-check-title">
                                        <SafetyCertificateOutlined style="color: #1677ff; font-size: 16px;" />
                                        <span>Kiểm tra Live / Die Facebook:</span>
                                    </div>
                                    <div class="live-check-counts">
                                        <span
                                            id="liveCount"
                                            class="count-tag live"
                                            :style="{ display: liveCount > 0 || isChecking ? 'inline-flex' : 'none' }"
                                        >
                                            <CheckCircleFilled /> Live: <b>{{ liveCount }}</b>
                                        </span>
                                        <span
                                            id="dieCount"
                                            class="count-tag die"
                                            :style="{ display: dieCount > 0 || isChecking ? 'inline-flex' : 'none' }"
                                        >
                                            <CloseCircleFilled /> Die: <b>{{ dieCount }}</b>
                                        </span>
                                        <span v-if="totalToCheck > 0" class="count-tag total">
                                            {{ checkedCount }}/{{ totalToCheck }}
                                        </span>
                                    </div>
                                </div>

                                <div v-if="isChecking || totalToCheck > 0" class="live-progress-row">
                                    <a-progress
                                        :percent="progressPercent"
                                        :status="isChecking ? 'active' : 'normal'"
                                        :stroke-color="{ from: '#108ee9', to: '#52c41a' }"
                                    />
                                </div>

                                <div class="live-check-actions">
                                    <a-button
                                        id="btnStart"
                                        type="primary"
                                        :loading="isChecking"
                                        :disabled="lineCount === 0 || isChildSite"
                                        @click="startCheckLive"
                                    >
                                        <CaretRightOutlined /> {{ isChecking ? 'Đang kiểm tra...' : 'Bắt đầu kiểm tra live FB' }}
                                    </a-button>

                                    <a-button v-if="isChecking" danger @click="stopCheckLive">
                                        <PauseOutlined /> Dừng
                                    </a-button>

                                    <a-button
                                        v-if="liveAccounts.length > 0 && !isChecking"
                                        class="btn-keep-live"
                                        @click="applyOnlyLive"
                                    >
                                        <CheckOutlined /> Chỉ nhập {{ liveAccounts.length }} tài khoản LIVE
                                    </a-button>

                                    <a-button
                                        v-if="dieAccounts.length > 0 && !isChecking"
                                        danger
                                        ghost
                                        @click="showDieModal = true"
                                    >
                                        <EyeOutlined /> Xem {{ dieAccounts.length }} tài khoản DIE
                                    </a-button>
                                </div>
                            </div>

                            <a-form-item
                                :validate-status="errors.items ? 'error' : ''"
                                :help="errors.items?.[0]"
                            >
                                <template #label>
                                    <div class="label-row">
                                        <span>Danh sách tài khoản (mỗi dòng 1 sản phẩm)</span>
                                        <a-tag color="blue">{{ lineCount }} dòng hợp lệ</a-tag>
                                    </div>
                                </template>
                                <a-textarea
                                    v-model:value="form.items"
                                    :rows="13"
                                    class="mono-textarea"
                                    :disabled="isChildSite || isChecking"
                                    placeholder="Nhập định dạng: tk|mk|2fa&#10;Mỗi dòng là một sản phẩm&#10;&#10;Ví dụ:&#10;100012345678|password1|2fa_code1&#10;100087654321|password2|2fa_code2&#10;username3|password3"
                                />
                                <small class="hint">
                                    Định dạng: <code>username|password|2fa</code> (mỗi dòng là một sản phẩm, trường <code>2fa</code> có thể để trống).
                                </small>
                            </a-form-item>

                            <a-form-item
                                label="Hoặc tải lên file TXT"
                                :validate-status="errors.file ? 'error' : ''"
                                :help="errors.file?.[0]"
                            >
                                <div class="upload-row">
                                    <a-upload
                                        :show-upload-list="false"
                                        :before-upload="() => false"
                                        :disabled="isChildSite || isChecking"
                                        accept=".txt,text/plain"
                                        @change="chooseTxtFile"
                                    >
                                        <a-button :disabled="isChildSite || isChecking">
                                            <UploadOutlined /> Chọn file .TXT
                                        </a-button>
                                    </a-upload>
                                    <span v-if="txtFileName" class="file-chip">
                                        <FileTextOutlined /> {{ txtFileName }}
                                        <a-button type="link" danger size="small" @click="clearFile">Xóa</a-button>
                                    </span>
                                    <span v-else class="hint-inline">Chưa chọn file (tối đa 5MB)</span>
                                </div>
                            </a-form-item>

                            <a-alert type="info" show-icon class="info-box">
                                <template #message>Lưu ý khi nhập kho</template>
                                <template #description>
                                    <ul class="note-list">
                                        <li>Hệ thống tự động kiểm tra và bỏ qua các tài khoản trùng lặp trong cùng sản phẩm.</li>
                                        <li>Định dạng chuẩn: <code>username|password|2fa</code> (phần <code>2fa</code> không bắt buộc).</li>
                                        <li>Có thể vừa dán văn bản trực tiếp vừa đính kèm file <code>.txt</code>.</li>
                                    </ul>
                                </template>
                            </a-alert>

                            <a-alert
                                v-if="duplicatesResult.length"
                                type="warning"
                                show-icon
                                class="dup-box"
                                :message="`Đã bỏ qua ${duplicatesResult.length} tài khoản trùng lặp:`"
                            >
                                <template #description>
                                    <pre class="dup-pre">{{ duplicatesResult.join('\n') }}</pre>
                                </template>
                            </a-alert>

                            <div class="submit-row">
                                <Link :href="config.indexUrl">
                                    <a-button>Hủy</a-button>
                                </Link>
                                <a-button
                                    type="primary"
                                    size="large"
                                    :loading="saving"
                                    :disabled="isChildSite || isChecking"
                                    @click="submit"
                                >
                                    <SaveOutlined /> Thêm vào kho
                                </a-button>
                            </div>
                        </a-form>
                    </a-card>
                </section>

                <aside class="side-column">
                    <a-card :bordered="false" class="form-card">
                        <template #title>
                            <InfoCircleOutlined /> Thông tin sản phẩm
                        </template>

                        <div v-if="product.image_url" class="prod-thumb-wrap">
                            <img :src="product.image_url" :alt="product.name" class="prod-thumb" />
                        </div>

                        <div class="meta-list">
                            <div class="meta-item">
                                <small>Tên sản phẩm</small>
                                <b>{{ product.name }}</b>
                            </div>
                            <div v-if="product.sku" class="meta-item">
                                <small>Mã SKU</small>
                                <code>{{ product.sku }}</code>
                            </div>
                            <div class="meta-item">
                                <small>Giá bán</small>
                                <div v-if="product.sale_price">
                                    <span class="old-price">{{ money(product.price) }}</span>
                                    <b class="sale-price">{{ money(product.sale_price) }}</b>
                                </div>
                                <b v-else class="sale-price">{{ money(product.price) }}</b>
                            </div>
                        </div>

                        <a-divider style="margin: 14px 0" />

                        <div class="stock-summary">
                            <div class="stock-box green">
                                <DatabaseOutlined />
                                <div>
                                    <span>Tồn kho (chưa bán)</span>
                                    <b>{{ number(product.available_stock) }}</b>
                                </div>
                            </div>
                            <div class="stock-grid-2">
                                <div class="stock-mini">
                                    <span>Tổng đã thêm</span>
                                    <b>{{ number(product.total_items) }}</b>
                                </div>
                                <div class="stock-mini">
                                    <span>Đã bán</span>
                                    <b>{{ number(product.sold_count) }}</b>
                                </div>
                            </div>

                            <div
                                v-if="product.check_live_type === 'clone_via_fb' || checkLiveType === 'clone_via_fb'"
                                class="stock-live-card"
                            >
                                <div class="stock-live-row">
                                    <span><CheckCircleFilled style="color: #52c41a;" /> Kho Live hiện tại:</span>
                                    <b style="color: #52c41a;">{{ number(product.in_stock_live_count ?? 0) }}</b>
                                </div>
                                <div class="stock-live-row">
                                    <span><CloseCircleFilled style="color: #ff4d4f;" /> Kho Die phát hiện:</span>
                                    <b style="color: #ff4d4f;">{{ number(product.in_stock_die_count ?? 0) }}</b>
                                </div>
                            </div>
                        </div>
                    </a-card>
                </aside>
            </div>

            <!-- Modal xem tài khoản DIE -->
            <a-modal
                v-model:open="showDieModal"
                title="Danh sách tài khoản DIE (Checkpoint / Không tồn tại)"
                :footer="null"
                width="650px"
            >
                <div style="margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="color: #ff4d4f; font-weight: 600;">Tổng số: {{ dieAccounts.length }} tài khoản DIE</span>
                    <a-button type="primary" size="small" @click="copyDieAccounts">
                        <CopyOutlined /> Sao chép toàn bộ
                    </a-button>
                </div>
                <a-textarea :value="dieAccounts.join('\n')" :rows="12" readonly class="mono-textarea" />
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.add-items-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb;
}

.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}

.page-head > div > span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800;
}

.page-head h1 {
    margin: 4px 0;
    font-size: 24px;
    color: #0f172a;
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px;
}

.head-actions {
    display: flex;
    gap: 8px;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 350px;
    gap: 14px;
    align-items: start;
}

.form-card {
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    box-shadow: none;
}

.grid-settings {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 14px;
    background: #f8fafc;
    padding: 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
}

.wide {
    width: 100%;
}

.live-check-box {
    background: #f0f7ff;
    border: 1px solid #bae0ff;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 16px;
}

.live-check-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 10px;
}

.live-check-title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
    color: #0958d9;
}

.live-check-counts {
    display: flex;
    align-items: center;
    gap: 8px;
}

.count-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    padding: 3px 10px;
    border-radius: 6px;
    font-weight: 600;
}

.count-tag.live {
    background: #f6ffed;
    color: #389e0d;
    border: 1px solid #b7eb8f;
}

.count-tag.die {
    background: #fff2f0;
    color: #cf1322;
    border: 1px solid #ffa39e;
}

.count-tag.total {
    background: #ffffff;
    color: #595959;
    border: 1px solid #d9d9d9;
}

.live-progress-row {
    margin-bottom: 10px;
}

.live-check-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.btn-keep-live {
    border-color: #52c41a !important;
    color: #389e0d !important;
}

.btn-keep-live:hover {
    background: #f6ffed !important;
}

.label-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mono-textarea {
    font-family: 'JetBrains Mono', Consolas, monospace;
    font-size: 12.5px;
}

.hint {
    display: block;
    margin-top: 6px;
    color: #64748b;
    font-size: 11px;
}

.upload-row {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.file-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 8px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 12px;
    font-weight: 600;
}

.hint-inline {
    color: #94a3b8;
    font-size: 12px;
}

.info-box {
    margin-bottom: 16px;
    border-radius: 10px;
}

.note-list {
    margin: 4px 0 0;
    padding-left: 18px;
    font-size: 12px;
}

.dup-box {
    margin-bottom: 16px;
    border-radius: 10px;
}

.dup-pre {
    max-height: 160px;
    overflow: auto;
    margin: 8px 0 0;
    padding: 8px 10px;
    border-radius: 6px;
    background: #fffbeb;
    font-size: 11px;
}

.submit-row {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 8px;
}

.prod-thumb-wrap {
    margin-bottom: 14px;
    padding: 10px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    text-align: center;
}

.prod-thumb {
    max-width: 100%;
    max-height: 140px;
    object-fit: contain;
    border-radius: 6px;
}

.meta-list {
    display: grid;
    gap: 12px;
}

.meta-item {
    display: grid;
    gap: 3px;
}

.meta-item small {
    color: #64748b;
    font-size: 11px;
}

.meta-item b {
    font-size: 13.5px;
    color: #0f172a;
}

.old-price {
    text-decoration: line-through;
    color: #94a3b8;
    font-size: 12px;
    margin-right: 8px;
}

.sale-price {
    color: #16a34a !important;
    font-size: 16px !important;
}

.stock-summary {
    display: grid;
    gap: 10px;
}

.stock-box.green {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #16a34a;
    font-size: 22px;
}

.stock-box.green div {
    display: grid;
}

.stock-box.green span {
    font-size: 11px;
    color: #15803d;
    font-weight: 600;
}

.stock-box.green b {
    font-size: 20px;
    font-weight: 800;
    color: #16a34a;
}

.stock-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.stock-mini {
    padding: 10px 12px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: grid;
}

.stock-mini span {
    font-size: 11px;
    color: #64748b;
}

.stock-mini b {
    margin-top: 2px;
    font-size: 16px;
    color: #0f172a;
}

.stock-live-card {
    padding: 10px 12px;
    border-radius: 10px;
    background: #fcfcfd;
    border: 1px solid #e2e8f0;
    display: grid;
    gap: 6px;
}

.stock-live-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
}

.stock-live-row span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #475569;
}

@media (max-width: 960px) {
    .layout {
        grid-template-columns: 1fr;
    }
    .grid-settings {
        grid-template-columns: 1fr;
    }
}
</style>
