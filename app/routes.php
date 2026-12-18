<?php
declare(strict_types=1);

require APP_DIR . '/controllers/site.php';
require APP_DIR . '/controllers/profile.php';
require APP_DIR . '/controllers/auth.php';
require APP_DIR . '/controllers/account.php';
require APP_DIR . '/controllers/admin.php';
require APP_DIR . '/controllers/messages.php';
require APP_DIR . '/controllers/team.php';
require APP_DIR . '/controllers/chat.php';
require APP_DIR . '/controllers/boards.php';
require APP_DIR . '/controllers/shipping.php';
require APP_DIR . '/controllers/profile_design.php';
require APP_DIR . '/controllers/payment.php';
require APP_DIR . '/controllers/leads.php';
require APP_DIR . '/controllers/plan.php';
require APP_DIR . '/controllers/order.php';
require APP_DIR . '/controllers/designs.php';
require APP_DIR . '/controllers/settings.php';
require APP_DIR . '/controllers/dashboard.php';

const ROUTES = [
    // Site public
    ['GET',  '/',                              'site_home'],
    ['POST', '/devis',                         'site_quote'],
    ['GET',  '/merci',                         'site_thanks'],
    ['POST', '/merci/renvoyer',                'order_resend'],
    ['GET',  '/commande/(ET-[A-Z0-9]{6})/([a-f0-9]{32})', 'order_show'],
    ['POST', '/commande/(ET-[A-Z0-9]{6})/([a-f0-9]{32})', 'order_submit'],
    ['GET',  '/confidentialite',               'site_privacy'],
    ['GET',  '/remboursement',                 'site_refund'],
    ['GET',  '/conditions',                    'site_terms'],
    ['GET',  '/robots\.txt',                  'site_robots'],
    ['GET',  '/sitemap\.xml',                 'site_sitemap'],
    ['GET',  '/(carte-de-visite-nfc-montreal|carte-de-visite-nfc-laval|carte-de-visite-nfc-quebec|carte-nfc-courtier-immobilier|carte-nfc-conseiller-financier|carte-nfc-avocat|carte-nfc-professionnel-sante|carte-nfc-representant-commercial|cartes-nfc-entreprise|carte-de-visite-qr-code)', 'site_landing'],

    // Cartes et profils
    ['GET',  '/t/([A-Z0-9]{6,16})',            'card_tap'],
    ['POST', '/t/([A-Z0-9]{6,16})/activer',    'card_activate'],
    ['GET',  '/u/([a-z0-9-]{2,60})',           'profile_show'],
    ['GET',  '/u/([a-z0-9-]{2,60})/contact\.vcf', 'profile_vcard'],
    ['GET',  '/u/([a-z0-9-]{2,60})/wallet/apple', 'wallet_apple'],
    ['GET',  '/u/([a-z0-9-]{2,60})/wallet/google', 'wallet_google'],
    ['POST', '/u/([a-z0-9-]{2,60})/prospect', 'lead_submit'],
    ['GET',  '/l/(\d+)',                       'link_go'],

    // Paiement en ligne
    ['GET',  '/payer/(ET-[A-Z0-9]{6})/([a-f0-9]{32})', 'pay_show'],
    ['POST', '/payer/(ET-[A-Z0-9]{6})/([a-f0-9]{32})', 'pay_start'],
    ['GET',  '/paiement/merci',                'pay_thanks'],
    ['POST', '/stripe/webhook',                'stripe_webhook'],

    // Authentification
    ['GET',  '/connexion',                     'auth_login_form'],
    ['POST', '/connexion',                     'auth_login'],
    ['POST', '/deconnexion',                   'auth_logout'],
    ['GET',  '/mot-de-passe-oublie',           'auth_forgot_form'],
    ['POST', '/mot-de-passe-oublie',           'auth_forgot'],
    ['GET',  '/reinitialiser/([a-f0-9]{64})',  'auth_reset_form'],
    ['POST', '/reinitialiser/([a-f0-9]{64})',  'auth_reset'],

    // Espace client
    ['GET',  '/compte',                        'account_profile'],
    ['POST', '/compte',                        'account_profile_save'],
    ['POST', '/compte/photo',                  'account_avatar'],
    ['POST', '/compte/logo',                   'account_logo'],
    ['POST', '/compte/theme',                  'account_theme'],
    ['GET',  '/compte/prospects',              'account_leads'],
    ['POST', '/compte/prospects',              'account_leads_delete'],
    ['GET',  '/compte/prospects\.csv',         'account_leads_export'],
    ['GET',  '/compte/forfait',                'account_plan'],
    ['POST', '/compte/forfait/abonnement',     'account_plan_subscribe'],
    ['POST', '/compte/forfait/portail',        'account_plan_portal'],
    ['POST', '/compte/retour-admin',           'admin_stop_managing'],
    ['GET',  '/compte/liens',                  'account_links'],
    ['POST', '/compte/liens',                  'account_links_save'],
    ['GET',  '/compte/statistiques',           'account_stats'],
    ['GET',  '/compte/cartes',                 'account_cards'],
    ['POST', '/compte/cartes/(\d+)',           'account_card_toggle'],
    ['GET',  '/compte/securite',               'account_security'],
    ['POST', '/compte/securite',               'account_security_save'],

    // Administration
    ['GET',  '/admin',                         'admin_dashboard'],
    ['POST', '/chat/demarrer',                 'chat_start'],
    ['POST', '/chat/envoyer',                  'chat_send'],
    ['POST', '/chat/suivre',                   'chat_poll'],
    ['POST', '/chat/courriel',                 'chat_email'],
    ['POST', '/chat/fermer',                   'chat_close_visitor'],
    ['POST', '/chat/avis',                     'chat_rate'],
    ['POST', '/infolettre',                    'newsletter_signup'],
    ['GET',  '/infolettre/confirmer/([a-f0-9]{32})',  'newsletter_confirm'],
    ['GET',  '/infolettre/desabonner/([a-f0-9]{32})', 'newsletter_unsubscribe'],
    ['GET',  '/suivi/([a-f0-9]{32})',          'public_tracking'],
    ['GET',  '/admin/livraisons',              'admin_shipments'],
    ['POST', '/admin/livraisons',              'admin_shipment_create'],
    ['GET',  '/admin/livraisons/(\d+)',        'admin_shipment'],
    ['POST', '/admin/livraisons/(\d+)',        'admin_shipment_save'],
    ['GET',  '/admin/service',                 'admin_service_dashboard'],
    ['GET',  '/admin/chat',                    'admin_chat'],
    ['POST', '/admin/chat/suivre',             'admin_chat_poll'],
    ['POST', '/admin/chat/(\d+)',              'admin_chat_send'],
    ['POST', '/admin/chat/(\d+)/action',       'admin_chat_action'],
    ['GET',  '/admin/comptabilite',            'admin_accounting'],
    ['GET',  '/admin/comptabilite/export\.csv', 'admin_accounting_export'],
    ['GET',  '/admin/infolettre',              'admin_newsletter'],
    ['GET',  '/admin/infolettre/export\.csv',  'admin_newsletter_export'],
    ['POST', '/admin/infolettre/(\d+)/supprimer', 'admin_newsletter_delete'],
    ['GET',  '/admin/employes',                'admin_staff'],
    ['POST', '/admin/employes',                'admin_staff_create'],
    ['POST', '/admin/employes/(\d+)',          'admin_staff_save'],
    ['GET',  '/admin/equipe/chat',             'team_chat'],
    ['POST', '/admin/equipe/chat',             'team_chat_send'],
    ['POST', '/admin/equipe/chat/suivre',      'team_chat_poll'],
    ['GET',  '/admin/messages',                'admin_messages'],
    ['GET',  '/admin/messages/nouveau',        'admin_message_new'],
    ['POST', '/admin/messages/nouveau',        'admin_message_create'],
    ['GET',  '/admin/messages/reglages',       'admin_messages_settings'],
    ['POST', '/admin/messages/reglages',       'admin_messages_settings_save'],
    ['GET',  '/admin/messages/(\d+)',          'admin_message'],
    ['POST', '/admin/messages/(\d+)',          'admin_message_reply'],
    ['POST', '/admin/messages/(\d+)/action',   'admin_message_action'],
    ['GET',  '/admin/messages/piece/(\d+)/(\d+)', 'admin_message_file'],
    ['POST', '/admin/presence',                'admin_presence'],
    ['GET',  '/admin/commandes',               'admin_orders'],
    ['GET',  '/admin/commandes/(\d+)',         'admin_order'],
    ['POST', '/admin/commandes/(\d+)',         'admin_order_save'],
    ['POST', '/admin/commandes/(\d+)/client',  'admin_order_client'],
    ['GET',  '/admin/commandes/(\d+)/fichier', 'admin_order_file'],
    ['POST', '/admin/commandes/(\d+)/paiement', 'admin_order_payment'],
    ['POST', '/admin/commandes/(\d+)/paye',    'admin_order_mark_paid'],
    ['GET',  '/admin/designs',                 'admin_designs'],
    ['POST', '/admin/designs',                 'admin_designs_upload'],
    ['POST', '/admin/designs/(\d+)',           'admin_design_save'],
    ['GET',  '/admin/courriels',               'admin_mail'],
    ['POST', '/admin/courriels',               'admin_mail_test'],
    ['GET',  '/admin/reglages',                'admin_settings'],
    ['POST', '/admin/reglages',                'admin_settings_save'],
    ['GET',  '/admin/cartes',                  'admin_cards'],
    ['POST', '/admin/cartes',                  'admin_cards_generate'],
    ['POST', '/admin/cartes/(\d+)',            'admin_card_save'],
    ['GET',  '/admin/cartes/export\.csv',      'admin_cards_export'],
    ['GET',  '/admin/cartes/qr',               'admin_cards_qr'],
    ['GET',  '/admin/clients/(\d+)/design',    'admin_profile_design'],
    ['POST', '/admin/clients/(\d+)/design/source', 'admin_profile_design_source'],
    ['POST', '/admin/clients/(\d+)/design/image',  'admin_profile_design_asset'],
    ['POST', '/admin/clients/(\d+)/design/(\d+)/generer', 'admin_profile_design_generate'],
    ['POST', '/admin/clients/(\d+)/design/(\d+)', 'admin_profile_design_save'],
    ['GET',  '/admin/clients/(\d+)/design/(\d+)/apercu', 'admin_profile_design_preview'],
    ['GET',  '/admin/clients/(\d+)/design/(\d+)/carte',  'admin_profile_design_source_file'],
    ['POST', '/compte/sur-mesure',             'account_design_toggle'],
    ['POST', '/compte/sur-mesure/demande',     'account_design_request'],
    ['GET',  '/admin/clients',                 'admin_clients'],
    ['POST', '/admin/clients',                 'admin_client_create'],
    ['POST', '/admin/clients/(\d+)/lien',      'admin_client_reset_link'],
    ['POST', '/admin/clients/(\d+)/forfait',   'admin_client_plan'],
    ['POST', '/admin/clients/(\d+)/statut',    'admin_client_toggle'],
    ['POST', '/admin/clients/(\d+)/gerer',     'admin_client_manage'],
];

function dispatch(string $method, string $path): void
{
    $allowed = false;
    foreach (ROUTES as [$m, $pattern, $handler]) {
        if (!preg_match('#^' . $pattern . '$#', $path, $matches)) {
            continue;
        }
        $allowed = true;
        if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) {
            continue;
        }
        // Le webhook Stripe est authentifié par sa signature, pas par un jeton CSRF
        if ($method === 'POST' && $handler !== 'stripe_webhook') {
            csrf_check();
        }
        array_shift($matches);
        $handler(...$matches);
        return;
    }
    if ($allowed) {
        http_response_code(405);
        exit('Méthode non permise.');
    }
    abort(404);
}
