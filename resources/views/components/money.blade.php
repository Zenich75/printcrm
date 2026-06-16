@props(['kopecks'])
<span>{{ $kopecks !== null ? number_format($kopecks / 100, 2, '.', ' ') . ' ₴' : '—' }}</span>
