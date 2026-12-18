<?php
declare(strict_types=1);

function auth_login_form(): void
{
    if (current_user()) {
        redirect(is_team(current_user()) ? staff_home(current_user()) : '/compte');
    }
    view('auth/login', ['title' => t('Connexion | EliteTap'), 'team' => false], 'auth');
}

/** Connexion de l'équipe et de l'administrateur : /tapmin/connexion, séparée de celle des clients. */
function team_login_form(): void
{
    if (current_user()) {
        redirect(is_team(current_user()) ? staff_home(current_user()) : '/compte');
    }
    view('auth/login', ['title' => 'Espace équipe | EliteTaP', 'team' => true], 'auth');
}

function auth_login(): void
{
    login_attempt(false);
}

function team_login(): void
{
    login_attempt(true);
}

function login_attempt(bool $team): void
{
    $back = $team ? '/tapmin/connexion' : '/connexion';
    $email = strtolower(input('email', 190));
    $password = $_POST['password'] ?? '';
    $key = throttle_key($team ? 'login-team' : 'login', $email);

    if (too_many_attempts($key, $team ? 5 : 8, 15)) {
        flash('error', t('Trop de tentatives. Réessayez dans 15 minutes.'));
        with_old(['email' => $email]);
        redirect($back);
    }

    $user = row('SELECT id, password_hash, role, is_active FROM users WHERE email = ?', [$email]);
    $isTeam = $user && in_array($user['role'], ['admin', 'staff'], true);
    // Sur l'accès équipe, un compte client est traité comme un compte inconnu (rien n'est révélé)
    if (!$user || !is_string($password) || !password_verify($password, $user['password_hash']) || ($team && !$isTeam)) {
        hit_attempt($key);
        flash('error', t('Courriel ou mot de passe incorrect.'));
        with_old(['email' => $email]);
        redirect($back);
    }

    if (!$user['is_active']) {
        flash('error', t('Ce compte est désactivé. Écrivez-nous à info@elitetap.ca.'));
        redirect($back);
    }

    // Les comptes de l'équipe se connectent uniquement par l'accès équipe
    if (!$team && $isTeam) {
        hit_attempt($key);
        flash('error', t('Ce compte appartient à l\'équipe EliteTaP : utilisez l\'accès réservé à l\'équipe.'));
        with_old(['email' => $email]);
        redirect($back);
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    clear_attempts($key);
    login_user((int) $user['id']);

    $home = home_for((int) $user['id']);
    $to = $_SESSION['intended'] ?? $home;
    unset($_SESSION['intended']);
    // Redirection interne uniquement, et dans le bon espace (client ou équipe)
    if (!is_string($to) || !str_starts_with($to, '/') || str_starts_with($to, '//')
        || ($team && !str_starts_with($to, '/tapmin')) || (!$team && str_starts_with($to, '/tapmin'))) {
        $to = $home;
    }
    redirect($to);
}

function auth_logout(): void
{
    $u = current_user();
    $wasTeam = $u && is_team($u);
    logout_user();
    redirect($wasTeam ? '/tapmin/connexion' : '/connexion');
}

function auth_forgot_form(): void
{
    view('auth/forgot', ['title' => t('Mot de passe oublié | EliteTap')], 'auth');
}

/** Crée un lien de réinitialisation valable 1 h (ou 72 h pour un nouveau compte). */
function make_reset_link(int $userId, int $hours = 1): string
{
    $token = bin2hex(random_bytes(32));
    q('UPDATE users SET reset_token_hash = ?, reset_expires_at = ? WHERE id = ?',
        [hash('sha256', $token), date('Y-m-d H:i:s', time() + $hours * 3600), $userId]);
    return url('/reinitialiser/' . $token);
}

function auth_forgot(): void
{
    $email = strtolower(input('email', 190));
    $key = throttle_key('forgot');
    if (!too_many_attempts($key, 5, 60)) {
        hit_attempt($key);
        $user = row('SELECT id, name FROM users WHERE email = ?', [$email]);
        if ($user) {
            $link = make_reset_link((int) $user['id']);
            $ulang = scalar('SELECT lang FROM users WHERE id = ?', [$user['id']]) ?: lang();
            in_lang($ulang, fn() => send_mail($email, t('Réinitialiser votre mot de passe EliteTap'),
                t("Bonjour {nom},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n{lien}\n\nSi vous n'avez rien demandé, ignorez ce message.\n\nL'équipe EliteTap\n",
                    ['nom' => $user['name'], 'lien' => $link])));
        }
    }
    // Même message dans tous les cas : ne révèle pas si le compte existe
    flash('success', t('Si un compte existe pour ce courriel, un lien de réinitialisation vient d\'être envoyé.'));
    redirect('/mot-de-passe-oublie');
}

function find_reset_user(string $token): ?array
{
    $u = row('SELECT id, email FROM users WHERE reset_token_hash = ?', [hash('sha256', $token)]);
    if (!$u) {
        return null;
    }
    $exp = scalar('SELECT reset_expires_at FROM users WHERE id = ?', [$u['id']]);
    return ($exp && strtotime($exp) > time()) ? $u : null;
}

function auth_reset_form(string $token): void
{
    $u = find_reset_user($token);
    view('auth/reset', ['title' => t('Nouveau mot de passe | EliteTap'), 'token' => $token, 'valid' => $u !== null, 'email' => $u['email'] ?? ''], 'auth');
}

function auth_reset(string $token): void
{
    $u = find_reset_user($token);
    if (!$u) {
        flash('error', t('Ce lien a expiré. Demandez-en un nouveau.'));
        redirect('/mot-de-passe-oublie');
    }
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password_confirm'] ?? '';
    if (!is_string($pw) || mb_strlen($pw) < 10) {
        flash('error', t('Le mot de passe doit contenir au moins 10 caractères.'));
        redirect('/reinitialiser/' . $token);
    }
    if ($pw !== $pw2) {
        flash('error', t('Les deux mots de passe ne correspondent pas.'));
        redirect('/reinitialiser/' . $token);
    }
    q('UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?',
        [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    login_user((int) $u['id']);
    flash('success', t('Mot de passe enregistré. Bienvenue !'));
    redirect(home_for((int) $u['id']));
}
