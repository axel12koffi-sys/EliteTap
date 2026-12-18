<?php $team = !empty($team); ?>
<?php if ($team): ?>
<h1>Espace équipe</h1>
<p class="muted">Accès réservé à l'équipe et à l'administration EliteTaP.</p>
<?php else: ?>
<h1><?= te('Connexion') ?></h1>
<p class="muted"><?= te('Accédez à votre profil, vos cartes et vos statistiques.') ?></p>
<?php endif; ?>
<form method="post" action="<?= $team ? '/tapmin/connexion' : '/connexion' ?>" class="form">
  <?= csrf_field() ?>
  <label><?= te('Courriel') ?><input type="email" name="email" autocomplete="<?= $team ? 'username' : 'email' ?>" required autofocus value="<?= e(old('email')) ?>"></label>
  <label><?= te('Mot de passe') ?><input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn btn-primary btn-block" type="submit"><?= te('Se connecter') ?></button>
</form>
<p class="auth-foot"><a href="/mot-de-passe-oublie"><?= te('Mot de passe oublié ?') ?></a></p>
<?php if (!$team): ?>
<p class="auth-foot muted"><?= te('Pas encore client ?') ?> <a href="/#commande"><?= te('Demander un devis') ?></a></p>
<?php endif; ?>
