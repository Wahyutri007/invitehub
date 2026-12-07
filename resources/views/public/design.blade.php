@extends('layouts.marketing', ['isCatalogPage' => true])
@section('title', 'Koleksi desain — '.brand_name())
@section('content')
<section class="ih-design-page">
  <div class="design-page">
    @include('shared.design-catalog', ['catalogAction' => base_url('design'), 'catalogDashboard' => false, 'user' => null, 'wedding' => null])
  </div>
</section>
@endsection
