<?php
namespace App\Model\Entity;

use Cake\ORM\Entity;

class Post extends Entity
{
    protected $_accessible = [
        'title' => true,
        'body' => true,
        'status' => true,
        'published_at' => true,
    ];
}
