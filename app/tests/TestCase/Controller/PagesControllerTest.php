<?php
/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         1.2.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */
// tests/TestCase/Controller/PagesControllerTest.php
namespace App\Test\TestCase\Controller;

use App\Controller\PagesController;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class PagesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * La page d'accueil charge CookieConsent auto-hébergé et le lien
     * permanent de réouverture ; l'ancienne bannière « Accepter » seul
     * (cookie cookie_consent, action acceptCookies) a été retirée.
     */
    public function testHomepageCookieConsent()
    {
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('/vendor/cookieconsent/3.3.1/cookieconsent.umd.js');
        $this->assertResponseContains('/js/cookieconsent-config.js');
        $this->assertResponseContains('data-cc="show-preferencesModal"');
        $this->assertResponseContains('Gérer mes cookies');
        $this->assertResponseNotContains('cookieBanner');
        // Documentation homepage : routes, plan du site, changelog.
        $this->assertResponseContains('Documentation acake2php');
        $this->assertResponseContains('Plan du site');
        $this->assertResponseContains('Routes réelles');
        $this->assertResponseContains('Changelog récent');
        $this->assertResponseContains('/health.php');
        $this->assertResponseContains('#235');
    }
}
