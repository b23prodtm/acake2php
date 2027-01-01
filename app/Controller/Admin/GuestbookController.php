<?php
namespace App\Controller\Admin;

use App\Controller\AppController;

class GuestbookController extends AppController
{
    public function index()
    {
        if (!$this->request->session()->read('Admin.authenticated')) {
            return $this->redirect('/admin/index.php');
        }
        $this->request->allowMethod(['get']);
        $this->loadModel('GuestbookEntries');
        $entries = $this->GuestbookEntries->find()
            ->order(['created' => 'DESC', 'id' => 'DESC']);
        $this->set(compact('entries'));
    }

    public function hide($id)
    {
        if (!$this->request->session()->read('Admin.authenticated')) {
            return $this->redirect('/admin/index.php');
        }
        $this->request->allowMethod(['post']);
        $this->loadModel('GuestbookEntries');
        $entry = $this->GuestbookEntries->get($id);
        $entry->status = 'hidden';
        if (!$this->GuestbookEntries->save($entry)) {
            $this->Flash->error('Impossible de masquer ce message.');
        }

        return $this->redirect('/admin/guestbook');
    }

    public function delete($id)
    {
        if (!$this->request->session()->read('Admin.authenticated')) {
            return $this->redirect('/admin/index.php');
        }
        $this->request->allowMethod(['post']);
        $this->loadModel('GuestbookEntries');
        $entry = $this->GuestbookEntries->get($id);
        if (!$this->GuestbookEntries->delete($entry)) {
            $this->Flash->error('Impossible de supprimer ce message.');
        }

        return $this->redirect('/admin/guestbook');
    }
}
