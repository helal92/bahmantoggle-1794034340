<?php
$cfg=file('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php');
for($i=2430;$i<2455;$i++) if(isset($cfg[$i-1])) echo $i.":".$cfg[$i-1];
