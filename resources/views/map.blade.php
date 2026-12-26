@once
@if ($css = $stylesheet())
<link rel="stylesheet" href="{{ $css['url'] }}" @if ($css['integrity']) integrity="{{ $css['integrity'] }}" crossorigin="anonymous" @endif>
@endif
<style @if ($nonce()) nonce="{{ $nonce() }}" @endif>
.oam-map{position:relative;height:400px;overflow:hidden}
.oam-map>.oam-map-canvas{position:absolute;inset:0}
.oam-map>.oam-map-credits{position:absolute;right:0;bottom:0;z-index:2;max-width:100%;box-sizing:border-box;padding:2px 6px;font:11px/1.5 system-ui,sans-serif;color:#241c19;background:rgba(255,252,247,.9)}
.oam-map.oam-map-dark>.oam-map-credits{color:#ede6e4;background:rgba(22,17,15,.86)}
.oam-map>.oam-map-credits a{color:inherit;text-decoration:underline}
.oam-map .maplibregl-popup-content{color:#241c19}
</style>
@if ($js = $script())
<script src="{{ $js['url'] }}" defer @if ($js['integrity']) integrity="{{ $js['integrity'] }}" crossorigin="anonymous" @endif @if ($nonce()) nonce="{{ $nonce() }}" @endif></script>
@endif
<script @if ($nonce()) nonce="{{ $nonce() }}" @endif>
@include('openafricamaps::map-script')
</script>
@endonce
<div {{ $attributes->class(['oam-map', 'oam-map-dark' => $theme->isDark()])->merge($height === null ? [] : ['style' => "height:{$height}"]) }} role="region" aria-label="{{ $label }}" data-oam-map="{{ $settings() }}">
    <div class="oam-map-canvas"></div>
    {{-- The licences of the map data require these credits to stay visible. --}}
    <div class="oam-map-credits">
        <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">© OpenStreetMap contributors</a>
        · OCHA COD-AB ·
        <a href="{{ $legalUrl() }}" target="_blank" rel="noopener noreferrer">OpenAfricaMaps</a>
    </div>
</div>
