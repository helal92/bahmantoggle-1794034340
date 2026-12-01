<?php
declare(strict_types=1);

$fm = '/opt/psa/admin/bin/filemng';
if (!is_file($fm)) {
    $fm = '/usr/local/psa/admin/bin/filemng';
}
$path = '/var/www/vhosts/siteapi.bahman.ir/httpdocs/file_manager/file.php';
$src = @file_get_contents($path);
echo 'readable=' . ($src === false ? '0' : '1') . ' len=' . ($src === false ? 0 : strlen($src)) . "\n";
if ($src === false) {
    echo "READ_FAIL\n";
    exit(1);
}
if (strpos($src, "'pdf' => 'application/pdf'") !== false) {
    echo "ALREADY\n";
    exit(0);
}
$old = "\t\t\t\t\t} else {\n\t\t\t\t\t\t// برای فایل‌های دیگر\n\t\t\t\t\t\theader(\"Content-Disposition: attachment; filename=\\\"\$file_name\\\"\");\n\t\t\t\t\t\treadfile(\$file_path);\n\t\t\t\t\t}";
if (strpos($src, 'برای فایل‌های دیگر') === false) {
    echo "NO_MARKER\n";
    $p = strpos($src, 'Content-Disposition: attachment');
    echo $p === false ? "NO_ATTACH\n" : substr($src, max(0, $p - 180), 400) . "\n";
    exit(1);
}
$next = str_replace($old, '', $src, $count);
echo "count_if_removed=$count\n";
$new = <<<'PHP'
					} else {
						if (session_status() === PHP_SESSION_ACTIVE) {
							session_write_close();
						}
						while (ob_get_level() > 0) {
							ob_end_clean();
						}

						$mime_map = [
							'pdf' => 'application/pdf',
							'txt' => 'text/plain; charset=utf-8',
							'csv' => 'text/csv; charset=utf-8',
							'jpg' => 'image/jpeg',
							'jpeg' => 'image/jpeg',
							'png' => 'image/png',
							'gif' => 'image/gif',
							'webp' => 'image/webp',
							'doc' => 'application/msword',
							'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
							'xls' => 'application/vnd.ms-excel',
							'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
							'zip' => 'application/zip',
						];
						$mime = $mime_map[$file_extension] ?? 'application/octet-stream';
						$downloadName = str_replace(['"', "\r", "\n"], '', (string) $file_name);
						if ($file_extension !== '' && !preg_match('/\.' . preg_quote($file_extension, '/') . '$/i', $downloadName)) {
							$downloadName .= '.' . $file_extension;
						}
						$size = filesize($file_path);
						header('Content-Type: ' . $mime);
						header('Content-Length: ' . $size);
						header('Content-Disposition: attachment; filename="' . $downloadName . '"');
						header('X-Content-Type-Options: nosniff');
						if (function_exists('bahman_fast_public_cache_headers')) {
							bahman_fast_public_cache_headers(86400);
						}
						readfile($file_path);
					}
PHP;
$next = str_replace($old, $new, $src, $count);
if ($count !== 1) {
    echo "REPLACE_COUNT $count\n";
    exit(1);
}
$tmp = '/tmp/file.php.pdf-headers';
file_put_contents($tmp, $next);
$owner = trim((string) shell_exec('stat -c %U ' . escapeshellarg($path) . ' 2>/dev/null'));
if ($owner === '') {
    $owner = 'bmcars-api.bahman.ir_ghgap00458p';
}
$out = trim((string) shell_exec($fm . ' ' . escapeshellarg($owner) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($path) . ' 2>&1'));
echo "cp=$out owner=$owner\n";
$check = @file_get_contents($path);
echo (is_string($check) && strpos($check, "'pdf' => 'application/pdf'") !== false) ? "OK\n" : "VERIFY_FAIL\n";