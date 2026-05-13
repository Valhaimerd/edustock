@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'mb-4 text-sm']) }}>
    <ol class="flex flex-wrap items-center gap-2 text-slate-500">
        <li><a href="{{ route('dashboard') }}" class="hover:text-emerald-700">Dashboard</a></li>
        @foreach ($items as $label => $url)
            <li>/</li>
            <li>
                @if ($url)
                    <a href="{{ $url }}" class="hover:text-emerald-700">{{ $label }}</a>
                @else
                    <span class="font-medium text-slate-800">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
