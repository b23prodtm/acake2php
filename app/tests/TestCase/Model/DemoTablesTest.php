<?php
namespace App\Test\TestCase\Model;

use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;

require_once dirname(__DIR__, 2) . '/Fixture/DemoPostsFixture.php';
require_once dirname(__DIR__, 2) . '/Fixture/DemoGuestbookEntriesFixture.php';

class DemoTablesTest extends TestCase
{
    public $fixtures = ['app.demo_posts', 'app.demo_guestbook_entries'];

    public function testPostSlugGenerationAndUniqueness()
    {
        $posts = TableRegistry::getTableLocator()->get('Posts');
        $post = $posts->newEntity(['title' => 'Hello world', 'body' => 'Text']);
        $this->assertSame('hello-world-2', $post->slug);
        $this->assertNotFalse($posts->save($post));

        $restricted = $posts->newEntity();
        $posts->patchEntity($restricted, ['title' => 'Hello world', 'body' => 'Text'], [
            'fields' => ['title', 'body'],
        ]);
        $this->assertSame('hello-world-3', $restricted->slug);

        $duplicate = $posts->newEntity(['title' => 'Another', 'body' => 'Text']);
        $duplicate->set('slug', 'hello-world');
        $this->assertFalse($posts->save($duplicate));
        $this->assertNotEmpty($duplicate->getErrors()['slug']);

        $existing = $posts->get(1);
        $posts->patchEntity($existing, ['title' => 'Changed']);
        $this->assertSame('hello-world', $existing->slug);
    }

    public function testValidation()
    {
        $posts = TableRegistry::getTableLocator()->get('Posts');
        $post = $posts->newEntity(['title' => '', 'body' => '', 'status' => 'invalid']);
        $this->assertArrayHasKey('title', $post->getErrors());
        $this->assertArrayHasKey('body', $post->getErrors());
        $this->assertArrayHasKey('status', $post->getErrors());

        $entries = TableRegistry::getTableLocator()->get('GuestbookEntries');
        $invalid = $entries->newEntity(['author' => 'A', 'message' => str_repeat('x', 501), 'status' => 'invalid']);
        $this->assertArrayHasKey('author', $invalid->getErrors());
        $this->assertArrayHasKey('message', $invalid->getErrors());
        $this->assertArrayHasKey('status', $invalid->getErrors());
        $valid = $entries->newEntity(['author' => 'Al', 'message' => 'Hi']);
        $this->assertNotFalse($entries->save($valid));
        $this->assertNotEmpty($valid->created);
    }
}
