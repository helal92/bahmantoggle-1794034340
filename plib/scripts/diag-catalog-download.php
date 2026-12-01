<?php
$uuid = 'fd21bf15-9ad5-11f1-9b58-005056b972d8';
$ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
$urls = [
  'https://sitefile.bahman.ir/'.$uuid,
  'http://127.0.0.1/'.$uuid,
  'http://172.20.14.76/'.$uuid,
];
foreach ($urls as $url) {
  echo "=== $url ===\n";
  $cmd = 'curl -skI --max-time 12 -A '.escapeshellarg($ua).' -H '.escapeshellarg('Host: sitefile.bahman.ir').' '.escapeshellarg($url).' | tr -d "\r" | head -25';
  echo shell_exec($cmd);
  echo "\n";
}
echo "=== file.php snippet around disposition ===\n";
$php = '/var/www/vhosts/bahman.ir/sitefile/scripts/file.php';
if (!is_file($php)) {
  echo shell_exec('find /var/www/vhosts -name file.php -path "*sitefile*" 2>/dev/null | head');
} else {
  echo "found $php\n";
}
