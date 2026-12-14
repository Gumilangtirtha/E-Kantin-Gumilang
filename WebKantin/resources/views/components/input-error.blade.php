@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-sm text-pink-400 space-y-1 mt-1']) }}>
        @foreach ((array) $messages as $message)
            <li><i class="fas fa-exclamation-circle mr-1 text-xs"></i>{{ $message }}</li>
        @endforeach
    </ul>
@endif
