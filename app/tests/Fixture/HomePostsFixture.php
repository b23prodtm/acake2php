<?php
namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class HomePostsFixture extends TestFixture
{
    public $table = 'posts';
    public $fields = [
        'id' => ['type' => 'integer', 'autoIncrement' => true],
        'title' => ['type' => 'string', 'length' => 200],
        'slug' => ['type' => 'string', 'length' => 220],
        'body' => ['type' => 'text'],
        'status' => ['type' => 'string', 'length' => 20],
        'created' => ['type' => 'datetime', 'null' => true],
        'modified' => ['type' => 'datetime', 'null' => true],
        'published_at' => ['type' => 'datetime', 'null' => true],
        '_constraints' => ['primary' => ['type' => 'primary', 'columns' => ['id']]],
    ];
    public $records = [
        ['id' => 1, 'title' => '<Published>', 'slug' => 'published', 'body' => '<script>bad</script>', 'status' => 'published', 'published_at' => '2025-01-01 12:00:00'],
        ['id' => 2, 'title' => 'Private draft', 'slug' => 'draft', 'body' => 'Draft body', 'status' => 'draft', 'published_at' => null],
    ];
}
