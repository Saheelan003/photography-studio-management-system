<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
require_once __DIR__ . '/../../includes/validation.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT i.*, c.name AS customer_name, p.name AS package_name
    FROM invoices i
    JOIN bookings b ON b.id = i.booking_id
    JOIN customers c ON c.id = b.customer_id
    JOIN packages p ON p.id = b.package_id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) { die('Invoice not found.'); }

$statuses = ['unpaid', 'partial', 'paid'];

// AJAX handler - the card-preview page below calls this via fetch()
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $status = $_POST['payment_status'] ?? '';
    $cvv    = $_POST['cvv'] ?? '';   // no trim: spaces are NOT allowed
    if (!is_digits_only($cvv, 3, 4)) {
        echo json_encode(['success' => false, 'error' => 'Please enter a valid CVV (numbers 0-9 only, 3 or 4 digits) to update the payment status.']);
        exit;
    }
    if (!in_array($status, $statuses)) {
        echo json_encode(['success' => false, 'error' => 'Invalid status']);
        exit;
    }
    // NOTE: the CVV is only checked for presence/format. It is never saved or logged.
    $stmt = $pdo->prepare("UPDATE invoices SET payment_status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    echo json_encode(['success' => true]);
    exit;
}

// Non-JS fallback (normal form post, no fetch)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['payment_status'] ?? '';
    $cvv    = $_POST['cvv'] ?? '';   // no trim: spaces are NOT allowed
    if (!is_digits_only($cvv, 3, 4)) {
        $cvv_error = 'Please enter a valid CVV (numbers 0-9 only, 3 or 4 digits) to update the payment status.';
    } elseif (in_array($status, $statuses)) {
        $stmt = $pdo->prepare("UPDATE invoices SET payment_status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        header('Location: index.php?msg=' . urlencode('Payment status updated.'));
        exit;
    }
}

$page_title = 'Update Payment Status';
$active = 'billing';
$nav_depth = 2;
require __DIR__ . '/../../includes/header.php';
?>

<h1>Update Payment Status</h1>

<div class="checkout-wrap">

  <!-- ============ LEFT: Card preview ============ -->
  <div class="cc-card">
    <div class="cc-top">
      <div class="cc-chip"></div>
      <div class="cc-brand">PLATINUM</div>
    </div>
    <div class="cc-number" id="ccNumber">4535 3453 4534 5435</div>
    <div class="cc-bottom">
      <div>
        <div class="cc-label">Card Holder</div>
        <div class="cc-value" id="ccName"><?= htmlspecialchars($invoice['customer_name']) ?></div>
      </div>
      <div>
        <div class="cc-label">Expires</div>
        <div class="cc-value" id="ccExpiry">12/28</div>
      </div>
      <div class="cc-visa">VISA</div>
    </div>
  </div>

  <div class="cc-badges">
    <span class="cc-badge">&#128274; 256-Bit SSL Encrypted</span>
    <span class="cc-badge">&#9989; PCI-DSS Compliant</span>
  </div>

  <!-- ============ RIGHT: Form / steps ============ -->
  <div class="checkout-panel">

    <!-- STEP: form -->
    <div id="stepForm" class="checkout-step">
      <p style="margin-bottom:16px;">
        <b>Invoice:</b> <?= htmlspecialchars($invoice['invoice_number']) ?> &nbsp;|&nbsp;
        <b>Customer:</b> <?= htmlspecialchars($invoice['customer_name']) ?> &nbsp;|&nbsp;
        <b>Total:</b> LKR <?= number_format($invoice['total'], 2) ?>
      </p>

      <form id="payForm" method="post" novalidate>
        <label>Cardholder Name</label>
        <input type="text" id="inputName" value="<?= htmlspecialchars($invoice['customer_name']) ?>" placeholder="Name on card">

        <label>Card Number</label>
        <input type="text" id="inputNumber" maxlength="19" value="4535 3453 4534 5435" placeholder="0000 0000 0000 0000">

        <div class="form-grid">
          <div>
            <label>Expiry</label>
            <input type="text" id="inputExpiry" maxlength="5" value="12/28" placeholder="MM/YY">
          </div>
          <div>
            <label>CVV</label>
            <input type="password" id="inputCvv" name="cvv" maxlength="4" inputmode="numeric" pattern="[0-9]{3,4}" title="Numbers 0-9 only, 3 or 4 digits" autocomplete="off" placeholder="•••" required>
            <div id="cvvError" class="field-error" style="<?= empty($cvv_error) ? 'display:none;' : '' ?>"><?= htmlspecialchars($cvv_error ?? 'CVV is required (3 or 4 digits).') ?></div>
          </div>
        </div>

        <label>Payment Status</label>
        <select name="payment_status" id="inputStatus" required>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= $s ?>" <?= $s === $invoice['payment_status'] ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">Update Payment Status</button>
        <a href="index.php" class="btn btn-secondary" style="width:100%;text-align:center;margin-top:10px;display:block;">Cancel</a>
      </form>
    </div>

    <!-- STEP: processing -->
    <div id="stepProcessing" class="checkout-step" style="display:none;text-align:center;padding:60px 20px;">
      <div class="spinner"></div>
      <p style="margin-top:20px;font-weight:600;color:#444;">Updating payment status&hellip;</p>
    </div>

    <!-- STEP: success -->
    <div id="stepSuccess" class="checkout-step" style="display:none;text-align:center;padding:50px 20px;">
      <div class="success-check">&#10003;</div>
      <p style="margin-top:16px;font-weight:700;font-size:1.1rem;color:#1a7f37;">Payment status updated</p>
      <p style="color:#888;font-size:0.85rem;margin-top:4px;">Redirecting back to invoices&hellip;</p>
    </div>

  </div>
</div>

<style>
.checkout-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 36px;
  align-items: flex-start;
  max-width: 900px;
}

/* ---- Credit card ---- */
.cc-card {
  width: 340px;
  height: 200px;
  border-radius: 18px;
  padding: 22px 24px;
  background: linear-gradient(135deg, #0b1d51 0%, #1a3fa0 55%, #1a73e8 100%);
  box-shadow: 0 20px 40px rgba(26,63,160,0.35);
  color: white;
  position: relative;
  font-family: "Roboto Flex", sans-serif;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.cc-top { display: flex; justify-content: space-between; align-items: flex-start; }
.cc-chip {
  width: 42px; height: 30px;
  border-radius: 6px;
  background: linear-gradient(135deg, #f5d98b, #e8ab1a);
}
.cc-brand { font-size: 0.8rem; letter-spacing: 3px; font-weight: 700; opacity: 0.9; }
.cc-number {
  font-size: 1.35rem;
  letter-spacing: 3px;
  font-family: "Courier New", monospace;
  font-weight: 600;
  margin: 10px 0;
}
.cc-bottom { display: flex; justify-content: space-between; align-items: flex-end; }
.cc-label { font-size: 0.6rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.7; margin-bottom: 3px; }
.cc-value { font-size: 0.92rem; font-weight: 600; }
.cc-visa { font-size: 1.4rem; font-style: italic; font-weight: 800; letter-spacing: 1px; }

.cc-badges { display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap; width: 340px; }
.cc-badge {
  background: #eef3ff;
  color: #1a4fa0;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 20px;
}

/* ---- Right panel ---- */
.checkout-panel {
  flex: 1;
  min-width: 300px;
  background: #f5f5fa;
  border-radius: 20px;
  padding: 26px;
  box-shadow: -10px -10px 30px 0 #fff, 10px 10px 30px 0 #1d0dca17;
}
.checkout-step { animation: fadeIn 300ms ease; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

.spinner {
  width: 46px; height: 46px;
  margin: 0 auto;
  border: 4px solid #dbe6fb;
  border-top-color: #1a73e8;
  border-radius: 50%;
  animation: spin 800ms linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.success-check {
  width: 64px; height: 64px;
  margin: 0 auto;
  border-radius: 50%;
  background: #e3f9e5;
  color: #1a7f37;
  font-size: 2rem;
  display: flex; align-items: center; justify-content: center;
  animation: pop 350ms ease;
}
@keyframes pop { from { transform: scale(0.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.field-error { color: #d62828; font-size: 0.78rem; margin-top: 4px; font-weight: 600; }
input.input-invalid { border-color: #d62828 !important; outline-color: #d62828; }
</style>

<script>
(function () {
  const nameInput = document.getElementById('inputName');
  const numberInput = document.getElementById('inputNumber');
  const expiryInput = document.getElementById('inputExpiry');

  const ccName = document.getElementById('ccName');
  const ccNumber = document.getElementById('ccNumber');
  const ccExpiry = document.getElementById('ccExpiry');

  nameInput.addEventListener('input', () => {
    ccName.textContent = nameInput.value || 'Card Holder';
  });

  numberInput.addEventListener('input', () => {
    let digits = numberInput.value.replace(/\D/g, '').slice(0, 16);
    let formatted = digits.replace(/(.{4})/g, '$1 ').trim();
    numberInput.value = formatted;
    ccNumber.textContent = formatted || '•••• •••• •••• ••••';
  });

  expiryInput.addEventListener('input', () => {
    let v = expiryInput.value.replace(/\D/g, '').slice(0, 4);
    if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
    expiryInput.value = v;
    ccExpiry.textContent = v || 'MM/YY';
  });

  const cvvInput = document.getElementById('inputCvv');
  const cvvError = document.getElementById('cvvError');
  cvvInput.addEventListener('input', () => {
    cvvInput.value = cvvInput.value.replace(/\D/g, '').slice(0, 4);
    if (/^\d{3,4}$/.test(cvvInput.value)) {
      cvvError.style.display = 'none';
      cvvInput.classList.remove('input-invalid');
    }
  });

  const form = document.getElementById('payForm');
  const stepForm = document.getElementById('stepForm');
  const stepProcessing = document.getElementById('stepProcessing');
  const stepSuccess = document.getElementById('stepSuccess');

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    // CVV is mandatory - no CVV, no status update
    if (!/^\d{3,4}$/.test(cvvInput.value)) {
      cvvError.textContent = 'CVV is required (3 or 4 digits) to update the payment status.';
      cvvError.style.display = 'block';
      cvvInput.classList.add('input-invalid');
      cvvInput.focus();
      return;
    }

    stepForm.style.display = 'none';
    stepProcessing.style.display = 'block';

    const status = document.getElementById('inputStatus').value;
    const body = new URLSearchParams();
    body.set('payment_status', status);
    body.set('cvv', cvvInput.value);
    body.set('ajax', '1');

    fetch(window.location.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    })
      .then(res => res.json())
      .then(data => {
        setTimeout(() => {
          stepProcessing.style.display = 'none';
          if (data.success) {
            stepSuccess.style.display = 'block';
            setTimeout(() => { window.location.href = 'index.php?msg=Payment status updated.'; }, 1400);
          } else {
            stepForm.style.display = 'block';
            alert(data.error || 'Something went wrong. Please try again.');
          }
        }, 1000);
      })
      .catch(() => {
        stepProcessing.style.display = 'none';
        stepForm.style.display = 'block';
        alert('Network error. Please try again.');
      });
  });
})();
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
