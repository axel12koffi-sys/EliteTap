<?php
$isAdminShell = true;
$u = $user ?? current_user();
$can = fn(string $perm) => staff_can($u, $perm);
$isAdmin = ($u['role'] ?? '') === 'admin';
$only = fn(array $items) => array_values(array_filter($items));
// Lien : [clé, adresse, libellé, fonction Pro, compteur] ; section dépliable : ['_group', id, libellé, [liens]]
$menu = array_values(array_filter([
    $isAdmin ? ['tableau', '/tapmin', 'Tableau de bord'] : null,
    $can('service') ? ['_group', 'service', 'Service client', $only([
        ['service', '/tapmin/service', 'Vue d\'ensemble'],
        ['clavardage', '/tapmin/chat', 'Clavardage', null, chat_attention_count()],
        ['messages', '/tapmin/messages', 'Messages', null, inbox_unread_count()],
        $can('newsletter') ? ['infolettre', '/tapmin/infolettre', 'Infolettre'] : null,
    ])] : null,
    $can('shipping') ? ['_group', 'livraison', 'Livraison', [
        ['livraisons', '/tapmin/livraisons', 'Suivi des livraisons', null, shipping_attention_count()],
    ]] : null,
    $can('orders') ? ['_group', 'ventes', 'Ventes', $only([
        ['commandes', '/tapmin/commandes', 'Commandes'],
        $can('clients') ? ['clients', '/tapmin/clients', 'Clients'] : null,
        $can('compta') ? ['compta', '/tapmin/comptabilite', 'Comptabilité'] : null,
    ])] : null,
    ['_group', 'equipe', 'Équipe', $only([
        ['equipe', '/tapmin/equipe/chat', 'Discussion d\'équipe', null, team_unread_total($u)],
        $isAdmin ? ['employes', '/tapmin/employes', 'Employés'] : null,
    ])],
    $isAdmin ? ['_group', 'plateforme', 'Plateforme', [
        ['cartes', '/tapmin/cartes', 'Cartes NFC'],
        ['designs', '/tapmin/designs', 'Designs'],
        ['courriels', '/tapmin/courriels', 'Courriels'],
        ['reglages', '/tapmin/reglages', 'Réglages'],
    ]] : null,
]));
require __DIR__ . '/_shell.php';
