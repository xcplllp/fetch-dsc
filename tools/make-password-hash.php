<?php
/**
 * Make the hash for DSC_ADMIN_PASSWORD_HASH. Run on your own computer or the server shell (never from a browser):
 *   php tools/make-password-hash.php
 * Then put the printed line in .env.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
fwrite(STDOUT, 'New office password (min 12 characters): ');
$pw = trim((string) fgets(STDIN));
if (strlen($pw) < 12) {
    fwrite(STDERR, "Too short: use at least 12 characters.\n");
    exit(1);
}
echo 'DSC_ADMIN_PASSWORD_HASH=' . password_hash($pw, PASSWORD_DEFAULT) . PHP_EOL;
