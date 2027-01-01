<?php
namespace App\Controller;

use Cake\Core\Configure;
use Cake\Network\Exception\ForbiddenException;
use Cake\Network\Exception\NotFoundException;
use Cake\View\Exception\MissingTemplateException;
use Cake\Event\Event;

class PagesController extends AppController
{
    public function display(...$path)
    {
        $count = count($path);
        if (!$count) {
            return $this->redirect('/');
        }
        if (in_array('..', $path, true) || in_array('.', $path, true)) {
            throw new ForbiddenException();
        }
        $page = $subpage = null;

        if (!empty($path[0])) {
            $page = $path[0];
        }
        if (!empty($path[1])) {
            $subpage = $path[1];
        }
        $this->set(compact('page', 'subpage'));

        if ($path === ['home']) {
            $posts = $this->loadModel('Posts')->find()
                ->where(['Posts.status' => 'published'])
                ->order(['Posts.published_at' => 'DESC', 'Posts.id' => 'DESC'])
                ->limit(3)->all();
            $entries = $this->loadModel('GuestbookEntries')->find()
                ->where(['GuestbookEntries.status' => 'visible'])
                ->order(['GuestbookEntries.created' => 'DESC', 'GuestbookEntries.id' => 'DESC'])
                ->limit(3)->all();
            $this->set(compact('posts', 'entries'));
        }

        try {
            $this->render(implode('/', $path));
        } catch (MissingTemplateException $exception) {
            if (Configure::read('debug')) {
                throw $exception;
            }
            throw new NotFoundException();
        }
    }
}
