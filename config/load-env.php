<?php
// Load .env file if it exists (for PHP CLI/server)
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
  foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (preg_match('/^([^=]+)=(.*)$/', $line, $m)) {
      putenv(trim($m[1]) . '=' . trim($m[2], " \t\n\r\0\x0B\"'"));
    }
  }
}
