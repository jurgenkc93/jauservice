@csrf
<input type="hidden" name="revision" value="{{ $item->revision }}">
<input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
@if(isset($slot))
<input type="hidden" name="slot" value="{{ $slot }}">
@if(isset($cards[$slot]))<input type="hidden" name="version" value="{{ $cards[$slot]['version'] }}">@endif
@endif
