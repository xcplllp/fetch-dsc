<?php
require_once __DIR__ . '/auth.php';

$error = '';
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // simple brute-force brake: a growing pause after each wrong password in this session
    startSecureSession();
    $fails = (int) ($_SESSION['dsc_fails'] ?? 0);
    if ($fails > 0) {
        sleep(min(5, $fails));
    }
    if (!checkCsrf($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } elseif (attemptLogin((string) ($_POST['password'] ?? ''))) {
        $_SESSION['dsc_fails'] = 0;
        header('Location: index.php');
        exit;
    } else {
        $_SESSION['dsc_fails'] = $fails + 1;
        $error = envValue('DSC_ADMIN_PASSWORD_HASH') ? 'That password is not right.' : 'Sign-in is not set up yet: add DSC_ADMIN_PASSWORD_HASH to .env.';
    }
}
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Sign in · DSC Ledger</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f6fa; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0b1220; }
        form { background: #fff; border: 1px solid #e4e8f0; border-radius: 20px; padding: 32px; width: min(360px, 90vw); box-shadow: 0 8px 24px -12px rgba(11,18,32,.15); }
        h1 { font-size: 22px; margin: 0 0 6px; } p { color: #5b6678; margin: 0 0 20px; font-size: 14px; }
        label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; }
        input { width: 100%; box-sizing: border-box; border: 1px solid #cfd6e3; border-radius: 12px; padding: 10px 12px; font-size: 15px; }
        button { margin-top: 16px; width: 100%; border: 0; border-radius: 999px; background: #0b1220; color: #fff; padding: 12px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .err { background: #fff0f0; color: #a51d1d; border-radius: 10px; padding: 10px 12px; font-size: 14px; margin-bottom: 14px; }
    </style>
</head>
<body>
    <form method="post" autocomplete="off">
        <h1>DSC Ledger</h1>
        <p>Office sign-in</p>
        <?php if ($error): ?><div class="err" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autofocus autocomplete="current-password">
        <button type="submit">Sign in</button>
    </form>
</body>
</html>
