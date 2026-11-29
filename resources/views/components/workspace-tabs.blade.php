@props(['action', 'parameter', 'options', 'selected', 'label', 'query' => []])

<nav {{ $attributes->class(['workspace-tabs']) }} aria-label="{{ $label }}">
    @foreach($options as $value => $text)
        <a href="{{ url()->query($action, [$parameter => $value] + $query) }}" @if((string) $selected === (string) $value) aria-current="page" @endif>{{ $text }}</a>
    @endforeach
</nav>
