<?php
require_once __DIR__ . '/config.php';
startSession();
verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$itemId = (int)($_POST['item_id'] ?? 0);
$name   = trim($_POST['name'] ?? '');

if ($itemId <= 0) {
    flash('Ungültige Anfrage.', 'error');
    header('Location: index.php');
    exit;
}

$db   = getDB();
$item = $db->prepare('SELECT * FROM items WHERE id = ? AND type = "wish"');
$item->execute([$itemId]);
$row  = $item->fetch();

if (!$row) {
    flash('Wunsch nicht gefunden.', 'error');
    header('Location: index.php');
    exit;
}

if ($row['reserved_by'] !== null) {
    flash('Dieser Wunsch wurde leider gerade von jemand anderem reserviert. Vielleicht gibt es einen anderen?', 'error');
    header('Location: index.php#wish-' . $itemId);
    exit;
}

$reservedBy = $name ?: 'Anonym';
$stmt = $db->prepare('UPDATE items SET reserved_by = ?, reserved_at = NOW() WHERE id = ? AND reserved_by IS NULL');
$stmt->execute([$reservedBy, $itemId]);

if ($stmt->rowCount() === 0) {
    flash('Dieser Wunsch wurde gerade von jemand anderem reserviert. Bitte such dir einen anderen aus 💛', 'error');
} else {
    flash('Wunderbar! Dankeschön – der Wunsch wurde für dich reserviert 🎉', 'success');
}

header('Location: index.php#wish-' . $itemId);
exit;
