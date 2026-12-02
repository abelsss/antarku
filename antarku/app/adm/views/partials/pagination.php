<?php
$page = (int)($data['page'] ?? 1);
$pages = (int)($data['pages'] ?? 1);
$total = (int)($data['total'] ?? 0);
$perPage = (int)($data['perPage'] ?? 10);
$baseUrl = $baseUrl ?? '';
$paramName = $paramName ?? 'page';
$awal = $total > 0 ? (($page - 1) * $perPage + 1) : 0;
$akhir = min($total, $page * $perPage);
?>
<?php if ($total > 0): ?>
<div class="adm-pagination">
    <span>Menampilkan <?= $awal ?>–<?= $akhir ?> dari <?= $total ?> data</span>
    <?php if ($pages > 1): ?>
    <div class="adm-page-links">
        <a class="adm-page-btn <?= $page <= 1 ? 'is-disabled' : '' ?>"
           href="<?= url($baseUrl . adm_qs([$paramName => max(1, $page - 1)])) ?>">‹</a>
        <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
            <a class="adm-page-btn <?= $i === $page ? 'is-active' : '' ?>"
               href="<?= url($baseUrl . adm_qs([$paramName => $i])) ?>"><?= $i ?></a>
        <?php endfor ?>
        <a class="adm-page-btn <?= $page >= $pages ? 'is-disabled' : '' ?>"
           href="<?= url($baseUrl . adm_qs([$paramName => min($pages, $page + 1)])) ?>">›</a>
    </div>
    <?php endif ?>
</div>
<?php endif ?>
