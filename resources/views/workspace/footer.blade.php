  </main>
  <footer class="uw-footer"><span>{{ brand_name() }}</span><span>Undangan yang terasa milikmu.</span></footer>
  <script src="{{ base_url('assets/js/user-workspace.js?v=1') }}" defer></script>
  @if(in_array(request()->path(), ['dashboard/billing.php', 'dashboard/payouts.php', 'dashboard/notifications.php', 'dashboard/responses.php'], true))
  <script src="{{ base_url('assets/js/vendor/qrcode.min.js?v=1.0.0') }}" defer></script>
  <script src="{{ base_url('assets/js/app.js?v='.rawurlencode(APP_VERSION.'-regional-2')) }}" defer></script>
  @endif
</body>
</html>
