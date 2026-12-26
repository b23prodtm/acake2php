<?php
// Neutralized endpoint: the integration check expects /info.php to
// answer, but phpinfo() would disclose the full runtime configuration
// (paths, environment, loaded extensions) to anyone. Answer a plain
// OK with no configuration detail instead.
header('Content-Type: text/plain; charset=utf-8');
echo "OK\n";
