@once
<style @if ($nonce()) nonce="{{ $nonce() }}" @endif>
.oam-map{position:relative;height:400px;overflow:hidden}
.oam-map>.oam-map-canvas{position:absolute;inset:0}
</style>
@if ($src = $script())
<script type="module" src="{{ $src }}" @if ($nonce()) nonce="{{ $nonce() }}" @endif></script>
@endif
@endonce
<div {{ $attributes->class(['oam-map', 'oam-map-dark' => $theme->isDark()])->merge($height === null ? [] : ['style' => "height:{$height}"]) }} data-oam-map="{{ $settings() }}">
    <div class="oam-map-canvas"></div>
</div>
