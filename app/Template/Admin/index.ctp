<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration acake2php</title>
    <link rel="stylesheet" href="/css/honey.css">
    <link rel="stylesheet" href="/vendor/cookieconsent/3.3.1/cookieconsent.css">
    <link rel="stylesheet" href="/css/cookieconsent-site.css">
</head>
<body>
<main>
    <h1>Administration</h1>
    <?php if ($authenticated): ?>
        <p>Vous êtes authentifié comme administrateur.</p>
        <p><a href="/admin/posts">Gérer les posts</a> · <a href="/admin/guestbook">Modérer le livre d’or</a></p>
        <p><a href="/e13/index.php">Entrer sur le site e13</a></p>
        <?= $this->Form->create(null, ['url' => '/admin/logout']) ?>
        <?= $this->Form->button('Se déconnecter') ?>
        <?= $this->Form->end() ?>
    <?php elseif (!$enabled): ?>
        <p>Connexion administrateur désactivée : MASTER_PASSWORD_HASH non défini.</p>
    <?php else: ?>
        <?php if ($error): ?>
            <p role="alert"><?= h($error) ?></p>
        <?php endif; ?>
        <?= $this->Form->create(null, ['url' => '/admin/index.php']) ?>
        <?= $this->Form->control('id', [
            'label' => 'Utilisateur',
            'required' => true,
            'autocomplete' => 'username',
        ]) ?>
        <?= $this->Form->control('motdepasse', [
            'type' => 'password',
            'label' => 'Mot de passe maître',
            'required' => true,
            'autocomplete' => 'current-password',
        ]) ?>
        <p>
            <img src="/admin/captcha" alt="Captcha anti-robot" width="150" height="48">
        </p>
        <?= $this->Form->control('captcha', [
            'label' => 'Recopier le captcha',
            'required' => true,
            'autocomplete' => 'off',
        ]) ?>
        <?= $this->Form->button('Se connecter') ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
</main>
<footer>
    <button type="button" data-cc="show-preferencesModal">Gérer mes cookies</button>
</footer>
<script src="/vendor/cookieconsent/3.3.1/cookieconsent.umd.js"></script>
<script src="/js/cookieconsent-config.js"></script>
</body>
</html>
