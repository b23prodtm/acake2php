<?php
namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Administrator login (#65): captcha server-side one-time, CSRF,
 * MASTER_PASSWORD_HASH from the environment only, no real secret.
 */
class AdminControllerTest extends TestCase
{
    use IntegrationTestTrait;

    private $previousHash;

    public function setUp()
    {
        parent::setUp();
        $this->previousHash = getenv('MASTER_PASSWORD_HASH');
        putenv('MASTER_PASSWORD_HASH=' . password_hash('ci-admin-test-password', PASSWORD_DEFAULT));
        $this->enableCsrfToken();
        $this->session([
            'Admin' => [
                'captcha_hash' => hash('sha256', 'ABC123'),
                'captcha_expires' => time() + 300,
            ],
        ]);
    }

    public function tearDown()
    {
        if ($this->previousHash === false) {
            putenv('MASTER_PASSWORD_HASH');
        } else {
            putenv('MASTER_PASSWORD_HASH=' . $this->previousHash);
        }
        parent::tearDown();
    }

    public function testLoginFormHasCaptchaAndCsrf()
    {
        $this->get('/admin/index.php');
        $this->assertResponseOk();
        $this->assertResponseContains('/admin/captcha');
        $this->assertResponseContains('name="_csrfToken"');
        $this->assertResponseContains('name="motdepasse"');
    }

    public function testLoginFailsWithWrongCaptcha()
    {
        $this->post('/admin/index.php', [
            'id' => 'staff',
            'motdepasse' => 'ci-admin-test-password',
            'captcha' => 'ZZZZZZ',
        ]);
        $this->assertResponseCode(401);
        $this->assertSession(null, 'Admin.authenticated');
    }

    public function testLoginFailsWithWrongPassword()
    {
        $this->post('/admin/index.php', [
            'id' => 'staff',
            'motdepasse' => 'wrong-password',
            'captcha' => 'ABC123',
        ]);
        $this->assertResponseCode(401);
        $this->assertSession(null, 'Admin.authenticated');
    }

    public function testLoginSucceedsWithCaptchaAndMasterPasswordHash()
    {
        $this->post('/admin/index.php', [
            'id' => 'staff',
            'motdepasse' => 'ci-admin-test-password',
            'captcha' => 'abc123',
        ]);
        $this->assertResponseOk();
        $this->assertResponseContains('Vous êtes authentifié');
        $this->assertSession(true, 'Admin.authenticated');
        $this->assertSession('staff', 'Admin.user');
        // The password/hash must never be stored in the session.
        $this->assertSession(null, 'client.mdp');
    }

    public function testLoginDisabledWithoutMasterPasswordHash()
    {
        putenv('MASTER_PASSWORD_HASH=');
        $this->get('/admin/index.php');
        $this->assertResponseContains('MASTER_PASSWORD_HASH non défini');
    }
}
