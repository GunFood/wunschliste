<?php
require_once __DIR__ . '/config.php';
startSession();

if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = getDB()->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            header('Location: admin.php');
            exit;
        }
    }
    $error = 'Benutzername oder Passwort falsch.';
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login – Wunschliste</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --cream: #faf7f2; --gold: #b8965a; --dark: #2c2316; --mid: #6b5740;
    --border: #e0d4c0;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: var(--dark);
    display: flex; align-items: center; justify-content: center;
    min-height: 100vh;
    font-family: 'Jost', sans-serif; font-weight: 300;
  }
  .login-box {
    background: var(--cream);
    padding: 3rem 2.5rem;
    border-radius: 12px;
    max-width: 380px; width: 100%;
    text-align: center;
    box-shadow: 0 30px 80px rgba(0,0,0,.4);
  }
  h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 2rem; font-weight: 300;
    color: var(--dark); margin-bottom: .3rem;
  }
  .sub { color: var(--mid); font-size: .85rem; margin-bottom: 2rem; }
  label { display: block; text-align: left; font-size: .8rem; color: var(--mid); margin-bottom: .3rem; letter-spacing: .05em; text-transform: uppercase; }
  input[type=text], input[type=password] {
    width: 100%; padding: .75rem 1rem;
    border: 1.5px solid var(--border); border-radius: 6px;
    font-family: 'Jost', sans-serif; font-size: 1rem;
    background: #fff; color: var(--dark);
    outline: none; margin-bottom: 1.2rem;
    transition: border-color .2s;
  }
  input:focus { border-color: var(--gold); }
  .error { color: #b33; font-size: .88rem; margin-bottom: 1rem; padding: .6rem 1rem; background: #fdecea; border-radius: 4px; }
  button {
    width: 100%; padding: .9rem;
    background: var(--gold); color: #fff;
    border: none; border-radius: 6px;
    font-family: 'Jost', sans-serif; font-size: 1rem;
    cursor: pointer; letter-spacing: .05em;
    transition: background .2s;
  }
  button:hover { background: var(--dark); }
  .back { display: block; margin-top: 1.2rem; font-size: .82rem; color: var(--mid); text-decoration: none; }
  .back:hover { color: var(--gold); }
</style>
</head>
<body>
<div class="login-box">
  <h1>Admin</h1>
  <p class="sub">Wunschliste verwalten</p>
  <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
    <label for="username">Benutzername</label>
    <input type="text" name="username" id="username" required autocomplete="username">
    <label for="password">Passwort</label>
    <input type="password" name="password" id="password" required autocomplete="current-password">
    <button type="submit">Anmelden</button>
  </form>
  <a href="index.php" class="back">← Zurück zur Wunschliste</a>
</div>
</body>
</html>
