<?php
namespace App\Controller;

/**
 * Administrator login (#65).
 *
 * Historical URL /admin/index.php, implemented as a CakePHP controller so
 * the route-scope CSRF middleware, the Cake session and the functional
 * tests all cover the real browser flow. The master password is never
 * stored or defaulted here: only MASTER_PASSWORD_HASH from the runtime
 * environment (balena dashboard variable / local .env) is accepted.
 * Modern password_hash() values are preferred; a legacy crypt(md5())
 * hash is still verified during migration and should be rotated.
 */
class AdminController extends AppController
{
    const MAX_FAILURES = 5;
    const WINDOW_SECONDS = 900;
    const CAPTCHA_TTL = 300;

    public function index()
    {
        $this->viewBuilder()->setLayout(false);
        $session = $this->request->session();
        $hash = (string)getenv('MASTER_PASSWORD_HASH');
        $enabled = $hash !== '';
        $error = null;
        $authenticated = (bool)$session->read('Admin.authenticated');

        if ($this->request->is('post')) {
            $authenticated = false;
            if (!$enabled) {
                $this->response = $this->response->withStatus(503);
                $error = 'Connexion administrateur désactivée : MASTER_PASSWORD_HASH non défini.';
            } elseif ($this->rateLimited()) {
                $this->response = $this->response->withStatus(429);
                $error = 'Trop de tentatives. Réessayez plus tard.';
            } elseif (!$this->consumeCaptcha((string)$this->request->getData('captcha'))) {
                $this->recordFailure();
                $this->response = $this->response->withStatus(401);
                $error = 'Captcha invalide ou expiré.';
            } elseif (!$this->validCredentials(
                (string)$this->request->getData('id'),
                (string)$this->request->getData('motdepasse'),
                $hash
            )) {
                $this->recordFailure();
                $this->response = $this->response->withStatus(401);
                $error = 'Identifiants invalides.';
            } else {
                $this->clearFailures();
                $session->renew();
                $session->write('Admin.authenticated', true);
                $session->write('Admin.user', $this->adminUser());
                $session->write('Admin.auth_time', time());
                // Legacy e13 pages check this flag; never store the
                // password or its hash in the session.
                $session->write('client.id', $this->adminUser());
                $session->write('client.authenticated', true);
                $authenticated = true;
            }
        }

        $this->response = $this->response
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Content-Type-Options', 'nosniff');
        $this->set(compact('enabled', 'error', 'authenticated'));
    }

    public function captcha()
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $session = $this->request->session();
        $session->write('Admin.captcha_hash', hash('sha256', strtoupper($code)));
        $session->write('Admin.captcha_expires', time() + self::CAPTCHA_TTL);

        $image = imagecreate(150, 48);
        $background = imagecolorallocate($image, 245, 245, 245);
        $foreground = imagecolorallocate($image, 20, 20, 20);
        $noise = imagecolorallocate($image, 150, 150, 150);
        for ($i = 0; $i < 8; $i++) {
            imageline(
                $image,
                random_int(0, 149),
                random_int(0, 47),
                random_int(0, 149),
                random_int(0, 47),
                $noise
            );
        }
        imagestring($image, 5, 38, 16, $code, $foreground);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return $this->response
            ->withType('png')
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withStringBody($png);
    }

    public function logout()
    {
        if (!$this->request->is('post')) {
            return $this->redirect('/admin/index.php');
        }
        $session = $this->request->session();
        $session->delete('Admin');
        $session->delete('client');
        $session->renew();

        return $this->redirect('/admin/index.php');
    }

    private function adminUser()
    {
        $user = (string)getenv('ADMIN_USERNAME');

        return $user !== '' ? $user : 'staff';
    }

    private function validCredentials($user, $password, $hash)
    {
        if (!hash_equals($this->adminUser(), $user) || $password === '') {
            return false;
        }
        $info = password_get_info($hash);
        if (!empty($info['algo'])) {
            return password_verify($password, $hash);
        }

        // Legacy e13 format crypt(md5(password), salt), verified in
        // constant time during migration to password_hash().
        $candidate = crypt(md5($password), $hash);

        return is_string($candidate) && hash_equals($hash, $candidate);
    }

    private function consumeCaptcha($submitted)
    {
        $session = $this->request->session();
        $expected = (string)$session->read('Admin.captcha_hash');
        $expires = (int)$session->read('Admin.captcha_expires');
        // One-time captcha: consume it whatever the outcome is.
        $session->delete('Admin.captcha_hash');
        $session->delete('Admin.captcha_expires');
        if ($expected === '' || $expires < time() || $submitted === '') {
            return false;
        }

        return hash_equals($expected, hash('sha256', strtoupper(trim($submitted))));
    }

    private function rateLimitFile()
    {
        $dir = defined('TMP') ? TMP : sys_get_temp_dir() . DIRECTORY_SEPARATOR;

        return $dir . 'admin-login-rate.json';
    }

    private function rateKey()
    {
        $ip = (string)$this->request->clientIp();
        $salt = (string)getenv('SECURITY_SALT');

        return hash('sha256', $salt . '|' . $ip);
    }

    private function readAttempts($handle)
    {
        rewind($handle);
        $raw = stream_get_contents($handle);
        $data = $raw ? json_decode($raw, true) : [];

        return is_array($data) ? $data : [];
    }

    private function writeAttempts($handle, array $data)
    {
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($data));
        fflush($handle);
    }

    private function withAttempts(callable $callback)
    {
        $handle = fopen($this->rateLimitFile(), 'c+');
        if ($handle === false) {
            return $callback([]);
        }
        try {
            flock($handle, LOCK_EX);
            $data = $this->readAttempts($handle);
            $result = $callback($data);
            $this->writeAttempts($handle, $data);
            flock($handle, LOCK_UN);

            return $result;
        } finally {
            fclose($handle);
        }
    }

    private function recentFailures(array &$data)
    {
        $key = $this->rateKey();
        $cutoff = time() - self::WINDOW_SECONDS;
        $attempts = isset($data[$key]) && is_array($data[$key]) ? $data[$key] : [];
        $attempts = array_values(array_filter($attempts, function ($ts) use ($cutoff) {
            return (int)$ts >= $cutoff;
        }));
        $data[$key] = $attempts;

        return $attempts;
    }

    private function rateLimited()
    {
        return $this->withAttempts(function (&$data) {
            return count($this->recentFailures($data)) >= self::MAX_FAILURES;
        });
    }

    private function recordFailure()
    {
        $this->withAttempts(function (&$data) {
            $attempts = $this->recentFailures($data);
            $attempts[] = time();
            $data[$this->rateKey()] = $attempts;
        });
    }

    private function clearFailures()
    {
        $this->withAttempts(function (&$data) {
            unset($data[$this->rateKey()]);
        });
    }
}
