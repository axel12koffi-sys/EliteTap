<section class="page container page-center">
  <h1><?= te('Page introuvable') ?></h1>
  <p><?= te('Ce lien n\'existe pas ou n\'est plus actif. Si vous venez de taper une carte, son propriétaire l\'a peut-être désactivée.') ?></p>
  <div class="actions"><a class="btn btn-primary" href="/<?= lang() === 'en' ? '?lang=en' : '' ?>"><?= te('Retour à l\'accueil') ?></a> <a class="btn btn-ghost" href="/<?= lang() === 'en' ? '?lang=en' : '' ?>#commande"><?= te('Obtenir ma soumission gratuite') ?></a></div>
  <?php if (function_exists('landings')): ?>
  <p class="muted" style="margin-top:32px"><?= te('Vous cherchiez peut-être :') ?></p>
  <ul class="lp-related" style="justify-content:center">
    <?php foreach (landings() as $lp): ?><li><a href="/<?= e($lp['slug']) ?><?= lang() === 'en' ? '?lang=en' : '' ?>"><?= e(landing_label($lp)) ?></a></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
