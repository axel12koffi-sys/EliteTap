<div class="page-head">
  <div>
    <p class="crumb"><a href="/tapmin/commandes">Commandes</a> /</p>
    <h1><?= e($o['reference']) ?> · <?= e($o['name']) ?></h1>
    <p class="muted">Reçue le <?= date_fr($o['created_at']) ?> · mise à jour le <?= date_fr($o['updated_at']) ?></p>
  </div>
  <span class="badge badge-<?= e($o['status']) ?> badge-lg"><?= e(ORDER_STATUSES[$o['status']]) ?></span>
</div>

<div class="cols">
  <div class="col-main">
    <div class="panel">
      <h2 class="h2">Demande</h2>
      <dl class="dl">
        <dt>Courriel</dt><dd><?= e($o['email']) ?><br><a href="/tapmin/messages/nouveau?commande=<?= (int) $o['id'] ?>">Écrire au client</a></dd>
        <dt>Téléphone</dt><dd><?= $o['phone'] !== '' ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $o['phone'])) . '">' . e($o['phone']) . '</a> · <a href="https://wa.me/' . e(preg_replace('/\D/', '', $o['phone'])) . '" rel="noopener">WhatsApp</a>' : '—' ?></dd>
        <dt>Entreprise</dt><dd><?= e($o['company'] ?: '—') ?></dd>
        <dt>Carte</dt><dd><?= e($o['card_type']) ?> × <?= (int) $o['quantity'] ?></dd>
        <dt>Fichier</dt><dd><?= $o['file_path'] ? '<a href="/tapmin/commandes/' . (int) $o['id'] . '/fichier">' . e($o['file_name']) . '</a>' : '—' ?></dd>
      </dl>
      <?php if ($o['message']): ?><div class="message"><?= nl2br(e($o['message'])) ?></div><?php endif; ?>
    </div>

    <div class="panel">
      <h2 class="h2">Cartes de la commande</h2>
      <?php if ($cards): ?>
        <p style="margin-bottom: 12px;"><a class="btn btn-light btn-sm" href="/tapmin/cartes/qr?commande=<?= (int) $o['id'] ?>" target="_blank">QR codes de ces cartes</a></p>
        <table class="table">
          <thead><tr><th>Code</th><th>Matière</th><th>Statut</th><th>URL à encoder</th></tr></thead>
          <tbody>
          <?php foreach ($cards as $c): ?>
            <tr><td class="mono"><?= e($c['code']) ?></td><td><?= e($c['material']) ?></td><td><span class="status status-<?= e($c['status']) ?>"><?= e(CARD_STATUSES[$c['status']] ?? $c['status']) ?></span></td><td class="mono small"><?= e(url('/t/' . $c['code'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p class="muted">Aucune carte liée. Choisissez un code du stock dans le formulaire de droite.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-side">
    <?php if (shipping_ready() && staff_can($user, 'shipping') && $o['status'] !== 'annulee'): ?>
      <div class="panel">
        <h2 class="h2">Livraison</h2>
        <?php if (!$shipments): ?>
          <p class="muted small"><?= $o['paid_at'] ? 'Aucune expédition pour l\'instant.' : 'La commande n\'est pas encore payée.' ?></p>
        <?php else: foreach ($shipments as $sh): ?>
          <p><a href="/tapmin/livraisons/<?= (int) $sh['id'] ?>"><span class="ship-status ship-<?= e($sh['status']) ?>"><?= e(SHIP_STATUSES[$sh['status']]) ?></span></a>
            <span class="small"><?= e(carrier_label($sh['carrier'])) ?><?= $sh['tracking_number'] ? ' · <span class="mono">' . e($sh['tracking_number']) . '</span>' : '' ?></span></p>
        <?php endforeach; endif; ?>
        <form method="post" action="/tapmin/livraisons"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
          <button class="btn btn-light btn-sm" type="submit"><?= $shipments ? 'Ajouter un colis' : 'Créer l\'expédition' ?></button></form>
      </div>
    <?php endif; ?>
    <form method="post" action="/tapmin/commandes/<?= (int) $o['id'] ?>" class="panel form">
      <?= csrf_field() ?>
      <h2 class="h2">Suivi</h2>
      <label>Statut
        <select name="status">
          <?php foreach (ORDER_STATUSES as $k => $label): ?><option value="<?= $k ?>"<?= $o['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="check"><input type="checkbox" name="notify" value="1"> Prévenir le client par courriel si le statut change</label>
      <label>Lier une carte du stock
        <select name="attach_card">
          <option value="">—</option>
          <?php foreach ($stock as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['code']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <?php if (!$stock): ?><p class="hint">Stock vide : <a href="/tapmin/cartes">générez des codes</a>.</p><?php endif; ?>
      <label>Notes internes<textarea name="admin_notes" rows="4"><?= e($o['admin_notes'] ?? '') ?></textarea></label>
      <button class="btn btn-primary btn-block" type="submit">Enregistrer</button>
    </form>

    <?php
    $fmt = fn(?int $c) => $c === null ? '' : number_format($c / 100, 2, ',', '');
    $qtyVal = max(1, (int) $o['quantity']);
    // Prix unitaire : celui du devis déjà enregistré, sinon le prix de référence (Réglages), sinon vide
    $saved = json_decode((string) setting('quote_' . $o['id'], ''), true);
    if (is_array($saved) && isset($saved['unit'])) {
        $unitVal = (int) $saved['unit'];
        $extraVal = (int) ($saved['extra'] ?? 0);
    } else {
        $unitVal = ($o['subtotal_cents'] !== null && $qtyVal > 0) ? intdiv((int) $o['subtotal_cents'], $qtyVal) : card_price($o['card_type']);
        $extraVal = ($o['subtotal_cents'] !== null && $unitVal !== null) ? (int) $o['subtotal_cents'] - $unitVal * $qtyVal : 0;
    }
    $quoteSent = $o['pay_token'] && $o['amount_cents'] !== null;
    ?>
    <div class="panel">
      <h2 class="h2">Devis et paiement</h2>
      <p class="small">
        <?php if ($o['confirmed_at']): ?><span class="status status-active">Courriel confirmé</span> le <?= date_fr($o['confirmed_at']) ?><?php else: ?><span class="status status-stock">Courriel pas encore confirmé</span><?php endif; ?>
        <?php if (in_array($o['payment_method'], ['quote', 'service'], true) && !$o['paid_at'] && !$quoteSent): ?><br><strong>Le client attend son devis.</strong><?php endif; ?>
      </p>
      <?php if ($o['paid_at']): ?>
        <p><span class="status status-active">Payée</span> le <?= date_fr($o['paid_at']) ?></p>
        <p class="muted small"><?= e(t($o['card_type'])) ?> × <?= (int) $o['quantity'] ?><br>
          <?php if ($o['subtotal_cents'] !== null): ?>Sous-total <?= money((int) $o['subtotal_cents']) ?> · taxes <?= money((int) $o['tax_cents']) ?><br><?php endif; ?>
          Total <?= money((int) $o['amount_cents']) ?><br>Référence : <span class="mono"><?= e($o['payment_ref']) ?></span></p>
      <?php else: ?>
        <?php if ($quoteSent): ?>
          <p class="small"><span class="status status-stock">Devis envoyé</span> <?= money((int) $o['amount_cents']) ?> taxes incluses — en attente du paiement.</p>
        <?php endif; ?>
        <form method="post" action="/tapmin/commandes/<?= (int) $o['id'] ?>/paiement" class="form quote-form" data-tax="<?= e((string) tax_rate()) ?>">
          <?= csrf_field() ?>
          <div class="grid-2">
            <label>Carte<select name="card_type">
              <?php foreach (array_diff(CARD_TYPES, ['Je ne sais pas encore']) as $t): ?><option<?= $o['card_type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select></label>
            <label>Quantité<input type="number" name="quantity" min="1" max="10000" value="<?= $qtyVal ?>" required></label>
          </div>
          <div class="grid-2">
            <label>Prix unitaire avant taxes ($)<input type="text" name="unit_price" inputmode="decimal" value="<?= e($fmt($unitVal)) ?>" required placeholder="ex. 89,00"></label>
            <label>Frais ou rabais avant taxes ($)<input type="text" name="extra" inputmode="decimal" value="<?= $extraVal ? e($fmt($extraVal)) : '' ?>" placeholder="ex. 25,00 ou -10,00"></label>
          </div>
          <p class="muted small" data-quote-preview>—</p>
          <div class="row-actions">
            <button class="btn btn-primary" type="submit" name="send" value="1"><?= $quoteSent ? 'Renvoyer le devis' : 'Envoyer le devis au client' ?></button>
            <button class="btn btn-light" type="submit">Enregistrer sans envoyer</button>
          </div>
          <p class="hint">Le client reçoit le détail et un bouton « Payer » qui ouvre directement le paiement Stripe.<?php if (!stripe_enabled()): ?> <strong>Paiement en ligne inactif : ajoutez les clés Stripe dans app/config.php.</strong><?php endif; ?></p>
        </form>
        <?php if ($o['pay_token']): $payLink = url('/payer/' . $o['reference'] . '/' . $o['pay_token']); ?>
          <label class="form" style="margin-top: 12px;"><span class="small">Lien de paiement à partager (WhatsApp…)</span><input type="text" readonly value="<?= e($payLink) ?>" onclick="this.select()" class="cell-input mono"></label>
        <?php endif; ?>

        <form method="post" action="/tapmin/commandes/<?= (int) $o['id'] ?>/paye" class="form paid-form" data-confirm="Enregistrer ce paiement ? Le client recevra son reçu et son compte sera activé.">
          <?= csrf_field() ?>
          <h3 class="h3-sm">Paiement reçu hors ligne</h3>
          <div class="grid-2">
            <label>Moyen<select name="method"><option>Virement Interac</option><option>Comptant</option><option>Chèque</option><option>Autre</option></select></label>
            <label>Montant reçu ($)<input type="text" name="amount" inputmode="decimal" value="<?= e($fmt($o['amount_cents'] !== null ? (int) $o['amount_cents'] : null)) ?>"></label>
          </div>
          <button class="btn btn-light" type="submit">Marquer comme payée</button>
        </form>
      <?php endif; ?>
      <p class="small" style="margin-top: 14px;"><a href="<?= e(order_link($o)) ?>" target="_blank" rel="noopener">Page de commande du client</a></p>
    </div>
    <script>
    (function () {
      var f = document.querySelector('.quote-form'); if (!f) return;
      var tax = parseFloat(f.getAttribute('data-tax')) || 0, out = f.querySelector('[data-quote-preview]');
      var num = function (v) { v = (v || '').replace(/[\s\u00a0$]/g, ''); if (v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? null : Math.round(n * 100); };
      var fmt = function (c) { return (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' $'; };
      var calc = function () {
        var u = num(f.elements.unit_price.value), q = parseInt(f.elements.quantity.value, 10) || 0, x = num(f.elements.extra.value) || 0;
        if (u === null || q < 1) { out.textContent = 'Indiquez la quantité et le prix unitaire.'; return; }
        var sub = u * q + x, t = Math.round(sub * tax / 100);
        out.textContent = 'Sous-total ' + fmt(sub) + ' · taxes ' + fmt(t) + ' · total ' + fmt(sub + t);
      };
      f.addEventListener('input', calc); calc();
    })();
    </script>

    <div class="panel">
      <h2 class="h2">Compte client</h2>
      <?php if ($client): ?>
        <p><strong><?= e($client['name']) ?></strong><br><span class="muted small"><?= e($client['email']) ?></span></p>
        <?php if ($client['slug']): ?><p><a href="/u/<?= e($client['slug']) ?>" target="_blank" rel="noopener"><?= e(public_host()) ?>/u/<?= e($client['slug']) ?></a></p><?php endif; ?>
      <?php else: ?>
        <p class="muted small"><?= $existing ? 'Un compte existe déjà pour ce courriel (' . e($existing['name']) . ').' : ($o['paid_at'] ? 'Commande payée sans compte : activez-le manuellement.' : 'Le compte s\'active automatiquement au paiement. Vous pouvez aussi l\'activer avant.') . ' Activer le compte envoie au client un lien pour choisir son mot de passe (72 h). Les cartes liées sont activées sur son profil.' ?></p>
        <form method="post" action="/tapmin/commandes/<?= (int) $o['id'] ?>/client">
          <?= csrf_field() ?>
          <button class="btn <?= $o['paid_at'] ? 'btn-primary' : 'btn-light' ?> btn-block" type="submit"><?= $existing ? 'Relier au compte existant' : 'Activer le compte client' ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
