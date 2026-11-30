<?php /** Variables: $crumbs = [[label, path|null], …] (Home is added automatically) */ ?>
<nav class="crumbs" aria-label="Breadcrumb">
  <a href="<?= e(url()) ?>">Home</a>
  <?php foreach ($crumbs as [$label, $link]): ?>
    <span class="crumbs__sep" aria-hidden="true">•</span>
    <?php if ($link): ?><a href="<?= e(url($link)) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
  <?php endforeach; ?>
</nav>
