<?php
/**
 * settings/sections/schema-autoheal-card.php — the card for schema-autoheal-run.php (23 Nov 2026).
 * Bootstrap 4 classes, like the deployment pages it sits in. Escapes everything it prints.
 */
$hz_sh_e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
?>
<div class="card shadow mb-3" id="schema-autoheal">
  <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-database"></i> Database schema &mdash; every table and column</h5></div>
  <div class="card-body">
    <?php if (!empty($hz_sh_error)): ?>
      <div class="alert alert-danger py-2 small mb-0"><i class="fas fa-times-circle"></i> The schema check could not run: <?= $hz_sh_e($hz_sh_error) ?></div>
    <?php else: foreach (($hz_sh_results ?? []) as $hz_sh_m => $hz_sh_r):
        $hz_sh_c = $hz_sh_r['after']; $hz_sh_h = $hz_sh_r['heal'];
        $hz_sh_present = 0; $hz_sh_miss = [];
        foreach ($hz_sh_c['tables'] ?? [] as $hz_sh_t => $hz_sh_x) {
            $hz_sh_present += (int) $hz_sh_x['present'];
            if (empty($hz_sh_x['exists'])) $hz_sh_miss[] = $hz_sh_t . ' (table)';
            else foreach ($hz_sh_x['missing'] as $hz_sh_col) $hz_sh_miss[] = $hz_sh_t . '.' . $hz_sh_col;
        } ?>
      <h6 class="mb-1 mt-2">
        <i class="fas <?= !empty($hz_sh_c['ok']) ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i>
        <?= $hz_sh_e(ModuleSchemaHealer::label($hz_sh_m)) ?>
        <small class="text-muted">&middot; <?= count($hz_sh_c['tables'] ?? []) ?> tables, <?= $hz_sh_present ?> / <?= (int) ($hz_sh_c['columns'] ?? 0) ?> columns in place</small>
      </h6>
      <?php if ($hz_sh_h && ($hz_sh_h['log'] || $hz_sh_h['errors'])): ?>
        <div class="alert <?= $hz_sh_h['errors'] ? 'alert-warning' : 'alert-success' ?> py-2 small mb-2">
          <strong><i class="fas fa-magic"></i> Automatic migration ran on this load.</strong>
          <ul class="mb-0 mt-1 pl-3">
            <?php foreach ($hz_sh_h['log'] as $hz_sh_l): ?><li><?= $hz_sh_e($hz_sh_l) ?></li><?php endforeach; ?>
            <?php foreach ($hz_sh_h['errors'] as $hz_sh_l): ?><li class="text-danger"><?= $hz_sh_e($hz_sh_l) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php elseif (!empty($hz_sh_c['ok'])): ?>
        <p class="small text-success mb-2">Nothing was missing: no migration was needed on this load.</p>
      <?php endif; ?>
      <?php if ($hz_sh_miss): ?>
        <p class="small text-danger mb-2">Still missing: <?= $hz_sh_e(implode(', ', array_slice($hz_sh_miss, 0, 15)) . (count($hz_sh_miss) > 15 ? ' +' . (count($hz_sh_miss) - 15) . ' more' : '')) ?></p>
      <?php endif; ?>
      <?php foreach ($hz_sh_c['errors'] ?? [] as $hz_sh_l): ?><p class="small text-danger mb-1"><?= $hz_sh_e($hz_sh_l) ?></p><?php endforeach; ?>
      <details class="small mb-2">
        <summary>Tables</summary>
        <table class="table table-sm checks mb-0 mt-1">
          <thead><tr><th>Table</th><th>Columns</th><th>Missing</th></tr></thead>
          <tbody>
            <?php foreach ($hz_sh_c['tables'] ?? [] as $hz_sh_t => $hz_sh_x): ?>
              <tr>
                <td><i class="fas <?= (!$hz_sh_x['exists'] || $hz_sh_x['missing']) ? 'fa-times-circle text-danger' : 'fa-check-circle text-success' ?>"></i> <code><?= $hz_sh_e($hz_sh_t) ?></code><?= ($hz_sh_x['owner'] ?? '') === 'shared' ? ' <span class="text-muted">(shared)</span>' : '' ?></td>
                <td><?= $hz_sh_x['exists'] ? (int) $hz_sh_x['present'] . ' / ' . (int) $hz_sh_x['expected'] : 'table missing' ?></td>
                <td><?= ($hz_sh_x['exists'] && $hz_sh_x['missing']) ? $hz_sh_e(implode(', ', $hz_sh_x['missing'])) : '&mdash;' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </details>
    <?php endforeach; endif; ?>
    <p class="small text-muted mb-0">Checked on every load against the module's own migration files. Anything missing is created or added at once, after a backup of the table; nothing is ever modified, renamed or dropped. History: Settings &rarr; Database Migrations.</p>
  </div>
</div>
