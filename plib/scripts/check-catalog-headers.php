<?php
$uuid = 'fd21bf15-9ad5-11f1-9b58-005056b972d8';
$ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
$url = 'https://sitefile.bahman.ir/' . $uuid;
$cmd = 'curl -skI --max-time 15 -A ' . escapeshellarg($ua) . ' ' . escapeshellarg($url) . ' | tr -d "\r"';
echo shell_exec($cmd);