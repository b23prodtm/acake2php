<!DOCTYPE html>
<html lang="fr">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($this->fetch('title') ?: 'acake2php') ?></title>
    <?= $this->Html->css('honey.css') ?>
    <!-- CookieConsent v3.3.1 auto-hébergé (aucun CDN) -->
    <link rel="stylesheet" href="/vendor/cookieconsent/3.3.1/cookieconsent.css">
    <link rel="stylesheet" href="/css/cookieconsent-site.css">
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>
<body>
    <header class="site-header">
        <nav class="site-nav" aria-label="Navigation principale">
            <a class="brand" href="/">acake2php</a>
            <div class="nav-links">
                <a href="/">Accueil</a>
                <a href="/posts">Blog</a>
                <a href="/guestbook">Livre d’or</a>
                <a href="/shop">Boutique</a>
                <a href="/e13/index.php">Site e13</a>
            </div>
        </nav>
    </header>
    <main class="site-main" id="main">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
    <footer class="site-footer">
        <span>acake2php · e13</span>
        <button type="button" data-cc="show-preferencesModal">Gérer mes cookies</button>
    </footer>
    <?= $this->fetch('script') ?>
    <script src="/vendor/cookieconsent/3.3.1/cookieconsent.umd.js"></script>
    <script src="/js/cookieconsent-config.js"></script>
</body>
</html>
