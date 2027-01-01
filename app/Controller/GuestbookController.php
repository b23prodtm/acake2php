<?php
namespace App\Controller;

class GuestbookController extends AppController
{
    const MAX_SUBMISSIONS = 5;
    const WINDOW_SECONDS = 600;

    public function index()
    {
        $this->request->allowMethod(['get', 'post']);
        $this->loadModel('GuestbookEntries');
        $entry = $this->GuestbookEntries->newEntity();
        $error = null;

        if ($this->request->is('post')) {
            $honeypot = $this->request->getData('website');
            if ($honeypot !== null && $honeypot !== '') {
                return $this->redirect('/guestbook');
            }

            if (!$this->allowSubmission()) {
                $this->response = $this->response->withStatus(429);
                $error = 'Trop de messages. Réessayez plus tard.';
            } else {
                $entry = $this->GuestbookEntries->newEntity(
                    $this->request->getData(),
                    ['fields' => ['author', 'message']]
                );
                $entry->status = 'visible';
                if ($this->GuestbookEntries->save($entry)) {
                    return $this->redirect('/guestbook');
                }
                $this->response = $this->response->withStatus(422);
                $error = 'Vérifiez votre nom et votre message.';
            }
        }

        $entries = $this->GuestbookEntries->find()
            ->where(['status' => 'visible'])
            ->order(['created' => 'DESC', 'id' => 'DESC']);
        $this->set(compact('entry', 'entries', 'error'));
    }

    private function allowSubmission()
    {
        $handle = @fopen(TMP . 'guestbook-rate.json', 'c+');
        if ($handle === false) {
            return false;
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }
            $raw = stream_get_contents($handle);
            $attempts = $raw ? json_decode($raw, true) : [];
            $attempts = is_array($attempts) ? $attempts : [];
            $cutoff = time() - self::WINDOW_SECONDS;
            foreach ($attempts as $key => $times) {
                $times = is_array($times) ? $times : [];
                $times = array_values(array_filter($times, function ($timestamp) use ($cutoff) {
                    return is_numeric($timestamp) && $timestamp > $cutoff;
                }));
                if ($times) {
                    $attempts[$key] = $times;
                } else {
                    unset($attempts[$key]);
                }
            }
            $key = hash_hmac('sha256', (string)$this->request->clientIp(), (string)env('SECURITY_SALT', 'guestbook'));
            $times = isset($attempts[$key]) ? $attempts[$key] : [];
            $allowed = count($times) < self::MAX_SUBMISSIONS;
            if ($allowed) {
                $times[] = time();
                $attempts[$key] = $times;
            }
            rewind($handle);
            $encoded = json_encode($attempts);
            $written = ftruncate($handle, 0) && fwrite($handle, $encoded) === strlen($encoded) && fflush($handle);
            flock($handle, LOCK_UN);

            return $allowed && $written;
        } finally {
            fclose($handle);
        }
    }
}
