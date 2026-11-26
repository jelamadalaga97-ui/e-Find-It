<!doctype html>
<html lang="en">
<?php require_once __DIR__ . '/config/database.php'; ?>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - Server Error | e-FIND-IT</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f7fb;color:#1e293b;font:16px Arial,sans-serif}
        main{max-width:520px;margin:24px;padding:40px;text-align:center;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 12px 30px #0f172a12}
        h1{margin:0;color:#b91c1c;font-size:64px}h2{margin:8px 0 16px}p{color:#64748b;line-height:1.6}
        a{display:inline-block;margin-top:12px;padding:11px 18px;border-radius:7px;background:#0f4c81;color:#fff;text-decoration:none}
    </style>
</head>
<body>
    <main>
        <h1>500</h1>
        <h2>Internal Server Error</h2>
        <p>Something went wrong on our end. Please try again later.</p>
        <a href="<?= htmlspecialchars(APP_URL . '/index.php', ENT_QUOTES, 'UTF-8') ?>">Return to e-FIND-IT</a>
    </main>
</body>
</html>
