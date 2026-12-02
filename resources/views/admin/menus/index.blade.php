@extends('admin.layouts.app')

@section('title', 'Quản lý Menu - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <input type="hidden" id="menuAssetBaseUrl" value="{{ asset('') }}">
            <input type="hidden" id="menuIndexUrl" value="{{ route('admin.menus.index') }}">
            <input type="hidden" id="menuStoreUrl" value="{{ route('admin.menus.store') }}">
            <input type="hidden" id="menuUpdateOrderUrl" value="{{ route('admin.menus.update-order') }}">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý Menu</h4>
                    <p class="text-muted mb-0">Quản lý menu hiển thị trên trang client</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" data-bs-toggle="modal" data-bs-target="#exampleModalScrollable2"
                        class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Tạo menu mới
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-menu-2 me-2"></i>Danh sách Menu
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Search Form -->
                    <form action="{{ route('admin.menus.index') }}" method="GET" class="mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4 col-sm-6">
                                <label class="form-label fw-semibold small mb-1">Tìm kiếm</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="ti ti-search"></i>
                                    </span>
                                    <input type="text" class="form-control" name="name"
                                        value="{{ request('name') }}" placeholder="Nhập tên menu">
                                </div>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-search me-1"></i>Tìm kiếm
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Menu Positions -->
                    <div class="row g-4">
                        @foreach([1 => 'Trên cùng menu chính', 2 => 'Dưới cùng menu chính', 3 => 'Trên cùng menu dịch vụ', 4 => 'Dưới cùng menu dịch vụ'] as $position => $label)
                        <div class="col-xl-6">
                            <div class="card border position-card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <h6 class="mb-1 fw-semibold">
                                                <i class="ti ti-layer me-2"></i>{{ $label }}
                                            </h6>
                                            <span class="badge bg-light-secondary text-secondary">
                                                {{ $menusByPosition[$position]->count() }} Menu
                                            </span>
                                        </div>
                                    </div>
                                    <p class="text-muted mb-0 small mt-2">
                                        Kéo thả để sắp xếp thứ tự hiển thị trong vị trí này.
                                    </p>
                                </div>
                                <div class="card-body" data-position="{{ $position }}" id="menuPosition{{ $position }}">
                                    @forelse($menusByPosition[$position] as $menu)
                                    <div class="menu-item-card" data-id="{{ $menu->id }}">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="menu-preview-icon" style="width: 50px; height: 50px;">
                                                @if($menu->icon)
                                                    <img src="{{ asset($menu->icon) }}" alt="{{ $menu->name }}">
                                                @else
                                                    <i class="ti ti-image"></i>
                                                @endif
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="fw-semibold mb-1">{{ $menu->name }}</h6>
                                                @if($menu->href)
                                                    <a href="{{ $menu->href }}" target="_blank" class="text-muted small text-decoration-none">
                                                        <i class="ti ti-link me-1"></i>{{ Str::limit($menu->href, 40) }}
                                                    </a>
                                                @else
                                                    <span class="text-muted small">
                                                        <i class="ti ti-link me-1"></i>Chưa có liên kết
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge {{ $menu->status ? 'bg-light-success text-success' : 'bg-light-secondary text-secondary' }}">
                                                    {{ $menu->status ? 'Hiển thị' : 'Ẩn' }}
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-info edit-menu-btn" 
                                                    data-menu-id="{{ $menu->id }}"
                                                    data-menu-name="{{ $menu->name }}"
                                                    data-menu-href="{{ $menu->href }}"
                                                    data-menu-icon="{{ $menu->icon }}"
                                                    data-menu-position="{{ $menu->position }}"
                                                    data-menu-status="{{ $menu->status ? '1' : '0' }}"
                                                    data-menu-target="{{ $menu->target }}">
                                                    <i class="ti ti-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger delete-menu-btn" data-id="{{ $menu->id }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="menu-empty-state">
                                        <i class="ti ti-inbox f-48 mb-3 d-block"></i>
                                        <p class="mb-0 fw-semibold">Không có menu nào trong vị trí này</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Create/Edit Menu -->
    <div class="modal fade" id="exampleModalScrollable2" tabindex="-1" aria-labelledby="exampleModalScrollable2"
        data-bs-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold" id="staticBackdropLabel2">
                        <i class="ti ti-plus me-2"></i><span id="modalTitle">Tạo một menu mới</span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.menus.store') }}" method="POST" enctype="multipart/form-data" id="createMenuForm">
                    @csrf
                    <input type="hidden" name="menu_id" id="menuIdInput">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-lg-7">
                                <div class="menu-form-section h-100">
                                    <h6 class="fw-semibold mb-3">
                                        <i class="ti ti-edit me-2"></i>Thông tin cơ bản
                                    </h6>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Tên menu <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="menuNameInput" name="name" placeholder="Nhập tên menu" required>
                                    </div>
                                    <input type="hidden" name="parent_id" value="0">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Liên kết</label>
                                        <input type="text" class="form-control" id="menuLinkInput"
                                            placeholder="Nhập địa chỉ liên kết cần tới khi click vào menu này" name="href">
                                        <small class="text-muted">Chỉ áp dụng khi nội dung hiển thị trống</small>
                                    </div>
                                    <input type="hidden" name="content" value="">
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="menu-preview-card mb-3">
                                    <h6 class="fw-semibold mb-3">
                                        <i class="ti ti-eye me-2"></i>Xem trước menu
                                    </h6>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="menu-preview-icon" id="menuIconPreviewWrapper">
                                            <img src="#" alt="preview icon" id="menuIconPreviewImage" class="d-none">
                                            <span id="menuIconFallbackText"><i class="ti ti-image"></i></span>
                                        </div>
                                        <div class="flex-grow-1 text-truncate">
                                            <h6 class="fw-semibold mb-1 text-truncate" id="menuPreviewTitle">Tên menu</h6>
                                            <a href="javascript:void(0);" class="menu-preview-link text-muted text-decoration-none"
                                                id="menuPreviewLink">
                                                <i class="ti ti-link me-1"></i>Chưa có liên kết
                                            </a>
                                            <div class="small text-muted mt-2" id="menuPreviewTarget">Menu sẽ mở trong tab mới</div>
                                        </div>
                                    </div>
                                    <div class="alert alert-light border mt-3 mb-0 small">
                                        <i class="ti ti-info-circle me-2 text-primary"></i>Icon sẽ hiển thị sau khi tải lên
                                    </div>
                                </div>
                                <div class="menu-form-section">
                                    <h6 class="fw-semibold mb-3">
                                        <i class="ti ti-settings me-2"></i>Tùy chọn hiển thị
                                    </h6>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Icon menu <span class="text-danger" id="iconRequired">*</span></label>
                                        <input type="file" class="form-control" id="menuIconInput" name="icon" accept="image/*">
                                        <small class="text-muted">Hỗ trợ định dạng PNG, JPG, JPEG, GIF, SVG, WEBP.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Vị trí hiển thị</label>
                                        <select class="form-control" name="position" id="menuPositionSelect" required>
                                            <option value="1">Trên cùng menu chính</option>
                                            <option value="2">Dưới cùng menu chính</option>
                                            <option value="3">Trên cùng menu dịch vụ</option>
                                            <option value="4">Dưới cùng menu dịch vụ</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Trạng thái</label>
                                        <select class="form-control" id="menuStatusSelect" name="status" required>
                                            <option value="1">Hiển Thị</option>
                                            <option value="0">Ẩn</option>
                                        </select>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between border rounded-3 px-3 py-2">
                                        <div>
                                            <div class="fw-semibold small mb-1">Mở tab mới</div>
                                            <p class="text-muted small mb-0" id="menuPreviewTargetHint">Menu sẽ mở trong tab mới</p>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="menuTargetCheckbox" checked>
                                            <input type="hidden" name="target" id="menuTargetInput" value="_blank">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-check me-1"></i>
                            <span id="submitBtnText">Tạo menu</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

