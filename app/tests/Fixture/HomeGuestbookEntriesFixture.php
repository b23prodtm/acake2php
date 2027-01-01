<?php
namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class HomeGuestbookEntriesFixture extends TestFixture
{
    public $table = 'guestbook_entries';
    public $fields = [
        'id' => ['type' => 'integer', 'autoIncrement' => true],
        'author' => ['type' => 'string', 'length' => 80],
        'message' => ['type' => 'string', 'length' => 500],
        'status' => ['type' => 'string', 'length' => 20],
        'created' => ['type' => 'datetime', 'null' => true],
        '_constraints' => ['primary' => ['type' => 'primary', 'columns' => ['id']]],
    ];
    public $records = [
        ['id' => 1, 'author' => '<Alice>', 'message' => 'Hello!', 'status' => 'visible', 'created' => '2025-01-01 12:00:00'],
        ['id' => 2, 'author' => 'Hidden author', 'message' => 'Hidden message', 'status' => 'hidden', 'created' => '2025-01-02 12:00:00'],
    ];
}
