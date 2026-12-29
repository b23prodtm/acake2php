<?php
// Legacy CakePHP 2 web test runner removed (#56). Tests run in CI or in
// the php-fpm container with: ./bin/cake test app --stderr
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo "Gone: use bin/cake test in CI or in the php-fpm container.\n";
