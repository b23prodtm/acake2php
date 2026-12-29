<?php
// Legacy e13 entry point: the CakePHP homepage renders the e13 frame.
$query = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== ''
    ? '?' . substr($_SERVER['QUERY_STRING'], 0, 2048)
    : '';
header('Location: /' . $query, true, 301);
header('Content-Type: text/html; charset=UTF-8');
$url = htmlspecialchars('/' . $query, ENT_QUOTES, 'UTF-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8" />'
    . '<meta name="robots" content="noindex" /><title>Redirection</title></head>'
    . '<body><p><a href="' . $url . '">Redirection</a></p></body></html>';
