<?php
namespace App\Test\TestCase\Controller;

use Cake\ORM\TableRegistry;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

require_once dirname(__DIR__, 2) . '/Fixture/PostsControllerFixture.php';

class PostsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    public $fixtures = ['app.PostsController'];

    public function testPublicPagesShowOnlyEscapedPublishedPosts()
    {
        $this->get('/posts');
        $this->assertResponseOk();
        $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
        $this->assertResponseNotContains('Secret draft');
        $this->get('/posts/visible');
        $this->assertResponseOk();
        $this->assertResponseContains('&lt;script&gt;body&lt;/script&gt;');
        $this->assertResponseNotContains('<script>body</script>');
        $this->get('/posts/secret-draft');
        $this->assertResponseCode(404);
        $this->get('/posts/missing');
        $this->assertResponseCode(404);
    }

    public function testAdminRequiresSessionForEveryAction()
    {
        $this->get('/admin/posts');
        $this->assertResponseCode(302);
        $this->assertRedirect('/admin/index.php');
        $this->get('/admin/posts/add');
        $this->assertResponseCode(302);
        $this->assertRedirect('/admin/index.php');
        $this->get('/admin/posts/1/edit');
        $this->assertResponseCode(302);
        $this->assertRedirect('/admin/index.php');
        $this->get('/admin/posts/1/delete');
        $this->assertResponseCode(302);
        $this->assertRedirect('/admin/index.php');
    }

    public function testAuthenticatedCrudAndPostOnlyDelete()
    {
        $previousHash = getenv('MASTER_PASSWORD_HASH');
        $previousUser = getenv('ADMIN_USERNAME');
        putenv('MASTER_PASSWORD_HASH=' . password_hash('ci-posts-test-password', PASSWORD_DEFAULT));
        putenv('ADMIN_USERNAME=posts-test');
        try {
            $this->session(['Admin' => [
                'captcha_hash' => hash('sha256', 'ABC123'),
                'captcha_expires' => time() + 300,
            ]]);
            $this->getPage('/admin/index.php');
            $this->submitForm('/admin/index.php', [
                'id' => 'posts-test', 'motdepasse' => 'ci-posts-test-password', 'captcha' => 'ABC123',
            ]);
            $this->assertResponseOk();
            $this->assertSession(true, 'Admin.authenticated');
            // The integration trait does not carry the session to the next request.
            $this->session(['Admin' => $this->_requestSession->read('Admin')]);
            $this->getPage('/admin/posts');
            $this->getPage($this->linkTo('/admin/posts/add'));
            $this->submitForm('/admin/posts/add', [
                'title' => 'Test article', 'body' => 'First body', 'status' => 'draft',
            ]);
            $this->assertResponseCode(302);
            $this->assertRedirect('/admin/posts');
            $posts = TableRegistry::getTableLocator()->get('Posts');
            $post = $posts->find()->where(['title' => 'Test article'])->first();
            $this->assertNotEmpty($post);
            $this->get('/posts/' . $post->slug);
            $this->assertResponseCode(404);
            $editUrl = '/admin/posts/' . $post->id . '/edit';
            $deleteUrl = '/admin/posts/' . $post->id . '/delete';
            $this->getPage('/admin/posts');
            $this->getPage($this->linkTo($editUrl));
            $this->submitForm($editUrl, [
                'title' => 'Test article', 'body' => 'First body', 'status' => 'published',
            ]);
            $this->assertResponseCode(302);
            $this->assertRedirect('/admin/posts');
            $this->assertNotEmpty($posts->get($post->id)->published_at);
            $this->getPage('/posts');
            $this->getPage($this->linkTo('/posts/' . $post->slug));
            $this->getPage('/admin/posts');
            $this->getPage($this->linkTo($editUrl));
            $this->submitForm($editUrl, [
                'title' => 'Updated article', 'body' => 'Updated body', 'status' => 'published',
            ]);
            $this->assertResponseCode(302);
            $this->assertRedirect('/admin/posts');
            $this->get('/posts/' . $post->slug);
            $this->assertResponseContains('Updated body');
            $this->get($deleteUrl);
            $this->assertResponseCode(405);
            $this->getPage('/admin/posts');
            $this->submitForm($deleteUrl);
            $this->assertResponseCode(302);
            $this->assertRedirect('/admin/posts');
            $this->assertFalse($posts->exists(['id' => $post->id]));
            $this->get('/posts/' . $post->slug);
            $this->assertResponseCode(404);
        } finally {
            putenv($previousHash === false ? 'MASTER_PASSWORD_HASH' : 'MASTER_PASSWORD_HASH=' . $previousHash);
            putenv($previousUser === false ? 'ADMIN_USERNAME' : 'ADMIN_USERNAME=' . $previousUser);
        }
    }

    public function testValidationRejectsInvalidPost()
    {
        $this->session(['Admin' => ['authenticated' => true]]);
        $this->enableCsrfToken();
        $this->post('/admin/posts/add', ['title' => '', 'body' => '', 'status' => 'published']);
        $this->assertResponseOk();
        $this->assertResponseContains('Veuillez corriger les erreurs');
        $this->assertSame(2, TableRegistry::getTableLocator()->get('Posts')->find()->count());
    }

    public function testDeleteRejectsMissingCsrf()
    {
        $this->session(['Admin' => ['authenticated' => true]]);
        $this->post('/admin/posts/1/delete', []);
        $this->assertResponseCode(403);
        $this->assertTrue(TableRegistry::getTableLocator()->get('Posts')->exists(['id' => 1]));
    }

    private function getPage($url)
    {
        $this->get($url);
        $this->assertResponseOk();
        $cookie = $this->_response->getCookie('csrfToken');
        if ($cookie) {
            $this->cookie('csrfToken', $cookie['value']);
        }
    }

    private function xpath()
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML((string)$this->_response->getBody());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }

    private function linkTo($url)
    {
        $links = $this->xpath()->query('//a[@href="' . $url . '"]');
        $this->assertSame(1, $links->length, 'Missing link to ' . $url);

        return $links->item(0)->getAttribute('href');
    }

    /**
     * Submits a form of the last response to its generated action with its own
     * hidden fields (_method, _csrfToken): the test injects no token.
     */
    private function submitForm($action, array $data = [])
    {
        $xpath = $this->xpath();
        $forms = $xpath->query('//form[@action="' . $action . '"]');
        $this->assertSame(1, $forms->length, 'Missing form for ' . $action);
        $form = $forms->item(0);
        $this->assertSame('post', strtolower($form->getAttribute('method')));
        foreach (array_keys($data) as $name) {
            $field = $xpath->query('.//*[@name="' . $name . '"]', $form);
            $this->assertSame(1, $field->length, 'Missing field ' . $name);
        }
        foreach ($xpath->query('.//input[@type="hidden"]', $form) as $input) {
            $data += [$input->getAttribute('name') => $input->getAttribute('value')];
        }
        $this->assertNotEmpty(isset($data['_csrfToken']) ? $data['_csrfToken'] : null);

        $this->post($form->getAttribute('action'), $data);
    }
}
