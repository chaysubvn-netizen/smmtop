<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    config: {
        type: Object,
        default: () => ({}),
    },
});

const stripHtml = (val) => {
    if (!val) return '';
    return String(val)
        .replace(/<p[^>]*>/gi, '')
        .replace(/<\/p>/gi, '\n')
        .replace(/<br\s*[\/]?>/gi, '\n')
        .replace(/<[^>]+>/g, '')
        .trim();
};

watch(
    () => props.form.landing_hero_subtitle,
    (val) => {
        if (val && /<[a-z][\s\S]*>/i.test(val)) {
            props.form.landing_hero_subtitle = stripHtml(val);
        }
    },
    { immediate: true }
);

watch(
    () => props.form.landing_hero_title,
    (val) => {
        if (val && /<[a-z][\s\S]*>/i.test(val)) {
            props.form.landing_hero_title = stripHtml(val);
        }
    },
    { immediate: true }
);

const activeFilter = ref('all'); // 'all', 'flat', 'light', 'dark'
const previewModalOpen = ref(false);
const previewModalUrl = ref('');
const previewModalTitle = ref('');

const themes = [
    {
        id: 'landing1',
        badge: 'GLASS',
        title: 'Apple Liquid Glass',
        themeType: 'dark',
        isFlat: false,
        desc: 'Phong cách VisionOS tông đen đỏ, hiệu ứng kính lỏng, viền phản quang và thanh điều hướng nổi.',
        mockup: 'glass',
    },
    {
        id: 'landing2',
        badge: 'CYBER',
        title: 'Cyberpunk Dark MMO',
        themeType: 'dark',
        isFlat: false,
        desc: 'Tông tối, lưới ma trận, viền sáng Cyan/Tím, phù hợp nền tảng công nghệ cao.',
        mockup: 'cyber',
    },
    {
        id: 'landing3',
        badge: 'CORPORATE',
        title: 'Doanh nghiệp Tối giản',
        themeType: 'light',
        isFlat: false,
        desc: 'Bố cục Bento Grid chuẩn SaaS (Stripe/Linear), tông xám sáng sắc nét, chuyên nghiệp.',
        mockup: 'corporate',
    },
    {
        id: 'landing4',
        badge: 'SWISS',
        title: 'Swiss Tối giản',
        themeType: 'light',
        isFlat: true,
        desc: 'Trắng đen, chữ cực lớn, lưới chặt chẽ đánh số từng phần, một màu nhấn duy nhất.',
        mockup: 'swiss',
    },
    {
        id: 'landing5',
        badge: 'POP',
        title: 'Khối màu Pop',
        themeType: 'light',
        isFlat: true,
        desc: 'Khối màu đặc rực rỡ, sticker nghiêng, dải chữ chạy, viền đen dày. Trẻ trung, nổi bật.',
        mockup: 'pop',
    },
    {
        id: 'landing6',
        badge: 'PRODUCT',
        title: 'Dark Dashboard',
        themeType: 'dark',
        isFlat: true,
        desc: 'Nền tối phẳng, bảng điều khiển mô phỏng có biểu đồ và đơn hàng, khối code API cho đại lý.',
        mockup: 'product',
    },
    {
        id: 'landing7',
        badge: 'EDITORIAL',
        title: 'Tạp chí',
        themeType: 'light',
        isFlat: true,
        desc: 'Nền giấy, chữ có chân, bố cục cột như trang báo, tự hiện 3 bài viết mới nhất của website.',
        mockup: 'editorial',
    },
    {
        id: 'landing8',
        badge: 'FRIENDLY',
        title: 'Thân thiện Pastel',
        themeType: 'light',
        isFlat: true,
        desc: 'Các mảng pastel màu đặc, bo tròn lớn, ô nền tảng nổi nhẹ. Gần gũi, dễ dùng cho người mới.',
        mockup: 'friendly',
    },
];

const filteredThemes = computed(() => {
    if (activeFilter.value === 'flat') {
        return themes.filter(t => t.isFlat);
    }
    if (activeFilter.value === 'light') {
        return themes.filter(t => t.themeType === 'light');
    }
    if (activeFilter.value === 'dark') {
        return themes.filter(t => t.themeType === 'dark');
    }
    return themes;
});

const currentThemeTitle = computed(() => {
    const found = themes.find(t => t.id === props.form.landing_page_theme);
    return found ? found.title : 'Cyberpunk Dark MMO';
});

const getPreviewUrl = (themeId) => {
    const base = props.config?.previewUrl || '/admin/system-settings/preview-auth';
    return `${base}?type=landing&template=${encodeURIComponent(themeId || props.form.landing_page_theme || 'landing1')}`;
};

const selectTheme = (themeId) => {
    props.form.landing_page_theme = themeId;
};

const openPreview = (themeId) => {
    const t = themes.find(x => x.id === themeId);
    previewModalTitle.value = t ? t.title : 'Landing Page';
    previewModalUrl.value = getPreviewUrl(themeId);
    previewModalOpen.value = true;
};

const openCurrentPreview = () => {
    previewModalTitle.value = currentThemeTitle.value;
    previewModalUrl.value = getPreviewUrl(props.form.landing_page_theme);
    previewModalOpen.value = true;
};
</script>

<template>
    <div class="lpc-wrapper">
        <!-- Top Header Row -->
        <div class="lpc-header">
            <h2 class="lpc-title">Cấu hình Landing Page</h2>
            <div class="lpc-actions">
                <button type="button" class="lpc-btn-preview" @click="openCurrentPreview">
                    <i class="ti ti-eye"></i>
                    <span>Xem trước Landing Page</span>
                </button>
                <div class="lpc-switch-wrap">
                    <a-switch
                        v-model:checked="form.enable_landing_page"
                        checked-children="Bật"
                        un-checked-children="Tắt"
                    />
                    <span class="lpc-switch-text">{{ form.enable_landing_page ? 'Bật' : 'Tắt' }}</span>
                </div>
            </div>
        </div>

        <!-- Notification Banner -->
        <div v-if="form.enable_landing_page" class="lpc-alert lpc-alert-success">
            Landing Page chuyên nghiệp đang bật. Đây là bộ mặt của website khi khách truy cập chưa đăng nhập.
        </div>
        <div v-else class="lpc-alert lpc-alert-warning">
            Landing Page đang tắt. Khách chưa đăng nhập sẽ được chuyển hướng thẳng tới trang đăng nhập.
        </div>

        <!-- Selection Heading & Filters -->
        <div class="lpc-filter-bar">
            <div>
                <div class="lpc-section-heading">Chọn Phong Cách Giao Diện (Landing Page Style)</div>
                <div class="lpc-filter-pills">
                    <button
                        type="button"
                        class="lpc-pill"
                        :class="{ active: activeFilter === 'all' }"
                        @click="activeFilter = 'all'"
                    >
                        Tất cả (8)
                    </button>
                    <button
                        type="button"
                        class="lpc-pill"
                        :class="{ active: activeFilter === 'flat' }"
                        @click="activeFilter = 'flat'"
                    >
                        Phẳng (không gradient) (5)
                    </button>
                    <button
                        type="button"
                        class="lpc-pill"
                        :class="{ active: activeFilter === 'light' }"
                        @click="activeFilter = 'light'"
                    >
                        Nền sáng (5)
                    </button>
                    <button
                        type="button"
                        class="lpc-pill"
                        :class="{ active: activeFilter === 'dark' }"
                        @click="activeFilter = 'dark'"
                    >
                        Nền tối (3)
                    </button>
                </div>
            </div>
            <div class="lpc-active-theme-text">
                Đang chọn: <strong>{{ currentThemeTitle }}</strong>
            </div>
        </div>

        <!-- 8 Cards Grid -->
        <div class="lpc-grid">
            <div
                v-for="card in filteredThemes"
                :key="card.id"
                class="lpc-card"
                :class="{ active: form.landing_page_theme === card.id }"
                @click="selectTheme(card.id)"
            >
                <!-- Selection Checkmark Icon -->
                <div v-if="form.landing_page_theme === card.id" class="lpc-check-badge">
                    <i class="ti ti-check"></i>
                </div>

                <div class="lpc-card-top">
                    <span class="lpc-badge">{{ card.badge }}</span>
                    <h3 class="lpc-card-title">{{ card.title }}</h3>
                    <div class="lpc-card-tags">
                        <span class="lpc-tag-type">
                            <span class="lpc-dot" :class="card.themeType"></span>
                            {{ card.themeType === 'dark' ? 'Nền tối' : 'Nền sáng' }}
                        </span>
                        <span v-if="card.isFlat" class="lpc-tag-flat">Phẳng, không gradient</span>
                    </div>
                    <p class="lpc-card-desc">{{ card.desc }}</p>
                </div>

                <!-- Mockup Illustration Box -->
                <div class="lpc-mockup" :class="`mockup-${card.mockup}`">
                    <!-- Glass Mockup -->
                    <template v-if="card.mockup === 'glass'">
                        <div class="mockup-glass-pill">Glass UI</div>
                    </template>

                    <!-- Cyber Mockup -->
                    <template v-if="card.mockup === 'cyber'">
                        <div class="mockup-cyber-code">API 2.0 • 99.9%</div>
                    </template>

                    <!-- Corporate Mockup -->
                    <template v-if="card.mockup === 'corporate'">
                        <div class="mockup-bento-grid">
                            <div class="mockup-bento-box"></div>
                            <div class="mockup-bento-box"></div>
                        </div>
                    </template>

                    <!-- Swiss Mockup -->
                    <template v-if="card.mockup === 'swiss'">
                        <div class="mockup-swiss-left">
                            <span class="mockup-swiss-line lg"></span>
                            <span class="mockup-swiss-line sm"></span>
                            <span class="mockup-swiss-line md"></span>
                        </div>
                        <div class="mockup-swiss-right">
                            <div class="mockup-swiss-square"></div>
                            <div class="mockup-swiss-lines">
                                <span class="mockup-swiss-line xs"></span>
                                <span class="mockup-swiss-line xs"></span>
                            </div>
                        </div>
                    </template>

                    <!-- Pop Mockup -->
                    <template v-if="card.mockup === 'pop'">
                        <div class="mockup-pop-bar black"></div>
                        <div class="mockup-pop-items">
                            <div class="mockup-pop-pill blue"></div>
                            <div class="mockup-pop-pill yellow"></div>
                            <div class="mockup-pop-pill pink"></div>
                        </div>
                    </template>

                    <!-- Product Mockup -->
                    <template v-if="card.mockup === 'product'">
                        <div class="mockup-dashboard-top">
                            <div class="mockup-dash-dot"></div>
                            <div class="mockup-dash-bar"></div>
                        </div>
                        <div class="mockup-dashboard-chart">
                            <div class="mockup-chart-col c1"></div>
                            <div class="mockup-chart-col c2"></div>
                            <div class="mockup-chart-col c3"></div>
                        </div>
                    </template>

                    <!-- Editorial Mockup -->
                    <template v-if="card.mockup === 'editorial'">
                        <div class="mockup-news-col">
                            <span class="mockup-news-line title"></span>
                            <span class="mockup-news-line"></span>
                            <span class="mockup-news-line"></span>
                        </div>
                        <div class="mockup-news-divider"></div>
                        <div class="mockup-news-col">
                            <span class="mockup-news-line title"></span>
                            <span class="mockup-news-line"></span>
                            <span class="mockup-news-line"></span>
                        </div>
                    </template>

                    <!-- Friendly Pastel Mockup -->
                    <template v-if="card.mockup === 'friendly'">
                        <div class="mockup-pastel-lines">
                            <span class="mockup-pastel-line md"></span>
                            <span class="mockup-pastel-line sm"></span>
                        </div>
                        <div class="mockup-pastel-boxes">
                            <div class="mockup-pastel-box b-blue"></div>
                            <div class="mockup-pastel-box b-pink"></div>
                            <div class="mockup-pastel-box b-red"></div>
                        </div>
                    </template>
                </div>

                <!-- Card Bottom Preview Button -->
                <div class="lpc-card-footer">
                    <button
                        type="button"
                        class="lpc-card-preview-btn"
                        @click.stop="openPreview(card.id)"
                    >
                        <i class="ti ti-eye"></i>
                        <span>Xem trước</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footnote Hint -->
        <div class="lpc-footnote">
            Chọn kiểu Landing Page phù hợp thương hiệu. Bấm 'Xem trước' để mở thử ở tab mới (không cần lưu). Các mẫu 'Phẳng' chỉ dùng màu đặc, không gradient, và lấy màu chủ đạo của website làm màu nhấn.
        </div>

        <!-- Form Fields Configuration for Landing Page -->
        <div class="lpc-settings-form">
            <div class="lpc-form-grid">
                <div class="lpc-form-group full-width">
                    <label class="lpc-form-label">Huy hiệu nhỏ Hero (Badge)</label>
                    <a-input
                        v-model:value="form.landing_hero_badge"
                        placeholder="Mặc định: Nền tảng SMM tự động 24/7 hàng đầu Việt Nam"
                        size="large"
                        allow-clear
                    />
                </div>
                <div class="lpc-form-group">
                    <label class="lpc-form-label">Tiêu đề Hero (H1)</label>
                    <a-input
                        v-model:value="form.landing_hero_title"
                        placeholder="Mặc định: Website cung cấp dịch vụ mạng xã hội đa kênh"
                        size="large"
                        allow-clear
                    />
                </div>
                <div class="lpc-form-group">
                    <label class="lpc-form-label">Phụ đề (Subtitle)</label>
                    <a-textarea
                        v-model:value="form.landing_hero_subtitle"
                        placeholder="Mặc định: Hệ thống chuyên cung cấp các tương tác Mạng xã hội như Facebook, Instagram, TikTok, YouTube, Telegram... với tốc độ nhanh, ổn định và chi phí tối ưu nhất."
                        :rows="3"
                        allow-clear
                    />
                </div>
                <div class="lpc-form-group d-flex flex-column justify-content-center">
                    <label class="lpc-form-label">Bật tắt giao diện đặt đơn v1</label>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <a-switch
                            :checked="form.custom_auth_template === 'default'"
                            @update:checked="val => form.custom_auth_template = val ? 'default' : 'custom1'"
                            checked-children="Bật V1"
                            un-checked-children="Tắt V1"
                        />
                        <span style="font-size: 13.5px; color: #475569;">
                            {{ form.custom_auth_template === 'default' ? 'Đang bật giao diện đặt đơn V1' : 'Tắt V1 (Dùng giao diện đặt đơn mới)' }}
                        </span>
                    </div>
                </div>
                <div class="lpc-form-group d-flex flex-column justify-content-center">
                    <label class="lpc-form-label">Thanh điều hướng dưới mobile (Mobile Footer Nav)</label>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <a-switch
                            v-model:checked="form.mobile_footer_enabled"
                            checked-children="Bật"
                            un-checked-children="Tắt"
                        />
                        <span style="font-size: 13.5px; color: #475569;">
                            {{ form.mobile_footer_enabled ? 'Đang bật thanh điều hướng mobile' : 'Tắt thanh điều hướng mobile' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Xem Trước -->
        <a-modal
            v-model:open="previewModalOpen"
            :title="`Xem trước: ${previewModalTitle}`"
            width="90%"
            :footer="null"
            :body-style="{ padding: '0', height: '80vh', overflow: 'hidden' }"
            centered
        >
            <div style="height: 100%; display: flex; flex-direction: column;">
                <div style="padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 13px; color: #64748b;">
                        Đang xem trước giao diện: <strong>{{ previewModalTitle }}</strong>
                    </span>
                    <a-button
                        type="link"
                        size="small"
                        :href="previewModalUrl"
                        target="_blank"
                    >
                        <i class="ti ti-external-link me-1"></i> Mở tab mới
                    </a-button>
                </div>
                <iframe
                    v-if="previewModalOpen"
                    :src="previewModalUrl"
                    style="flex: 1; width: 100%; border: none;"
                />
            </div>
        </a-modal>
    </div>
</template>

<style scoped>
.lpc-wrapper {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    color: #1e293b;
}

/* Header */
.lpc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    flex-wrap: wrap;
    gap: 12px;
}

.lpc-title {
    margin: 0;
    font-size: 19px;
    font-weight: 700;
    color: #0f172a;
}

.lpc-actions {
    display: flex;
    align-items: center;
    gap: 16px;
}

.lpc-btn-preview {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    color: #334155;
    font-size: 13.5px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s ease;
}

.lpc-btn-preview:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}

.lpc-switch-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}

.lpc-switch-text {
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
}

/* Alert Banner */
.lpc-alert {
    padding: 12px 18px;
    border-radius: 8px;
    font-size: 13.5px;
    line-height: 1.5;
    margin-bottom: 22px;
}

.lpc-alert-success {
    background: #f4fbf4;
    border: 1px solid #b7eb8f;
    color: #276722;
}

.lpc-alert-warning {
    background: #fffbe6;
    border: 1px solid #ffe58f;
    color: #d46b08;
}

/* Filter Bar */
.lpc-filter-bar {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 16px;
    flex-wrap: wrap;
    gap: 12px;
}

.lpc-section-heading {
    font-size: 14.5px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 10px;
}

.lpc-filter-pills {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.lpc-pill {
    padding: 6px 14px;
    font-size: 13px;
    font-weight: 500;
    border-radius: 6px;
    border: none;
    background: #f1f5f9;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
}

.lpc-pill:hover {
    background: #e2e8f0;
    color: #1e293b;
}

.lpc-pill.active {
    background: #1677ff;
    color: #ffffff;
    font-weight: 600;
}

.lpc-active-theme-text {
    font-size: 13.5px;
    color: #64748b;
}

.lpc-active-theme-text strong {
    color: #0f172a;
}

/* Grid of Cards */
.lpc-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

@media (max-width: 1280px) {
    .lpc-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 640px) {
    .lpc-grid {
        grid-template-columns: 1fr;
    }
}

.lpc-card {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 16px;
    position: relative;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 270px;
}

.lpc-card:hover {
    border-color: #93c5fd;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
}

.lpc-card.active {
    border-color: #1677ff;
    box-shadow: 0 0 0 1.5px #1677ff, 0 8px 20px rgba(22, 119, 255, 0.12);
}

.lpc-check-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #1677ff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    box-shadow: 0 2px 6px rgba(22, 119, 255, 0.4);
}

.lpc-badge {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    color: #1677ff;
    background: #eff6ff;
    padding: 2.5px 8px;
    border-radius: 4px;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.lpc-card-title {
    margin: 0 0 6px;
    font-size: 15.5px;
    font-weight: 700;
    color: #0f172a;
}

.lpc-card-tags {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #64748b;
    margin-bottom: 8px;
    flex-wrap: wrap;
}

.lpc-tag-type {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.lpc-dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    border-radius: 50%;
}

.lpc-dot.dark {
    background: #0f172a;
}

.lpc-dot.light {
    background: #ffffff;
    border: 1.5px solid #94a3b8;
}

.lpc-tag-flat {
    color: #64748b;
}

.lpc-card-desc {
    margin: 0 0 14px;
    font-size: 12px;
    color: #64748b;
    line-height: 1.45;
    min-height: 35px;
}

/* Mockup Box */
.lpc-mockup {
    height: 82px;
    border-radius: 8px;
    overflow: hidden;
    position: relative;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* 1. Glass */
.mockup-glass {
    background: #0a0406;
    background: radial-gradient(circle at 75% 50%, rgba(225, 29, 72, 0.5), transparent 60%), #0d060a;
    border: 1px solid #27141b;
}

.mockup-glass-pill {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.28);
    border-radius: 999px;
    padding: 5px 16px;
    font-size: 11px;
    color: #ffffff;
    font-weight: 600;
    backdrop-filter: blur(4px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
}

/* 2. Cyber */
.mockup-cyber {
    background: #060b13;
    border: 1px solid #0f2744;
    background-image: linear-gradient(rgba(6, 182, 212, 0.18) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(6, 182, 212, 0.18) 1px, transparent 1px);
    background-size: 12px 12px;
}

.mockup-cyber-code {
    color: #06b6d4;
    font-size: 11.5px;
    font-weight: 700;
    font-family: monospace;
    letter-spacing: 0.5px;
    text-shadow: 0 0 8px rgba(6, 182, 212, 0.7);
}

/* 3. Corporate */
.mockup-corporate {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 12px;
}

.mockup-bento-grid {
    display: flex;
    gap: 8px;
    width: 100%;
    height: 100%;
}

.mockup-bento-box {
    flex: 1;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}

/* 4. Swiss */
.mockup-swiss {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.mockup-swiss-left {
    display: flex;
    flex-direction: column;
    gap: 5px;
    width: 60%;
}

.mockup-swiss-line {
    height: 4px;
    background: #0f172a;
    border-radius: 2px;
}

.mockup-swiss-line.lg { width: 90%; height: 5px; }
.mockup-swiss-line.md { width: 70%; }
.mockup-swiss-line.sm { width: 45%; }
.mockup-swiss-line.xs { width: 32px; height: 3px; background: #94a3b8; }

.mockup-swiss-right {
    display: flex;
    align-items: center;
    gap: 6px;
}

.mockup-swiss-square {
    width: 28px;
    height: 28px;
    background: #2563eb;
    border-radius: 2px;
}

.mockup-swiss-lines {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

/* 5. Pop */
.mockup-pop {
    background: #f8fafc;
    border: 1.5px solid #0f172a;
    padding: 10px 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.mockup-pop-bar {
    width: 100%;
    height: 5px;
    background: #0f172a;
    border-radius: 2px;
}

.mockup-pop-items {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: flex-end;
}

.mockup-pop-pill {
    height: 12px;
    border: 1.5px solid #0f172a;
    border-radius: 999px;
}

.mockup-pop-pill.blue { width: 24px; background: #38bdf8; }
.mockup-pop-pill.yellow { width: 18px; background: #facc15; }
.mockup-pop-pill.pink { width: 20px; background: #f472b6; }

/* 6. Product */
.mockup-product {
    background: #0b0f19;
    border: 1px solid #1e293b;
    padding: 10px 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.mockup-dashboard-top {
    display: flex;
    align-items: center;
    gap: 6px;
}

.mockup-dash-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #3b82f6;
}

.mockup-dash-bar {
    width: 45px;
    height: 4px;
    background: #334155;
    border-radius: 2px;
}

.mockup-dashboard-chart {
    display: flex;
    align-items: flex-end;
    gap: 6px;
    height: 38px;
    justify-content: flex-end;
}

.mockup-chart-col {
    width: 12px;
    border-radius: 2px 2px 0 0;
}

.mockup-chart-col.c1 { height: 16px; background: #3b82f6; }
.mockup-chart-col.c2 { height: 32px; background: #10b981; }
.mockup-chart-col.c3 { height: 24px; background: #06b6d4; }

/* 7. Editorial */
.mockup-editorial {
    background: #fbf9f5;
    border: 1px solid #e7e3db;
    padding: 10px 14px;
    display: flex;
    gap: 10px;
}

.mockup-news-col {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.mockup-news-line {
    height: 3px;
    background: #cbd5e1;
    border-radius: 1px;
}

.mockup-news-line.title {
    height: 5px;
    background: #1e293b;
    width: 80%;
}

.mockup-news-divider {
    width: 1px;
    background: #e2e8f0;
}

/* 8. Friendly */
.mockup-friendly {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.mockup-pastel-lines {
    display: flex;
    flex-direction: column;
    gap: 4px;
    width: 40%;
}

.mockup-pastel-line {
    height: 4px;
    background: #94a3b8;
    border-radius: 2px;
}

.mockup-pastel-line.md { width: 90%; }
.mockup-pastel-line.sm { width: 60%; }

.mockup-pastel-boxes {
    display: flex;
    gap: 6px;
}

.mockup-pastel-box {
    width: 22px;
    height: 22px;
    border-radius: 6px;
}

.mockup-pastel-box.b-blue { background: #60a5fa; }
.mockup-pastel-box.b-pink { background: #f43f5e; }
.mockup-pastel-box.b-red { background: #ef4444; }

/* Card Footer */
.lpc-card-footer {
    display: flex;
    align-items: center;
    padding-top: 4px;
}

.lpc-card-preview-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: none;
    border: none;
    color: #1677ff;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    padding: 0;
    transition: color 0.15s ease;
}

.lpc-card-preview-btn:hover {
    color: #0958d9;
    text-decoration: underline;
}

/* Footnote */
.lpc-footnote {
    font-size: 13px;
    color: #64748b;
    line-height: 1.55;
    margin: 18px 0 24px;
}

/* Settings Form Grid */
.lpc-settings-form {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
}

.lpc-form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

@media (max-width: 768px) {
    .lpc-form-grid {
        grid-template-columns: 1fr;
    }
}

.lpc-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.lpc-form-group.full-width {
    grid-column: 1 / -1;
}

.lpc-form-label {
    font-size: 13.5px;
    font-weight: 600;
    color: #334155;
}
</style>
