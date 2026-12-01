<?php
$uuid = 'fd21bf15-9ad5-11f1-9b58-005056b972d8';
$cmd = 'curl -skI --max-time 12 -H ' . escapeshellarg('Host: sitefile.bahman.ir') . ' ' . escapeshellarg('http://127.0.0.1/' . $uuid);
echo "LOCAL\n" . shell_exec($cmd . ' | tr -d "\r" | head -20');