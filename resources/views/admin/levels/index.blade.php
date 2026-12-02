@extends('admin.layouts.app')

@section('title', 'Cấu hình mốc nạp tiền cấp bậc - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Cấu hình mốc nạp tiền cấp bậc</h4>
                    <p class="text-muted mb-0">Cấu hình mốc nạp tiền để lên cấp bậc</p>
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
                        <i class="ti ti-currency-dollar me-2"></i>Danh sách cấp bậc
                    </h5>
                </div>
                <div class="card-body">
                    <form id="levelsForm" method="POST" action="{{ route('admin.levels.update-deposit-thresholds') }}">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless">
                                <thead>
                                    <tr>
                                        <th class="text-muted small">Cấp bậc</th>
                                        <th class="text-muted small">Tên hiển thị</th>
                                        <th class="text-muted small">Thứ tự</th>
                                        <th class="text-muted small">Mốc nạp tiền (VND)</th>
                                        <th class="text-muted small">Lợi ích</th>
                                        <th class="text-muted small">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($levels as $level)
                                        <tr>
                                            <td>
                                                <span class="badge bg-light-primary">{{ $level->name }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold">{{ $level->display_name }}</span>
                                            </td>
                                            <td>
                                                <span class="text-muted small">{{ $level->order }}</span>
                                            </td>
                                            <td>
                                                <input type="hidden" name="levels[{{ $loop->index }}][id]" value="{{ $level->id }}">
                                                <div class="input-group">
                                                    <input type="number" 
                                                           class="form-control" 
                                                           name="levels[{{ $loop->index }}][min_deposit]" 
                                                           value="{{ old('levels.' . $loop->index . '.min_deposit', (int)$level->min_deposit) }}" 
                                                           min="0" 
                                                           step="1" 
                                                           required
                                                           data-numeric-only="true">
                                                    <span class="input-group-text">VND</span>
                                                </div>
                                                @error('levels.' . $loop->index . '.min_deposit')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                                <small class="text-muted d-block mt-1">Hiện tại: {{ number_format((int)$level->min_deposit, 0, ',', '.') }} VND</small>
                                            </td>
                                            <td>
                                                <textarea class="form-control form-control-sm" 
                                                          name="levels[{{ $loop->index }}][benefits]" 
                                                          rows="3" 
                                                          placeholder="Nhập lợi ích khi lên cấp bậc này...">{{ old('levels.' . $loop->index . '.benefits', $level->benefits) }}</textarea>
                                                <small class="text-muted d-block mt-1">Lợi ích sẽ hiển thị ở trang client</small>
                                            </td>
                                            <td>
                                                @if($level->is_active)
                                                    <span class="badge bg-light-success text-success">
                                                        <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Hoạt động
                                                    </span>
                                                @else
                                                    <span class="badge bg-light-danger text-danger">
                                                        <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Tạm dừng
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="submit" class="btn btn-primary btn-loading">
                                        <i class="ti ti-device-floppy me-2"></i>Lưu
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

