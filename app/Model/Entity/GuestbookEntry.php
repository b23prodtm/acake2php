<?php
namespace App\Model\Entity;

use Cake\ORM\Entity;

class GuestbookEntry extends Entity
{
    protected $_accessible = [
        'author' => true,
        'message' => true,
        'status' => true,
    ];
}
