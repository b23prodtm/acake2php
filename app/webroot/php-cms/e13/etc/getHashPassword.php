<?php
/*
 * CLI-only helper to generate MASTER_PASSWORD_HASH (#65).
 *
 * The HTTP form that used to live here is gone: a password-hashing
 * oracle must not be reachable from the web. Generate the hash in a
 * trusted shell, then store only the hash as a balena dashboard
 * variable (or local .env value) named MASTER_PASSWORD_HASH.
 *
 * Usage: php getHashPassword.php -p '...' [-f hash-file]
 * Prefer MASTER_PASSWORD in the environment to avoid argv exposure:
 *   MASTER_PASSWORD='...' php getHashPassword.php -f hash-file
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(410);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Gone: generate MASTER_PASSWORD_HASH from the CLI only.\n";
    exit;
}

$pass = getenv('MASTER_PASSWORD') ?: null;
$hashFile = '';
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('/^-[pP]$/', $argv[$i]) === 1 && isset($argv[$i + 1])) {
        $pass = $argv[++$i];
    } elseif (preg_match('/^-[fF]$/', $argv[$i]) === 1 && isset($argv[$i + 1])) {
        $hashFile = $argv[++$i];
    }
    // Legacy -s salt is accepted and ignored: password_hash() salts itself.
}
if (!$pass) {
    fwrite(STDERR, "No password: set MASTER_PASSWORD or pass -p.\n");
    exit(1);
}
$hash = password_hash($pass, PASSWORD_DEFAULT);
if ($hashFile !== '') {
    file_put_contents($hashFile, $hash);
}
echo "MASTER_PASSWORD_HASH generated with password_hash().\n";
echo "Store only this hash in the dashboard variable MASTER_PASSWORD_HASH:\n";
echo $hash . "\n";
