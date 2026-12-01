@php
    $statusColors = [
        'active' => ['#75e6ab', 'rgba(39,196,107,.12)'],
        'graduated' => ['#c6a5ff', 'rgba(135,80,247,.16)'],
        'on_hold' => ['#f5ce79', 'rgba(245,183,65,.12)'],
        'withdrawn' => ['#f99caa', 'rgba(239,68,68,.12)'],
    ];
    [$color, $background] = $statusColors[$student->status] ?? $statusColors['active'];
@endphp
<span style="display:inline-flex;align-items:center;gap:.45rem;padding:.4rem .7rem;border-radius:999px;font-size:.75rem;font-weight:600;white-space:nowrap;color:{{ $color }};background:{{ $background }}"><span aria-hidden="true" style="width:.4rem;height:.4rem;border-radius:50%;background:currentColor"></span>{{ \App\Models\Student::STATUSES[$student->status] ?? 'Active' }}</span>
