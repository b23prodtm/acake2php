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
        $this->assertStringContainsString('MIT License', $license);
    }

    public function testConfigFrenchEqualButtonsSixMonths()
    {
        $config = $this->read($this->appDir . '/webroot/js/cookieconsent-config.js');
        // Choix conservé 6 mois, mode opt-in (rien avant accord).
        $this->assertStringContainsString('expiresAfterDays: 182', $config);
        $this->assertStringContainsString("mode: 'opt-in'", $config);
        // Boutons au même niveau, en français.
        $this->assertStringContainsString('equalWeightButtons: true', $config);
        $this->assertStringContainsString("'Tout refuser'", $config);
        $this->assertStringContainsString("'Personnaliser'", $config);
        $this->assertStringContainsString("'Tout accepter'", $config);
        // Catégories fondées sur l'audit : nécessaires verrouillés,
        // publicité (AdSense) désactivée par défaut, rien d'autre.
        $this->assertStringContainsString('readOnly: true', $config);
        $this->assertStringContainsString('publicite:', $config);
        $this->assertStringNotContainsString('analytics:', $config);
        // Retrait effectif : rechargement au changement de catégorie.
        $this->assertStringContainsString('onChange', $config);
        $this->assertStringContainsString('reloadIfAdsChanged', $config);
        // Aucun CDN.
        $this->assertStringNotContainsString('https://cdn', $config);
        $this->assertStringNotContainsString('http://cdn', $config);
    }

    public function testButtonOrderCss()
    {
        $css = $this->read($this->appDir . '/webroot/css/cookieconsent-site.css');
        $this->assertStringContainsString('[data-role="necessary"]', $css);
        $this->assertStringContainsString('[data-role="show"]', $css);
        $this->assertStringContainsString('[data-role="all"]', $css);
    }

    public function testTemplatesLoadLocalAssetsAndManageLink()
    {
        foreach (['/Template/Layout/default.ctp', '/Template/Pages/home.ctp'] as $template) {
            $html = $this->read($this->appDir . $template);
            $this->assertStringContainsString('/vendor/cookieconsent/3.3.1/cookieconsent.css', $html, $template);
            $this->assertStringContainsString('/vendor/cookieconsent/3.3.1/cookieconsent.umd.js', $html, $template);
            $this->assertStringContainsString('/js/cookieconsent-config.js', $html, $template);
            $this->assertStringContainsString('data-cc="show-preferencesModal"', $html, $template);
            $this->assertStringContainsString('Gérer mes cookies', $html, $template);
            $this->assertStringNotContainsString('cdn.jsdelivr', $html, $template);
        }
        // L'ancienne bannière « Accepter » seul a disparu.
        $home = $this->read($this->appDir . '/Template/Pages/home.ctp');
        $this->assertStringNotContainsString('cookieBanner', $home);
        $this->assertStringNotContainsString('cookie_consent', $home);
        // Pas de redirection automatique avant le choix cookies.
        $this->assertStringContainsString("isset(\$_COOKIE['cc_cookie'])", $home);
    }

    public function testE13PageBlocksAdsBeforeConsent()
    {
        $page = $this->read($this->appDir . '/webroot/php-cms/e13/include/Page.php');
        $this->assertStringContainsString('function consentementPublicite()', $page);
        $this->assertStringContainsString('!$this->consentementPublicite()', $page);
        $this->assertStringContainsString("in_array('publicite'", $page);
        $this->assertStringContainsString('/vendor/cookieconsent/3.3.1/cookieconsent.umd.js', $page);
        $this->assertStringContainsString('show-preferencesModal', $page);
        $this->assertStringContainsString('Gérer mes cookies', $page);
    }

    public function testReadmeDocumentsCookies()
    {
        $readme = $this->read($this->rootDir . '/README.md');
        $this->assertStringContainsString('CookieConsent', $readme);
        $this->assertStringContainsString('3.3.1', $readme);
        $this->assertStringContainsString('Gérer mes cookies', $readme);
    }
}
