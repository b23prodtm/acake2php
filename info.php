<?php
// Health endpoint only. This file used to call phpinfo(), which exposed the
// full PHP/environment configuration (including secrets) to anyone who
// could reach the site. It now returns a plain OK and nothing else.
header('Content-Type: text/plain');
echo "OK\n";
