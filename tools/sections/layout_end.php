
    </div><!-- .hub-content -->

    <footer class="hub-footer">
      <span>RHIE batch pipeline · cron every <?= (int) (($batchCron ?? 15)) ?> min · transfers realtime</span>
      <span>rhie_status: 0=old · 1=uploaded · 2=pending · 3=error</span>
    </footer>
  </main>

  <script>
    (function () {
      const sidebar = document.getElementById('hubSidebar');
      const overlay = document.getElementById('hubOverlay');
      const toggle = document.getElementById('menuToggle');
      if (toggle) {
        toggle.addEventListener('click', () => {
          document.body.classList.toggle('sidebar-open');
        });
      }
      if (overlay) {
        overlay.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
      }
      const clock = document.getElementById('liveClock');
      if (clock) {
        setInterval(() => {
          const d = new Date();
          clock.textContent = d.toLocaleString('en-GB', {
            weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
          }).replace(',', ' —');
        }, 30000);
      }
      const refreshBtn = document.getElementById('btnRefresh');
      if (refreshBtn && !refreshBtn.dataset.bound) {
        refreshBtn.dataset.bound = '1';
        refreshBtn.addEventListener('click', () => window.location.reload());
      }
    })();
  </script>
  <?php foreach (($extraJs ?? []) as $js): ?>
    <script src="<?= htmlspecialchars($js) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
