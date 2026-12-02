<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn nạp tiền #{{ $deposit->invoice_code }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f1f5f9;color:#172033;font:14px Arial,sans-serif}.invoice{width:760px;max-width:calc(100% - 32px);margin:32px auto;padding:42px;background:#fff;box-shadow:0 8px 30px #0f172a18}.top{display:flex;justify-content:space-between;gap:24px;border-bottom:2px solid #2563eb;padding-bottom:22px}.brand{font-size:24px;font-weight:700;color:#2563eb}.muted{color:#64748b}.title{text-align:right}.title h1{margin:0 0 6px;font-size:24px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:28px 0}.box{border:1px solid #e2e8f0;border-radius:8px;padding:16px}.box h3{margin:0 0 12px;font-size:14px;color:#2563eb}.row{display:flex;justify-content:space-between;gap:16px;padding:8px 0;border-bottom:1px dashed #e2e8f0}.row:last-child{border:0}.row b{text-align:right}.total{margin-top:22px;border-top:2px solid #2563eb;padding-top:16px}.total .row{font-size:18px}.total b{color:#059669}.note{margin-top:30px;text-align:center;color:#64748b;font-size:12px}.actions{text-align:center;margin:18px}.actions button{border:0;border-radius:6px;background:#2563eb;color:#fff;padding:10px 18px;cursor:pointer}@media print{body{background:#fff}.invoice{width:100%;max-width:none;margin:0;padding:20px;box-shadow:none}.actions{display:none}}
    </style>
</head>
<body>
    <div class="actions"><button onclick="window.print()">In / Lưu PDF</button></div>
    <main class="invoice">
        <div class="top"><div><div class="brand">{{ $site?->site_name ?? config('app.name') }}</div><div class="muted">{{ $site?->domain ?? request()->getHost() }}</div></div><div class="title"><h1>HÓA ĐƠN NẠP TIỀN</h1><div>Mã hóa đơn: <b>#{{ $deposit->invoice_code }}</b></div><div class="muted">{{ $deposit->created_at?->format('d/m/Y H:i:s') }}</div></div></div>
        <div class="grid"><section class="box"><h3>THÔNG TIN KHÁCH HÀNG</h3><div class="row"><span>Tài khoản</span><b>{{ $deposit->user?->username ?? '—' }}</b></div><div class="row"><span>Email</span><b>{{ $deposit->user?->email ?? '—' }}</b></div></section><section class="box"><h3>THÔNG TIN GIAO DỊCH</h3><div class="row"><span>Trạng thái</span><b>{{ $deposit->status_text }}</b></div><div class="row"><span>Phương thức</span><b>{{ $deposit->bank?->name ?? $deposit->cardSource?->name ?? 'Nạp tiền' }}</b></div><div class="row"><span>Nội dung</span><b>{{ $deposit->invoice_content }}</b></div></section></div>
        <section class="box total"><div class="row"><span>Số tiền nạp</span><b>{{ number_format($deposit->amount, 0, ',', '.') }} ₫</b></div>@if($deposit->bonus_amount > 0)<div class="row"><span>Khuyến mãi ({{ $deposit->display_bonus_percent }})</span><b>+{{ number_format($deposit->bonus_amount, 0, ',', '.') }} ₫</b></div>@endif<div class="row"><span><b>Thực nhận</b></span><b>{{ number_format($deposit->received_amount ?: $deposit->amount, 0, ',', '.') }} ₫</b></div></section>
        <div class="note">Đây là chứng từ điện tử cho giao dịch nạp tiền trên hệ thống.</div>
    </main>
</body>
</html>
