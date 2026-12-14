@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'p-3 bg-blue-500/20 border border-blue-400/30 rounded-lg mb-4']) }}>
        <p class="text-blue-300 text-sm font-medium"><i class="fas fa-info-circle mr-2"></i>{{ $status }}</p>
    </div>
@endif
