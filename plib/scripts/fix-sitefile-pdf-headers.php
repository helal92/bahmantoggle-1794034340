<?php
declare(strict_types=1);

$fm = '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$candidates = [
    '/var/www/vhosts/bahman.ir/sitefile.bahman.ir/httpdocs/scripts/file.php',
    '/var/www/vhosts/sitefile.bahman.ir/httpdocs/scripts/file.php',
    '/var/www/vhosts/bahman.ir/httpdocs/scripts/sitefile-deploy/file.php',
];
$found = sh('find /var/www/vhosts -path "*scripts/file.php" 2>/dev/null | head -20');
echo "FOUND\n$found\n";
$paths = array_filter(array_map('trim', explode("\n", $found)));
if ($paths === []) {
    $paths = $candidates;
}

$old = "\t\t\t\t\t} else {\n\t\t\t\t\t\t// برای فایل‌های دیگر\n\t\t\t\t\t\theader(\"Content-Disposition: attachment; filename=\\\"\$file_name\\\"\");\n\t\t\t\t\t\treadfile(\$file_path);\n\t\t\t\t\t}";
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
						bahman_fast_public_cache_headers(86400);
						readfile($file_path);
					}
PHP;

$patched = 0;
foreach ($paths as $path) {
    if (!is_file($path)) {
        echo "MISS $path\n";
        continue;
    }
    $src = file_get_contents($path);
    if (strpos($src, "header('Content-Type: ' . \$mime);") !== false && strpos($src, "'pdf' => 'application/pdf'") !== false) {
        echo "ALREADY $path\n";
        $patched++;
        continue;
    }
    if (strpos($src, 'برای فایل‌های دیگر') === false) {
        echo "NO_MARKER $path\n";
        continue;
    }
    $next = str_replace($old, $new, $src, $count);
    if ($count !== 1) {
        echo "REPLACE_COUNT $count $path\n";
        continue;
    }
    $tmp = '/tmp/file.php.pdf-headers';
    file_put_contents($tmp, $next);
    $owner = trim((string) shell_exec('stat -c %U ' . escapeshellarg($path)));
    if ($owner === '') {
        $owner = $user;
    }
    echo sh($fm . ' ' . escapeshellarg($owner) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($path)) . "\n";
    echo "PATCHED $path owner=$owner\n";
    $patched++;
}
echo "DONE $patched\n";