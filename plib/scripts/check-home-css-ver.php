<?php
$html = shell_exec('curl -sk --max-time 15 -H ' . escapeshellarg('Host: bahman.ir') . ' http://172.20.14.76/ | tr -d "\r"');
if (!is_string($html)) {
    echo "NOHTML\n";
    exit(1);
}
if (preg_match('/assets\/index\.css\?v=([^"\']+)/', $html, $m)) {
    echo "ver=" . $m[1] . "\n";
}
echo "cache=" . (preg_match('/X-Bahman-Cache/', $html) ? 'body' : 'no') . "\n";
echo "len=" . strlen($html) . "\n";