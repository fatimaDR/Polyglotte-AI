<?php
header('Content-Type: text/plain; charset=utf-8');
echo "time=" . date('c') . PHP_EOL;
echo "server_software=" . ($_SERVER['SERVER_SOFTWARE'] ?? '') . PHP_EOL;
echo "server_addr=" . ($_SERVER['SERVER_ADDR'] ?? '') . PHP_EOL;
echo "server_port=" . ($_SERVER['SERVER_PORT'] ?? '') . PHP_EOL;
echo "request_uri=" . ($_SERVER['REQUEST_URI'] ?? '') . PHP_EOL;
echo "php_version=" . PHP_VERSION . PHP_EOL;
echo "loaded_ini=" . (php_ini_loaded_file() ?: 'none') . PHP_EOL;
echo "extension_dir=" . ini_get('extension_dir') . PHP_EOL;
echo "mysqli_loaded=" . (extension_loaded('mysqli') ? 'yes' : 'no') . PHP_EOL;
echo "mysqli_connect_exists=" . (function_exists('mysqli_connect') ? 'yes' : 'no') . PHP_EOL;
