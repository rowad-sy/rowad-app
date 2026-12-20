@php
    $scene = $version->canvas_data ?? [
        'page' => ['width' => 794, 'height' => 1123, 'background' => '#ffffff'],
        'elements' => [],
        'connectors' => [],
    ];
@endphp
<div class="canvas-scene" data-canvas-scene style="width:{{ $scene['page']['width'] }}px;height:{{ $scene['page']['height'] }}px;background:{{ $scene['page']['background'] }}">
    <svg class="canvas-scene__connectors" viewBox="0 0 {{ $scene['page']['width'] }} {{ $scene['page']['height'] }}" aria-hidden="true">
        @foreach ($scene['connectors'] as $connector)
            @php
                $from = collect($scene['elements'])->firstWhere('id', $connector['from']);
                $to = collect($scene['elements'])->firstWhere('id', $connector['to']);
                $sx = ($from['x'] ?? 0) + (($from['width'] ?? 0) / 2); $sy = ($from['y'] ?? 0) + ($from['height'] ?? 0);
                $tx = ($to['x'] ?? 0) + (($to['width'] ?? 0) / 2); $ty = $to['y'] ?? 0;
                $routeX = $connector['route']['x'] ?? $tx; $routeY = $connector['route']['y'] ?? ($sy + (($ty - $sy) / 2));
            @endphp
            @if ($from && $to)<path d="M {{ $sx }} {{ $sy }} L {{ $sx }} {{ $routeY }} L {{ $routeX }} {{ $routeY }} L {{ $routeX }} {{ $ty }} L {{ $tx }} {{ $ty }}" fill="none" stroke="{{ $connector['color'] }}" stroke-width="{{ $connector['width'] }}" stroke-linejoin="round" stroke-linecap="round" />@endif
        @endforeach
    </svg>
    @foreach ($scene['elements'] as $element)
        <div class="canvas-scene__element is-{{ $element['type'] }}" style="left:{{ $element['x'] }}px;top:{{ $element['y'] }}px;width:{{ $element['width'] }}px;height:{{ $element['height'] }}px;background:{{ $element['type'] === 'text' ? 'transparent' : $element['style']['background'] }};color:{{ $element['style']['color'] }};border:{{ $element['type'] === 'text' ? 0 : $element['style']['borderWidth'].'px solid '.$element['style']['borderColor'] }};border-radius:{{ $element['style']['borderRadius'] }}px;font-size:{{ $element['style']['fontSize'] }}px;font-weight:{{ $element['style']['fontWeight'] }}">{{ $element['text'] }}</div>
    @endforeach
</div>

@once
<style>
.canvas-scene{position:relative;overflow:hidden;direction:rtl;font-family:Tajawal,Arial,sans-serif;transform-origin:top center}.canvas-scene__connectors{position:absolute;z-index:1;inset:0;width:100%;height:100%;pointer-events:none}.canvas-scene__element{position:absolute;z-index:2;display:flex;align-items:center;justify-content:center;padding:6px 10px;text-align:center;white-space:pre-wrap;overflow:hidden;line-height:1.25}.canvas-scene__element.is-text{justify-content:flex-start;background:transparent!important}
</style>
@endonce
