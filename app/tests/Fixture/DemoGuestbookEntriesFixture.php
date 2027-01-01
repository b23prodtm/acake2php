<?php
namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class DemoGuestbookEntriesFixture extends TestFixture
{
    public $table = 'guestbook_entries';
    public $fields = [
        'id' => ['type' => 'integer', 'autoIncrement' => true],
        'author' => ['type' => 'string', 'length' => 80, 'null' => false],
        'message' => ['type' => 'string', 'length' => 500, 'null' => false],
        'status' => ['type' => 'string', 'length' => 20, 'default' => 'visible'],
        'created' => ['type' => 'datetime', 'null' => false],
        '_constraints' => ['primary' => ['type' => 'primary', 'columns' => ['id']]],
    ];
}
