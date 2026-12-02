<nav class="mobile-nav w-100 position-fixed d-lg-none">
    <div class="p-2">
        <div class="mobile-group fw-semibold rounded-4 d-flex justify-content-between align-items-center">
            <a class="mobile-widget" href="{{ route('client.orders') }}">
                <i class="ti ti-history fs-5"></i>
                <span class="f-12">Lịch sử đơn</span>
            </a>
            <a class="mobile-widget" href="{{ route('api.documentation') }}">
                <i class="ti ti-code fs-5"></i>
                <span class="f-12">API</span>
            </a>
            <a class="mobile-widget" href="{{ route('proxy.index') }}">
                <i class="ti ti-server fs-5"></i>
                <span class="f-12">Proxy</span>
            </a>
            <a class="mobile-widget plus-btn" href="{{ route('client.order') }}">
                <i class="ti ti-shopping-cart fs-3 text-white"></i>
                <span class="f-12">Đặt hàng</span>
            </a>
            <a class="mobile-widget" href="{{ route('client.deposit.index') }}">
                <i class="ti ti-wallet fs-5"></i>
                <span class="f-12">Nạp tiền</span>
            </a>
            <a class="mobile-widget" href="{{ route('client.account') }}">
                <i class="ti ti-user fs-5"></i>
                <span class="f-12">Tài khoản</span>
            </a>
        </div>
    </div>
</nav>
