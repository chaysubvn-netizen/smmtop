<?php

namespace App\View\Client;

use App\Models\ServiceUpdateLog;
use Illuminate\Support\Str;

class ServiceUpdateLogDisplayBuilder
{
    public static function build(ServiceUpdateLog $log, $currency): array
    {
        $code = $currency ? $currency->code : 'VND';
        $oldData = $log->old_data ?? [];
        $newData = $log->new_data ?? [];
        $changeTypes = $oldData['change_types'] ?? [];

        return [
            'date' => $log->created_at->format('d/m/Y'),
            'time' => $log->created_at->format('H:i'),
            'human_time' => $log->created_at->diffForHumans(),
            'action' => $log->action,
            'category_name' => $log->category->name ?? '-',
            'platform_name' => $log->category?->platform?->name ?? null,
            'platform_icon' => $log->category?->platform?->icon ?? null,
            'badges' => self::badges($log->action, $changeTypes),
            'service_db_id' => $log->service?->id ?? null,
            'service_id' => self::serviceId($log),
            'service_name' => self::serviceName($log),
            'service_full_name' => self::serviceFullName($log),
            'detail_lines' => self::detailLines($log, $currency, $code, $oldData, $newData, $changeTypes),
        ];
    }

    private static function badges(?string $action, array $changeTypes): array
    {
        $action = $action ? trim(strtolower($action)) : '';

        if ($action === 'added') {
            return [['class' => 'bg-light-success text-success', 'text' => 'Dịch vụ mới', 'icon' => 'ti-plus']];
        }
        if ($action === 'deleted') {
            return [['class' => 'bg-light-danger text-danger', 'text' => 'Xóa dịch vụ', 'icon' => 'ti-trash']];
        }

        $list = [];
        // Nếu là update hoặc không rõ action, dựa vào change_types
        if (in_array('price_increased', $changeTypes)) {
            $list[] = ['class' => 'bg-light-danger text-danger', 'text' => 'Tăng giá', 'icon' => 'ti-arrow-up'];
        }
        if (in_array('price_decreased', $changeTypes)) {
            $list[] = ['class' => 'bg-light-success text-success', 'text' => 'Giảm giá', 'icon' => 'ti-arrow-down'];
        }

        $hasMin = in_array('min_changed', $changeTypes);
        $hasMax = in_array('max_changed', $changeTypes);
        $hasMinMax = in_array('min_max_changed', $changeTypes) || ($hasMin && $hasMax);

        if ($hasMin) {
            $list[] = ['class' => 'bg-light-warning text-warning', 'text' => 'Thay đổi Min', 'icon' => null];
        }
        if ($hasMax) {
            $list[] = ['class' => 'bg-light-warning text-warning', 'text' => 'Thay đổi Max', 'icon' => null];
        }
        if ($hasMinMax && !$hasMin && !$hasMax) {
            $list[] = ['class' => 'bg-light-warning text-warning', 'text' => 'Min-Max', 'icon' => 'ti-adjustments'];
        }
        if (in_array('name_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-info text-info', 'text' => 'Tên Dịch Vụ', 'icon' => 'ti-tag'];
        }
        if (in_array('api_service_name_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-info text-info', 'text' => 'Tên Dịch Vụ', 'icon' => 'ti-tag'];
        }
        if (in_array('desc_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-info text-info', 'text' => 'Mô tả', 'icon' => 'ti-file-text'];
        }
        if (in_array('type_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-secondary text-secondary', 'text' => 'Loại', 'icon' => 'ti-tag'];
        }
        if (in_array('refill_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-success text-success', 'text' => 'Bảo Hành', 'icon' => 'ti-refresh'];
        }
        if (in_array('cancel_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-danger text-danger', 'text' => 'Hủy Đơn', 'icon' => 'ti-x'];
        }
        if (in_array('dripfeed_changed', $changeTypes)) {
            $list[] = ['class' => 'bg-light-primary text-primary', 'text' => 'Đơn Lặp Lại', 'icon' => 'ti-clock'];
        }

        if (empty($list)) {
            if ($action === 'updated' || empty($action)) {
                $statusText = $action === 'updated' ? 'Cập nhật' : 'Other';
                $list[] = ['class' => 'bg-light-info text-info', 'text' => $statusText, 'icon' => 'ti-edit'];
            }
        }

        return $list;
    }

    private static function serviceId(ServiceUpdateLog $log): string
    {
        $action = trim(strtolower($log->action ?? ''));
        if ($log->service) {
            return '#' . ($log->service->custom_id ?? $log->service->service_id);
        }
        if ($action === 'added' && $log->new_data) {
            $id = $log->new_data['id'] ?? $log->new_data['service_id'] ?? null;
            return $id !== null ? '#' . $id : '-';
        }
        if ($log->action === 'deleted' && $log->old_data) {
            $id = $log->old_data['id'] ?? $log->old_data['service_id'] ?? null;
            return $id !== null ? '#' . $id : '-';
        }
        return '-';
    }

    private static function serviceName(ServiceUpdateLog $log): string
    {
        $action = trim(strtolower($log->action ?? ''));
        if ($log->service) {
            return Str::limit($log->service->name ?? '-', 80);
        }
        if ($action === 'added' && $log->new_data) {
            return Str::limit($log->new_data['name'] ?? '-', 80);
        }
        if ($action === 'deleted' && $log->old_data) {
            return Str::limit($log->old_data['name'] ?? '-', 80);
        }
        return '-';
    }

    private static function serviceFullName(ServiceUpdateLog $log): string
    {
        $action = trim(strtolower($log->action ?? ''));
        if ($log->service) {
            return $log->service->name ?? '-';
        }
        if ($action === 'added' && $log->new_data) {
            return $log->new_data['name'] ?? '-';
        }
        if ($action === 'deleted' && $log->old_data) {
            return $log->old_data['name'] ?? '-';
        }
        return '-';
    }

    private static function detailLines(ServiceUpdateLog $log, $currency, string $code, array $oldData, array $newData, array $changeTypes): array
    {
        $lines = [];
        $pct = $log->price_increase_percent ?? 0;
        $action = trim(strtolower($log->action ?? ''));

        if ($action === 'added' && isset($newData['rate'])) {
            $rate = self::resolveRate($newData['rate_display'] ?? null, $newData['rate'] ?? 0, $pct, $currency);
            $lines[] = [
                'label' => 'Giá (' . $code . '):',
                'html' => '<span class="fw-semibold text-success">' . e(self::formatPrice($rate, $currency)) . '</span>',
            ];
        }

        if ($log->action === 'updated' && (in_array('price_increased', $changeTypes) || in_array('price_decreased', $changeTypes))) {
            $oldRate = self::resolveRate($log->old_data['rate_display'] ?? $log->old_data['final_rate'] ?? null, $oldData['rate'] ?? 0, $pct, $currency);
            $newRate = self::resolveRate($log->new_data['rate_display'] ?? $log->new_data['final_rate'] ?? null, $newData['rate'] ?? 0, $pct, $currency);
            $priceClass = in_array('price_increased', $changeTypes) ? 'text-danger' : 'text-success';
            $lines[] = [
                'label' => 'Giá (' . $code . '):',
                'html' => '<span class="text-decoration-line-through text-muted">' . e(self::formatPrice($oldRate, $currency)) . '</span> → <span class="fw-semibold ' . $priceClass . '">' . e(self::formatPrice($newRate, $currency)) . '</span>',
            ];
        }

        if ($log->action === 'deleted' && isset($oldData['rate'])) {
            $rate = self::resolveRate($log->old_data['rate_display'] ?? $log->old_data['final_rate'] ?? null, $oldData['rate'] ?? 0, $pct, $currency);
            $lines[] = [
                'label' => 'Giá (' . $code . '):',
                'html' => '<span class="text-muted">' . e(self::formatPrice($rate, $currency)) . '</span>',
            ];
        }

        if ($log->action === 'added' && (isset($newData['min']) || isset($newData['max']))) {
            $lines[] = [
                'label' => 'Min-Max:',
                'html' => e(number_format($newData['min'] ?? 0, 0, ',', '.') . ' - ' . number_format($newData['max'] ?? 0, 0, ',', '.')),
            ];
        }

        if ($log->action === 'updated' && (in_array('min_max_changed', $changeTypes) || in_array('min_changed', $changeTypes) || in_array('max_changed', $changeTypes))) {
            $oldMin = $oldData['min'] ?? 0;
            $newMin = $newData['min'] ?? 0;
            $oldMax = $oldData['max'] ?? 0;
            $newMax = $newData['max'] ?? 0;

            if (in_array('min_changed', $changeTypes) && !in_array('max_changed', $changeTypes)) {
                $lines[] = [
                    'label' => 'Min:',
                    'html' => '<span class="text-decoration-line-through text-muted">' . e(number_format($oldMin, 0, ',', '.')) . '</span> → <span class="fw-semibold text-warning">' . e(number_format($newMin, 0, ',', '.')) . '</span>',
                ];
            } elseif (in_array('max_changed', $changeTypes) && !in_array('min_changed', $changeTypes)) {
                $lines[] = [
                    'label' => 'Max:',
                    'html' => '<span class="text-decoration-line-through text-muted">' . e(number_format($oldMax, 0, ',', '.')) . '</span> → <span class="fw-semibold text-warning">' . e(number_format($newMax, 0, ',', '.')) . '</span>',
                ];
            } else {
                $oldMm = number_format($oldMin, 0, ',', '.') . ' - ' . number_format($oldMax, 0, ',', '.');
                $newMm = number_format($newMin, 0, ',', '.') . ' - ' . number_format($newMax, 0, ',', '.');
                $lines[] = [
                    'label' => 'Min-Max:',
                    'html' => '<span class="text-decoration-line-through text-muted">' . e($oldMm) . '</span> → <span class="fw-semibold text-warning">' . e($newMm) . '</span>',
                ];
            }
        }

        if ($log->action === 'deleted' && (isset($oldData['min']) || isset($oldData['max']))) {
            $lines[] = [
                'label' => 'Min-Max:',
                'html' => '<span class="text-muted">' . e(number_format($oldData['min'] ?? 0, 0, ',', '.') . ' - ' . number_format($oldData['max'] ?? 0, 0, ',', '.')) . '</span>',
            ];
        }

        if ($log->action === 'updated' && in_array('name_changed', $changeTypes)) {
            $lines[] = [
                'label' => 'Tên:',
                'html' => '<span class="text-decoration-line-through text-muted">' . e(Str::limit($oldData['name'] ?? '-', 35)) . '</span> → <span class="fw-semibold text-info">' . e(Str::limit($newData['name'] ?? '-', 35)) . '</span>',
            ];
        }

        if ($log->action === 'updated' && in_array('desc_changed', $changeTypes)) {
            $lines[] = ['label' => 'Mô tả:', 'html' => '<span class="text-muted"><i class="ti ti-file-text me-1"></i>Đã thay đổi</span>'];
        }

        if ($log->action === 'updated' && in_array('type_changed', $changeTypes)) {
            $lines[] = [
                'label' => 'Loại:',
                'html' => '<span class="text-decoration-line-through text-muted">' . e($oldData['type'] ?? '-') . '</span> → <span class="fw-semibold text-secondary">' . e($newData['type'] ?? '-') . '</span>',
            ];
        }

        if ($log->action === 'updated' && in_array('refill_changed', $changeTypes)) {
            $oldV = ($oldData['refill'] ?? false) ? 'Có' : 'Không';
            $newV = ($newData['refill'] ?? false) ? 'Có' : 'Không';
            $oldClass = ($oldData['refill'] ?? false) ? 'bg-light-danger text-danger' : 'bg-light-success text-success';
            $newClass = ($newData['refill'] ?? false) ? 'bg-light-success text-success' : 'bg-light-danger text-danger';
            $lines[] = [
                'label' => 'Refill:',
                'html' => '<span class="badge ' . $oldClass . ' small">' . e($oldV) . '</span> → <span class="badge ' . $newClass . ' small">' . e($newV) . '</span>',
            ];
        }

        if ($log->action === 'updated' && in_array('cancel_changed', $changeTypes)) {
            $oldV = ($oldData['cancel'] ?? false) ? 'Có' : 'Không';
            $newV = ($newData['cancel'] ?? false) ? 'Có' : 'Không';
            $lines[] = [
                'label' => 'Cancel:',
                'html' => '<span class="badge bg-light-' . (($oldData['cancel'] ?? false) ? 'danger text-danger' : 'secondary text-secondary') . ' small">' . e($oldV) . '</span> → <span class="badge bg-light-' . (($newData['cancel'] ?? false) ? 'danger text-danger' : 'secondary text-secondary') . ' small">' . e($newV) . '</span>',
            ];
        }

        if ($log->action === 'updated' && in_array('dripfeed_changed', $changeTypes)) {
            $oldV = ($oldData['dripfeed'] ?? false) ? 'Có' : 'Không';
            $newV = ($newData['dripfeed'] ?? false) ? 'Có' : 'Không';
            $oldClass = ($oldData['dripfeed'] ?? false) ? 'bg-light-primary text-primary' : 'bg-light-secondary text-secondary';
            $newClass = ($newData['dripfeed'] ?? false) ? 'bg-light-primary text-primary' : 'bg-light-secondary text-secondary';
            $lines[] = [
                'label' => 'Dripfeed:',
                'html' => '<span class="badge ' . $oldClass . ' small">' . e($oldV) . '</span> → <span class="badge ' . $newClass . ' small">' . e($newV) . '</span>',
            ];
        }

        return $lines;
    }

    private static function resolveRate($display, float $baseRate, float $pct, $currency): float
    {
        if ($display !== null && $display != 0) {
            return (float) $display;
        }
        $final = $baseRate * (1 + ($pct / 100));
        if ($currency && $currency->code !== 'VND') {
            return (float) $currency->convertFromVnd($final);
        }
        return $final;
    }

    private static function formatPrice(float $amount, $currency): string
    {
        if ($currency && $currency->code !== 'VND') {
            return $currency->format($amount, max(2, $currency->decimal_places ?? 2));
        }
        return number_format($amount, 0, ',', '.') . '₫';
    }
}
