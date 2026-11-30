<?php /** Simple page for sections built in a later phase. Variables: $heading, $text, $crumbs (optional) */ ?>
<section class="page-head">
  <div class="container">
    <?= View::capture('partials/breadcrumbs', ['crumbs' => $crumbs ?? [[$heading, null]]]) ?>
    <h1><?= e($heading) ?></h1>
    <p class="page-head__intro"><?= e($text) ?></p>
  </div>
</section>
