<?php
echo shell_exec('grep -n -E "faq|\\.card|specs|table-specs" /var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product.css /var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/chc-page.css 2>/dev/null | head -40');
