<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
include("../Assets/Includes/PaymentSchema.php");
$uid = require_user();
ensure_payment_schema($Con);

$err = "";
$msg = "";

function parse_id_list(string $raw): array
{
    $parts = explode(',', $raw);
    $ids = [];
    foreach ($parts as $p) {
        $v = (int)trim($p);
        if ($v > 0) {
            $ids[$v] = $v;
        }
    }
    return array_values($ids);
}

function fetch_user_bookings(mysqli $con, int $uid, array $ids, ?int $statusFilter = null): array
{
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT b.booking_id, b.booking_date, b.booking_todate, b.booking_amount, b.booking_status, b.payment_id,
                   t.train_name, t.train_number,
                   s1.station_name AS from_name, s2.station_name AS to_name,
                   st.seat_number, bg.boggy_number, c.compartment_name,
                   u.user_name, u.user_email, u.user_contact
            FROM tbl_booking b
            INNER JOIN tbl_user u ON u.user_id = b.user_id
            LEFT JOIN tbl_trainstation ts ON ts.trainstation_id = b.trainstation_id
            LEFT JOIN tbl_train t ON t.train_id = ts.train_id
            LEFT JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
            LEFT JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
            LEFT JOIN tbl_seat st ON st.seat_id = b.seat_id
            LEFT JOIN tbl_traincompartment tc ON tc.traincompartment_id = st.traincompartment_id
            LEFT JOIN tbl_boggy bg ON bg.boggy_id = tc.boggy_id
            LEFT JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
            WHERE b.user_id = ? AND b.booking_id IN ($placeholders)";
    if ($statusFilter !== null) {
        $sql .= " AND b.booking_status = " . (int)$statusFilter;
    }
    $sql .= " ORDER BY b.booking_id ASC";

    $types = "i" . str_repeat("i", count($ids));
    $params = array_merge([$uid], $ids);
    $stmt = $con->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();
    return $rows;
}

// Cancel pending booking(s) and release seats
if (isset($_GET['cancel_bids'])) {
    $cancelIds = parse_id_list((string)$_GET['cancel_bids']);
    if (!empty($cancelIds)) {
        $ph = implode(',', array_fill(0, count($cancelIds), '?'));
        $sqlCan = "UPDATE tbl_booking SET booking_status = 2 WHERE user_id = ? AND booking_status = 0 AND booking_id IN ($ph)";
        $stmtCan = $Con->prepare($sqlCan);
        $types = "i" . str_repeat("i", count($cancelIds));
        $params = array_merge([$uid], $cancelIds);
        $stmtCan->bind_param($types, ...$params);
        $stmtCan->execute();
        $stmtCan->close();
    }
    redirect_to("Booking.php?cancelled=1");
}

$bidsRaw = (string)($_POST['txt_bids'] ?? ($_GET['bids'] ?? ''));
$bids = parse_id_list($bidsRaw);

// Handle payment submission
if (isset($_POST['btn_pay'])) {
    $method = trim($_POST['payment_method'] ?? 'Card');
    $methodDetail = '';

    if (empty($bids)) {
        $err = "No pending bookings found to pay for.";
    } elseif ($method === 'Card') {
        $cardName = trim($_POST['card_name'] ?? '');
        $cardNum = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
        $cardExp = trim($_POST['card_expiry'] ?? '');
        $cardCvv = trim($_POST['card_cvv'] ?? '');

        if ($cardName === '') {
            $err = "Please enter the cardholder name.";
        } elseif (strlen($cardNum) < 13 || strlen($cardNum) > 19) {
            $err = "Please enter a valid 13-19 digit card number.";
        } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $cardExp)) {
            $err = "Please enter a valid card expiry in MM/YY format.";
        } elseif (!preg_match('/^\d{3,4}$/', $cardCvv)) {
            $err = "Please enter a valid 3 or 4 digit CVV.";
        } else {
            $methodDetail = "Card (•••• " . substr($cardNum, -4) . ")";
        }
    } elseif ($method === 'UPI') {
        $upiId = trim($_POST['upi_id'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9.\-_]{2,}@[a-zA-Z]{2,}$/', $upiId)) {
            $err = "Please enter a valid UPI ID (e.g. name@okicici).";
        } else {
            $methodDetail = "UPI (" . $upiId . ")";
        }
    } elseif ($method === 'Net Banking') {
        $bankName = trim($_POST['bank_name'] ?? '');
        $accHolder = trim($_POST['bank_holder'] ?? '');
        if ($bankName === '' || $accHolder === '') {
            $err = "Please select your bank and enter the account holder name.";
        } else {
            $methodDetail = "Net Banking (" . $bankName . ")";
        }
    } else {
        $err = "Please choose a supported payment method.";
    }

    if ($err === '') {
        $Con->begin_transaction();
        try {
            $pendingRows = fetch_user_bookings($Con, $uid, $bids, 0);
            if (count($pendingRows) !== count($bids)) {
                throw new Exception("One or more selected bookings are no longer pending payment.");
            }

            $totalPayable = 0;
            $verifiedIds = [];
            foreach ($pendingRows as $row) {
                $totalPayable += (int)$row['booking_amount'];
                $verifiedIds[] = (int)$row['booking_id'];
            }

            $payRef = 'RC' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            $payDate = date('Y-m-d H:i:s');
            $bidsStr = implode(',', $verifiedIds);

            $stmtPay = $Con->prepare("INSERT INTO tbl_payment (booking_ids, user_id, payment_amount, payment_method, payment_ref, payment_status, payment_date)
                                      VALUES (?, ?, ?, ?, ?, 1, ?)");
            $stmtPay->bind_param("siisss", $bidsStr, $uid, $totalPayable, $methodDetail, $payRef, $payDate);
            if (!$stmtPay->execute()) {
                throw new Exception("Failed to record payment.");
            }
            $paymentId = (int)$Con->insert_id;
            $stmtPay->close();

            $ph = implode(',', array_fill(0, count($verifiedIds), '?'));
            $stmtUpd = $Con->prepare("UPDATE tbl_booking SET booking_status = 1, payment_id = ?
                                      WHERE user_id = ? AND booking_status = 0 AND booking_id IN ($ph)");
            $types = "ii" . str_repeat("i", count($verifiedIds));
            $params = array_merge([$paymentId, $uid], $verifiedIds);
            $stmtUpd->bind_param($types, ...$params);
            if (!$stmtUpd->execute() || $stmtUpd->affected_rows !== count($verifiedIds)) {
                throw new Exception("Failed to confirm bookings after payment.");
            }
            $stmtUpd->close();

            $Con->commit();
            redirect_to("Payment.php?pid=" . $paymentId . "&paid=1");
        } catch (Exception $ex) {
            $Con->rollback();
            $err = $ex->getMessage();
        }
    }
}

// Determine view mode: Receipt (pid or bid) vs Checkout (bids)
$receiptPayment = null;
$receiptBookings = [];
$checkoutBookings = [];
$mode = 'empty';

$pid = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;
$bidSingle = isset($_GET['bid']) ? (int)$_GET['bid'] : 0;

if ($pid > 0) {
    $stmtP = $Con->prepare("SELECT * FROM tbl_payment WHERE payment_id = ? AND user_id = ? LIMIT 1");
    $stmtP->bind_param("ii", $pid, $uid);
    $stmtP->execute();
    $receiptPayment = $stmtP->get_result()->fetch_assoc();
    $stmtP->close();

    if ($receiptPayment) {
        $linkedIds = parse_id_list((string)$receiptPayment['booking_ids']);
        $receiptBookings = fetch_user_bookings($Con, $uid, $linkedIds);
        if (!empty($receiptBookings)) {
            $mode = 'receipt';
        }
    }
} elseif ($bidSingle > 0) {
    $singleRows = fetch_user_bookings($Con, $uid, [$bidSingle]);
    if (!empty($singleRows)) {
        $single = $singleRows[0];
        if ((int)$single['booking_status'] === 0) {
            redirect_to("Payment.php?bids=" . $bidSingle);
        }
        $linkedPid = (int)$single['payment_id'];
        if ($linkedPid > 0) {
            $stmtP = $Con->prepare("SELECT * FROM tbl_payment WHERE payment_id = ? AND user_id = ? LIMIT 1");
            $stmtP->bind_param("ii", $linkedPid, $uid);
            $stmtP->execute();
            $receiptPayment = $stmtP->get_result()->fetch_assoc();
            $stmtP->close();
        }
        if ($receiptPayment) {
            $linkedIds = parse_id_list((string)$receiptPayment['booking_ids']);
            $receiptBookings = fetch_user_bookings($Con, $uid, $linkedIds);
        } else {
            $receiptBookings = $singleRows;
        }
        $mode = 'receipt';
    }
} elseif (!empty($bids)) {
    $checkoutBookings = fetch_user_bookings($Con, $uid, $bids, 0);
    if (!empty($checkoutBookings)) {
        $mode = 'checkout';
    }
}

if (isset($_GET['paid'])) {
    $msg = "Payment successful! Your railway e-ticket is confirmed below.";
}

// Fetch user's payment history & any pending bookings for fallback/overview mode
$paymentHistory = [];
$pendingOverview = [];
if ($mode === 'empty') {
    $stmtPh = $Con->prepare("SELECT * FROM tbl_payment WHERE user_id = ? ORDER BY payment_id DESC");
    if ($stmtPh) {
        $stmtPh->bind_param("i", $uid);
        $stmtPh->execute();
        $resPh = $stmtPh->get_result();
        while ($pr = $resPh->fetch_assoc()) {
            $paymentHistory[] = $pr;
        }
        $stmtPh->close();
    }

    $stmtPo = $Con->prepare("SELECT b.booking_id, b.booking_todate, b.booking_amount,
                                    t.train_name, t.train_number,
                                    s1.station_name AS from_name, s2.station_name AS to_name,
                                    st.seat_number, bg.boggy_number
                             FROM tbl_booking b
                             LEFT JOIN tbl_trainstation ts ON ts.trainstation_id = b.trainstation_id
                             LEFT JOIN tbl_train t ON t.train_id = ts.train_id
                             LEFT JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
                             LEFT JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
                             LEFT JOIN tbl_seat st ON st.seat_id = b.seat_id
                             LEFT JOIN tbl_traincompartment tc ON tc.traincompartment_id = st.traincompartment_id
                             LEFT JOIN tbl_boggy bg ON bg.boggy_id = tc.boggy_id
                             WHERE b.user_id = ? AND b.booking_status = 0
                             ORDER BY b.booking_id DESC");
    if ($stmtPo) {
        $stmtPo->bind_param("i", $uid);
        $stmtPo->execute();
        $resPo = $stmtPo->get_result();
        while ($por = $resPo->fetch_assoc()) {
            $pendingOverview[] = $por;
        }
        $stmtPo->close();
    }
}

$pageTitle = ($mode === 'receipt') ? "E-Ticket & Payment Receipt" : (($mode === 'empty') ? "My Payments" : "Ticket Payment");
include("../Assets/Includes/UserLayoutTop.php");
?>

<style>
  .rc-stepper {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 24px;
    flex-wrap: wrap;
  }
  .rc-step {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 999px;
    font-size: 0.88rem;
    font-weight: 600;
    background: #eef1f6;
    color: #6c757d;
  }
  .rc-step.done { background: #d1fae5; color: #065f46; }
  .rc-step.active {
    background: #1a2238;
    color: #fff;
    box-shadow: 0 4px 12px rgba(26,34,56,0.2);
  }
  .rc-step-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    background: rgba(255,255,255,0.25);
  }
  .rc-step-arrow { color: #adb5bd; font-weight: 700; }

  .rc-method-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }
  .rc-method-btn {
    flex: 1;
    min-width: 120px;
    border: 2px solid #dee2e6;
    background: #fff;
    border-radius: 10px;
    padding: 12px 14px;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
    transition: all 0.16s ease;
  }
  .rc-method-btn:hover { border-color: #2563eb; }
  .rc-method-btn.active {
    border-color: #1a2238;
    background: #1a2238;
    color: #fff;
  }
  .rc-method-pane { display: none; }
  .rc-method-pane.active { display: block; }

  .rc-upi-pill {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 999px;
    padding: 5px 14px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    margin-right: 6px;
    margin-bottom: 6px;
  }
  .rc-upi-pill:hover { background: #e2e8f0; }

  .rc-ticket-shell {
    border: 2px dashed #cbd5e1;
    border-radius: 14px;
    overflow: hidden;
    background: #fff;
  }
  .rc-ticket-header {
    background: linear-gradient(135deg, #1a2238, #2c3e50);
    color: #fff;
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
  }

  @media print {
    nav, .rc-inner-hero, footer, .rc-no-print { display: none !important; }
    body { background: #fff !important; }
    .rc-card { box-shadow: none !important; padding: 0 !important; }
  }
</style>

<?php if ($msg): ?><div class="alert alert-success rc-no-print"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger rc-no-print"><?php echo e($err); ?></div><?php endif; ?>

<?php if ($mode === 'checkout'): ?>
  <?php
  $first = $checkoutBookings[0];
  $totalAmount = 0;
  foreach ($checkoutBookings as $cb) {
      $totalAmount += (int)$cb['booking_amount'];
  }
  $selectedMethod = $_POST['payment_method'] ?? 'Card';
  ?>

  <div class="rc-stepper">
    <div class="rc-step done"><span class="rc-step-num">&#10003;</span> Select Seats</div>
    <span class="rc-step-arrow">&rarr;</span>
    <div class="rc-step active"><span class="rc-step-num">2</span> Payment</div>
    <span class="rc-step-arrow">&rarr;</span>
    <div class="rc-step"><span class="rc-step-num">3</span> E-Ticket</div>
  </div>

  <div class="row">
    <div class="col-lg-7 mb-4 mb-lg-0">
      <div class="rc-card">
        <h4 class="mb-1">Complete Your Payment</h4>
        <p class="text-muted mb-4">Choose a payment method to confirm your seat reservation.</p>

        <form method="post" action="Payment.php?bids=<?php echo e(implode(',', $bids)); ?>" id="paymentForm">
          <input type="hidden" name="txt_bids" value="<?php echo e(implode(',', $bids)); ?>">
          <input type="hidden" name="payment_method" id="payment_method_input" value="<?php echo e($selectedMethod); ?>">

          <div class="rc-method-tabs">
            <button type="button" class="rc-method-btn <?php echo $selectedMethod === 'Card' ? 'active' : ''; ?>" data-method="Card">
              &#128179; Credit / Debit Card
            </button>
            <button type="button" class="rc-method-btn <?php echo $selectedMethod === 'UPI' ? 'active' : ''; ?>" data-method="UPI">
              &#128241; UPI
            </button>
            <button type="button" class="rc-method-btn <?php echo $selectedMethod === 'Net Banking' ? 'active' : ''; ?>" data-method="Net Banking">
              &#127974; Net Banking
            </button>
          </div>

          <!-- Card Pane -->
          <div class="rc-method-pane <?php echo $selectedMethod === 'Card' ? 'active' : ''; ?>" id="pane-Card">
            <div class="form-group">
              <label for="card_name">Cardholder Name</label>
              <input type="text" class="form-control" name="card_name" id="card_name" placeholder="Name on card" value="<?php echo e($_POST['card_name'] ?? $first['user_name']); ?>">
            </div>
            <div class="form-group">
              <label for="card_number">Card Number</label>
              <input type="text" class="form-control" name="card_number" id="card_number" maxlength="23" placeholder="1234 5678 9012 3456" value="<?php echo e($_POST['card_number'] ?? ''); ?>">
            </div>
            <div class="row">
              <div class="col-md-6 form-group">
                <label for="card_expiry">Expiry Date (MM/YY)</label>
                <input type="text" class="form-control" name="card_expiry" id="card_expiry" maxlength="5" placeholder="08/29" value="<?php echo e($_POST['card_expiry'] ?? ''); ?>">
              </div>
              <div class="col-md-6 form-group">
                <label for="card_cvv">CVV</label>
                <input type="password" class="form-control" name="card_cvv" id="card_cvv" maxlength="4" placeholder="***" value="<?php echo e($_POST['card_cvv'] ?? ''); ?>">
              </div>
            </div>
          </div>

          <!-- UPI Pane -->
          <div class="rc-method-pane <?php echo $selectedMethod === 'UPI' ? 'active' : ''; ?>" id="pane-UPI">
            <div class="mb-3">
              <small class="d-block text-muted mb-2">Quick-fill UPI suffix:</small>
              <button type="button" class="rc-upi-pill" data-suffix="@okaxis">Google Pay</button>
              <button type="button" class="rc-upi-pill" data-suffix="@ybl">PhonePe</button>
              <button type="button" class="rc-upi-pill" data-suffix="@paytm">Paytm</button>
              <button type="button" class="rc-upi-pill" data-suffix="@upi">BHIM UPI</button>
            </div>
            <div class="form-group">
              <label for="upi_id">UPI ID / VPA</label>
              <input type="text" class="form-control" name="upi_id" id="upi_id" placeholder="e.g. passenger@okaxis" value="<?php echo e($_POST['upi_id'] ?? ''); ?>">
            </div>
          </div>

          <!-- Net Banking Pane -->
          <div class="rc-method-pane <?php echo $selectedMethod === 'Net Banking' ? 'active' : ''; ?>" id="pane-Net Banking">
            <div class="form-group">
              <label for="bank_name">Select Bank</label>
              <select class="form-control" name="bank_name" id="bank_name">
                <option value="">---Choose Your Bank---</option>
                <?php
                $banks = ['State Bank of India', 'HDFC Bank', 'ICICI Bank', 'Axis Bank', 'Federal Bank', 'Canara Bank'];
                foreach ($banks as $bk):
                    $sel = (($_POST['bank_name'] ?? '') === $bk) ? 'selected' : '';
                ?>
                  <option value="<?php echo e($bk); ?>" <?php echo $sel; ?>><?php echo e($bk); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="bank_holder">Account Holder Name</label>
              <input type="text" class="form-control" name="bank_holder" id="bank_holder" placeholder="Account holder name" value="<?php echo e($_POST['bank_holder'] ?? $first['user_name']); ?>">
            </div>
          </div>

          <button type="submit" name="btn_pay" id="btn_pay" class="btn btn-success btn-lg btn-block mt-3">
            Pay &#8377;<?php echo number_format($totalAmount); ?> &amp; Confirm Ticket
          </button>
          <a href="Payment.php?cancel_bids=<?php echo e(implode(',', $bids)); ?>"
             class="btn btn-outline-danger btn-block mt-2"
             onclick="return confirm('Cancel this reservation and release the selected seats?')">
            Cancel &amp; Release Seats
          </a>
        </form>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="rc-card">
        <h5 class="mb-3 font-weight-bold">Reservation Summary</h5>
        <p class="mb-1"><strong>Train:</strong> <?php echo e($first['train_name'] . ' (' . $first['train_number'] . ')'); ?></p>
        <p class="mb-1"><strong>Route:</strong> <?php echo e($first['from_name']); ?> &rarr; <?php echo e($first['to_name']); ?></p>
        <p class="mb-1"><strong>Journey Date:</strong> <?php echo e($first['booking_todate']); ?></p>
        <p class="mb-3"><strong>Passenger:</strong> <?php echo e($first['user_name']); ?> (<?php echo e($first['user_contact']); ?>)</p>

        <div class="table-responsive">
          <table class="table table-sm table-bordered">
            <thead class="thead-light">
              <tr>
                <th>Coach</th>
                <th>Class</th>
                <th>Seat</th>
                <th class="text-right">Fare</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($checkoutBookings as $cb): ?>
                <tr>
                  <td><?php echo e($cb['boggy_number'] ?? '-'); ?></td>
                  <td><?php echo e($cb['compartment_name'] ?? '-'); ?></td>
                  <td><strong><?php echo e($cb['seat_number'] ?? '-'); ?></strong></td>
                  <td class="text-right">&#8377;<?php echo (int)$cb['booking_amount']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3">Total Payable (<?php echo count($checkoutBookings); ?> Seat<?php echo count($checkoutBookings) > 1 ? 's' : ''; ?>)</th>
                <th class="text-right text-success h5 mb-0">&#8377;<?php echo number_format($totalAmount); ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function() {
    var methodBtns = document.querySelectorAll('.rc-method-btn');
    var panes = document.querySelectorAll('.rc-method-pane');
    var hiddenInput = document.getElementById('payment_method_input');

    methodBtns.forEach(function(btn) {
      btn.addEventListener('click', function() {
        var m = btn.getAttribute('data-method');
        hiddenInput.value = m;
        methodBtns.forEach(function(b) { b.classList.remove('active'); });
        panes.forEach(function(p) { p.classList.remove('active'); });
        btn.classList.add('active');
        var pane = document.getElementById('pane-' + m);
        if (pane) pane.classList.add('active');
      });
    });

    var cardInput = document.getElementById('card_number');
    if (cardInput) {
      cardInput.addEventListener('input', function() {
        var digits = cardInput.value.replace(/\D/g, '').slice(0, 16);
        cardInput.value = digits.replace(/(.{4})/g, '$1 ').trim();
      });
    }

    var expInput = document.getElementById('card_expiry');
    if (expInput) {
      expInput.addEventListener('input', function() {
        var v = expInput.value.replace(/\D/g, '').slice(0, 4);
        if (v.length >= 3) {
          v = v.slice(0, 2) + '/' + v.slice(2);
        }
        expInput.value = v;
      });
    }

    var upiInput = document.getElementById('upi_id');
    document.querySelectorAll('.rc-upi-pill').forEach(function(pill) {
      pill.addEventListener('click', function() {
        if (!upiInput) return;
        var base = upiInput.value.split('@')[0].trim();
        if (!base) base = 'passenger';
        upiInput.value = base + pill.getAttribute('data-suffix');
      });
    });
  })();
  </script>

<?php elseif ($mode === 'receipt'): ?>
  <?php
  $first = $receiptBookings[0];
  $totalPaid = 0;
  foreach ($receiptBookings as $rb) {
      $totalPaid += (int)$rb['booking_amount'];
  }
  ?>

  <div class="rc-stepper rc-no-print">
    <div class="rc-step done"><span class="rc-step-num">&#10003;</span> Select Seats</div>
    <span class="rc-step-arrow">&rarr;</span>
    <div class="rc-step done"><span class="rc-step-num">&#10003;</span> Payment</div>
    <span class="rc-step-arrow">&rarr;</span>
    <div class="rc-step active"><span class="rc-step-num">3</span> E-Ticket</div>
  </div>

  <div class="rc-card">
    <div class="rc-ticket-shell">
      <div class="rc-ticket-header">
        <div>
          <h4 class="mb-0 text-white">RAILCONNECT E-Ticket</h4>
          <small class="text-white-50">Confirmed Railway Reservation &amp; Payment Receipt</small>
        </div>
        <div class="text-md-right">
          <span class="badge badge-success p-2">CONFIRMED &amp; PAID</span>
          <?php if ($receiptPayment): ?>
            <div class="small mt-1">Ref: <strong><?php echo e($receiptPayment['payment_ref']); ?></strong></div>
          <?php else: ?>
            <div class="small mt-1">Booking #: <strong><?php echo (int)$first['booking_id']; ?></strong></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="p-4">
        <div class="row mb-4">
          <div class="col-md-6 mb-3 mb-md-0">
            <h6 class="text-uppercase text-muted small font-weight-bold">Journey Details</h6>
            <p class="mb-1"><strong>Train:</strong> <?php echo e($first['train_name'] . ' (' . $first['train_number'] . ')'); ?></p>
            <p class="mb-1"><strong>Route:</strong> <?php echo e($first['from_name']); ?> &rarr; <?php echo e($first['to_name']); ?></p>
            <p class="mb-1"><strong>Journey Date:</strong> <?php echo e($first['booking_todate']); ?></p>
            <p class="mb-0"><strong>Booked On:</strong> <?php echo e($first['booking_date']); ?></p>
          </div>
          <div class="col-md-6">
            <h6 class="text-uppercase text-muted small font-weight-bold">Passenger &amp; Payment</h6>
            <p class="mb-1"><strong>Passenger:</strong> <?php echo e($first['user_name']); ?></p>
            <p class="mb-1"><strong>Contact:</strong> <?php echo e($first['user_contact']); ?> | <?php echo e($first['user_email']); ?></p>
            <?php if ($receiptPayment): ?>
              <p class="mb-1"><strong>Payment Method:</strong> <?php echo e($receiptPayment['payment_method']); ?></p>
              <p class="mb-0"><strong>Paid On:</strong> <?php echo e($receiptPayment['payment_date']); ?></p>
            <?php else: ?>
              <p class="mb-0"><strong>Payment Status:</strong> Confirmed</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered mb-0">
            <thead class="thead-light">
              <tr>
                <th>Booking #</th>
                <th>Coach</th>
                <th>Compartment</th>
                <th>Seat No.</th>
                <th>Status</th>
                <th class="text-right">Fare</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($receiptBookings as $rb): ?>
                <tr>
                  <td>#<?php echo (int)$rb['booking_id']; ?></td>
                  <td><?php echo e($rb['boggy_number'] ?? '-'); ?></td>
                  <td><?php echo e($rb['compartment_name'] ?? '-'); ?></td>
                  <td><strong>Seat <?php echo e($rb['seat_number'] ?? '-'); ?></strong></td>
                  <td><?php echo format_booking_status_badge((int)$rb['booking_status']); ?></td>
                  <td class="text-right">&#8377;<?php echo (int)$rb['booking_amount']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="5">Total Amount Paid</th>
                <th class="text-right h5 mb-0 text-success">&#8377;<?php echo number_format($totalPaid); ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap rc-no-print">
      <a href="Booking.php" class="btn btn-outline-secondary mb-2 mb-sm-0">&larr; Back to My Bookings</a>
      <div>
        <button type="button" onclick="window.print()" class="btn btn-primary mr-2">Print E-Ticket</button>
        <a href="TrainStation.php" class="btn btn-success">Book Another Ticket</a>
      </div>
    </div>
  </div>

<?php else: ?>
  <?php if (!empty($pendingOverview)): ?>
    <?php
    $allPendIds = array_map(fn($r) => (int)$r['booking_id'], $pendingOverview);
    $allPendTotal = array_sum(array_map(fn($r) => (int)$r['booking_amount'], $pendingOverview));
    ?>
    <div class="rc-card">
      <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <div>
          <h4 class="mb-1">Pending Payments</h4>
          <p class="text-muted mb-0">Complete payment to confirm these reserved seats.</p>
        </div>
        <a href="Payment.php?bids=<?php echo implode(',', $allPendIds); ?>" class="btn btn-success mt-2 mt-md-0">
          Pay All Pending (&#8377;<?php echo number_format($allPendTotal); ?>)
        </a>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered table-hover mb-0">
          <thead class="thead-light">
            <tr>
              <th>Booking #</th>
              <th>Train</th>
              <th>Route</th>
              <th>Seat</th>
              <th>Journey Date</th>
              <th>Amount</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingOverview as $po): ?>
              <tr>
                <td>#<?php echo (int)$po['booking_id']; ?></td>
                <td><?php echo e(($po['train_name'] ?? 'N/A') . ' (' . ($po['train_number'] ?? '-') . ')'); ?></td>
                <td><?php echo e(($po['from_name'] ?? '-') . ' → ' . ($po['to_name'] ?? '-')); ?></td>
                <td><?php echo e(($po['boggy_number'] ?? '') . ' / Seat ' . ($po['seat_number'] ?? '-')); ?></td>
                <td><?php echo e($po['booking_todate']); ?></td>
                <td>&#8377;<?php echo (int)$po['booking_amount']; ?></td>
                <td>
                  <a href="Payment.php?bids=<?php echo (int)$po['booking_id']; ?>" class="btn btn-xs btn-success">Pay Now</a>
                  <a href="Payment.php?cancel_bids=<?php echo (int)$po['booking_id']; ?>" class="btn btn-xs btn-outline-danger" onclick="return confirm('Cancel and release this seat?')">Cancel</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <div class="rc-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
      <h4 class="mb-0">Payment History</h4>
      <a href="TrainStation.php" class="btn btn-primary btn-sm mt-2 mt-md-0">Book New Ticket</a>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>Payment Ref</th>
            <th>Bookings</th>
            <th>Method</th>
            <th>Paid On</th>
            <th>Amount</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($paymentHistory)): ?>
            <tr><td colspan="6" class="text-center text-muted">No completed payments yet.</td></tr>
          <?php else: foreach ($paymentHistory as $ph): ?>
            <tr>
              <td><strong><?php echo e($ph['payment_ref']); ?></strong></td>
              <td>#<?php echo e(str_replace(',', ', #', $ph['booking_ids'])); ?></td>
              <td><?php echo e($ph['payment_method']); ?></td>
              <td><?php echo e($ph['payment_date']); ?></td>
              <td>&#8377;<?php echo number_format((int)$ph['payment_amount']); ?></td>
              <td>
                <a href="Payment.php?pid=<?php echo (int)$ph['payment_id']; ?>" class="btn btn-xs btn-info">View E-Ticket</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
