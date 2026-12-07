<section id="template" class="design-page dc-home-catalog" aria-labelledby="dc-title">
  @include('shared.design-catalog', [
    'catalogAction' => base_url('index.php'),
    'catalogDashboard' => false,
    'catalogEmbedded' => true,
    'user' => null,
    'wedding' => null,
  ])
</section>
