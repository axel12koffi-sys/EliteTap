<?php
declare(strict_types=1);

/*
 * Parcours de commande (tout est sur devis, aucun prix public) :
 *  1. le client envoie le formulaire → courriel avec un lien de confirmation ;
 *  2. le lien confirme son adresse et ouvre /commande/{réf}/{jeton} ;
 *  3. il précise sa carte et la quantité, puis demande son devis ;
 *  4. l'équipe compose le devis dans l'admin et l'envoie : courriel avec un bouton « Payer » (Stripe) ;
 *  5. après paiement, l'équipe active le compte client depuis la commande.
 */

/** Types proposés sur la page de commande. */
const ORDER_CHOICES = ['Standard', 'Premium', 'Bois', 'Métal'];

function confirmable_order(string $ref, string $token): array
{
    $o = row('SELECT * FROM orders WHERE reference = ?', [$ref]);
    if (!$o || !$o['confirm_token'] || !hash_equals($o['confirm_token'], $token)) {
        abort(404);
    }
    // Sans choix explicite du visiteur, la page s'affiche dans la langue de la commande
    if (!isset($_GET['lang']) && !isset($_COOKIE['lang'])) {
        $GLOBALS['lang_override'] = $o['lang'];
    }
    return $o;
}

function order_show(string $ref, string $token): void
{
    $o = confirmable_order($ref, $token);
    if (!$o['confirmed_at']) {
        q('UPDATE orders SET confirmed_at = ?, updated_at = ? WHERE id = ?', [now(), now(), $o['id']]);
        $o['confirmed_at'] = now();
    }
    view('order/show', [
        'title'   => t('Votre commande {ref} | EliteTap', ['ref' => $o['reference']]),
        'o'       => $o,
        'choices' => ORDER_CHOICES,
        'online'  => stripe_enabled(),
        'sent'    => $_GET['envoye'] ?? null,
    ], 'site');
}

/** Le client précise sa carte et la quantité, puis demande son devis (ou met sa demande à jour). */
function order_submit(string $ref, string $token): void
{
    $o = confirmable_order($ref, $token);
    $back = '/commande/' . $o['reference'] . '/' . $o['confirm_token'];
    // Devis déjà envoyé, commande payée ou annulée : la demande n'est plus modifiable
    if ($o['paid_at'] || $o['status'] === 'annulee' || ($o['pay_token'] && $o['amount_cents'] !== null)) {
        redirect($back);
    }

    $type = input('card_type', 40);
    if (!in_array($type, ORDER_CHOICES, true)) {
        $type = $o['card_type'];
    }
    $qty = (int) input('quantity', 6);
    if ($qty < 1 || $qty > 10000) {
        flash('error', t('La quantité doit être entre 1 et 10 000.'));
        redirect($back);
    }
    $first = !in_array($o['payment_method'], ['quote', 'service'], true);
    q('UPDATE orders SET card_type = ?, quantity = ?, payment_method = ?, updated_at = ? WHERE id = ?',
        [$type, $qty, 'quote', now(), $o['id']]);

    send_mail(notify_email(), ($first ? 'Demande de devis' : 'Demande de devis modifiée') . " : {$o['reference']} ({$o['name']})",
        "{$o['name']} " . ($first ? 'demande un devis' : 'a modifié sa demande de devis') . ".\n\n"
        . "Carte : $type × $qty\nEntreprise : {$o['company']}\nCourriel : {$o['email']}\nTéléphone : {$o['phone']}\n\n"
        . "Composez et envoyez le devis depuis la commande :\n" . url('/tapmin/commandes/' . $o['id']) . "\n",
        $o['email']);
    if ($first) {
        in_lang($o['lang'], fn() => send_mail($o['email'], t('Demande de devis reçue ({ref})', ['ref' => $o['reference']]),
            t("Bonjour {nom},\n\nNous avons bien reçu votre demande : {carte} × {qte}.\n\nNotre équipe prépare votre devis et vous l'envoie dans les 24 h, avec un bouton pour le payer en ligne.\n\nSuivre votre commande : {lien}\n\nL'équipe EliteTap\n",
                ['nom' => $o['name'], 'carte' => t($type), 'qte' => $qty, 'lien' => order_link($o)])));
    }
    flash('success', $first ? t('Demande envoyée. Votre devis arrive dans les 24 h.') : t('Votre demande est mise à jour.'));
    redirect($back . '?envoye=devis');
}

/** « Je n'ai pas reçu le courriel » sur la page de remerciement. */
function order_resend(): void
{
    $ref = $_SESSION['last_order_ref'] ?? null;
    $key = throttle_key('resend');
    if ($ref && !too_many_attempts($key, 3, 60)) {
        hit_attempt($key);
        $o = row('SELECT * FROM orders WHERE reference = ?', [$ref]);
        if ($o && $o['confirm_token']) {
            send_order_confirmation($o);
        }
    }
    flash('success', t('Si l\'adresse est correcte, le lien vient de vous être renvoyé. Pensez à vérifier vos courriels indésirables.'));
    redirect('/merci');
}
