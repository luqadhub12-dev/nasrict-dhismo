@extends(backpack_view('blank'))
@section('content')
<div class="card"><div class="card-header"><b>WARQADDA DIIWAANGELINTA DHISMAHA</b></div>
 <div class="card-body">
  <h2>{{ $h->house_id }}</h2>
  <table class="table table-sm">
   <tr><th>Degmo</th><td>{{ $h->laan->subDistrict->district->name }}</td>
       <th>Waax</th><td>{{ $h->laan->subDistrict->name }}</td></tr>
   <tr><th>Laan</th><td>{{ $h->laan->name }}</td>
       <th>Dariseyn / Dhismo</th><td>{{ sprintf('%02d / %02d', $h->daris, $h->house_no) }}</td></tr>
   <tr><th>Nooca degganaha</th><td>{{ optional($h->occupants->first())->role }}</td>
       <th>GPS (Plus Code)</th><td><a target="_blank" href="{{ $h->maps_url }}"><b style="font-size:1.3em">{{ $h->plus_code }}</b></a></td></tr>
  </table>
  <div class="mb-3">
   @foreach ($h->photos as $p)<img src="{{ route('house.photo', $p->id) }}" style="height:140px" alt="{{ $p->kind }}"> @endforeach
  </div>
  <h5>Hubinta</h5>
  <ul class="list-unstyled">
   @foreach ($checks as $k => $c)<li>{!! $c['ok'] ? '✅' : '❌' !!} {{ $c['msg'] }}</li>@endforeach
  </ul>
  @can('verify', $h)
   <button class="btn btn-success" onclick="fetch('/api/houses/{{ $h->id }}/verify',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({approve:true})}).then(r=>location.reload())">Ansixi</button>
  @endcan
  <button class="btn btn-secondary" onclick="window.print()">Daabac</button>
 </div></div>
@endsection
