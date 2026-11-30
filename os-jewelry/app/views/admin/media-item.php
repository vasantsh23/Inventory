<?php /** One image. Variables: $im, $uses, $cats, $files, $prev, $next */ $used = count($uses) + count($cats); ?>
<div class="media-nav">
  <?php if ($prev): ?><a class="adm-btn adm-btn--sm" href="<?= e(url('admin/media/' . $prev)) ?>"><?= icon('chev-left', 13) ?> Newer</a><?php endif; ?>
  <?php if ($next): ?><a class="adm-btn adm-btn--sm" href="<?= e(url('admin/media/' . $next)) ?>">Older <?= icon('chev-right', 13) ?></a><?php endif; ?>
</div>
<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <div class="adm-card__body media-preview">
      <a href="<?= e(url($im['path_large'])) ?>" target="_blank" rel="noopener" title="Open full size"><img src="<?= e(url($im['path_large'])) ?>" alt="<?= e($im['alt'] ?: $im['original_name']) ?>" width="1000" height="1000"></a>
    </div>
    <div class="adm-card__body" style="border-top:1px solid var(--a-border)">
      <table class="adm-table media-files">
        <thead><tr><th>Size</th><th>Pixels</th><th class="num">File</th><th>Address</th></tr></thead>
        <tbody>
          <?php foreach ($files as $label => $fl): ?>
            <tr><td><b><?= e(ucfirst($label)) ?></b></td><td><?= e($fl['dim']) ?></td><td class="num"><?= (int)$fl['kb'] ?> KB</td>
              <td><span class="media-url"><input type="text" readonly value="<?= e($fl['url']) ?>" aria-label="<?= e($label) ?> URL" data-copy-src><button type="button" class="adm-btn adm-btn--sm" data-copy>Copy</button></span></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <div class="adm-form" style="gap:20px">
    <form class="adm-card" method="post" action="<?= e(url('admin/media/' . $im['id'])) ?>">
      <?= Admin::field() ?>
      <div class="adm-card__head"><h2>Details</h2><span class="muted mono">#<?= (int)$im['id'] ?></span></div>
      <div class="adm-card__body adm-form">
        <label class="adm-field"><span>Name</span><input type="text" name="original_name" value="<?= e($im['original_name']) ?>" maxlength="200"></label>
        <label class="adm-field"><span>Alt text</span><input type="text" name="alt" value="<?= e($im['alt']) ?>" maxlength="250" placeholder="Generated from the product title"><small>Describes the image for screen readers and search engines, e.g. "Emerald cut diamond stud earrings in yellow gold, side view".</small></label>
        <label class="adm-field"><span>Metal colour in the photo</span>
          <select name="tone">
            <?php foreach (['yellow' => 'Yellow gold', 'white' => 'White gold', 'rose' => 'Rose gold'] as $k => $l): ?><option value="<?= $k ?>"<?= $im['tone'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
          </select>
          <small>Used to recolour the photo when a visitor picks another metal. Detected automatically – correct it here when it is wrong.</small>
        </label>
        <label class="adm-check"><input type="checkbox" name="keep" value="1"<?= $im['keep'] ? ' checked' : '' ?>> Keep in the library when it is not used</label>
        <p class="adm-kv" style="margin:0"><span>Original <b><?= (int)$im['width'] ?> × <?= (int)$im['height'] ?></b></span><span>Added <b><?= e(date('d/m/Y', strtotime($im['created_at']))) ?></b></span></p>
      </div>
      <div class="adm-card__foot"><button class="adm-btn adm-btn--primary" type="submit">Save details</button></div>
    </form>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Used by (<?= $used ?>)</h2></div>
      <?php if (!$used): ?>
        <p class="adm-empty" style="padding:20px">Not used on the website.</p>
      <?php else: ?>
      <ul class="adm-list">
        <?php foreach ($cats as $c): ?>
          <li><span><?= icon('list', 14) ?> Category: <a href="<?= e(url('admin/categories/' . $c['id'])) ?>"><?= e($c['name']) ?></a></span></li>
        <?php endforeach; ?>
        <?php foreach ($uses as $u): ?>
          <li>
            <span><a class="mono" href="<?= e(url('admin/products/' . $u['design_id'] . '?variant=' . $u['id'] . '#media')) ?>"><?= e($u['style_no']) ?></a> <small class="muted">· <?= e($u['title']) ?> · position <?= (int)$u['position'] ?><?= $u['deleted_at'] ? ' · in the trash' : '' ?></small></span>
            <form method="post" action="<?= e(url('admin/media/' . $im['id'] . '/detach')) ?>" class="adm-inline" data-confirm="Remove this image from <?= e($u['style_no']) ?>?"><?= Admin::field() ?><input type="hidden" name="product_id" value="<?= (int)$u['id'] ?>"><button class="adm-btn adm-btn--sm" type="submit">Detach</button></form>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <form class="adm-card__foot" method="post" action="<?= e(url('admin/media/' . $im['id'] . '/attach')) ?>" style="justify-content:stretch">
        <?= Admin::field() ?>
        <input class="adm-input mono" type="text" name="styles" placeholder="Attach to style numbers: CE17735, CE17770 …" required style="flex:1">
        <button class="adm-btn" type="submit"><?= icon('plus', 14) ?> Attach</button>
      </form>
    </section>

    <section class="adm-card">
      <div class="adm-card__body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <?php if (!$used): ?>
          <form method="post" action="<?= e(url('admin/media/' . $im['id'] . '/delete')) ?>" data-confirm="Delete this image permanently?"><?= Admin::field() ?><button class="adm-btn adm-btn--danger" type="submit"><?= icon('trash', 14) ?> Delete image</button></form>
        <?php else: ?>
          <form method="post" action="<?= e(url('admin/media/' . $im['id'] . '/delete')) ?>" data-confirm="This image is used by <?= $used ?> style number(s) / categories. Remove it everywhere and delete it permanently?"><?= Admin::field() ?><input type="hidden" name="force" value="1"><button class="adm-btn adm-btn--danger" type="submit"><?= icon('trash', 14) ?> Delete everywhere</button></form>
          <span class="muted">Removes it from every style number and category, then deletes the files.</span>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
