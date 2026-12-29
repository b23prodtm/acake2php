<!DOCTYPE html>
<?php
include CMS_INCLUDE_PATH . 'Index.php';
// Full HTML document: no Cake layout around it (none exists in app/Template).
$this->layout = false;
// CMS_ROOT is app/webroot/php-cms (Config/paths.php); Index appends e13/
// and parses etc/menu.properties, sitemap.properties, constantes.properties.
${__FILE__} = new Index($this, __FILE__, true, CMS_ROOT);
// Ne rediriger automatiquement vers le site e13 que si le visiteur a déjà
// exprimé son choix cookies (cookie cc_cookie de CookieConsent) : sinon,
// la bannière de consentement doit rester affichée le temps du choix.
$cookieChoiceMade = isset($_COOKIE['cc_cookie']);
?>
<html lang="fr">
<head>
        <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<?php if ($cookieChoiceMade): ?>
        <meta http-equiv="refresh" content="5;URL=<?php echo ${__FILE__}->sitemap['e13__index']; ?>">
<?php endif; ?>
        <link rel="stylesheet" href="<?php echo ${__FILE__}->sitemap['etc__stylesheet']; ?>" type="text/css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo ${__FILE__}->lang("cgv", "shop"); ?></title>
    <!-- CookieConsent v3.3.1 auto-hébergé (aucun CDN) -->
    <link rel="stylesheet" href="/vendor/cookieconsent/3.3.1/cookieconsent.css">
    <link rel="stylesheet" href="/css/cookieconsent-site.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
            padding: 0;
        }
        .welcome-message {
            font-weight: bold;
            font-size: 24px;
            margin-top: 50px;
        }
    </style>
</head>
<body>
    <div class="welcome-message">
        Bienvenue sur notre site web !
    </div>
    <p><a href="<?php echo ${__FILE__}->sitemap['e13__index']; ?>">Entrer sur le site e13</a></p>

    <main style="max-width: 52rem; margin: 2rem auto; text-align: left; padding: 0 1rem;">
        <h2>Documentation acake2php</h2>
        <p>Site CakePHP 3.10 (PHP 7.4) intégrant le PHP-CMS e13 par templates
        cadre : sitemap, base DVD films, guestbook et structure boutique sont
        conservés. Le CRUD et l’interface client de la boutique sont encore
        en intégration ; cette page ne prétend pas qu’ils sont terminés.</p>

        <h3>Plan du site</h3>
        <ul>
            <li><a href="/">Accueil acake2php</a> — cette documentation.</li>
            <li><a href="<?php echo ${__FILE__}->sitemap['e13__index']; ?>">Site e13</a> — entrée du CMS historique (blog, guestbook, boutique, administration).</li>
            <li><a href="/pages/display/home">Page CakePHP home</a> — même accueil via la route Pages.</li>
            <li><a href="/admin/index.php">Administration</a> — connexion staff, captcha anti-robot, mot de passe maître en variable secrète.</li>
            <li><a href="/health.php">Santé base de données</a> — contrôle technique.</li>
            <li><a href="/info.php">Informations serveur</a> — page technique neutre.</li>
        </ul>

        <h3>Routes réelles</h3>
        <ul>
            <li><code>GET /</code> — Pages::display(home), bannière CookieConsent avant redirection e13.</li>
            <li><code>GET /pages/display/*</code> et <code>GET /pages/*</code> — templates Pages.</li>
            <li><code>GET /health.php</code>, <code>GET /info.php</code> — contrôles techniques.</li>
            <li><code>GET/POST /admin/index.php</code>, <code>GET /admin/captcha</code>, <code>POST /admin/logout</code> — administration, CSRF, captcha one-time, rate-limit.</li>
            <li>Entrée e13 générée par le sitemap ci-dessus ; ses pages blog, guestbook, shop et admin restent celles du CMS.</li>
            <li>Routes CakePHP fallback <code>/:controller/:action/*</code> avec protection CSRF httpOnly sur le scope <code>/</code>.</li>
        </ul>

        <h3>Changelog récent</h3>
        <ul>
            <li>#235 — manifests multi-plateformes créés avec imagetools.</li>
            <li>#233 — dépôt aligné sur la branche par défaut main.</li>
            <li>#232 — connecteur cloudflared optionnel vers httpd:80.</li>
            <li>#230 — README, scopes balena et compose littéral.</li>
            <li>#228 — CookieConsent 3.3.1 auto-hébergé, refus et personnalisation.</li>
            <li>#216 — structure projet et déploiement balena finalisés sur main.</li>
        </ul>
    </main>

    <footer>
        <button type="button" data-cc="show-preferencesModal">Gérer mes cookies</button>
    </footer>
    <script src="/vendor/cookieconsent/3.3.1/cookieconsent.umd.js"></script>
    <script src="/js/cookieconsent-config.js"></script>
</body>
</html>
