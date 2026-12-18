<?php
/** @var array $page  @var array $c (contenu dans la langue courante) */
$check = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 8.5l3 3 7-7" stroke="#3666AF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$self = '/' . $page['slug'];
$sfx = lang() === 'en' ? '?lang=en' : '';
$related = array_filter(landings(), fn($p) => $p['slug'] !== $page['slug']);
// Les pages du même type d'abord (villes avec villes, secteurs avec secteurs)
uasort($related, fn($a, $b) => ($b['kind'] === $page['kind']) <=> ($a['kind'] === $page['kind']));
?>
<section class="hero lp-hero">
  <div class="container">
    <nav class="lp-crumbs" aria-label="<?= te('Fil d\'Ariane') ?>">
      <a href="/<?= e($sfx) ?>"><?= te('Accueil') ?></a><span aria-hidden="true">›</span><span aria-current="page"><?= e($c['h1']) ?></span>
    </nav>
  </div>
  <div class="container hero-grid lp-grid">
    <div class="hero-copy">
      <p class="kicker"><?= e($c['kicker']) ?></p>
      <h1><?= e($c['h1']) ?></h1>
      <p class="lead"><?= e($c['lead']) ?></p>
      <div class="actions">
        <a href="/<?= e($sfx) ?>#commande" class="btn btn-primary btn-lg"><?= te('Obtenir ma soumission gratuite') ?></a>
        <a href="/<?= e($sfx) ?>#demo" class="btn btn-ghost btn-lg"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg><?= te('Voir la démo') ?></a>
      </div>
      <p class="hero-compat"><?= te('Livraison rapide au Québec · Compatible iPhone et Android') ?></p>
    </div>
    <div class="lp-visual" aria-hidden="true">
      <img src="<?= asset('img/carte-elitetap.jpg') ?>" alt="" width="257" height="407" class="lp-card">
      <span class="lp-ring"></span><span class="lp-ring r2"></span>
    </div>
  </div>
</section>

<section class="section container">
  <h2 class="h2"><?= e($c['why_title']) ?></h2>
  <div class="lp-why">
    <?php foreach ($c['why'] as $i => [$h, $t]): ?>
      <div>
        <span class="step-n"><?= sprintf('%02d', $i + 1) ?></span>
        <h3><?= e($h) ?></h3>
        <p><?= e($t) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section-bottom container">
  <div class="pillars lp-pillars">
    <div class="pillar">
      <h2 class="lp-h3"><?= e($c['uses_title']) ?></h2>
      <ul><?php foreach ($c['uses'] as $u): ?><li><?= $check ?><span><?= e($u) ?></span></li><?php endforeach; ?></ul>
    </div>
    <div class="pillar">
      <h2 class="lp-h3"><?= te('Comment ça fonctionne') ?></h2>
      <ol class="lp-steps">
        <li><b><?= te('Toucher') ?></b> <?= te('La carte est touchée, ou le QR scanné, sur n\'importe quel téléphone récent. Sans application.') ?></li>
        <li><b><?= te('Profil') ?></b> <?= te('Votre profil s\'ouvre instantanément, avec vos coordonnées, vos liens et votre image de marque.') ?></li>
        <li><b><?= te('Agir') ?></b> <?= te('Le visiteur enregistre votre contact, vous appelle, vous écrit ou vous laisse ses coordonnées.') ?></li>
      </ol>
      <p class="lp-price"><?= te('À partir de {prix} $ CAD. Soumission gratuite, réponse en moins de 24 h.', ['prix' => number_format(display_price('Standard', 8900) / 100, 0)]) ?></p>
    </div>
  </div>
</section>

<section class="section-bottom container narrow">
  <h2 class="h2"><?= te('Foire aux questions') ?></h2>
  <div class="faq">
    <?php foreach ($c['faq'] as $i => [$q, $a]): ?>
      <details<?= $i === 0 ? ' open' : '' ?>>
        <summary><?= e($q) ?><span class="plus" aria-hidden="true">+</span></summary>
        <p><?= e($a) ?></p>
      </details>
    <?php endforeach; ?>
  </div>
</section>

<section class="section-bottom container">
  <h2 class="lp-h3"><?= te('Voir aussi') ?></h2>
  <ul class="lp-related">
    <?php foreach (array_slice($related, 0, 6) as $p): ?>
      <li><a href="/<?= e($p['slug'] . $sfx) ?>"><?= e(landing_label($p)) ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="dark">
  <div class="section container lp-cta">
    <h2 class="h2"><?= te('Prêt à passer à la carte NFC ?') ?></h2>
    <p class="lead"><?= te('Décrivez votre projet : nous vous répondons en moins de 24 h avec une soumission et une maquette.') ?></p>
    <div class="actions"><a href="/<?= e($sfx) ?>#commande" class="btn btn-yellow btn-lg"><?= te('Obtenir ma soumission gratuite') ?> <span aria-hidden="true">→</span></a></div>
  </div>
</section>

<?php
$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => t('Accueil'), 'item' => url('/') . $sfx],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $c['h1'], 'item' => url($self) . $sfx],
            ],
        ],
        [
            '@type' => 'Service',
            'name' => $c['h1'],
            'description' => $c['description'],
            'serviceType' => t('Carte de visite NFC personnalisée'),
            'provider' => ['@id' => url('/') . '#organization'],
            'areaServed' => ['@type' => 'AdministrativeArea', 'name' => 'Québec'],
            'url' => url($self) . $sfx,
            'image' => url('/assets/img/share.jpg'),
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn($qa) => [
                '@type' => 'Question', 'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], $c['faq']),
        ],
    ],
];
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
