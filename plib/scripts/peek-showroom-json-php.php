<?php
$p=strpos(file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php'),"showrooms_json");
echo substr(file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php'),$p-200,3500);
