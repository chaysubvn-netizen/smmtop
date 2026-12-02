<tr>
    <td class="align-middle">
        <div class="d-flex flex-column">
            <span class="text-muted small">{{ $log->display['date'] }}</span>
            <span class="text-muted small">{{ $log->display['time'] }}</span>
        </div>
    </td>
    <td class="align-middle">
        <div class="d-flex flex-wrap gap-1">
            @foreach($log->display['badges'] as $badge)
                <span class="badge {{ $badge['class'] }} small">
                    @if($badge['icon'] ?? null)
                        <i class="ti {{ $badge['icon'] }} me-1"></i>
                    @endif
                    {{ $badge['text'] }}
                </span>
            @endforeach
        </div>
    </td>
    <td class="align-middle">
        <span class="fw-semibold small">{{ $log->display['category_name'] }}</span>
    </td>
    <td class="align-middle">
        <div class="d-flex flex-column">
            <span class="fw-semibold small">{{ $log->display['service_id'] }}</span>
            <span class="text-muted small">{{ $log->display['service_name'] }}</span>
        </div>
    </td>
    <td class="align-middle">
        <div class="service-update-detail small">
            @foreach($log->display['detail_lines'] as $line)
                <div class="mb-1">
                    <span class="text-muted">{{ $line['label'] }}</span>
                    {!! $line['html'] !!}
                </div>
            @endforeach
        </div>
    </td>
</tr>
