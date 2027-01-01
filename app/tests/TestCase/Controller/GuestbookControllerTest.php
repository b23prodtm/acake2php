<?php
namespace App\Test\TestCase\Controller;

use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

require_once dirname(__DIR__, 2) . '/Fixture/GuestbookEntriesFixture.php';

class GuestbookControllerTest extends TestCase
{
    use IntegrationTestTrait;

    public $fixtures = ['app.GuestbookEntries'];

    public function setUp()
    {
        parent::setUp();
        $this->configRequest(['environment' => [
            'REMOTE_ADDR' => '10.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254),
        ]]);
    }

    public function testPublicListEscapesAndExcludesHidden()
    {
        $this->get('/guestbook');
        $this->assertResponseOk();
        $this->assertResponseContains('name="_csrfToken"');
        $this->assertResponseContains('name="author"');
        $this->assertResponseContains('name="message"');
        $this->assertResponseContains('name="website"');
        $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
        $this->assertResponseNotContains('<script>alert(1)</script>');
        $this->assertResponseNotContains('Hidden message');
    }

    public function testSubmitIgnoresStatusAndDisplaysEscapedMessage()
    {
        $this->enableCsrfToken();
        $this->post('/guestbook', [
            'author' => 'Visitor',
            'message' => '<script>hello</script>',
            'status' => 'hidden',
            'website' => '',
        ]);
        $this->assertRedirect('/guestbook');
        $entry = TableRegistry::getTableLocator()->get('GuestbookEntries')->find()
            ->where(['author' => 'Visitor'])->firstOrFail();
        $this->assertSame('visible', $entry->status);

        $this->get('/guestbook');
        $this->assertResponseContains('&lt;script&gt;hello&lt;/script&gt;');
    }

    public function testHoneypotSilentlyRejectsAndValidationRejectsInvalidInput()
    {
        $this->enableCsrfToken();
        $this->post('/guestbook', ['author' => 'Spammer', 'message' => 'Spam', 'website' => 'bot']);
        $this->assertRedirect('/guestbook');
        $table = TableRegistry::getTableLocator()->get('GuestbookEntries');
        $this->assertSame(0, $table->find()->where(['author' => 'Spammer'])->count());

        $this->post('/guestbook', ['author' => 'A', 'message' => 'x']);
        $this->assertResponseCode(422);
        $this->assertSame(2, $table->find()->count());
    }

    public function testSubmissionRequiresCsrf()
    {
        $this->post('/guestbook', ['author' => 'Visitor', 'message' => 'Hello']);
        $this->assertResponseCode(403);
        $this->assertSame(2, TableRegistry::getTableLocator()->get('GuestbookEntries')->find()->count());
    }

    public function testRateLimitStopsRepeatedSubmissions()
    {
        $this->enableCsrfToken();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/guestbook', ['author' => 'Visitor', 'message' => 'Message ' . $i]);
            $this->assertRedirect('/guestbook');
        }
        $this->post('/guestbook', ['author' => 'Visitor', 'message' => 'Too many']);
        $this->assertResponseCode(429);
        $this->assertSame(5, TableRegistry::getTableLocator()->get('GuestbookEntries')->find()
            ->where(['author' => 'Visitor'])->count());
    }

    public function testModerationRequiresAdminPostAndCsrf()
    {
        $this->get('/admin/guestbook');
        $this->assertRedirect('/admin/index.php');
        $this->enableCsrfToken();
        $this->post('/admin/guestbook/1/hide');
        $this->assertRedirect('/admin/index.php');
        $this->session(['Admin' => ['authenticated' => true]]);
        $this->get('/admin/guestbook');
        $this->assertResponseOk();
        $this->assertResponseContains('/admin/guestbook/1/hide');
        $this->assertResponseContains('/admin/guestbook/1/delete');
        $this->assertResponseContains('name="_csrfToken"');
        $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
        $this->get('/admin/guestbook/1/hide');
        $this->assertResponseCode(405);
        $this->get('/admin/guestbook/1/delete');
        $this->assertResponseCode(405);
        $this->post('/admin/guestbook/1/hide');
        $this->assertRedirect('/admin/guestbook');
        $this->get('/guestbook');
        $this->assertResponseNotContains('Alice');
        $this->post('/admin/guestbook/1/delete');
        $this->assertRedirect('/admin/guestbook');
        $this->assertSame(0, TableRegistry::getTableLocator()->get('GuestbookEntries')->find()
            ->where(['id' => 1])->count());
    }

    public function testModerationRequiresCsrf()
    {
        $this->session(['Admin' => ['authenticated' => true]]);
        $this->post('/admin/guestbook/1/hide');
        $this->assertResponseCode(403);
        $this->post('/admin/guestbook/1/delete');
        $this->assertResponseCode(403);
        $this->assertSame(1, TableRegistry::getTableLocator()->get('GuestbookEntries')->find()
            ->where(['id' => 1])->count());
    }
}
