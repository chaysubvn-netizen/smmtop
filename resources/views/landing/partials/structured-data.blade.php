@php
    $sameAs = array_values(array_filter([
        $social['facebook'] ?? null,
        $social['telegram'] ?? null,
        $social['zalo'] ?? null,
    ]));
    $baseUrl = rtrim($seo['canonical'], '/') . '/';

    $organization = array_filter([
        '@type' => 'Organization',
        '@id' => $baseUrl . '#organization',
        'name' => $siteName,
        'url' => $baseUrl,
        'logo' => ['@type' => 'ImageObject', 'url' => $logoUrl],
        'description' => $seo['description'] ?: null,
        'email' => $contact['email'] ?? null,
        'telephone' => $contact['phone'] ?? null,
        'sameAs' => $sameAs ?: null,
    ], fn ($value) => $value !== null && $value !== '');

    $website = [
        '@type' => 'WebSite',
        '@id' => $baseUrl . '#website',
        'url' => $baseUrl,
        'name' => $siteName,
        'description' => $seo['description'],
        'publisher' => ['@id' => $baseUrl . '#organization'],
        'inLanguage' => 'vi-VN',
    ];

    $faqItems = [
        ['SMM Panel là gì?', 'SMM Panel là nền tảng cung cấp các dịch vụ hỗ trợ tiếp thị mạng xã hội như lượt theo dõi, lượt thích, lượt xem và tương tác trên nhiều nền tảng.'],
        ['Làm thế nào để đặt dịch vụ?', 'Bạn đăng ký tài khoản, nạp số dư, chọn nền tảng và dịch vụ phù hợp, sau đó nhập liên kết cùng số lượng cần mua để tạo đơn hàng.'],
        ['Bao lâu thì đơn hàng bắt đầu chạy?', 'Thời gian bắt đầu phụ thuộc vào từng dịch vụ. Thông tin tốc độ và thời gian dự kiến được hiển thị trong phần mô tả dịch vụ trước khi đặt hàng.'],
        ['Tôi có thể theo dõi trạng thái đơn hàng không?', 'Có. Sau khi đặt hàng, bạn có thể theo dõi trạng thái, số lượng ban đầu và số lượng còn lại tại trang Lịch sử đơn hàng.'],
        ['Đơn hàng có được bảo hành hoặc hoàn tiền không?', 'Chính sách bảo hành và hoàn tiền phụ thuộc vào từng dịch vụ. Dịch vụ có hỗ trợ bảo hành sẽ được ghi rõ trước khi bạn tạo đơn.'],
    ];

    $faq = [
        '@type' => 'FAQPage',
        '@id' => $baseUrl . '#faq',
        'mainEntity' => array_map(fn ($item) => [
            '@type' => 'Question',
            'name' => $item[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]],
        ], $faqItems),
    ];

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [$organization, $website, $faq],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
