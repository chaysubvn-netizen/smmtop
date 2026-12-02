@push('styles')
   <link rel="stylesheet" href="{{ asset('css/admin-menu.css?v=' . filemtime(public_path('css/admin-menu.css'))) }}">
@endpush

<nav class=pc-sidebar>
   <div class=navbar-wrapper>
      <div class=m-header><a href="{{ route('admin.dashboard') }}" class="b-brand text-primary w-icon"><img loading=lazy
               width=200 src="{{ asset($site->logo) }}" alt=Logo onerror="this.style.display='none'"></a></div>
      <div class="navbar-content pc-trigger simplebar-scrollable-y" data-simplebar=init>
         <div class=simplebar-wrapper style="margin: -10px 0px;">
            <div class=simplebar-height-auto-observer-wrapper>
               <div class=simplebar-height-auto-observer></div>
            </div>
            <div class=simplebar-mask>
               <div class=simplebar-offset style="right: 0px; bottom: 0px;">
                  <div class=simplebar-content-wrapper tabindex=0 role=region aria-label="scrollable content"
                     style="height: 100%; overflow: hidden scroll;">
                     <div class=simplebar-content style="padding: 10px 0px;">
                        <div class=tab-content id=pc-layout-tab>
                           <div class="tab-pane fade active show pc-trigger" id=pc-tab-1 role=tabpanel
                              aria-labelledby=pc-tab-link-1 tabindex=1>
                              <ul class=pc-navbar style="display: block;">
                                 <!-- Chỉ hiện trên điện thoại -->
                                 <li class="pc-item d-lg-none">
                                    <a href="{{ url('/client/statistics') }}" target="_blank"
                                       class="pc-link text-primary fw-medium">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:widget-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Về trang khách</span>
                                    </a>
                                 </li>
                                 <!-- Nhóm Dashboard -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Dashboard</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.dashboard') }}"
                                       class="pc-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:home-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Thống kê</span>
                                    </a>
                                 </li>

                                 <li class="pc-item">
                                    <a href="{{ route('admin.users.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Quản lý thành viên</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.users.add-balance') }}"
                                       class="pc-link {{ request()->routeIs('admin.users.add-balance') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Cộng trừ tiền thành viên</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Dịch vụ -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Dịch vụ</label></li>
                                 @if($site->main_site)
                                    <li class="pc-item">
                                       <a href="{{ route('admin.providers.index') }}"
                                          class="pc-link {{ request()->routeIs('admin.providers*') ? 'active' : '' }}">
                                          <span class=pc-micon>
                                             <iconify-icon icon="solar:buildings-2-bold"></iconify-icon>
                                          </span>
                                          <span class=pc-mtext>Nhà cung cấp</span>
                                       </a>
                                    </li>
                                 @endif
                                 <li class="pc-item">
                                    <a href="{{ route('admin.platforms.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.platforms*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:monitor-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Nền tảng</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.categories.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:folder-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Danh mục</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.services.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.services*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:box-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Dịch vụ</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.service-update.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.service-update*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:refresh-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Cập nhật dịch vụ</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.levels.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.levels*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:medal-ribbons-star-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Cấp bậc</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Đơn hàng -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Đơn hàng</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.orders.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.orders*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:cart-large-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Lịch sử đơn hàng</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.refills.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.refills*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Bảo hành dịch vụ</span>
                                    </a>
                                 </li>

                                 <li class="pc-item pc-caption" style="display: block;"><label>Sản phẩm</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.product-categories.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.product-categories*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:folder-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Danh mục sản phẩm</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.products.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.products*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:box-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Sản phẩm</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.product-orders.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.product-orders*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:box-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Đơn hàng sản phẩm</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Tài chính -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Tài chính</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.currencies.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.currencies*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:dollar-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Tiền tệ</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.banks.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.banks*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:wallet-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Ngân hàng</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.card-sources.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.card-sources*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:card-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Nạp thẻ cào</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.deposit-configs.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.deposit-configs*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:settings-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Cấu hình nạp tiền</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.deposit-milestones.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.deposit-milestones*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:hand-money-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Mốc nạp tiền</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.deposits.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.deposits.index') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Lịch sử nạp tiền</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.deposits.cards') }}"
                                       class="pc-link {{ request()->routeIs('admin.deposits.cards') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:card-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Lịch sử nạp thẻ cào</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Tiếp thị -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Tiếp thị</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.affiliate.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.affiliate*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Affiliate</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.blog-posts.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.blog-posts*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:notebook-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Blog / Bài viết</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Hỗ trợ -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Hỗ trợ</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.support-departments.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.support-departments*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:buildings-3-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Bộ Phận Hỗ Trợ</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.support-issues.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.support-issues*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:danger-circle-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Vấn Đề Hỗ Trợ</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.tickets.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:ticket-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Quản Lý Tickets</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Cấu hình -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Cấu hình</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.menus.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.menus*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:hamburger-menu-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Quản lý Menu</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Nhật ký -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Nhật ký</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.telegram-logs.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.telegram-logs*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="logos:telegram"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Nhật ký Bot Telegram</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.zalo-logs.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.zalo-logs*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:chat-round-dots-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Nhật ký Bot Zalo</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.activity-logs.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.activity-logs*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:graph-up-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Nhật ký hoạt động</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.terms-acceptances.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.terms-acceptances*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Thành viên đồng ý điều khoản</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.cashflows.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.cashflows*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Biến động số dư</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Cấu hình -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Cấu hình</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.child-panel.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.child-panel*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:server-2-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Child Panel</span>
                                    </a>
                                 </li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.languages.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.languages*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:global-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Ngôn ngữ</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Bảo mật -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Bảo mật</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.blocked-ips.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.blocked-ips*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:forbidden-circle-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>IP bị chặn</span>
                                    </a>
                                 </li>

                                 <li class="pc-item">
                                    <a href="{{ route('admin.system-settings') }}"
                                       class="pc-link {{ request()->routeIs('admin.system-settings*') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:settings-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>Cài đặt hệ thống</span>
                                    </a>
                                 </li>

                                 <!-- Nhóm Công cụ -->
                                 <li class="pc-item pc-caption" style="display: block;"><label>Công cụ</label></li>
                                 <li class="pc-item">
                                    <a href="{{ route('admin.api-tool.index') }}"
                                       class="pc-link {{ request()->routeIs('admin.api-tool.index') ? 'active' : '' }}">
                                       <span class=pc-micon>
                                          <iconify-icon icon="solar:code-bold"></iconify-icon>
                                       </span>
                                       <span class=pc-mtext>API Tool</span>
                                    </a>
                                 </li>
                              </ul>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
            <div class=simplebar-placeholder style="width: 280px; height: 2968px;"></div>
         </div>
         <div class="simplebar-track simplebar-horizontal" style="visibility: hidden;">
            <div class=simplebar-scrollbar style="width: 0px; display: none;"></div>
         </div>
         <div class="simplebar-track simplebar-vertical" style="visibility: visible;">
            <div class=simplebar-scrollbar
               style="height: 291px; transform: translate3d(0px, 0px, 0px); display: block;"></div>
         </div>
      </div>
   </div>
</nav>