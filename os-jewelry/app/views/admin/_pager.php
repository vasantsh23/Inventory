<?php /** Pagination. Variables: $page, $pages, $total, $per */ if ($pages <= 1) return; ?>
<div class="adm-pager">
  <span><?= number_format(($page - 1) * $per + 1) ?>–<?= number_format(min($total, $page * $per)) ?> of <?= number_format($total) ?></span>
  <nav aria-label="Pages">
    <?php if ($page > 1): ?><a href="<?= e(Admin::urlWith(['page' => $page - 1])) ?>" aria-label="Previous page"><?= icon('chev-left', 14) ?></a><?php endif; ?>
    <?php
    $shown = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn($n) => $n >= 1 && $n <= $pages));
    sort($shown);
    $prev = 0;
    foreach ($shown as $n):
        if ($n - $prev > 1): ?><span class="muted">…</span><?php endif; $prev = $n; ?>
      <?php if ($n === $page): ?><span class="cur" aria-current="page"><?= $n ?></span><?php else: ?><a href="<?= e(Admin::urlWith(['page' => $n])) ?>"><?= $n ?></a><?php endif; ?>
    <?php endforeach; ?>
    <?php if ($page < $pages): ?><a href="<?= e(Admin::urlWith(['page' => $page + 1])) ?>" aria-label="Next page"><?= icon('chev-right', 14) ?></a><?php endif; ?>
  </nav>
</div>
