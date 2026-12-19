<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs';
echo 'ewcfg=' . (is_file($root . '/ewcfg.php') ? '1' : '0') . ' bytes=' . (is_file($root . '/ewcfg.php') ? filesize($root . '/ewcfg.php') : 0) . "\n";

$RELATIVE_PATH = $root . '/';
$included = false;
try {
    require $root . '/ewcfg.php';
    $included = true;
} catch (Throwable $e) {
    echo 'require_err=' . $e->getMessage() . "\n";
}
echo 'included=' . ($included ? '1' : '0') . "\n";
echo 'isset_CONNECTIONS=' . (isset($CONNECTIONS) ? '1' : '0') . "\n";
if (isset($CONNECTIONS) && is_array($CONNECTIONS)) {
    echo 'conn_keys=' . json_encode(array_keys($CONNECTIONS)) . "\n";
    $first = reset($CONNECTIONS);
    if (is_array($first)) {
        echo 'first_keys=' . json_encode(array_keys($first)) . "\n";
        if (isset($first['DB']) && is_array($first['DB'])) {
            echo 'db_keys=' . json_encode(array_keys($first['DB'])) . "\n";
            echo 'db_name_len=' . strlen((string) ($first['DB']['db'] ?? '')) . ' user_len=' . strlen((string) ($first['DB']['user'] ?? '')) . "\n";
        }
    }
}

$consts = [];
foreach (get_defined_constants() as $name => $value) {
    if (preg_match('/(CONN|DB_HOST|DB_USER|DB_NAME|DATABASE)/', $name)) {
        $consts[] = $name;
    }
}
echo 'consts=' . json_encode($consts) . "\n";

$ew = (string) file_get_contents($root . '/ewcfg.php');
echo 'ew_has_CONNECTIONS=' . (strpos($ew, '$CONNECTIONS') !== false ? '1' : '0') . "\n";
echo 'ew_has_host_key=' . (strpos($ew, '"host"') !== false || strpos($ew, "'host'") !== false ? '1' : '0') . "\n";
if (preg_match_all('/define\(\s*[\'"]([^\'"]+)[\'"]/', $ew, $m)) {
    $defs = array_values(array_filter($m[1], static fn($n) => preg_match('/DB|CONN|HOST/', $n)));
    echo 'defines=' . json_encode($defs) . "\n";
}

foreach (['libs/myconf.php', 'libs/myfunc.php', 'include/config.php'] as $rel) {
    $path = $root . '/' . $rel;
    echo $rel . '=' . (is_file($path) ? '1' : '0') . "\n";
    if (!is_file($path)) {
        continue;
    }
    $t = (string) file_get_contents($path);
    echo $rel . '_dbish=' . (preg_match('/DB_|mysqli|PDO|dbname/', $t) ? '1' : '0') . "\n";
}

echo "DONE\n";
