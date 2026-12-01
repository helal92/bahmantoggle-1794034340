<?php
$uuid = 'fd21bf15-9ad5-11f1-9b58-005056b972d8';
$cmd = 'curl -skI --max-time 12 -H ' . escapeshellarg('Host: sitefile.bahman.ir') . ' ' . escapeshellarg('http://172.20.14.76/' . $uuid);
echo shell_exec($cmd . ' | tr -d "\r" | head -25');