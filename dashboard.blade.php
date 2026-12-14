@extends(backpack_view('blank'))
@section('content')
<div class="row" id="stats">
 @foreach (['registered'=>'DHISMO LA DIIWAANGELIYEY','gps_verified'=>'GPS LA XAQIIJIYEY','photos_complete'=>'SAWIRRO DHAMMAYSTIRAN','pending_review'=>'XOG SUGAYSA HUBIN'] as $k=>$label)
 <div class="col-md-3"><div class="card"><div class="card-body"><div class="h2" data-k="{{ $k }}">—</div><small>{{ $label }}</small></div></div></div>
 @endforeach
</div>
@push('after_scripts')
<script>
 fetch('/api/houses/stats',{headers:{'Accept':'application/json'},credentials:'same-origin'})
  .then(r=>r.json()).then(s=>document.querySelectorAll('[data-k]').forEach(e=>e.textContent=(s[e.dataset.k]??0).toLocaleString()));
</script>
@endpush
@endsection
