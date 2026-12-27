@props(['title' => null])

<section class="card">
    @if ($title)
        <div class="card-head">
            <h2>{{ $title }}</h2>
            @isset($actions)
                <div class="card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</section>
