<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->fetch('title') ?: 'e13' ?></title>
    <?= $this->Html->css('base.css') ?>
    <!-- CookieConsent v3.3.1 auto-hébergé (aucun CDN) -->
    <link rel="stylesheet" href="/vendor/cookieconsent/3.3.1/cookieconsent.css">
    <link rel="stylesheet" href="/css/cookieconsent-site.css">
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>
<body>
    <!-- Cadre e13 : the legacy CMS (app/webroot/php-cms/e13) keeps its
         sitemap, menus, blog, guestbook, admin and shop pages. CakePHP
         templates render inside this frame; the shop CRUD and client
         interface are a later step, not part of this layout. -->
    <header>
        <nav>
            <a href="/">Accueil</a>
            <a href="/pages/display/home">Page d'accueil</a>
            <a href="/e13/index.php">Site e13</a>
        </nav>
    </header>
    <main>
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
    <footer>
        <button type="button" data-cc="show-preferencesModal">Gérer mes cookies</button>
    </footer>
    <?= $this->fetch('script') ?>
    <script src="/vendor/cookieconsent/3.3.1/cookieconsent.umd.js"></script>
    <script src="/js/cookieconsent-config.js"></script>
</body>
</html>
