<?php
namespace App\Test\TestCase\View;

use Cake\TestSuite\TestCase;

/**
 * CookieConsent v3.3.1 auto-hébergé : vérifications statiques
 * (premier affichage, refus, personnalisation, réouverture et blocage
 * des scripts non essentiels sont couverts par la configuration testée
 * ici et par app/tests/js/cookieconsent-config.test.js).
 */
class CookieConsentTest extends TestCase
{
    private $appDir;
    private $rootDir;

    public function setUp()
    {
        parent::setUp();
        $this->appDir = dirname(__DIR__, 3);
        $this->rootDir = dirname($this->appDir);
    }

    private function read($path)
    {
        $this->assertFileExists($path);
        return file_get_contents($path);
    }

    public function testVendoredAssetsPinnedAndLicensed()
    {
        $vendor = $this->appDir . '/webroot/vendor/cookieconsent/3.3.1';
        $this->assertFileExists($vendor . '/cookieconsent.umd.js');
        $this->assertFileExists($vendor . '/cookieconsent.css');
        $license = $this->read($vendor . '/LICENSE');
        $this->assertContains('MIT License', $license);
    }

    public function testConfigFrenchEqualButtonsSixMonths()
    {
        $config = $this->read($this->appDir . '/webroot/js/cookieconsent-config.js');
        // Choix conservé 6 mois, mode opt-in (rien avant accord).
        $this->assertContains('expiresAfterDays: 182', $config);
        $this->assertContains("mode: 'opt-in'", $config);
        // Boutons au même niveau, en français.
        $this->assertContains('equalWeightButtons: true', $config);
        $this->assertContains("'Tout refuser'", $config);
        $this->assertContains("'Personnaliser'", $config);
        $this->assertContains("'Tout accepter'", $config);
        // Catégories fondées sur l'audit : nécessaires verrouillés,
        // publicité (AdSense) désactivée par défaut, rien d'autre.
        $this->assertContains('readOnly: true', $config);
        $this->assertContains('publicite:', $config);
        $this->assertNotContains('analytics:', $config);
        // Retrait effectif : rechargement au changement de catégorie.
        $this->assertContains('onChange', $config);
        $this->assertContains('reloadIfAdsChanged', $config);
        // Aucun CDN.
        $this->assertNotContains('https://cdn', $config);
        $this->assertNotContains('http://cdn', $config);
    }

    public function testButtonOrderCss()
    {
        $css = $this->read($this->appDir . '/webroot/css/cookieconsent-site.css');
        $this->assertContains('[data-role="necessary"]', $css);
        $this->assertContains('[data-role="show"]', $css);
        $this->assertContains('[data-role="all"]', $css);
    }

    public function testTemplatesLoadLocalAssetsAndManageLink()
    {
        // The default layout wraps the homepage (Pages/home has no
        // $this->layout = false), so it is the single place loading
        // CookieConsent assets and the permanent manage link.
        $layout = $this->read($this->appDir . '/Template/Layout/default.ctp');
        $this->assertContains('/vendor/cookieconsent/3.3.1/cookieconsent.css', $layout);
        $this->assertContains('/css/cookieconsent-site.css', $layout);
        $this->assertContains('/vendor/cookieconsent/3.3.1/cookieconsent.umd.js', $layout);
        $this->assertContains('/js/cookieconsent-config.js', $layout);
        $this->assertContains('data-cc="show-preferencesModal"', $layout);
        $this->assertContains('Gérer mes cookies', $layout);
        $this->assertNotContains('cdn.jsdelivr', $layout);
        // L'ancienne bannière « Accepter » seul a disparu, et la page
        // d'accueil ne contourne plus le layout ni ne redirige
        // automatiquement vers e13 avant/après le choix cookies.
        $home = $this->read($this->appDir . '/Template/Pages/home.ctp');
        $this->assertNotContains('cookieBanner', $home);
        $this->assertNotContains('cookie_consent', $home);
        $this->assertNotContains('$this->layout = false', $home);
        $this->assertNotContains('http-equiv="refresh"', $home);
        $this->assertNotContains('cdn.jsdelivr', $home);
    }

    public function testE13PageBlocksAdsBeforeConsent()
    {
        $page = $this->read($this->appDir . '/webroot/php-cms/e13/include/Page.php');
        $this->assertContains('function consentementPublicite()', $page);
        $this->assertContains('!$this->consentementPublicite()', $page);
        $this->assertContains("in_array('publicite'", $page);
        $this->assertContains('/vendor/cookieconsent/3.3.1/cookieconsent.umd.js', $page);
        $this->assertContains('show-preferencesModal', $page);
        $this->assertContains('Gérer mes cookies', $page);
    }

    public function testReadmeDocumentsCookies()
    {
        $readme = $this->read($this->rootDir . '/README.md');
        $this->assertContains('CookieConsent', $readme);
        $this->assertContains('3.3.1', $readme);
        $this->assertContains('Gérer mes cookies', $readme);
    }
}
