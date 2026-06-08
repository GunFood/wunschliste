<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$db    = getDB();
$flash = getFlash();

// ─── Aktionen verarbeiten ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    // Einstellungen speichern
    if ($action === 'save_settings') {
        setSetting('couple_names',  trim($_POST['couple_names']  ?? ''));
        setSetting('wedding_date',  trim($_POST['wedding_date']  ?? ''));
        setSetting('page_title',    trim($_POST['page_title']    ?? ''));
        setSetting('intro_text',    trim($_POST['intro_text']    ?? ''));

        // Farbwerte speichern
        $colorKeys = ['color_accent', 'color_bg', 'color_warm', 'color_dark', 'color_reserved'];
        foreach ($colorKeys as $ck) {
            // Bevorzuge Hex-Textfeld (falls User Text geändert hat), falle zurück auf color-picker
            $val = trim($_POST[$ck . '_hex'] ?? $_POST[$ck] ?? '');
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                setSetting($ck, $val);
            }
        }

        if (!empty($_FILES['header_image']['name'])) {
            try {
                $filename = uploadImage($_FILES['header_image'], 'header');
                setSetting('header_image', $filename);
            } catch (RuntimeException $e) {
                flash('Bild-Upload fehlgeschlagen: ' . $e->getMessage(), 'error');
                header('Location: admin.php#settings');
                exit;
            }
        }
        flash('Einstellungen gespeichert.');
        header('Location: admin.php#settings');
        exit;
    }

    // Eintrag hinzufügen / bearbeiten
    if (in_array($action, ['add_item', 'edit_item'])) {
        $type        = $_POST['type'] ?? 'wish';
        $title       = trim($_POST['title']       ?? '');
        $description = sanitizeHtml($_POST['description'] ?? '');
        $price       = $_POST['price'] !== '' ? (float)$_POST['price'] : null;
        $link        = trim($_POST['link']        ?? '');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);

        if ($action === 'add_item') {
            // Bild-Upload
            $imageFilename = null;
            if (!empty($_FILES['image']['name'])) {
                try { $imageFilename = uploadImage($_FILES['image'], 'wish'); }
                catch (RuntimeException $e) { flash('Bild-Upload: ' . $e->getMessage(), 'error'); header('Location: admin.php'); exit; }
            }

            // sort_order: ans Ende
            $maxOrder = $db->query('SELECT MAX(sort_order) FROM items')->fetchColumn();
            $sortOrder = ($maxOrder ?? 0) + 10;

            $stmt = $db->prepare('INSERT INTO items (type, sort_order, title, description, price, link, image) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$type, $sortOrder, $title ?: null, $description ?: null, $price, $link ?: null, $imageFilename]);
            flash('Eintrag hinzugefügt.');
        } else {
            $id = (int)$_POST['item_id'];
            // optionales neues Bild
            $imageFilename = null;
            if (!empty($_FILES['image']['name'])) {
                try { $imageFilename = uploadImage($_FILES['image'], 'wish'); }
                catch (RuntimeException $e) { flash('Bild-Upload: ' . $e->getMessage(), 'error'); header('Location: admin.php'); exit; }
            }
            if ($imageFilename) {
                $stmt = $db->prepare('UPDATE items SET type=?, title=?, description=?, price=?, link=?, image=?, sort_order=? WHERE id=?');
                $stmt->execute([$type, $title ?: null, $description ?: null, $price, $link ?: null, $imageFilename, $sortOrder, $id]);
            } else {
                $stmt = $db->prepare('UPDATE items SET type=?, title=?, description=?, price=?, link=?, sort_order=? WHERE id=?');
                $stmt->execute([$type, $title ?: null, $description ?: null, $price, $link ?: null, $sortOrder, $id]);
            }
            flash('Eintrag aktualisiert.');
        }
        header('Location: admin.php');
        exit;
    }

    // Eintrag löschen
    if ($action === 'delete_item') {
        $id   = (int)$_POST['item_id'];
        $row  = $db->prepare('SELECT image FROM items WHERE id=?');
        $row->execute([$id]);
        $img  = $row->fetchColumn();
        if ($img && file_exists(UPLOAD_DIR . $img)) { @unlink(UPLOAD_DIR . $img); }
        $db->prepare('DELETE FROM items WHERE id=?')->execute([$id]);
        flash('Eintrag gelöscht.');
        header('Location: admin.php');
        exit;
    }

    // Reservierung aufheben
    if ($action === 'unreserve') {
        $id = (int)$_POST['item_id'];
        $db->prepare('UPDATE items SET reserved_by=NULL, reserved_at=NULL WHERE id=?')->execute([$id]);
        flash('Reservierung aufgehoben.');
        header('Location: admin.php');
        exit;
    }

    // Reihenfolge aktualisieren
    if ($action === 'reorder') {
        $order = json_decode($_POST['order'] ?? '[]', true);
        $stmt  = $db->prepare('UPDATE items SET sort_order=? WHERE id=?');
        foreach ($order as $i => $id) {
            $stmt->execute([($i + 1) * 10, (int)$id]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    // Passwort ändern
    if ($action === 'change_password') {
        $cur  = $_POST['current_password'] ?? '';
        $new  = $_POST['new_password']     ?? '';
        $conf = $_POST['confirm_password'] ?? '';

        $admin = $db->prepare('SELECT * FROM admins WHERE id=?');
        $admin->execute([$_SESSION['admin_id']]);
        $admin = $admin->fetch();

        if (!password_verify($cur, $admin['password_hash'])) {
            flash('Aktuelles Passwort falsch.', 'error');
        } elseif (strlen($new) < 8) {
            flash('Neues Passwort muss mindestens 8 Zeichen haben.', 'error');
        } elseif ($new !== $conf) {
            flash('Passwörter stimmen nicht überein.', 'error');
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $db->prepare('UPDATE admins SET password_hash=? WHERE id=?')->execute([$hash, $_SESSION['admin_id']]);
            flash('Passwort geändert.');
        }
        header('Location: admin.php#settings');
        exit;
    }
}

// ─── Daten laden ──────────────────────────────────────────
$items = $db->query('SELECT * FROM items ORDER BY sort_order ASC, id ASC')->fetchAll();
$settings = [];
foreach ($db->query('SELECT `key`, `value` FROM settings') as $row) {
    $settings[$row['key']] = $row['value'];
}

// ─── HTML-Sanitizer ───────────────────────────────────────
function sanitizeHtml(string $html): string {
    // Erlaubte Tags & Attribute
    $allowed = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'hr', 'a'
    ];
    // Einfacher Strip: alles außer erlaubten Tags entfernen
    return strip_tags($html, '<' . implode('><', $allowed) . '>');
}

?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin – Wunschliste</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<!-- Quill Rich Text Editor -->
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<!-- SortableJS für Drag & Drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<style>
  :root {
    --cream: #faf7f2; --warm: #f0e8da; --gold: #b8965a;
    --dark: #2c2316; --mid: #6b5740; --light: #9e8570;
    --border: #e0d4c0; --green: #5a7c5f; --green-lt: #e8f0e9;
    --red: #c0392b; --red-lt: #fdecea;
  }
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--cream); color: var(--dark); font-family: 'Jost', sans-serif; font-weight: 300; }

  .topbar {
    background: var(--dark); color: #fff; padding: .9rem 2rem;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar-title { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 400; }
  .topbar-actions { display: flex; gap: 1rem; align-items: center; }
  .topbar a { color: var(--gold-lt, #d4b07a); font-size: .85rem; text-decoration: none; }
  .topbar a:hover { color: #fff; }

  .container { max-width: 960px; margin: 0 auto; padding: 2rem 1.5rem 5rem; }

  /* Tabs */
  .tabs { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 2rem; }
  .tab-btn {
    padding: .65rem 1.4rem; border: none; background: none;
    font-family: 'Jost', sans-serif; font-size: .92rem; color: var(--light);
    cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px;
    transition: color .2s, border-color .2s;
  }
  .tab-btn.active { color: var(--gold); border-bottom-color: var(--gold); }
  .tab-pane { display: none; }
  .tab-pane.active { display: block; }

  /* Flash */
  .flash { padding: .85rem 1.2rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: .92rem; }
  .flash.success { background: var(--green-lt); color: var(--green); border: 1px solid #b5d1b8; }
  .flash.error   { background: var(--red-lt); color: var(--red); border: 1px solid #f3b3b0; }

  /* Buttons */
  .btn { display: inline-block; padding: .55rem 1.2rem; border-radius: 5px; font-family: 'Jost', sans-serif; font-size: .88rem; cursor: pointer; border: 1.5px solid transparent; transition: .2s; }
  .btn-primary { background: var(--gold); color: #fff; border-color: var(--gold); }
  .btn-primary:hover { background: var(--dark); border-color: var(--dark); }
  .btn-outline { background: transparent; color: var(--mid); border-color: var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold); }
  .btn-danger  { background: transparent; color: var(--red); border-color: #f3b3b0; font-size: .8rem; padding: .3rem .8rem; }
  .btn-danger:hover { background: var(--red); color: #fff; }
  .btn-sm { font-size: .78rem; padding: .3rem .7rem; }

  /* Forms */
  .form-group { margin-bottom: 1.2rem; }
  label { display: block; font-size: .8rem; color: var(--mid); margin-bottom: .35rem; letter-spacing: .04em; text-transform: uppercase; }
  input[type=text], input[type=url], input[type=number], input[type=password], textarea, select {
    width: 100%; padding: .7rem 1rem; border: 1.5px solid var(--border); border-radius: 6px;
    font-family: 'Jost', sans-serif; font-size: .95rem; background: #fff; color: var(--dark); outline: none;
    transition: border-color .2s;
  }
  input:focus, textarea:focus, select:focus { border-color: var(--gold); }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
  .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; }

  /* Quill override */
  .ql-container { font-family: 'Jost', sans-serif; font-size: .95rem; min-height: 120px; border-radius: 0 0 6px 6px !important; border-color: var(--border) !important; }
  .ql-toolbar { border-radius: 6px 6px 0 0 !important; border-color: var(--border) !important; background: var(--warm); }

  /* Item list */
  .item-list { list-style: none; }
  .item-row {
    background: #fff; border: 1px solid var(--border); border-radius: 8px;
    padding: 1rem 1.2rem; margin-bottom: .7rem;
    display: flex; align-items: center; gap: 1rem;
    cursor: grab;
    transition: box-shadow .2s;
  }
  .item-row:active { cursor: grabbing; }
  .item-row.sortable-ghost { opacity: .4; }
  .item-row.text-block-row { border-left: 4px solid var(--gold); }
  .item-row.wish-row { border-left: 4px solid var(--green); }

  .drag-handle { color: var(--border); font-size: 1.2rem; flex-shrink: 0; user-select: none; }
  .item-info { flex: 1; min-width: 0; }
  .item-type-badge {
    font-size: .68rem; letter-spacing: .08em; text-transform: uppercase; padding: .15rem .5rem;
    border-radius: 999px; display: inline-block; margin-bottom: .25rem;
  }
  .badge-text  { background: #f0e8da; color: var(--mid); }
  .badge-wish  { background: var(--green-lt); color: var(--green); }
  .item-title  { font-size: .97rem; font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .item-reserved { font-size: .78rem; color: var(--green); margin-top: .15rem; }
  .item-actions { display: flex; gap: .5rem; flex-shrink: 0; }

  /* Add form card */
  .form-card {
    background: #fff; border: 1px solid var(--border); border-radius: 10px;
    padding: 2rem; margin-bottom: 2rem;
  }
  .form-card h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-weight: 400; margin-bottom: 1.4rem; color: var(--dark); }

  /* Settings sections */
  .settings-section { margin-bottom: 2.5rem; }
  .settings-section h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 400; color: var(--dark); margin-bottom: 1rem; border-bottom: 1px solid var(--border); padding-bottom: .5rem; }

  /* Modal */
  .modal-bg { position: fixed; inset: 0; background: rgba(44,35,22,.5); display:flex; align-items:center; justify-content:center; z-index:200; padding:1rem; opacity:0; pointer-events:none; transition:.25s; }
  .modal-bg.open { opacity:1; pointer-events:all; }
  .modal-box { background: var(--cream); border-radius:10px; max-width:660px; width:100%; padding:2rem; max-height:90vh; overflow-y:auto; transform:translateY(20px); transition:.25s; box-shadow:0 20px 60px rgba(0,0,0,.3); }
  .modal-bg.open .modal-box { transform:none; }
  .modal-box h2 { font-family:'Cormorant Garamond',serif; font-size:1.5rem; font-weight:400; margin-bottom:1.4rem; }
  .modal-footer { display:flex; gap:.8rem; justify-content:flex-end; margin-top:1.5rem; }

  @media(max-width:600px) { .form-row, .form-row-3 { grid-template-columns:1fr; } }
</style>
</head>
<body>

<div class="topbar">
  <span class="topbar-title">🌸 Wunschliste Admin</span>
  <div class="topbar-actions">
    <a href="index.php" target="_blank">Vorschau →</a>
    <a href="logout.php">Abmelden</a>
  </div>
</div>

<div class="container">

  <?php if ($flash): ?>
    <div class="flash <?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
  <?php endif; ?>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab-btn active" onclick="switchTab('list')">Wunschliste</button>
    <button class="tab-btn" onclick="switchTab('add')">Eintrag hinzufügen</button>
    <button class="tab-btn" id="settings-tab-btn" onclick="switchTab('settings')">Einstellungen</button>
  </div>

  <!-- ─── Tab: Liste ──────────────────────────────────────── -->
  <div class="tab-pane active" id="tab-list">
    <ul class="item-list" id="sortable-list">
      <?php foreach ($items as $item): ?>
        <li class="item-row <?= $item['type'] === 'text_block' ? 'text-block-row' : 'wish-row' ?>"
            data-id="<?= $item['id'] ?>">
          <span class="drag-handle" title="Ziehen zum Sortieren">⠿</span>
          <div class="item-info">
            <span class="item-type-badge <?= $item['type'] === 'text_block' ? 'badge-text' : 'badge-wish' ?>">
              <?= $item['type'] === 'text_block' ? 'Textblock' : 'Wunsch' ?>
            </span>
            <div class="item-title"><?= h($item['title'] ?? '(kein Titel)') ?></div>
            <?php if ($item['reserved_by']): ?>
              <div class="item-reserved">✓ Reserviert von: <?= h($item['reserved_by']) ?></div>
            <?php endif; ?>
          </div>
          <div class="item-actions">
            <button class="btn btn-outline btn-sm edit-btn"
                    data-item="<?= h(json_encode($item)) ?>">Bearbeiten</button>
            <?php if ($item['reserved_by']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                <input type="hidden" name="action"  value="unreserve">
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">↩ Freigeben</button>
              </form>
            <?php endif; ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Eintrag wirklich löschen?')">
              <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
              <input type="hidden" name="action"  value="delete_item">
              <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Löschen</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      <?php if (empty($items)): ?>
        <li style="color:var(--light);padding:1rem;">Noch keine Einträge. Füge den ersten hinzu!</li>
      <?php endif; ?>
    </ul>
  </div>

  <!-- ─── Tab: Hinzufügen ─────────────────────────────────── -->
  <div class="tab-pane" id="tab-add">
    <div class="form-card">
      <h2>Neuen Eintrag hinzufügen</h2>
      <?= renderItemForm('add') ?>
    </div>
  </div>

  <!-- ─── Tab: Einstellungen ──────────────────────────────── -->
  <div class="tab-pane" id="tab-settings" id="settings">
    <div class="form-card settings-section">
      <h2>Seiteneinstellungen</h2>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <input type="hidden" name="action" value="save_settings">
        <div class="form-row">
          <div class="form-group">
            <label>Namen des Paares</label>
            <input type="text" name="couple_names" value="<?= h($settings['couple_names'] ?? '') ?>" placeholder="Anna & Max">
          </div>
          <div class="form-group">
            <label>Hochzeitsdatum (Anzeige)</label>
            <input type="text" name="wedding_date" value="<?= h($settings['wedding_date'] ?? '') ?>" placeholder="14. Juni 2025">
          </div>
        </div>
        <div class="form-group">
          <label>Seitentitel (über der Liste)</label>
          <input type="text" name="page_title" value="<?= h($settings['page_title'] ?? '') ?>" placeholder="Unsere Wunschliste">
        </div>
        <div class="form-group">
          <label>Einleitungstext</label>
          <textarea name="intro_text" rows="3" placeholder="Kurzer Text für eure Gäste…"><?= h($settings['intro_text'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label>Header-Bild (Foto von euch)</label>
          <?php if (!empty($settings['header_image'])): ?>
            <div style="margin-bottom:.5rem;">
              <img src="<?= h(UPLOAD_URL . $settings['header_image']) ?>" style="max-height:120px;border-radius:6px;">
              <small style="display:block;color:var(--light);margin-top:.3rem;">Neues Bild hochladen zum Ersetzen</small>
            </div>
          <?php endif; ?>
          <input type="file" name="header_image" accept="image/*" style="border:none;padding:0;font-size:.88rem;">
        </div>
        <button type="submit" class="btn btn-primary">Einstellungen speichern</button>
      </form>
    </div>

    <div class="form-card settings-section">
      <h2>🎨 Farbdesign</h2>
      <p style="color:var(--light);font-size:.88rem;margin-bottom:1.4rem;">Passe die Farben der Wunschliste an eure Vorstellungen an. Tipp: Klicke auf das Farbfeld, um den Farbwähler zu öffnen.</p>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <input type="hidden" name="action" value="save_settings">
        <!-- Dummy-Felder damit save_settings nicht die anderen Werte leert -->
        <input type="hidden" name="couple_names"  value="<?= h($settings['couple_names']  ?? '') ?>">
        <input type="hidden" name="wedding_date"  value="<?= h($settings['wedding_date']  ?? '') ?>">
        <input type="hidden" name="page_title"    value="<?= h($settings['page_title']    ?? '') ?>">
        <input type="hidden" name="intro_text"    value="<?= h($settings['intro_text']    ?? '') ?>">

        <div class="form-row-3" style="gap:1.5rem;align-items:flex-end;">
          <?php
          $colorFields = [
            'color_accent'   => ['label' => 'Akzentfarbe (Buttons, Linien, Preise)', 'default' => '#b8965a'],
            'color_bg'       => ['label' => 'Seitenhintergrund',                      'default' => '#faf7f2'],
            'color_warm'     => ['label' => 'Warmton (Textblöcke, Felder)',           'default' => '#f0e8da'],
            'color_dark'     => ['label' => 'Textfarbe (Dunkel)',                     'default' => '#2c2316'],
            'color_reserved' => ['label' => 'Vergeben-Farbe',                        'default' => '#5a7c5f'],
          ];
          foreach ($colorFields as $key => $meta): ?>
            <div class="form-group" style="display:flex;flex-direction:column;gap:.4rem;">
              <label><?= h($meta['label']) ?></label>
              <div style="display:flex;align-items:center;gap:.6rem;">
                <input type="color" name="<?= $key ?>"
                  value="<?= h($settings[$key] ?? $meta['default']) ?>"
                  style="width:48px;height:42px;border:2px solid var(--border);border-radius:6px;padding:3px;cursor:pointer;background:#fff;">
                <input type="text" name="<?= $key ?>_hex"
                  value="<?= h($settings[$key] ?? $meta['default']) ?>"
                  placeholder="<?= h($meta['default']) ?>"
                  style="font-family:monospace;font-size:.88rem;width:100px;"
                  oninput="syncColorFromText(this,'<?= $key ?>')">
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div style="margin-top:1.2rem;padding:1rem;background:var(--warm);border-radius:6px;font-size:.85rem;color:var(--mid);">
          <strong>Vorschau-Tipp:</strong> Nach dem Speichern öffne die Wunschliste in einem neuen Tab, um das Ergebnis zu sehen.
        </div>

        <div style="margin-top:1.2rem;display:flex;gap:.8rem;flex-wrap:wrap;align-items:center;">
          <button type="submit" class="btn btn-primary">Farben speichern</button>
          <button type="button" class="btn btn-outline" onclick="resetColors()">Standard wiederherstellen</button>
        </div>
      </form>
    </div>

    <div class="form-card settings-section" id="settings">
      <h2>Passwort ändern</h2>
      <form method="POST" style="max-width:400px;">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label>Aktuelles Passwort</label>
          <input type="password" name="current_password" required>
        </div>
        <div class="form-group">
          <label>Neues Passwort</label>
          <input type="password" name="new_password" required minlength="8">
        </div>
        <div class="form-group">
          <label>Neues Passwort bestätigen</label>
          <input type="password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn btn-primary">Passwort ändern</button>
      </form>
    </div>
  </div>
</div>

<!-- ─── Edit Modal ──────────────────────────────────────────── -->
<div class="modal-bg" id="editModal" onclick="maybeCloseModal(event)">
  <div class="modal-box">
    <h2 id="editModalTitle">Eintrag bearbeiten</h2>
    <div id="editModalBody"></div>
  </div>
</div>

<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
// ─── Tabs ────────────────────────────────────────────────────
function switchTab(name) {
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  event.target.classList.add('active');
}

// Handle anchor #settings from flash redirect
if (location.hash === '#settings') {
  document.getElementById('settings-tab-btn').click();
}

// ─── Sortable ────────────────────────────────────────────────
const sortableList = document.getElementById('sortable-list');
if (sortableList) {
  Sortable.create(sortableList, {
    handle: '.drag-handle',
    animation: 150,
    onEnd() {
      const order = [...sortableList.querySelectorAll('li')].map(li => li.dataset.id);
      fetch('admin.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'reorder',
          order: JSON.stringify(order),
          csrf_token: '<?= csrf() ?>'
        })
      });
    }
  });
}

// ─── Farb-Sync ───────────────────────────────────────────────
// Synchronisiert color-picker ↔ hex-Textfeld
document.querySelectorAll('input[type=color]').forEach(picker => {
  const name    = picker.name;
  const textBox = document.querySelector(`input[name="${name}_hex"]`);
  if (!textBox) return;
  picker.addEventListener('input', () => { textBox.value = picker.value; });
});

function syncColorFromText(textInput, colorName) {
  const val = textInput.value.trim();
  if (/^#[0-9a-fA-F]{6}$/.test(val)) {
    const picker = document.querySelector(`input[name="${colorName}"]`);
    if (picker) picker.value = val;
  }
}

// Vor dem Submit: hex-Werte aus Textfeldern in die Color-Picker schreiben
// (damit der korrekte Wert gesendet wird falls der User den Text geändert hat)
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', () => {
    form.querySelectorAll('input[type=color]').forEach(picker => {
      const textBox = form.querySelector(`input[name="${picker.name}_hex"]`);
      if (textBox && /^#[0-9a-fA-F]{6}$/.test(textBox.value.trim())) {
        picker.value = textBox.value.trim();
      }
    });
  });
});

const COLOR_DEFAULTS = {
  color_accent:   '#b8965a',
  color_bg:       '#faf7f2',
  color_warm:     '#f0e8da',
  color_dark:     '#2c2316',
  color_reserved: '#5a7c5f',
};
function resetColors() {
  if (!confirm('Standardfarben wiederherstellen?')) return;
  Object.entries(COLOR_DEFAULTS).forEach(([name, val]) => {
    const picker  = document.querySelector(`input[name="${name}"]`);
    const textBox = document.querySelector(`input[name="${name}_hex"]`);
    if (picker)  picker.value  = val;
    if (textBox) textBox.value = val;
  });
}
</script>

<script>
const quillInstances = {};

function initQuill(id, initialHtml) {
  const container = document.getElementById(id);
  if (!container || quillInstances[id]) return;
  const q = new Quill('#' + id, {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['blockquote', 'link'],
        ['clean']
      ]
    }
  });
  if (initialHtml) q.root.innerHTML = initialHtml;
  quillInstances[id] = q;
  // Sync to hidden input on submit
  container.closest('form')?.addEventListener('submit', () => {
    const hidden = document.querySelector('[data-quill-target="' + id + '"]');
    if (hidden) hidden.value = q.root.innerHTML;
  });
}

// Init Quill for Add form on page load
document.addEventListener('DOMContentLoaded', () => {
  initQuill('quill-add', '');
});

// ─── Edit Modal ──────────────────────────────────────────────
// Event-Delegation statt inline onclick – löst Sonderzeichen-Probleme
document.addEventListener('click', e => {
  const btn = e.target.closest('.edit-btn');
  if (btn) {
    const item = JSON.parse(btn.dataset.item);
    openEditModal(item);
  }
});

function openEditModal(item) {
  const modal = document.getElementById('editModal');
  const body  = document.getElementById('editModalBody');
  // Remove any old quill instance
  delete quillInstances['quill-edit'];

  body.innerHTML = buildEditForm(item);
  modal.classList.add('open');

  // Init Quill for edit form
  setTimeout(() => {
    initQuill('quill-edit', item.description || '');
  }, 50);
}

function maybeCloseModal(e) {
  if (e.target === document.getElementById('editModal')) closeEditModal();
}
function closeEditModal() {
  document.getElementById('editModal').classList.remove('open');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });

function buildEditForm(item) {
  const isTextBlock = item.type === 'text_block';
  return `
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <input type="hidden" name="action" value="edit_item">
      <input type="hidden" name="item_id" value="${item.id}">

      <div class="form-group">
        <label>Typ</label>
        <select name="type" onchange="togglePriceLink(this)">
          <option value="text_block" ${isTextBlock ? 'selected' : ''}>Textblock (Kategorie/Freitext)</option>
          <option value="wish" ${!isTextBlock ? 'selected' : ''}>Wunsch</option>
        </select>
      </div>

      <div class="form-group">
        <label>Titel</label>
        <input type="text" name="title" value="${escHtml(item.title || '')}" placeholder="Titel">
      </div>

      <div class="form-group">
        <label>Beschreibung / Text</label>
        <div id="quill-edit"></div>
        <input type="hidden" name="description" data-quill-target="quill-edit">
      </div>

      <div id="wish-extras-edit" style="${isTextBlock ? 'display:none' : ''}">
        <div class="form-row">
          <div class="form-group">
            <label>Preis (optional)</label>
            <input type="number" name="price" step="0.01" min="0" value="${item.price || ''}" placeholder="0.00">
          </div>
          <div class="form-group">
            <label>Link (optional)</label>
            <input type="url" name="link" value="${escHtml(item.link || '')}" placeholder="https://…">
          </div>
        </div>
        <div class="form-group">
          <label>Bild ersetzen (optional)</label>
          ${item.image ? `<img src="<?= UPLOAD_URL ?>${escHtml(item.image)}" style="max-height:80px;border-radius:4px;display:block;margin-bottom:.4rem;">` : ''}
          <input type="file" name="image" accept="image/*" style="border:none;padding:0;font-size:.88rem;">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeEditModal()">Abbrechen</button>
        <button type="submit" class="btn btn-primary">Speichern</button>
      </div>
    </form>
  `;
}

function togglePriceLink(sel) {
  const extras = document.getElementById('wish-extras-edit') || document.getElementById('wish-extras-add');
  if (extras) extras.style.display = sel.value === 'text_block' ? 'none' : '';
}

function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;')
    .replace(/'/g,'&#39;');
}
</script>

<?php
function renderItemForm(string $mode): string {
    $csrf = csrf();
    return <<<HTML
    <form method="POST" enctype="multipart/form-data" id="form-{$mode}">
      <input type="hidden" name="csrf_token" value="{$csrf}">
      <input type="hidden" name="action" value="add_item">

      <div class="form-group">
        <label>Typ</label>
        <select name="type" onchange="
          document.getElementById('wish-extras-add').style.display = this.value === 'text_block' ? 'none' : ''
        ">
          <option value="wish">Wunsch</option>
          <option value="text_block">Textblock (Kategorie / Freitext)</option>
        </select>
      </div>

      <div class="form-group">
        <label>Titel</label>
        <input type="text" name="title" placeholder="z. B. „Reisekasse" oder „Für die Küche"">
      </div>

      <div class="form-group">
        <label>Beschreibung / Text (Rich Text)</label>
        <div id="quill-add"></div>
        <input type="hidden" name="description" data-quill-target="quill-add">
      </div>

      <div id="wish-extras-add">
        <div class="form-row">
          <div class="form-group">
            <label>Preis (optional)</label>
            <input type="number" name="price" step="0.01" min="0" placeholder="0.00">
          </div>
          <div class="form-group">
            <label>Link (optional)</label>
            <input type="url" name="link" placeholder="https://…">
          </div>
        </div>
        <div class="form-group">
          <label>Bild (optional)</label>
          <input type="file" name="image" accept="image/*" style="border:none;padding:0;font-size:.88rem;">
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Eintrag hinzufügen</button>
    </form>

    <script>
    // Attach submit handler for add form quill sync
    document.getElementById('form-add').addEventListener('submit', function() {
      const q = quillInstances['quill-add'];
      if (q) {
        document.querySelector('[data-quill-target="quill-add"]').value = q.root.innerHTML;
      }
    });
    </script>
HTML;
}
?>
</body>
</html>
