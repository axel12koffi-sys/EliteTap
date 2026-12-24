<?php
/*
 * Page de commande du client (lien reçu par courriel) — tout est sur devis :
 *  1. il précise sa carte et la quantité, puis demande son devis ;
 *  2. l'équipe lui envoie le devis par courriel (bouton « Payer ») ;
 *  3. une fois payé, l'équipe active son compte.
 */
$paid = (bool) $o['paid_at'];
$quoteReady = !$paid && $o['status'] !== 'annulee' && $o['pay_token'] && $o['amount_cents'] !== null && (int) $o['amount_cents'] >= 50;
$requested = in_array($o['payment_method'], ['quote', 'service'], true) || $sent === 'devis';
$current = in_array($o['card_type'], $choices, true) ? $o['card_type'] : 'Premium';
$blurbs = [
    'Standard' => 'NFC + code QR, design personnalisé',
    'Premium'  => 'Finition haut de gamme, design avancé',
    'Bois'     => 'Carte en bois gravée',
    'Métal'    => 'Carte en métal, gravure laser',
];
?>
<section class="page container order-page">
  <p class="eyebrow"><?= te('Commande {ref}', ['ref' => $o['reference']]) ?></p>

  <?php if ($paid): ?>
    <h1><?= te('Merci, votre commande est payée.') ?></h1>
    <p class="lead-dark"><?= $o['user_id']
        ? te('Nous préparons votre épreuve de design. Votre accès à votre espace EliteTap vous a été envoyé par courriel.')
        : te('Nous préparons votre épreuve de design. Notre équipe active votre espace EliteTap et vous envoie votre accès par courriel.') ?></p>
    <div class="order-status">
      <?php foreach (['devis' => 'Commande reçue', 'design' => 'Design en cours', 'epreuve' => 'Épreuve envoyée', 'production' => 'En production', 'expediee' => 'Expédiée'] as $k => $label):
        $order = array_keys(ORDER_STATUSES); $done = array_search($k, $order) <= array_search($o['status'], $order); ?>
        <span class="<?= $done ? 'done' : '' ?>"><?= te($label) ?></span>
      <?php endforeach; ?>
    </div>
    <?php foreach ((shipping_ready() ? rows("SELECT * FROM shipments WHERE order_id = ? AND status NOT IN ('a_preparer','preparee') ORDER BY id", [$o['id']]) : []) as $sh): ?>
      <p><a class="btn btn-primary" href="/suivi/<?= e($sh['token']) ?>"><?= te('Suivre ma livraison') ?></a> <span class="muted"><?= e(ship_status_public($sh['status'])) ?></span></p>
    <?php endforeach; ?>

  <?php elseif ($quoteReady): ?>
    <h1><?= te('Votre devis est prêt.') ?></h1>
    <p class="lead-dark"><?= te('Bonjour {nom}, voici votre devis. Une épreuve de design vous est envoyée avant toute production.', ['nom' => $o['name']]) ?></p>
    <?php foreach (flashes() as $f): ?><p class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></p><?php endforeach; ?>
    <div class="pay-box">
      <dl>
        <dt><?= te('Carte') ?></dt><dd><?= te($o['card_type']) ?> × <?= (int) $o['quantity'] ?></dd>
        <?php if ($o['subtotal_cents'] !== null && $o['tax_cents'] !== null): ?>
          <dt><?= te('Sous-total') ?></dt><dd><?= money((int) $o['subtotal_cents']) ?></dd>
          <dt><?= te('Taxes (TPS et TVQ)') ?></dt><dd><?= money((int) $o['tax_cents']) ?></dd>
        <?php endif; ?>
        <dt><?= te('Total (taxes incluses)') ?></dt><dd class="pay-total"><?= money((int) $o['amount_cents']) ?></dd>
      </dl>
    </div>
    <?php if ($online): ?>
      <form method="post" action="/payer/<?= e($o['reference']) ?>/<?= e($o['pay_token']) ?>" class="actions">
        <?= csrf_field() ?>
        <button class="btn btn-primary btn-lg" type="submit"><?= te('Payer {montant}', ['montant' => money((int) $o['amount_cents'])]) ?></button>
      </form>
      <p class="fine-dark"><?= te('Paiement par carte sécurisé par Stripe. EliteTap ne voit jamais votre numéro de carte.') ?></p>
    <?php else: ?>
      <p class="fine-dark"><?= te('Notre service client vous écrit pour le paiement.') ?></p>
    <?php endif; ?>

  <?php else: ?>
    <?php if ($requested): ?>
      <h1><?= te('Demande reçue, votre devis arrive.') ?></h1>
      <p class="lead-dark"><?= te('Merci {nom}. Notre équipe prépare votre devis et vous l\'envoie à {courriel} dans les 24 h, avec un bouton pour le payer en ligne.', ['nom' => $o['name'], 'courriel' => $o['email']]) ?></p>
      <p class="muted"><?= te('Vous voulez changer de carte ou de quantité ? Modifiez votre demande ci-dessous.') ?></p>
    <?php else: ?>
      <h1><?= te('Précisez votre demande.') ?></h1>
      <p class="lead-dark"><?= te('Merci {nom}, votre adresse courriel est confirmée. Choisissez votre carte et la quantité : nous vous envoyons votre devis gratuit dans les 24 h.', ['nom' => $o['name']]) ?></p>
    <?php endif; ?>

    <?php foreach (flashes() as $f): ?><p class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></p><?php endforeach; ?>

    <?php if ($o['status'] !== 'annulee'): ?>
    <form method="post" action="/commande/<?= e($o['reference']) ?>/<?= e($o['confirm_token']) ?>" class="order-choose">
      <?= csrf_field() ?>
      <fieldset class="choice-grid">
        <legend class="visually-hidden"><?= te('Type de carte') ?></legend>
        <?php foreach ($choices as $type): ?>
          <label class="choice">
            <input type="radio" name="card_type" value="<?= e($type) ?>"<?= $type === $current ? ' checked' : '' ?>>
            <span class="choice-body">
              <strong><?= te($type) ?></strong>
              <span class="choice-price"><?= te($blurbs[$type] ?? '') ?></span>
            </span>
          </label>
        <?php endforeach; ?>
      </fieldset>

      <div class="order-row">
        <label class="qty"><?= te('Quantité') ?><input type="number" name="quantity" min="1" max="10000" value="<?= (int) $o['quantity'] ?>"></label>
      </div>

      <div class="order-actions">
        <button class="btn btn-primary btn-lg" type="submit"><?= $requested ? te('Mettre à jour ma demande') : te('Demander mon devis') ?></button>
      </div>
      <p class="fine-dark"><?= te('Le devis est gratuit et sans engagement. Vous recevez une épreuve de design avant toute production.') ?></p>
    </form>
    <?php endif; ?>
  <?php endif; ?>

  <p class="fine-dark" style="margin-top: 32px;"><?= te('Une question ? Écrivez-nous à {courriel} ou sur WhatsApp.', ['courriel' => 'info@elitetap.ca']) ?></p>
</section>
