<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$saved   = false;
$errors  = [];

// ── Handle save ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {

    $pageTitle    = trim($_POST['page_title']    ?? '');
    $heroSubtitle = trim($_POST['hero_subtitle'] ?? '');
    $priceDisplay = trim($_POST['price_display'] ?? '');
    $priceNote    = trim($_POST['price_note']    ?? '');
    $promoEnabled = isset($_POST['promo_codes_enabled']) ? '1' : '0';
    $promoNote    = trim($_POST['promo_note']    ?? '');

    if (!$pageTitle)    $errors[] = 'Page title is required.';
    if (!$priceDisplay) $errors[] = 'Price is required.';
    if (!is_numeric($priceDisplay)) $errors[] = 'Price must be a number (e.g. 147).';

    // Build features array from POST
    $headings = $_POST['feature_heading'] ?? [];
    $bodies   = $_POST['feature_body']    ?? [];
    $features = [];
    foreach ($headings as $i => $h) {
        $h = trim($h);
        if ($h !== '') {
            $features[] = [
                'heading' => $h,
                'body'    => trim($bodies[$i] ?? ''),
            ];
        }
    }
    if (empty($features)) $errors[] = 'At least one feature item is required.';

    if (!$errors) {
        saveProductSetting('page_title',           $pageTitle);
        saveProductSetting('hero_subtitle',        $heroSubtitle);
        saveProductSetting('price_display',        $priceDisplay);
        saveProductSetting('price_note',           $priceNote);
        saveProductSetting('promo_codes_enabled',  $promoEnabled);
        saveProductSetting('promo_note',           $promoNote);
        saveProductSetting('features',             json_encode($features, JSON_UNESCAPED_UNICODE));
        $saved = true;
    }
}

// ── Load current values ───────────────────────────────────────
$pageTitle    = getProductSetting('page_title',    'The Deep Dive Report');
$heroSubtitle = getProductSetting('hero_subtitle', '');
$priceDisplay = getProductSetting('price_display', '147');
$priceNote    = getProductSetting('price_note',    'One-time purchase · Instant delivery · Saved to your account permanently');
$promoEnabled = getProductSetting('promo_codes_enabled', '1') === '1';
$promoNote    = getProductSetting('promo_note',    'Have a promo code? You can enter it on the next page.');
$features     = json_decode(getProductSetting('features', '[]'), true) ?: [];

// Ensure at least 7 rows for the form
while (count($features) < 7) {
    $features[] = ['heading' => '', 'body' => ''];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Product Page Settings — Admin</title>
  <link rel="stylesheet" href="../assets/css/app.css"/>
  <style>
    .settings-card {
      background: var(--white);
      border: 1px solid var(--line-light);
      border-radius: var(--radius-lg);
      padding: 32px;
      box-shadow: var(--shadow-sm);
      margin-bottom: 28px;
    }
    .settings-card h2 {
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: .04em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--line-light);
    }
    .feature-row {
      display: grid;
      grid-template-columns: 36px 1fr 2fr 36px;
      gap: 10px;
      align-items: start;
      padding: 10px 0;
      border-bottom: 1px solid var(--line-light);
    }
    .feature-row:last-child { border-bottom: none; }
    .row-num {
      width: 28px; height: 28px;
      background: var(--panel);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: .75rem; font-weight: 700; color: var(--muted);
      margin-top: 10px;
    }
    .btn-remove {
      background: none; border: none; cursor: pointer;
      color: var(--muted); font-size: 1.1rem; margin-top: 10px;
      transition: color .15s;
    }
    .btn-remove:hover { color: var(--error); }
    .add-feature-btn {
      background: var(--panel); border: 1.5px dashed var(--line);
      border-radius: var(--radius-sm); padding: 10px 20px;
      color: var(--cobalt); font-size: .875rem; font-weight: 600;
      cursor: pointer; width: 100%; margin-top: 12px;
      transition: all .15s;
    }
    .add-feature-btn:hover { background: var(--cobalt-soft); border-color: var(--cobalt); }
    .price-preview {
      display: inline-block;
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      font-weight: 700;
      color: var(--navy);
      padding: 4px 0;
    }
    .toggle-row {
      display: flex; align-items: center; gap: 14px;
      padding: 14px 0;
    }
    .toggle-switch {
      position: relative; width: 44px; height: 24px;
    }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider {
      position: absolute; inset: 0;
      background: var(--line); border-radius: 24px;
      cursor: pointer; transition: .2s;
    }
    .toggle-slider:before {
      content: ''; position: absolute;
      width: 18px; height: 18px; background: white;
      border-radius: 50%; left: 3px; top: 3px; transition: .2s;
    }
    input:checked + .toggle-slider { background: var(--cobalt); }
    input:checked + .toggle-slider:before { transform: translateX(20px); }
    .saved-banner {
      background: var(--success-bg); color: var(--success);
      border: 1px solid var(--success); border-radius: var(--radius-sm);
      padding: 12px 18px; margin-bottom: 24px; font-weight: 600;
    }
    .tip {
      font-size: .8125rem; color: var(--muted);
      background: var(--panel); border-radius: 6px;
      padding: 8px 12px; margin-top: 6px;
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '_nav.php'; ?>
  <main class="admin-main">

    <div class="admin-header">
      <h1>Product Page Settings</h1>
      <p style="color:var(--muted);font-size:.875rem">
        Changes here update the sales page instantly.
        Price changes must also be updated in Stripe — see the note below.
      </p>
    </div>

    <?php if ($saved): ?>
    <div class="saved-banner">✓ Settings saved successfully. The product page is now updated.</div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div class="flash flash--error" style="margin-bottom:20px">
      <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="settingsForm">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <!-- ── Page Content ─────────────────────────────────── -->
      <div class="settings-card">
        <h2>Page Content</h2>

        <div class="form-group">
          <label class="form-label">Page Title</label>
          <input class="form-input" type="text" name="page_title"
                 value="<?= e($pageTitle) ?>"
                 placeholder="The Deep Dive Report">
          <p class="tip">Shows as: "The [Thinking Style] [Page Title]" — e.g. "The Architect Deep Dive Report"</p>
        </div>

        <div class="form-group">
          <label class="form-label">Hero Subtitle</label>
          <textarea class="form-input" name="hero_subtitle" rows="3"
                    placeholder="This report goes past the label..."><?= e($heroSubtitle) ?></textarea>
          <p class="tip">The sentence under the title in the dark hero banner.</p>
        </div>
      </div>

      <!-- ── Features ─────────────────────────────────────── -->
      <div class="settings-card">
        <h2>Feature List — "What's Inside Your Report"</h2>
        <p style="font-size:.875rem;color:var(--ink-soft);margin-bottom:20px">
          Each item has a <strong>heading</strong> (bold, shown first) and a <strong>description</strong> (the detail after the dash).
          Use <code>[PRIMARY]</code> and <code>[SECONDARY]</code> as placeholders — they will be replaced with the user's thinking style automatically.
        </p>

        <div id="featuresContainer">
          <?php foreach ($features as $i => $f): ?>
          <div class="feature-row" data-row="<?= $i ?>">
            <div class="row-num"><?= $i + 1 ?></div>
            <div>
              <input class="form-input" type="text" name="feature_heading[]"
                     value="<?= e($f['heading']) ?>" placeholder="Heading (bold)">
            </div>
            <div>
              <input class="form-input" type="text" name="feature_body[]"
                     value="<?= e($f['body']) ?>" placeholder="Description (optional)">
            </div>
            <button type="button" class="btn-remove" onclick="removeRow(this)" title="Remove">✕</button>
          </div>
          <?php endforeach; ?>
        </div>

        <button type="button" class="add-feature-btn" onclick="addRow()">
          + Add another feature
        </button>
      </div>

      <!-- ── Pricing ───────────────────────────────────────── -->
      <div class="settings-card">
        <h2>Pricing</h2>

        <div style="display:grid;grid-template-columns:200px 1fr;gap:24px;align-items:start">
          <div class="form-group" style="margin:0">
            <label class="form-label">Price (numbers only)</label>
            <input class="form-input" type="number" name="price_display" id="priceInput"
                   value="<?= e($priceDisplay) ?>" min="1" step="1"
                   oninput="document.getElementById('pricePreview').textContent='$'+this.value">
          </div>
          <div style="padding-top:28px">
            <div class="price-preview" id="pricePreview">$<?= e($priceDisplay) ?></div>
            <p style="font-size:.8125rem;color:var(--muted);margin-top:4px">Preview of how it looks on the page</p>
          </div>
        </div>

        <div class="form-group" style="margin-top:20px">
          <label class="form-label">Price Description</label>
          <input class="form-input" type="text" name="price_note"
                 value="<?= e($priceNote) ?>"
                 placeholder="One-time purchase · Instant delivery · Saved to your account permanently">
        </div>

        <div style="background:var(--warning-bg);border-radius:var(--radius-sm);padding:16px;margin-top:8px;border-left:3px solid #f59e0b">
          <p style="font-size:.875rem;color:var(--amber,#92400e);margin:0;font-weight:600">
            ⚠️ Important: Also update the price in Stripe
          </p>
          <p style="font-size:.8125rem;color:var(--amber,#92400e);margin:6px 0 0">
            Changing the price here updates what users see on this page, but the actual charge is set in Stripe.
            To change what Stripe charges: go to your Stripe Dashboard → Products → find the report →
            add a new price at the new amount → copy the new Price ID → give it to your developer to update in the server config.
            The old price ID will stop working for new checkouts once the config is updated.
          </p>
        </div>
      </div>

      <!-- ── Promo Codes ───────────────────────────────────── -->
      <div class="settings-card">
        <h2>Promo Codes</h2>

        <div class="toggle-row">
          <label class="toggle-switch">
            <input type="checkbox" name="promo_codes_enabled" id="promoToggle"
                   <?= $promoEnabled ? 'checked' : '' ?>>
            <span class="toggle-slider"></span>
          </label>
          <div>
            <div style="font-weight:600;color:var(--navy);font-size:.9375rem">Enable promo codes at checkout</div>
            <div style="font-size:.8125rem;color:var(--muted)">
              When on, a promo code field appears on the Stripe checkout page.
              You create and manage the actual codes in your Stripe Dashboard.
            </div>
          </div>
        </div>

        <div class="form-group" id="promoNoteGroup" style="<?= $promoEnabled ? '' : 'display:none' ?>">
          <label class="form-label">Promo Code Notice (shown on the product page)</label>
          <input class="form-input" type="text" name="promo_note"
                 value="<?= e($promoNote) ?>"
                 placeholder="Have a promo code? You can enter it on the next page.">
          <p class="tip">This small line appears under the Buy button to let users know a promo code field is available.</p>
        </div>

        <div style="background:var(--cobalt-soft);border-radius:var(--radius-sm);padding:16px;margin-top:12px">
          <p style="font-size:.875rem;color:var(--cobalt);margin:0;font-weight:600">How to create a promo code in Stripe</p>
          <p style="font-size:.8125rem;color:var(--cobalt);margin:6px 0 0;line-height:1.6">
            1. Go to dashboard.stripe.com<br>
            2. Click <strong>Product catalogue</strong> → <strong>Coupons</strong><br>
            3. Click <strong>Create coupon</strong><br>
            4. Set the discount: percentage (e.g. 20% off) or fixed amount (e.g. $30 off)<br>
            5. Tick <strong>Use customer-facing coupon codes</strong> and type the code (e.g. LAUNCH20)<br>
            6. Set an expiry date and usage limit if you want<br>
            7. Click <strong>Create coupon</strong><br><br>
            That code will now work at checkout when promo codes are enabled above.
            You can deactivate any code at any time from the Coupons page.
          </p>
        </div>
      </div>

      <!-- ── Save ──────────────────────────────────────────── -->
      <div style="display:flex;gap:14px;align-items:center;padding-bottom:40px">
        <button type="submit" class="btn btn--primary" style="padding:13px 36px">
          Save all changes
        </button>
        <a href="<?= SITE_URL ?>/product.php" target="_blank"
           class="btn btn--secondary">
          Preview product page ↗
        </a>
      </div>

    </form>

  </main>
</div>

<script>
// Toggle promo note field
document.getElementById('promoToggle').addEventListener('change', function() {
  document.getElementById('promoNoteGroup').style.display = this.checked ? '' : 'none';
});

// Remove a feature row
function removeRow(btn) {
  const row = btn.closest('.feature-row');
  if (document.querySelectorAll('.feature-row').length <= 1) {
    alert('You need at least one feature item.');
    return;
  }
  row.remove();
  renumberRows();
}

// Add a new blank feature row
function addRow() {
  const container = document.getElementById('featuresContainer');
  const count     = container.querySelectorAll('.feature-row').length;
  const div       = document.createElement('div');
  div.className   = 'feature-row';
  div.innerHTML   = `
    <div class="row-num">${count + 1}</div>
    <div><input class="form-input" type="text" name="feature_heading[]" placeholder="Heading (bold)"></div>
    <div><input class="form-input" type="text" name="feature_body[]" placeholder="Description (optional)"></div>
    <button type="button" class="btn-remove" onclick="removeRow(this)" title="Remove">✕</button>
  `;
  container.appendChild(div);
}

// Keep row numbers accurate after removal
function renumberRows() {
  document.querySelectorAll('.feature-row').forEach((row, i) => {
    const num = row.querySelector('.row-num');
    if (num) num.textContent = i + 1;
  });
}
</script>
</body>
</html>
