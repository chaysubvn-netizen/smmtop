<template>
    <section
        id="faq"
        class="landing-faq-section"
        :style="{
            padding: '88px 0',
            background: t.sectionBg,
            borderTop: theme === 'neon' || theme === 'dark' ? '1px solid rgba(255,255,255,0.06)' : 'none',
        }"
    >
        <div style="width: 100%; max-width: 960px; margin: 0 auto; padding: 0 20px;">
            <!-- Header -->
            <div style="text-align: center; max-width: 640px; margin: 0 auto 36px;">
                <h2
                    :style="{
                        fontSize: '32px',
                        fontWeight: 800,
                        color: t.titleColor,
                        margin: '0 0 12px',
                        letterSpacing: '-0.3px',
                        position: 'relative',
                        display: 'inline-block',
                        paddingBottom: '14px',
                    }"
                >
                    Câu Hỏi Thường Gặp (FAQ)
                    <span
                        :style="{
                            position: 'absolute',
                            bottom: 0,
                            left: '50%',
                            transform: 'translateX(-50%)',
                            width: '70px',
                            height: '4px',
                            borderRadius: '999px',
                            background: t.underline,
                        }"
                    />
                </h2>
                <p :style="{ fontSize: '15px', color: t.subColor, margin: '8px 0 0', lineHeight: 1.6 }">
                    Giải đáp nhanh các thắc mắc phổ biến về quy trình đặt đơn, thời gian nạp tiền và chính sách bảo hành tự động.
                </p>
            </div>

            <!-- Category Filter Pills -->
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 28px;">
                <button
                    v-for="cat in categories"
                    :key="cat.key"
                    type="button"
                    @click="activeCat = cat.key"
                    :style="{
                        padding: '8px 18px',
                        borderRadius: '999px',
                        fontSize: '13.5px',
                        fontWeight: 600,
                        border: '1.5px solid',
                        borderColor: activeCat === cat.key ? (t.pillActiveBg.startsWith('linear') ? 'transparent' : t.pillActiveBg) : t.pillBorder,
                        background: activeCat === cat.key ? t.pillActiveBg : t.pillBg,
                        color: activeCat === cat.key ? t.pillActiveText : t.pillText,
                        cursor: 'pointer',
                        transition: 'all 0.2s ease',
                    }"
                >
                    {{ cat.label }}
                </button>
            </div>

            <!-- FAQ Accordion -->
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div
                    v-for="(item, idx) in filteredFaqs"
                    :key="idx"
                    :style="{
                        background: t.cardBg,
                        border: `1.5px solid ${openIdx === idx ? t.activeBorder : t.cardBorder}`,
                        borderRadius: '16px',
                        padding: '18px 22px',
                        boxShadow: openIdx === idx ? t.activeShadow : '0 2px 8px rgba(0, 0, 0, 0.03)',
                        transition: 'all 0.25s ease',
                    }"
                >
                    <div
                        @click="openIdx = openIdx === idx ? -1 : idx"
                        style="display: flex; align-items: center; justify-content: space-between; gap: 14px; cursor: pointer; user-select: none;"
                    >
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <span
                                :style="{
                                    width: '28px',
                                    height: '28px',
                                    borderRadius: '8px',
                                    background: t.accentSoft,
                                    color: t.accent,
                                    fontSize: '13px',
                                    fontWeight: 800,
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    flexShrink: 0,
                                }"
                            >
                                {{ idx + 1 }}
                            </span>
                            <span :style="{ fontSize: '15.5px', fontWeight: 700, color: t.questionColor, lineHeight: 1.45 }">
                                {{ item.q }}
                            </span>
                        </div>
                        <span
                            :style="{
                                width: '30px',
                                height: '30px',
                                borderRadius: '50%',
                                background: openIdx === idx ? t.accentSoft : 'transparent',
                                color: openIdx === idx ? t.accent : t.subColor,
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                flexShrink: 0,
                                transform: openIdx === idx ? 'rotate(180deg)' : 'rotate(0deg)',
                                transition: 'transform 0.25s ease',
                            }"
                        >
                            <i class="ti ti-chevron-down" style="font-size: 18px;"></i>
                        </span>
                    </div>

                    <div
                        v-if="openIdx === idx"
                        :style="{
                            marginTop: '14px',
                            paddingTop: '14px',
                            paddingLeft: '40px',
                            borderTop: `1px dashed ${t.cardBorder}`,
                            fontSize: '14.5px',
                            lineHeight: 1.7,
                            color: t.answerColor,
                        }"
                    >
                        {{ item.a }}
                    </div>
                </div>
            </div>

            <!-- Bottom Quick CTA -->
            <div
                :style="{
                    marginTop: '32px',
                    background: t.ctaBg,
                    border: `1.5px solid ${t.ctaBorder}`,
                    borderRadius: '18px',
                    padding: '22px 26px',
                    display: 'flex',
                    flexWrap: 'wrap',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '16px',
                }"
            >
                <div>
                    <div :style="{ fontSize: '16.5px', fontWeight: 700, color: t.titleColor }">
                        Vẫn còn câu hỏi cần giải đáp?
                    </div>
                    <div :style="{ fontSize: '13.5px', color: t.subColor, marginTop: '3px' }">
                        Đăng nhập để gửi Ticket hỗ trợ hoặc trải nghiệm trực tiếp hệ thống ngay hôm nay.
                    </div>
                </div>
                <Link
                    :href="isLoggedIn ? '/ticket' : '/auth/register'"
                    :style="{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '8px',
                        padding: '11px 22px',
                        borderRadius: '10px',
                        background: t.btnBg,
                        color: '#ffffff',
                        fontSize: '14px',
                        fontWeight: 700,
                        textDecoration: 'none',
                        boxShadow: '0 8px 20px rgba(0, 0, 0, 0.16)',
                    }"
                >
                    <i class="ti ti-message-circle"></i>
                    <span>{{ isLoggedIn ? 'Gửi hỗ trợ ngay' : 'Đăng ký miễn phí' }}</span>
                </Link>
            </div>
        </div>
    </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    theme: {
        type: String,
        default: 'indigo',
    },
    isLoggedIn: {
        type: Boolean,
        default: false,
    },
});

const activeCat = ref('all');
const openIdx = ref(0);

const FAQ_DATA = [
    {
        cat: 'order',
        q: 'Sử dụng dịch vụ có cần cung cấp mật khẩu tài khoản mạng xã hội không?',
        a: 'Tuyệt đối KHÔNG. Hệ thống chỉ yêu cầu Link bài viết, Link trang cá nhân hoặc UID công khai. Chúng tôi không bao giờ hỏi mật khẩu tài khoản Facebook, TikTok, Instagram hay YouTube của bạn.',
    },
    {
        cat: 'recharge',
        q: 'Nạp tiền vào hệ thống bao lâu thì được cộng số dư?',
        a: 'Hệ thống nạp tiền qua Ngân hàng (VietQR) và USDT hoạt động tự động 24/7. Chỉ cần chuyển khoản đúng nội dung hệ thống cung cấp, tiền sẽ được cộng tự động sau 5 – 30 giây.',
    },
    {
        cat: 'order',
        q: 'Đơn hàng bị thiếu, chạy chậm hoặc tụt tương tác thì xử lý thế nào?',
        a: 'Bạn có thể bấm trực tiếp nút Cập nhật tiến độ, nút Bảo hành (với các máy chủ có bảo hành) hoặc nút Hủy đơn ngay tại cột Thao tác trong bảng Lịch sử đơn hàng. Nếu đơn lỗi, hệ thống sẽ hoàn tiền phần chưa chạy về số dư.',
    },
    {
        cat: 'order',
        q: 'Thời gian hoàn thành một đơn hàng mất bao lâu?',
        a: 'Tùy theo máy chủ bạn chọn (máy chủ tốc độ cao thường bắt đầu sau 1–5 phút, các máy chủ tự nhiên/giá rẻ sẽ lên đều đặn để đảm bảo an toàn). Bạn có thể xem tiến độ tham khảo trực tiếp ngay trước khi đặt đơn.',
    },
    {
        cat: 'agency',
        q: 'Tôi có thể đăng ký làm Cộng tác viên / Đại lý hoặc tạo Website riêng không?',
        a: 'Có. Hệ thống tự động nâng cấp bậc tài khoản (Cộng tác viên, Đại lý, Nhà phân phối) để hưởng giá chiết khấu tốt hơn khi đạt mốc tổng nạp. Ngoài ra bạn có thể tạo Website con bán dịch vụ riêng và kết nối API v1/v2 tự động.',
    },
    {
        cat: 'agency',
        q: 'Tài khoản trên website có được bảo mật an toàn không?',
        a: 'Hệ thống trang bị bảo mật nhiều lớp: mã hóa mật khẩu Bcrypt, xác thực 2 lớp (Google Authenticator 2FA), chống tấn công Brute-Force, CSRF/XSS và ghi nhận lịch sử đăng nhập theo IP.',
    },
];

const THEMES = {
    indigo: {
        sectionBg: '#f8fafc',
        titleColor: '#0f172a',
        subColor: '#64748b',
        underline: 'linear-gradient(90deg, #ef4444, #f97316)',
        cardBg: '#ffffff',
        cardBorder: '#e2e8f0',
        activeBorder: '#2563eb',
        activeShadow: '0 14px 30px rgba(37, 99, 235, 0.12)',
        questionColor: '#0f172a',
        answerColor: '#475569',
        accent: '#2563eb',
        accentSoft: '#eff6ff',
        pillBg: '#ffffff',
        pillBorder: '#e2e8f0',
        pillText: '#475569',
        pillActiveBg: '#2563eb',
        pillActiveText: '#ffffff',
        ctaBg: 'linear-gradient(135deg, #eff6ff 0%, #f5f3ff 100%)',
        ctaBorder: '#dbeafe',
        btnBg: 'linear-gradient(135deg, #2563eb 0%, #4f46e5 100%)',
    },
    emerald: {
        sectionBg: '#f0fdf4',
        titleColor: '#064e3b',
        subColor: '#475569',
        underline: 'linear-gradient(90deg, #10b981, #f59e0b)',
        cardBg: '#ffffff',
        cardBorder: '#d1fae5',
        activeBorder: '#059669',
        activeShadow: '0 14px 30px rgba(5, 150, 105, 0.14)',
        questionColor: '#064e3b',
        answerColor: '#475569',
        accent: '#059669',
        accentSoft: '#ecfdf5',
        pillBg: '#ffffff',
        pillBorder: '#a7f3d0',
        pillText: '#065f46',
        pillActiveBg: '#059669',
        pillActiveText: '#ffffff',
        ctaBg: 'linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%)',
        ctaBorder: '#a7f3d0',
        btnBg: 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
    },
    neon: {
        sectionBg: '#111116',
        titleColor: '#ffffff',
        subColor: '#a1a1aa',
        underline: 'linear-gradient(90deg, #a855f7, #ec4899)',
        cardBg: 'rgba(24, 24, 27, 0.9)',
        cardBorder: 'rgba(255, 255, 255, 0.09)',
        activeBorder: '#a855f7',
        activeShadow: '0 14px 34px rgba(147, 51, 234, 0.25)',
        questionColor: '#ffffff',
        answerColor: '#d4d4d8',
        accent: '#c084fc',
        accentSoft: 'rgba(168, 85, 247, 0.18)',
        pillBg: 'rgba(24, 24, 27, 0.9)',
        pillBorder: 'rgba(255, 255, 255, 0.14)',
        pillText: '#d4d4d8',
        pillActiveBg: 'linear-gradient(135deg, #9333ea, #ec4899)',
        pillActiveText: '#ffffff',
        ctaBg: 'linear-gradient(135deg, rgba(147, 51, 234, 0.16) 0%, rgba(236, 72, 153, 0.14) 100%)',
        ctaBorder: 'rgba(192, 132, 252, 0.3)',
        btnBg: 'linear-gradient(135deg, #9333ea 0%, #ec4899 100%)',
    },
    amber: {
        sectionBg: '#0f172a',
        titleColor: '#f8fafc',
        subColor: '#94a3b8',
        underline: 'linear-gradient(90deg, #f59e0b, #ef4444)',
        cardBg: 'rgba(30, 41, 59, 0.8)',
        cardBorder: 'rgba(255, 255, 255, 0.08)',
        activeBorder: '#f59e0b',
        activeShadow: '0 14px 34px rgba(245, 158, 11, 0.2)',
        questionColor: '#f8fafc',
        answerColor: '#cbd5e1',
        accent: '#fbbf24',
        accentSoft: 'rgba(245, 158, 11, 0.15)',
        pillBg: 'rgba(30, 41, 59, 0.9)',
        pillBorder: 'rgba(255, 255, 255, 0.12)',
        pillText: '#cbd5e1',
        pillActiveBg: 'linear-gradient(135deg, #f59e0b, #ea580c)',
        pillActiveText: '#ffffff',
        ctaBg: 'linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(234, 88, 12, 0.12) 100%)',
        ctaBorder: 'rgba(245, 158, 11, 0.3)',
        btnBg: 'linear-gradient(135deg, #f59e0b 0%, #ea580c 100%)',
    },
};

const t = computed(() => THEMES[props.theme] || THEMES.indigo);

const categories = [
    { key: 'all', label: 'Tất cả' },
    { key: 'order', label: 'Đặt đơn & Bảo hành' },
    { key: 'recharge', label: 'Nạp tiền' },
    { key: 'agency', label: 'Đại lý & Bảo mật' },
];

const filteredFaqs = computed(() => {
    if (activeCat.value === 'all') return FAQ_DATA;
    return FAQ_DATA.filter((item) => item.cat === activeCat.value);
});
</script>
