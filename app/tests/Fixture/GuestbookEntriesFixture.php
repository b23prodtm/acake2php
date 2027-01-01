<?php
namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class GuestbookEntriesFixture extends TestFixture
{
    public $fields = [
        'id' => ['type' => 'integer', 'autoIncrement' => true],
        'author' => ['type' => 'string', 'length' => 80, 'null' => false],
        'message' => ['type' => 'string', 'length' => 500, 'null' => false],
        'status' => ['type' => 'string', 'length' => 20, 'default' => 'visible', 'null' => false],
        'created' => ['type' => 'datetime', 'null' => false],
        '_constraints' => ['primary' => ['type' => 'primary', 'columns' => ['id']]],
    ];

    public $records = [
        ['id' => 1, 'author' => 'Alice', 'message' => '<script>alert(1)</script>', 'status' => 'visible', 'created' => '2027-01-01 10:00:00'],
        ['id' => 2, 'author' => 'Bob', 'message' => 'Hidden message', 'status' => 'hidden', 'created' => '2027-01-01 11:00:00'],
    ];
}
