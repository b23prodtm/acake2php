<?php
namespace App\Controller;

use Cake\Http\Exception\NotFoundException;

class PostsController extends AppController
{
    public function index()
    {
        $posts = $this->Posts->find()
            ->where(['status' => 'published'])
            ->order(['published_at' => 'DESC', 'id' => 'DESC']);
        $this->set(compact('posts'));
    }

    public function view($slug = null)
    {
        $post = $this->Posts->find()
            ->where(['slug' => $slug, 'status' => 'published'])
            ->first();
        if (!$post) {
            throw new NotFoundException();
        }
        $this->set(compact('post'));
    }
}
