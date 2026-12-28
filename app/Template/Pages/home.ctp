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

    <footer>
        <button type="button" data-cc="show-preferencesModal">Gérer mes cookies</button>
    </footer>
    <script src="/vendor/cookieconsent/3.3.1/cookieconsent.umd.js"></script>
    <script src="/js/cookieconsent-config.js"></script>
</body>
</html>
