<?php
namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class PostsControllerFixture extends TestFixture
{
    public $table = 'posts';

    public $fields = [
        'id' => ['type' => 'integer', 'autoIncrement' => true],
        'title' => ['type' => 'string', 'length' => 200, 'null' => false],
        'slug' => ['type' => 'string', 'length' => 220, 'null' => false],
        'body' => ['type' => 'text', 'null' => false],
        'status' => ['type' => 'string', 'length' => 20, 'default' => 'draft'],
        'created' => ['type' => 'datetime', 'null' => false],
        'modified' => ['type' => 'datetime', 'null' => false],
        'published_at' => ['type' => 'datetime', 'null' => true],
        '_constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
            'slug_unique' => ['type' => 'unique', 'columns' => ['slug']],
        ],
    ];

    public $records = [
        [
            'id' => 1, 'title' => '<script>alert(1)</script>', 'slug' => 'visible',
            'body' => '<script>body</script>', 'status' => 'published',
            'created' => '2027-01-01 10:00:00', 'modified' => '2027-01-01 10:00:00',
            'published_at' => '2027-01-01 10:00:00',
        ],
        [
            'id' => 2, 'title' => 'Secret draft', 'slug' => 'secret-draft',
            'body' => 'Draft body', 'status' => 'draft',
            'created' => '2027-01-01 10:00:00', 'modified' => '2027-01-01 10:00:00',
            'published_at' => null,
        ],
    ];
}
