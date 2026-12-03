{{-- $items = [['label' => '...', 'url' => '...'], ['label' => 'หน้าปัจจุบัน']] --}}
<ol class="breadcrumb float-sm-end mb-0">
    @foreach ($items as $item)
        @if (! empty($item['url']) && ! $loop->last)
            <li class="breadcrumb-item"><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ $item['label'] }}</li>
        @endif
    @endforeach
</ol>
