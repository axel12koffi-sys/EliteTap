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
    ['GET',  '/tapmin/connexion',              'team_login_form'],
    ['POST', '/tapmin/connexion',              'team_login'],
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
    ['GET',  '/tapmin',                         'admin_dashboard'],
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
    ['GET',  '/tapmin/livraisons',              'admin_shipments'],
    ['POST', '/tapmin/livraisons',              'admin_shipment_create'],
    ['GET',  '/tapmin/livraisons/(\d+)',        'admin_shipment'],
    ['POST', '/tapmin/livraisons/(\d+)',        'admin_shipment_save'],
    ['GET',  '/tapmin/service',                 'admin_service_dashboard'],
    ['GET',  '/tapmin/chat',                    'admin_chat'],
    ['POST', '/tapmin/chat/suivre',             'admin_chat_poll'],
    ['POST', '/tapmin/chat/(\d+)',              'admin_chat_send'],
    ['POST', '/tapmin/chat/(\d+)/action',       'admin_chat_action'],
    ['GET',  '/tapmin/comptabilite',            'admin_accounting'],
    ['GET',  '/tapmin/comptabilite/export\.csv', 'admin_accounting_export'],
    ['GET',  '/tapmin/infolettre',              'admin_newsletter'],
    ['GET',  '/tapmin/infolettre/export\.csv',  'admin_newsletter_export'],
    ['POST', '/tapmin/infolettre/(\d+)/supprimer', 'admin_newsletter_delete'],
    ['GET',  '/tapmin/employes',                'admin_staff'],
    ['POST', '/tapmin/employes',                'admin_staff_create'],
    ['POST', '/tapmin/employes/(\d+)',          'admin_staff_save'],
    ['GET',  '/tapmin/equipe/chat',             'team_chat'],
    ['POST', '/tapmin/equipe/chat',             'team_chat_send'],
    ['POST', '/tapmin/equipe/chat/suivre',      'team_chat_poll'],
    ['GET',  '/tapmin/messages',                'admin_messages'],
    ['GET',  '/tapmin/messages/nouveau',        'admin_message_new'],
    ['POST', '/tapmin/messages/nouveau',        'admin_message_create'],
    ['GET',  '/tapmin/messages/reglages',       'admin_messages_settings'],
    ['POST', '/tapmin/messages/reglages',       'admin_messages_settings_save'],
    ['GET',  '/tapmin/messages/(\d+)',          'admin_message'],
    ['POST', '/tapmin/messages/(\d+)',          'admin_message_reply'],
    ['POST', '/tapmin/messages/(\d+)/action',   'admin_message_action'],
    ['GET',  '/tapmin/messages/piece/(\d+)/(\d+)', 'admin_message_file'],
    ['POST', '/tapmin/presence',                'admin_presence'],
    ['GET',  '/tapmin/commandes',               'admin_orders'],
    ['GET',  '/tapmin/commandes/(\d+)',         'admin_order'],
    ['POST', '/tapmin/commandes/(\d+)',         'admin_order_save'],
    ['POST', '/tapmin/commandes/(\d+)/client',  'admin_order_client'],
    ['GET',  '/tapmin/commandes/(\d+)/fichier', 'admin_order_file'],
    ['POST', '/tapmin/commandes/(\d+)/paiement', 'admin_order_payment'],
    ['POST', '/tapmin/commandes/(\d+)/paye',    'admin_order_mark_paid'],
    ['GET',  '/tapmin/designs',                 'admin_designs'],
    ['POST', '/tapmin/designs',                 'admin_designs_upload'],
    ['POST', '/tapmin/designs/(\d+)',           'admin_design_save'],
    ['GET',  '/tapmin/courriels',               'admin_mail'],
    ['POST', '/tapmin/courriels',               'admin_mail_test'],
    ['GET',  '/tapmin/reglages',                'admin_settings'],
    ['POST', '/tapmin/reglages',                'admin_settings_save'],
    ['GET',  '/tapmin/cartes',                  'admin_cards'],
    ['POST', '/tapmin/cartes',                  'admin_cards_generate'],
    ['POST', '/tapmin/cartes/(\d+)',            'admin_card_save'],
    ['GET',  '/tapmin/cartes/export\.csv',      'admin_cards_export'],
    ['GET',  '/tapmin/cartes/qr',               'admin_cards_qr'],
    ['GET',  '/tapmin/clients/(\d+)/design',    'admin_profile_design'],
    ['POST', '/tapmin/clients/(\d+)/design/source', 'admin_profile_design_source'],
    ['POST', '/tapmin/clients/(\d+)/design/image',  'admin_profile_design_asset'],
    ['POST', '/tapmin/clients/(\d+)/design/(\d+)/generer', 'admin_profile_design_generate'],
    ['POST', '/tapmin/clients/(\d+)/design/(\d+)', 'admin_profile_design_save'],
    ['GET',  '/tapmin/clients/(\d+)/design/(\d+)/apercu', 'admin_profile_design_preview'],
    ['GET',  '/tapmin/clients/(\d+)/design/(\d+)/carte',  'admin_profile_design_source_file'],
    ['POST', '/compte/sur-mesure',             'account_design_toggle'],
    ['POST', '/compte/sur-mesure/demande',     'account_design_request'],
    ['GET',  '/tapmin/clients',                 'admin_clients'],
    ['POST', '/tapmin/clients',                 'admin_client_create'],
    ['POST', '/tapmin/clients/(\d+)/lien',      'admin_client_reset_link'],
    ['POST', '/tapmin/clients/(\d+)/forfait',   'admin_client_plan'],
    ['POST', '/tapmin/clients/(\d+)/statut',    'admin_client_toggle'],
    ['POST', '/tapmin/clients/(\d+)/gerer',     'admin_client_manage'],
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
