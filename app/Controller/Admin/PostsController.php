<?php
namespace App\Controller\Admin;

use App\Controller\AppController;
use Cake\Event\Event;
use Cake\I18n\Time;

class PostsController extends AppController
{
    public function beforeFilter(Event $event)
    {
        parent::beforeFilter($event);
        if ($this->request->session()->read('Admin.authenticated') !== true) {
            $event->stopPropagation();

            return $this->redirect('/admin/index.php');
        }
    }

    public function index()
    {
        $posts = $this->Posts->find()->order(['created' => 'DESC', 'id' => 'DESC']);
        $this->set(compact('posts'));
    }

    public function add()
    {
        $post = $this->Posts->newEntity();
        if ($this->request->is('post')) {
            $post = $this->Posts->patchEntity($post, $this->request->getData(), [
                'fields' => ['title', 'body', 'status'],
            ]);
            $this->updatePublishedAt($post);
            if ($this->Posts->save($post)) {
                $this->Flash->success('Article enregistré.');

                return $this->redirect('/admin/posts');
            }
            $this->Flash->error('Veuillez corriger les erreurs du formulaire.');
        }
        $this->set(compact('post'));
    }

    public function edit($id = null)
    {
        $post = $this->Posts->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $post = $this->Posts->patchEntity($post, $this->request->getData(), [
                'fields' => ['title', 'body', 'status'],
            ]);
            $this->updatePublishedAt($post);
            if ($this->Posts->save($post)) {
                $this->Flash->success('Article enregistré.');

                return $this->redirect('/admin/posts');
            }
            $this->Flash->error('Veuillez corriger les erreurs du formulaire.');
        }
        $this->set(compact('post'));
    }

    public function delete($id = null)
    {
        $this->request->allowMethod(['post']);
        $post = $this->Posts->get($id);
        if ($this->Posts->delete($post)) {
            $this->Flash->success('Article supprimé.');
        } else {
            $this->Flash->error('Impossible de supprimer cet article.');
        }

        return $this->redirect('/admin/posts');
    }

    private function updatePublishedAt($post)
    {
        if ($post->status === 'published') {
            if (!$post->published_at) {
                $post->published_at = Time::now();
            }
        } elseif ($post->status === 'draft') {
            $post->published_at = null;
        }
    }
}
