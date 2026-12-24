<?php
declare(strict_types=1);

function admin_orders(): void
{
    $user = require_perm('orders');
    $status = $_GET['statut'] ?? '';
    $search = trim((string) ($_GET['q'] ?? ''));

    $where = [];
    $params = [];
    if (isset(ORDER_STATUSES[$status])) {
        $where[] = 'o.status = ?';
        $params[] = $status;
    }
    if ($search !== '') {
        $where[] = '(o.reference LIKE ? OR o.name LIKE ? OR o.email LIKE ? OR o.company LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . $search . '%'));
    }
    $sql = 'SELECT o.* FROM orders o' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY o.created_at DESC LIMIT 200';

    $counts = ['' => (int) scalar('SELECT COUNT(*) FROM orders')];
    foreach (rows('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) {
        $counts[$r['status']] = (int) $r['n'];
    }
    view('admin/orders', ['title' => 'Commandes | Admin EliteTap', 'nav' => 'commandes', 'user' => $user,
        'orders' => rows($sql, $params), 'status' => $status, 'search' => $search, 'counts' => $counts, 'kpis' => admin_kpis()], 'admin');
}

function admin_order(string $id): void
{
    $user = require_perm('orders');
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $id]);
    if (!$o) abort(404);
    $client = $o['user_id'] ? row('SELECT u.id, u.email, u.name, p.slug FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.id = ?', [$o['user_id']]) : null;
    $existing = !$client ? row('SELECT id, name FROM users WHERE email = ?', [$o['email']]) : null;
    $cards = rows('SELECT * FROM cards WHERE order_id = ? ORDER BY id', [$o['id']]);
    $stock = rows("SELECT id, code FROM cards WHERE status = 'stock' AND order_id IS NULL ORDER BY id LIMIT 200");
    $shipments = shipping_ready() ? rows('SELECT * FROM shipments WHERE order_id = ? ORDER BY id', [$o['id']]) : [];
    view('admin/order', ['title' => $o['reference'] . ' | Admin EliteTap', 'nav' => 'commandes', 'user' => $user,
        'o' => $o, 'client' => $client, 'existing' => $existing, 'cards' => $cards, 'stock' => $stock, 'shipments' => $shipments], 'admin');
}

function admin_order_save(string $id): void
{
    require_perm('service');
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $id]);
    if (!$o) abort(404);

    $status = input('status', 20);
    if (!isset(ORDER_STATUSES[$status])) {
        $status = $o['status'];
    }
    // Le montant se règle dans le panneau « Devis » (admin_order_payment)
    q('UPDATE orders SET status = ?, admin_notes = ?, updated_at = ? WHERE id = ?',
        [$status, input('admin_notes', 5000), now(), $o['id']]);

    // Lier une carte du stock à cette commande (et au profil du client s'il existe)
    $cardId = (int) ($_POST['attach_card'] ?? 0);
    if ($cardId) {
        $profileId = $o['user_id'] ? scalar('SELECT id FROM profiles WHERE user_id = ?', [$o['user_id']]) : null;
        q("UPDATE cards SET order_id = ?, profile_id = ?, status = ?, activated_at = ?, material = ?
           WHERE id = ? AND status = 'stock'", [
            $o['id'], $profileId, $profileId ? 'active' : 'stock', $profileId ? now() : null,
            in_array($o['card_type'], CARD_TYPES, true) ? $o['card_type'] : 'Standard', $cardId,
        ]);
    }

    if (isset($_POST['notify']) && $status !== $o['status']) {
        in_lang($o['lang'], fn() => send_mail($o['email'], t('Votre commande EliteTap {ref} : {statut}', ['ref' => $o['reference'], 'statut' => t(ORDER_STATUSES[$status])]),
            t("Bonjour {nom},\n\nVotre commande {ref} est maintenant : {statut}.\n\nUne question ? Répondez à ce courriel.\n\nL'équipe EliteTap\n",
                ['nom' => $o['name'], 'ref' => $o['reference'], 'statut' => t(ORDER_STATUSES[$status])])));
    }
    flash('success', 'Commande mise à jour.');
    redirect('/tapmin/commandes/' . $o['id']);
}

/** Crée le compte client à partir de la commande (ou relie un compte existant) et envoie le lien d'accès. */
function admin_order_client(string $id): void
{
    require_perm('service');
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $id]);
    if (!$o) abort(404);

    [, $created] = order_ensure_client($o);
    $existing = !$created;

    flash('success', $existing ? 'Commande reliée au compte existant.' : 'Compte activé : le client a reçu son lien d\'accès.');
    redirect('/tapmin/commandes/' . $o['id']);
}

/** Montant saisi (« 1 234,50 » ou « 1234.50 ») → cents ; null si vide ou invalide. */
function parse_money_input(string $v): ?int
{
    $v = str_replace([' ', "\u{00A0}", "\u{202F}", '$'], '', trim($v));
    if ($v === '') {
        return null;
    }
    if (str_contains($v, ',')) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    }
    return is_numeric($v) ? (int) round((float) $v * 100) : null;
}

/**
 * Devis : carte, quantité et prix unitaire (taxes calculées), puis envoi au client
 * d'un courriel avec un bouton « Payer » qui ouvre directement le paiement Stripe.
 */
function admin_order_payment(string $id): void
{
    require_perm('compta');
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $id]);
    if (!$o) abort(404);
    $back = '/tapmin/commandes/' . $o['id'];
    if ($o['paid_at']) {
        flash('error', 'Cette commande est déjà payée.');
        redirect($back);
    }

    $type = input('card_type', 40);
    if (!in_array($type, CARD_TYPES, true)) {
        $type = $o['card_type'];
    }
    $qty = (int) input('quantity', 6);
    $unit = parse_money_input(input('unit_price', 20));
    $extra = parse_money_input(input('extra', 20)) ?? 0;     // frais ou rabais (négatif) hors taxes
    if ($qty < 1 || $unit === null || $unit < 0) {
        flash('error', 'Indiquez la quantité et le prix unitaire (avant taxes).');
        redirect($back);
    }
    $sub = $unit * $qty + $extra;
    $tax = (int) round($sub * tax_rate() / 100);
    $total = $sub + $tax;
    if ($total < 50) {
        flash('error', 'Le total doit être d\'au moins 0,50 $.');
        redirect($back);
    }
    $token = $o['pay_token'] ?: bin2hex(random_bytes(16));
    q('UPDATE orders SET card_type = ?, quantity = ?, subtotal_cents = ?, tax_cents = ?, amount_cents = ?, pay_token = ?, updated_at = ? WHERE id = ?',
        [$type, $qty, $sub, $tax, $total, $token, now(), $o['id']]);
    // Détail du devis (prix unitaire, frais/rabais), pour le réafficher tel quel
    set_setting('quote_' . $o['id'], json_encode(['unit' => $unit, 'extra' => $extra]));
    $o = row('SELECT * FROM orders WHERE id = ?', [$o['id']]);

    if (isset($_POST['send'])) {
        if (!stripe_enabled()) {
            flash('error', 'Devis enregistré, mais le paiement en ligne est inactif : ajoutez les clés Stripe dans app/config.php avant de l\'envoyer.');
            redirect($back);
        }
        $ok = send_quote_mail($o);
        flash($ok ? 'success' : 'error', $ok ? 'Devis envoyé à ' . $o['email'] . ' (' . money($total) . ').' : 'Devis enregistré, mais le courriel n\'est pas parti : voir Admin › Courriels.');
    } else {
        flash('success', 'Devis enregistré (' . money($total) . ' taxes incluses). Il n\'est pas encore envoyé.');
    }
    redirect($back);
}

/** Courriel du devis, dans la langue du client, rangé dans la conversation de la commande. */
function send_quote_mail(array $o): bool
{
    return (bool) in_lang($o['lang'], function () use ($o) {
        $payUrl = url('/payer/' . $o['reference'] . '/' . $o['pay_token']) . '?go=1';
        $subject = t('Votre devis EliteTap {ref} : {montant}', ['ref' => $o['reference'], 'montant' => money((int) $o['amount_cents'])]);
        $body = t("Bonjour {nom},\n\nVoici votre devis pour {carte} × {qte}.\n\nSous-total : {sous_total}\nTaxes (TPS et TVQ) : {taxes}\nTotal : {montant}\n\nPour l'accepter, réglez-le en ligne par carte de crédit, en toute sécurité :\n\n[[BOUTON]]\n\nDès réception du paiement, votre espace EliteTap est activé (vous recevez votre accès par courriel) et nous vous envoyons votre épreuve de design.\n\nUne question ? Répondez simplement à ce courriel.\n\nL'équipe EliteTap\n",
            ['nom' => $o['name'], 'carte' => t($o['card_type']), 'qte' => (int) $o['quantity'],
             'sous_total' => money((int) $o['subtotal_cents']), 'taxes' => money((int) $o['tax_cents']), 'montant' => money((int) $o['amount_cents'])]);
        $btn = ['button' => ['label' => t('Payer {montant}', ['montant' => money((int) $o['amount_cents'])]), 'url' => $payUrl]];
        $tid = order_thread_id($o);
        return $tid ? thread_send($tid, $subject, $body, 'system', current_user()['id'] ?? null, $btn)
                    : send_mail($o['email'], $subject, $body, null, $btn);
    });
}

/** Paiement reçu hors ligne (virement Interac, comptant…) : même suite qu'un paiement en ligne. */
function admin_order_mark_paid(string $id): void
{
    require_perm('compta');
    $o = row('SELECT * FROM orders WHERE id = ?', [(int) $id]);
    if (!$o) abort(404);
    if ($o['paid_at']) {
        flash('error', 'Cette commande est déjà payée.');
        redirect('/tapmin/commandes/' . $o['id']);
    }
    $amount = input('amount', 12);
    if ($amount !== '') {
        q('UPDATE orders SET amount_cents = ? WHERE id = ?', [(int) round((float) str_replace([' ', ','], ['', '.'], $amount) * 100), $o['id']]);
        $o = row('SELECT * FROM orders WHERE id = ?', [$o['id']]);
    }
    if ($o['amount_cents'] === null) {
        flash('error', 'Indiquez le montant reçu.');
        redirect('/tapmin/commandes/' . $o['id']);
    }
    $how = input('method', 30) ?: 'Autre';
    order_mark_paid($o, 'manuel : ' . $how, 'service');
    flash('success', 'Paiement enregistré. Le client a reçu son reçu' . ($o['user_id'] ? '.' : ' et son lien d\'accès : son compte est activé.'));
    redirect('/tapmin/commandes/' . $o['id']);
}

function admin_order_file(string $id): void
{
    require_perm('orders');
    $o = row('SELECT file_path, file_name FROM orders WHERE id = ?', [(int) $id]);
    if (!$o || !$o['file_path']) abort(404);
    $base = realpath(APP_ROOT . '/storage/uploads/orders');
    $file = realpath(APP_ROOT . '/storage/uploads/orders/' . $o['file_path']);
    if (!$file || !$base || !str_starts_with($file, $base)) abort(404);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $o['file_name'] ?: basename($file)) . '"');
    header('Content-Length: ' . filesize($file));
    readfile($file);
}

function admin_cards(): void
{
    $user = require_admin();
    $filter = $_GET['statut'] ?? '';
    $params = [];
    $sql = "SELECT c.*, p.slug, p.first_name, p.last_name, o.reference,
              (SELECT COUNT(*) FROM events e WHERE e.card_id = c.id AND e.type = 'tap') taps
            FROM cards c LEFT JOIN profiles p ON p.id = c.profile_id LEFT JOIN orders o ON o.id = c.order_id";
    if (in_array($filter, ['stock', 'active', 'disabled'], true)) {
        $sql .= ' WHERE c.status = ?';
        $params[] = $filter;
    }
    $sql .= ' ORDER BY c.id DESC LIMIT 500';
    view('admin/cards', ['title' => 'Cartes | Admin EliteTap', 'nav' => 'cartes', 'user' => $user,
        'cards' => rows($sql, $params), 'filter' => $filter], 'admin');
}

function admin_cards_generate(): void
{
    require_admin();
    $n = max(1, min(500, (int) ($_POST['count'] ?? 0)));
    $material = in_array($_POST['material'] ?? '', CARD_TYPES, true) ? $_POST['material'] : 'Standard';
    db()->beginTransaction();
    for ($i = 0; $i < $n; $i++) {
        do {
            $code = random_code(8);
        } while (scalar('SELECT id FROM cards WHERE code = ?', [$code]) !== null);
        q("INSERT INTO cards (code, material, status, created_at) VALUES (?, ?, 'stock', ?)", [$code, $material, now()]);
    }
    db()->commit();
    flash('success', "$n code(s) de carte créés. Exportez le CSV pour l'encodage NFC et l'impression des QR.");
    redirect('/tapmin/cartes?statut=stock');
}

function admin_card_save(string $id): void
{
    require_admin();
    $card = row('SELECT * FROM cards WHERE id = ?', [(int) $id]);
    if (!$card) abort(404);

    $slug = slugify(input('slug', 60));
    $profileId = null;
    if ($slug !== '') {
        $profileId = scalar('SELECT id FROM profiles WHERE slug = ?', [$slug]);
        if (!$profileId) {
            flash('error', "Aucun profil « $slug ».");
            redirect('/tapmin/cartes');
        }
    }
    $status = input('status', 10);
    if (!in_array($status, ['stock', 'active', 'disabled'], true)) {
        $status = $card['status'];
    }
    if ($status === 'active' && !$profileId) {
        $status = 'stock';
    }
    q('UPDATE cards SET profile_id = ?, nfc_uid = ?, status = ?, activated_at = COALESCE(activated_at, ?) WHERE id = ?', [
        $profileId, preg_replace('/[^0-9A-Fa-f:]/', '', input('nfc_uid', 32)) ?: null, $status,
        $status === 'active' ? now() : null, $card['id'],
    ]);
    flash('success', "Carte {$card['code']} mise à jour.");
    redirect('/tapmin/cartes' . (isset($_POST['back']) ? '?statut=' . urlencode((string) $_POST['back']) : ''));
}

function admin_cards_export(): void
{
    require_admin();
    $status = $_GET['statut'] ?? 'stock';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cartes-elitetap-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM pour Excel
    fputcsv($out, ['code', 'url_nfc_et_qr', 'materiau', 'statut', 'profil']);
    $params = [];
    $sql = 'SELECT c.code, c.material, c.status, p.slug FROM cards c LEFT JOIN profiles p ON p.id = c.profile_id';
    if (in_array($status, ['stock', 'active', 'disabled'], true)) {
        $sql .= ' WHERE c.status = ?';
        $params[] = $status;
    }
    foreach (rows($sql . ' ORDER BY c.id', $params) as $c) {
        fputcsv($out, [$c['code'], url('/t/' . $c['code']), $c['material'], $c['status'], $c['slug'] ?? '']);
    }
    fclose($out);
}

/** Planche de QR : ?statut=stock|active|disabled ou ?commande=ID */
function admin_cards_qr(): void
{
    require_admin();
    $params = [];
    $sql = 'SELECT code FROM cards';
    if (!empty($_GET['commande'])) {
        $sql .= ' WHERE order_id = ?';
        $params[] = (int) $_GET['commande'];
    } elseif (in_array($_GET['statut'] ?? '', ['stock', 'active', 'disabled'], true)) {
        $sql .= ' WHERE status = ?';
        $params[] = $_GET['statut'];
    }
    view('admin/qr', ['cards' => rows($sql . ' ORDER BY id LIMIT 1000', $params)]);
}

/** Indicateurs du tableau de bord admin. */
function admin_kpis(): array
{
    $week = date('Y-m-d H:i:s', time() - 7 * 86400);
    $month = date('Y-m-d H:i:s', time() - 30 * 86400);
    return [
        'clients'  => (int) scalar("SELECT COUNT(*) FROM users WHERE role = 'client' AND is_active = 1"),
        'cards'    => (int) scalar("SELECT COUNT(*) FROM cards WHERE status = 'active'"),
        'taps'     => (int) scalar("SELECT COUNT(*) FROM events WHERE type = 'tap' AND created_at >= ?", [$week]),
        'leads'    => (int) scalar('SELECT COUNT(*) FROM leads WHERE created_at >= ?', [$month]),
        'pro'      => (int) scalar("SELECT COUNT(*) FROM users WHERE role = 'client' AND is_active = 1 AND plan IN ('pro','entreprise')"),
    ];
}

function admin_clients(): void
{
    $user = require_perm('clients');
    $month = date('Y-m-d H:i:s', time() - 30 * 86400);
    $filter = $_GET['forfait'] ?? '';
    $where = "u.role = 'client'";
    $params = [$month, $month];
    if (isset(PLANS[$filter])) {
        $where .= ' AND u.plan = ?';
        $params[] = $filter;
    } elseif ($filter === 'inactif') {
        $where .= ' AND u.is_active = 0';
    }
    $clients = rows("SELECT u.id, u.name, u.email, u.created_at, u.last_login_at, u.plan, u.plan_source, u.plan_status, u.is_active, p.slug, p.company,
                       (SELECT COUNT(*) FROM cards c WHERE c.profile_id = p.id AND c.status = 'active') cards,
                       (SELECT COUNT(*) FROM events e WHERE e.profile_id = p.id AND e.type IN ('tap','view') AND e.created_at >= ?) opens,
                       (SELECT COUNT(*) FROM leads l WHERE l.profile_id = p.id AND l.created_at >= ?) leads
                     FROM users u LEFT JOIN profiles p ON p.user_id = u.id
                     WHERE $where ORDER BY u.created_at DESC LIMIT 500", $params);
    $stock = rows("SELECT id, code, material FROM cards WHERE status = 'stock' ORDER BY id LIMIT 200");
    view('admin/clients', ['title' => 'Clients | Admin EliteTap', 'nav' => 'clients', 'user' => $user,
        'clients' => $clients, 'stock' => $stock, 'kpis' => admin_kpis(), 'filter' => $filter], 'admin');
}

function admin_client_plan(string $id): void
{
    require_admin();
    $plan = input('plan', 12);
    if (!isset(PLANS[$plan])) abort(400);
    $u = row("SELECT id, name, plan_source, stripe_subscription_id FROM users WHERE id = ? AND role = 'client'", [(int) $id]);
    if (!$u) abort(404);
    // Un forfait choisi ici devient « manuel » : Stripe ne le modifiera plus
    q("UPDATE users SET plan_started_at = CASE WHEN plan = 'essentiel' AND ? <> 'essentiel' THEN ? ELSE plan_started_at END WHERE id = ?", [$plan, now(), $u['id']]);
    q("UPDATE users SET plan = ?, plan_source = 'manual' WHERE id = ?", [$plan, $u['id']]);
    $msg = "Forfait de {$u['name']} : " . PLANS[$plan] . '.';
    if ($u['stripe_subscription_id']) {
        $msg .= ' Attention : un abonnement Stripe est actif pour ce client, à gérer aussi dans Stripe.';
    }
    flash('success', $msg);
    redirect('/tapmin/clients');
}

/** Activer / désactiver un client : profil masqué, cartes inopérantes, connexion bloquée. Rien n'est supprimé. */
function admin_client_toggle(string $id): void
{
    require_admin();
    $u = row("SELECT id, name, is_active FROM users WHERE id = ? AND role = 'client'", [(int) $id]);
    if (!$u) abort(404);
    q('UPDATE users SET is_active = ? WHERE id = ?', [$u['is_active'] ? 0 : 1, $u['id']]);
    flash('success', $u['is_active']
        ? "{$u['name']} est désactivé : son profil et ses cartes ne s'ouvrent plus. Rien n'est supprimé."
        : "{$u['name']} est réactivé.");
    redirect('/tapmin/clients');
}

/** « Gérer le profil » : l'admin ouvre l'espace du client pour faire les modifications (forfait Essentiel). */
function admin_client_manage(string $id): void
{
    $admin = require_admin();
    $u = row("SELECT id FROM users WHERE id = ? AND role = 'client'", [(int) $id]);
    if (!$u) abort(404);
    session_regenerate_id(true);
    $_SESSION['impersonator'] = (int) $admin['id'];
    $_SESSION['uid'] = (int) $u['id'];
    redirect('/compte');
}

function admin_stop_managing(): void
{
    $adminId = (int) ($_SESSION['impersonator'] ?? 0);
    if (!$adminId) {
        redirect('/compte');
    }
    unset($_SESSION['impersonator']);
    session_regenerate_id(true);
    $_SESSION['uid'] = $adminId;
    redirect('/tapmin/clients');
}

/** Création manuelle d'un client (ex. : migration des clients de l'ancien site), sans commande. */
function admin_client_create(): void
{
    require_admin();
    $name = input('name', 120);
    $email = strtolower(input('email', 190));
    $company = input('company', 120);
    $phone = input('phone', 40);
    $cardId = (int) ($_POST['card_id'] ?? 0);
    $clang = in_array($_POST['lang'] ?? '', LANGS, true) ? $_POST['lang'] : 'fr';
    $cplan = isset(PLANS[$_POST['plan'] ?? '']) ? $_POST['plan'] : 'essentiel';

    if ($name === '' || !valid_email($email)) {
        flash('error', 'Indiquez un nom et un courriel valide.');
        with_old($_POST);
        redirect('/tapmin/clients');
    }
    if (scalar('SELECT id FROM users WHERE email = ?', [$email]) !== null) {
        flash('error', "Un compte existe déjà pour $email.");
        with_old($_POST);
        redirect('/tapmin/clients');
    }

    [$userId] = create_client($name, $email);
    q('UPDATE profiles SET company = ?, phone = ?, updated_at = ? WHERE user_id = ?', [$company, $phone, now(), $userId]);
    q('UPDATE users SET lang = ?, plan = ?, plan_started_at = ? WHERE id = ?', [$clang, $cplan, plan_is_paid($cplan) ? now() : null, $userId]);
    $profileId = (int) scalar('SELECT id FROM profiles WHERE user_id = ?', [$userId]);

    $msg = 'Client créé.';
    if ($cardId) {
        $code = scalar("SELECT code FROM cards WHERE id = ? AND status = 'stock'", [$cardId]);
        if ($code) {
            q("UPDATE cards SET profile_id = ?, status = 'active', activated_at = ? WHERE id = ?", [$profileId, now(), $cardId]);
            $msg .= " Carte $code activée sur son profil.";
        }
    }

    if (isset($_POST['send_access'])) {
        $link = make_reset_link($userId, 72);
        in_lang($clang, fn() => send_mail($email, t('Votre nouvel espace EliteTap'),
            t("Bonjour {nom},\n\nEliteTap a une nouvelle plateforme. Votre espace client est prêt : c'est là que vous modifiez le profil qui s'ouvre quand on tape votre carte.\n\nChoisissez votre mot de passe ici (lien valable 72 heures) :\n{lien}\n\nEnsuite, connectez-vous sur {connexion}\n\nL'équipe EliteTap\n",
                ['nom' => $name, 'lien' => $link, 'connexion' => url('/connexion')])));
        $msg .= " Lien d'accès envoyé.";
    }
    flash('success', $msg);
    redirect('/tapmin/clients');
}

function admin_client_reset_link(string $id): void
{
    require_admin();
    $u = row("SELECT id, name, email, lang FROM users WHERE id = ? AND role = 'client'", [(int) $id]);
    if (!$u) abort(404);
    $link = make_reset_link((int) $u['id'], 72);
    in_lang($u['lang'], fn() => send_mail($u['email'], t('Accès à votre espace EliteTap'),
        t("Bonjour {nom},\n\nVoici un lien pour choisir votre mot de passe (valable 72 heures) :\n{lien}\n\nL'équipe EliteTap\n", ['nom' => $u['name'], 'lien' => $link])));
    flash('success', "Lien d'accès envoyé à {$u['email']}.");
    redirect('/tapmin/clients');
}
