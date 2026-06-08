<?php
require_once __DIR__ . '/config.php';
startSession();

$db = getDB();
$settings = [];
foreach ($db->query('SELECT `key`, `value` FROM settings') as $row) {
    $settings[$row['key']] = $row['value'];
}

$coupleNames  = $settings['couple_names']  ?? 'Wir zwei';
$pageTitle    = $settings['page_title']    ?? 'Unsere Wunschliste';
$introText    = $settings['intro_text']    ?? '';
$headerImage  = $settings['header_image'] ?? '';
$weddingDate  = $settings['wedding_date'] ?? '';

$items = $db->query('SELECT * FROM items ORDER BY sort_order ASC, id ASC')->fetchAll();

$flash = getFlash();

// Farbdesign aus Datenbank laden
$colorAccent  = $settings['color_accent']  ?? '#b8965a';
$colorBg      = $settings['color_bg']      ?? '#faf7f2';
$colorWarm    = $settings['color_warm']    ?? '#f0e8da';
$colorDark    = $settings['color_dark']    ?? '#2c2316';
$colorReserved= $settings['color_reserved']?? '#5a7c5f';

// Hilfsfunktion: hex → r,g,b für rgba()-Nutzung
function hexToRgb(string $hex): string {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    return hexdec(substr($hex,0,2)) . ',' . hexdec(substr($hex,2,2)) . ',' . hexdec(substr($hex,4,2));
}
$accentRgb   = hexToRgb($colorAccent);
$darkRgb     = hexToRgb($colorDark);
$reservedRgb = hexToRgb($colorReserved);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?> – <?= h($coupleNames) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --cream:      <?= h($colorBg) ?>;
    --warm:       <?= h($colorWarm) ?>;
    --gold:       <?= h($colorAccent) ?>;
    --gold-lt:    color-mix(in srgb, <?= h($colorAccent) ?> 60%, white);
    --dark:       <?= h($colorDark) ?>;
    --mid:        color-mix(in srgb, <?= h($colorDark) ?> 55%, white);
    --light:      color-mix(in srgb, <?= h($colorDark) ?> 35%, white);
    --border:     color-mix(in srgb, <?= h($colorWarm) ?> 70%, <?= h($colorAccent) ?>);
    --green:      <?= h($colorReserved) ?>;
    --green-lt:   color-mix(in srgb, <?= h($colorReserved) ?> 12%, white);
    --accent-rgb: <?= $accentRgb ?>;
    --dark-rgb:   <?= $darkRgb ?>;
    --reserved-rgb: <?= $reservedRgb ?>;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    background: var(--cream);
    color: var(--dark);
    font-family: 'Jost', sans-serif;
    font-weight: 300;
    min-height: 100vh;
  }

  /* ─── Header ─────────────────────────────────────────── */
  .site-header {
    position: relative;
    text-align: center;
    overflow: hidden;
  }

  .header-photo {
    width: 100%;
    max-height: 480px;
    object-fit: cover;
    display: block;
    filter: brightness(.88) sepia(.1);
  }

  .header-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, transparent 50%, rgba(44,35,22,.55));
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    padding-bottom: 2.5rem;
  }

  .header-no-photo {
    background: linear-gradient(135deg, #2c2316 0%, #5a3e28 60%, #b8965a 100%);
    padding: 4rem 2rem 3rem;
  }

  .couple-name {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(2.8rem, 7vw, 5.5rem);
    font-weight: 300;
    color: #fff;
    letter-spacing: .04em;
    line-height: 1.1;
    text-shadow: 0 2px 20px rgba(0,0,0,.4);
  }

  .wedding-date {
    color: var(--gold-lt);
    font-size: .95rem;
    letter-spacing: .2em;
    text-transform: uppercase;
    margin-top: .6rem;
  }

  /* ─── Intro ───────────────────────────────────────────── */
  .intro-wrap {
    max-width: 680px;
    margin: 3rem auto 0;
    padding: 0 1.5rem;
    text-align: center;
  }

  .intro-wrap h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(1.6rem, 4vw, 2.4rem);
    font-weight: 400;
    color: var(--gold);
    margin-bottom: 1rem;
  }

  .intro-wrap p {
    color: var(--mid);
    line-height: 1.75;
    font-size: 1rem;
  }

  /* ─── Ornament ────────────────────────────────────────── */
  .ornament {
    display: flex;
    align-items: center;
    gap: 1rem;
    max-width: 400px;
    margin: 2rem auto;
  }
  .ornament::before, .ornament::after {
    content: '';
    flex: 1;
    height: 1px;
    background: linear-gradient(to right, transparent, var(--gold));
  }
  .ornament::after { background: linear-gradient(to left, transparent, var(--gold)); }
  .ornament-diamond {
    width: 8px; height: 8px;
    background: var(--gold);
    transform: rotate(45deg);
    flex-shrink: 0;
  }

  /* ─── Flash ───────────────────────────────────────────── */
  .flash {
    max-width: 800px;
    margin: 1rem auto;
    padding: .9rem 1.4rem;
    border-radius: 6px;
    font-size: .92rem;
  }
  .flash.success { background: var(--green-lt); color: var(--green); border: 1px solid #b5d1b8; }
  .flash.error   { background: #fdecea; color: #b33; border: 1px solid #f3b3b0; }

  /* ─── List ────────────────────────────────────────────── */
  .list-wrap {
    max-width: 860px;
    margin: 0 auto;
    padding: 0 1.5rem 5rem;
  }

  /* Text block (Kategorie / Freitext) */
  .text-block {
    margin: 2.8rem 0 1.5rem;
    padding: 2rem 2rem 1.5rem;
    border-left: 3px solid var(--gold);
    background: var(--warm);
    border-radius: 0 8px 8px 0;
  }
  .text-block h2 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.6rem;
    font-weight: 400;
    color: var(--dark);
    margin-bottom: .6rem;
  }
  .text-block .tb-body {
    color: var(--mid);
    line-height: 1.7;
    font-size: .97rem;
  }
  .text-block .tb-body p { margin-bottom: .5rem; }
  .text-block .tb-body strong { color: var(--dark); font-weight: 500; }
  .text-block .tb-body em { font-style: italic; }
  .text-block .tb-body h1, .text-block .tb-body h2, .text-block .tb-body h3 {
    font-family: 'Cormorant Garamond', serif;
    font-weight: 400;
    color: var(--dark);
    margin: .5rem 0 .3rem;
  }

  /* Wish card */
  .wish-card {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    display: flex;
    gap: 1.4rem;
    align-items: flex-start;
    transition: box-shadow .2s;
    position: relative;
    overflow: hidden;
  }
  .wish-card:not(.reserved):hover {
    box-shadow: 0 4px 20px rgba(var(--accent-rgb),.15);
  }
  .wish-card.reserved {
    background: color-mix(in srgb, var(--green) 8%, white);
    border-color: color-mix(in srgb, var(--green) 30%, white);
  }
  /* Farbiger Streifen links bei reservierten Karten */
  .wish-card.reserved::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 4px; height: 100%;
    background: var(--green);
  }
  /* Bild gedimmt bei vergeben */
  .wish-card.reserved .wish-img,
  .wish-card.reserved .wish-img-placeholder {
    opacity: .4;
    filter: grayscale(.5);
  }
  /* Titel durchgestrichen bei vergeben */
  .wish-card.reserved .wish-title {
    text-decoration: line-through;
    opacity: .6;
  }

  .wish-img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
  }
  .wish-img-placeholder {
    width: 100px; height: 100px;
    background: var(--warm);
    border-radius: 6px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: var(--border);
  }

  .wish-content { flex: 1; min-width: 0; }

  .wish-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.25rem;
    font-weight: 400;
    color: var(--dark);
    margin-bottom: .3rem;
  }

  .wish-desc {
    font-size: .9rem;
    color: var(--light);
    line-height: 1.55;
    margin-bottom: .6rem;
  }
  .wish-desc p { margin-bottom: .3rem; }

  .wish-meta {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
  }

  .wish-price {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.1rem;
    color: var(--gold);
    font-weight: 600;
  }

  .wish-link {
    font-size: .82rem;
    color: var(--gold);
    text-decoration: none;
    border-bottom: 1px dotted var(--gold-lt);
    transition: color .2s;
  }
  .wish-link:hover { color: var(--dark); }

  /* Reserved badge */
  .reserved-badge {
    margin-top: .7rem;
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    background: var(--green);
    color: #fff;
    font-size: .78rem;
    padding: .3rem .9rem;
    border-radius: 999px;
    letter-spacing: .07em;
    text-transform: uppercase;
    font-weight: 500;
    box-shadow: 0 2px 8px rgba(var(--reserved-rgb),.25);
  }

  /* Reserve button */
  .btn-reserve {
    margin-top: .8rem;
    display: inline-block;
    padding: .55rem 1.4rem;
    background: transparent;
    border: 1.5px solid var(--gold);
    color: var(--gold);
    font-family: 'Jost', sans-serif;
    font-size: .85rem;
    letter-spacing: .1em;
    text-transform: uppercase;
    cursor: pointer;
    border-radius: 4px;
    transition: background .2s, color .2s;
  }
  .btn-reserve:hover { background: var(--gold); color: #fff; }

  /* Modal */
  .modal-backdrop {
    position: fixed; inset: 0;
    background: rgba(44,35,22,.5);
    display: none;
    align-items: center; justify-content: center;
    z-index: 100; padding: 1rem;
    opacity: 0; transition: opacity .25s;
  }
  .modal-backdrop.open {
    display: flex;
    opacity: 1;
    pointer-events: all;
  }

  .modal {
    background: var(--cream);
    border-radius: 12px;
    max-width: 460px;
    width: 100%;
    padding: 2.5rem 2rem;
    text-align: center;
    transform: translateY(20px);
    transition: transform .25s;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
  }
  .modal-backdrop.open .modal { transform: none; }

  .modal h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.8rem;
    font-weight: 400;
    color: var(--dark);
    margin-bottom: .5rem;
  }
  .modal p { color: var(--mid); font-size: .95rem; margin-bottom: 1.4rem; line-height: 1.6; }

  .modal input[type=text] {
    width: 100%;
    padding: .8rem 1rem;
    border: 1.5px solid var(--border);
    border-radius: 6px;
    font-family: 'Jost', sans-serif;
    font-size: 1rem;
    background: #fff;
    color: var(--dark);
    outline: none;
    margin-bottom: 1rem;
    transition: border-color .2s;
  }
  .modal input[type=text]:focus { border-color: var(--gold); }

  .modal-btns { display: flex; gap: .8rem; }
  .btn-confirm {
    flex: 1; padding: .8rem;
    background: var(--gold); color: #fff;
    border: none; border-radius: 6px;
    font-family: 'Jost', sans-serif;
    font-size: .95rem; cursor: pointer;
    transition: background .2s;
  }
  .btn-confirm:hover { background: var(--mid); }
  .btn-cancel {
    flex: 1; padding: .8rem;
    background: transparent; color: var(--mid);
    border: 1.5px solid var(--border); border-radius: 6px;
    font-family: 'Jost', sans-serif;
    font-size: .95rem; cursor: pointer;
  }

  /* Admin link */
  .admin-hint {
    text-align: center;
    padding: 2rem;
    font-size: .78rem;
    color: var(--border);
  }
  .admin-hint a { color: var(--border); text-decoration: none; }
  .admin-hint a:hover { color: var(--light); }

  @media (max-width: 560px) {
    .wish-card { flex-direction: column; }
    .wish-img, .wish-img-placeholder { width: 100%; height: 180px; }
  }
</style>
</head>
<body>

<!-- ─── Header ──────────────────────────────────────────── -->
<header class="site-header">
  <?php if ($headerImage): ?>
    <img src="<?= h(UPLOAD_URL . $headerImage) ?>" alt="<?= h($coupleNames) ?>" class="header-photo">
    <div class="header-overlay">
      <div class="couple-name"><?= h($coupleNames) ?></div>
      <?php if ($weddingDate): ?>
        <div class="wedding-date"><?= h($weddingDate) ?></div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="header-no-photo">
      <div class="couple-name"><?= h($coupleNames) ?></div>
      <?php if ($weddingDate): ?>
        <div class="wedding-date"><?= h($weddingDate) ?></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</header>

<!-- ─── Intro ────────────────────────────────────────────── -->
<div class="intro-wrap">
  <h1><?= h($pageTitle) ?></h1>
  <?php if ($introText): ?>
    <p><?= nl2br(h($introText)) ?></p>
  <?php endif; ?>
</div>

<div class="ornament"><div class="ornament-diamond"></div></div>

<!-- ─── Flash ────────────────────────────────────────────── -->
<?php if ($flash): ?>
  <div class="flash <?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
<?php endif; ?>

<!-- ─── Wunschliste ──────────────────────────────────────── -->
<div class="list-wrap">
  <?php foreach ($items as $item): ?>
    <?php if ($item['type'] === 'text_block'): ?>
      <!-- Freitextblock -->
      <div class="text-block">
        <?php if ($item['title']): ?>
          <h2><?= h($item['title']) ?></h2>
        <?php endif; ?>
        <?php if ($item['description']): ?>
          <div class="tb-body"><?= $item['description'] /* Rich Text HTML – bereits gefiltert beim Speichern */ ?></div>
        <?php endif; ?>
      </div>

    <?php else: ?>
      <!-- Wunsch-Karte -->
      <div class="wish-card <?= $item['reserved_by'] ? 'reserved' : '' ?>" id="wish-<?= $item['id'] ?>">
        <?php if ($item['image']): ?>
          <img src="<?= h(UPLOAD_URL . $item['image']) ?>" alt="" class="wish-img">
        <?php else: ?>
          <div class="wish-img-placeholder">♡</div>
        <?php endif; ?>

        <div class="wish-content">
          <div class="wish-title"><?= h($item['title'] ?? '') ?></div>

          <?php if ($item['description']): ?>
            <div class="wish-desc"><?= $item['description'] ?></div>
          <?php endif; ?>

          <div class="wish-meta">
            <?php if ($item['price']): ?>
              <span class="wish-price">€ <?= number_format((float)$item['price'], 2, ',', '.') ?></span>
            <?php endif; ?>
            <?php if ($item['link']): ?>
              <a href="<?= h($item['link']) ?>" class="wish-link" target="_blank" rel="noopener">→ Mehr Info</a>
            <?php endif; ?>
          </div>

          <?php if ($item['reserved_by']): ?>
            <div class="reserved-badge">✓ wird geschenkt</div>
          <?php else: ?>
            <button class="btn-reserve" onclick="openModal(<?= $item['id'] ?>)">
              Das schenke ich 🎁
            </button>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

<!-- ─── Modal ────────────────────────────────────────────── -->
<div class="modal-backdrop" id="modal" onclick="closeModal(event)">
  <div class="modal" role="dialog" aria-modal="true">
    <h3>Schön, dass du das schenkst!</h3>
    <p>Damit wir den Wunsch für andere als reserviert markieren können, kannst du deinen Namen hinterlassen – ganz freiwillig.</p>
    <form method="POST" action="reserve.php">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <input type="hidden" name="item_id" id="modal-item-id">
      <input type="text" name="name" id="modal-name" placeholder="Dein Name (optional)" maxlength="100" autocomplete="name">
      <div class="modal-btns">
        <button type="button" class="btn-cancel" onclick="closeModalDirect()">Abbrechen</button>
        <button type="submit" class="btn-confirm">Reservieren ✓</button>
      </div>
    </form>
  </div>
</div>

<div class="admin-hint">
  <a href="login.php">Admin</a>
</div>

<script>
const modalEl = document.getElementById('modal');

function openModal(id) {
  document.getElementById('modal-item-id').value = id;
  modalEl.style.display = 'flex';
  // Kleines Timeout damit der Browser das display:flex registriert bevor opacity animiert
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      modalEl.classList.add('open');
      document.getElementById('modal-name').focus();
    });
  });
}

function closeModal(e) {
  if (e && e.target !== modalEl) return;
  modalEl.classList.remove('open');
  // Warte auf Ende der opacity-Transition, dann display:none
  modalEl.addEventListener('transitionend', () => {
    if (!modalEl.classList.contains('open')) modalEl.style.display = 'none';
  }, { once: true });
}

function closeModalDirect() {
  modalEl.classList.remove('open');
  modalEl.addEventListener('transitionend', () => {
    if (!modalEl.classList.contains('open')) modalEl.style.display = 'none';
  }, { once: true });
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModalDirect(); });
</script>

</body>
</html>
