<!-- Logo & Hình ảnh Tab -->
<div class="tab-pane fade" id="images" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-photo me-2"></i>Logo & Hình ảnh
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <label class="form-label fw-semibold">Logo</label>
                    <input type="file" class="form-control mb-2" name="logo" accept="image/*">
                    @if ($site->logo)
                        <div class="border rounded p-2 text-center">
                            <img src="{{ $site->logo }}" alt="Logo"
                                style="max-width: 100%; max-height: 150px;" class="img-thumbnail">
                        </div>
                    @else
                        <div class="border rounded p-3 text-center text-muted">
                            <i class="ti ti-photo f-24 mb-2 d-block"></i>
                            <small>Chưa có logo</small>
                        </div>
                    @endif
                </div>
                <div class="col-md-4 mb-4">
                    <label class="form-label fw-semibold">Banner</label>
                    <input type="file" class="form-control mb-2" name="banner" accept="image/*">
                    @if ($site->banner)
                        <div class="border rounded p-2 text-center">
                            <img src="{{ $site->banner }}" alt="Banner"
                                style="max-width: 100%; max-height: 150px;" class="img-thumbnail">
                        </div>
                    @else
                        <div class="border rounded p-3 text-center text-muted">
                            <i class="ti ti-photo f-24 mb-2 d-block"></i>
                            <small>Chưa có banner</small>
                        </div>
                    @endif
                </div>
                <div class="col-md-4 mb-4">
                    <label class="form-label fw-semibold">Favicon</label>
                    <input type="file" class="form-control mb-2" name="favicon" accept="image/*">
                    @if ($site->favicon)
                        <div class="border rounded p-2 text-center">
                            <img src="{{ $site->favicon }}" alt="Favicon"
                                style="max-width: 64px; max-height: 64px;" class="img-thumbnail">
                        </div>
                    @else
                        <div class="border rounded p-3 text-center text-muted">
                            <i class="ti ti-photo f-24 mb-2 d-block"></i>
                            <small>Chưa có favicon</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

