<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
include("../Assets/Includes/PaymentSchema.php");
$uid = require_user();
ensure_payment_schema($Con);

$msg = "";
$err = "";

$tsid = isset($_GET['tsid']) ? (int)$_GET['tsid'] : (int)($_POST['txt_tsid'] ?? 0);
$journeyDate = trim($_GET['date'] ?? ($_POST['txt_journey_date'] ?? date('Y-m-d')));
if ($journeyDate === '') {
    $journeyDate = date('Y-m-d');
}

// Cancel own booking (pending or confirmed)
if (isset($_GET['cancel'])) {
    $cancelId = (int)$_GET['cancel'];
    $stmtCan = $Con->prepare("UPDATE tbl_booking SET booking_status = 2 WHERE booking_id = ? AND user_id = ? AND booking_status != 2");
    $stmtCan->bind_param("ii", $cancelId, $uid);
    if ($stmtCan->execute() && $stmtCan->affected_rows > 0) {
        $stmtCan->close();
        redirect_to("Booking.php?cancelled=1");
    }
    $stmtCan->close();
}

// Load selected route if tsid provided
$route = null;
if ($tsid > 0) {
    $stmtRoute = $Con->prepare("SELECT ts.trainstation_id, ts.trainstation_ticketprice, t.train_id, t.train_name, t.train_number, t.train_details,
                                       s1.station_name AS from_name, s2.station_name AS to_name
                                FROM tbl_trainstation ts
                                INNER JOIN tbl_train t ON t.train_id = ts.train_id
                                INNER JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
                                INNER JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
                                WHERE ts.trainstation_id = ?");
    $stmtRoute->bind_param("i", $tsid);
    $stmtRoute->execute();
    $route = $stmtRoute->get_result()->fetch_assoc();
    $stmtRoute->close();
}

// Handle seat selection -> create pending booking(s) -> redirect to Payment.php
if (isset($_POST["btn_book"]) && $route) {
    $selectedSeats = $_POST["seat_ids"] ?? [];
    $journeyDate = trim($_POST["txt_journey_date"] ?? date('Y-m-d'));

    if (!is_array($selectedSeats) || count($selectedSeats) === 0) {
        $err = "Please select at least one available seat from the coach map.";
    } elseif ($journeyDate < date('Y-m-d')) {
        $err = "Journey date cannot be in the past.";
    } else {
        $seatIdsClean = array_values(array_unique(array_map('intval', $selectedSeats)));
        $seatIdsClean = array_values(array_filter($seatIdsClean, fn($id) => $id > 0));

        if (empty($seatIdsClean)) {
            $err = "Invalid seat selection.";
        } else {
            $Con->begin_transaction();
            try {
                $checkSeatStmt = $Con->prepare("SELECT s.seat_id FROM tbl_seat s
                                                INNER JOIN tbl_traincompartment tc ON tc.traincompartment_id = s.traincompartment_id
                                                INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
                                                WHERE s.seat_id = ? AND b.train_id = ?");
                $checkBookedStmt = $Con->prepare("SELECT booking_id FROM tbl_booking
                                                  WHERE trainstation_id = ? AND seat_id = ? AND booking_todate = ? AND booking_status != 2
                                                  LIMIT 1");
                $insStmt = $Con->prepare("INSERT INTO tbl_booking (user_id, booking_date, booking_status, payment_id, booking_amount, booking_count, trainstation_id, seat_id, booking_todate)
                                          VALUES (?, ?, 0, 0, ?, 1, ?, ?, ?)");

                $today = date('Y-m-d');
                $fare = (int)$route['trainstation_ticketprice'];
                $trainId = (int)$route['train_id'];
                $createdIds = [];

                foreach ($seatIdsClean as $sid) {
                    $checkSeatStmt->bind_param("ii", $sid, $trainId);
                    $checkSeatStmt->execute();
                    if ($checkSeatStmt->get_result()->num_rows === 0) {
                        throw new Exception("One of the selected seats does not belong to this train.");
                    }

                    $checkBookedStmt->bind_param("iis", $tsid, $sid, $journeyDate);
                    $checkBookedStmt->execute();
                    if ($checkBookedStmt->get_result()->num_rows > 0) {
                        throw new Exception("One of the selected seats was just reserved by someone else. Please pick another seat.");
                    }

                    $insStmt->bind_param("isiiis", $uid, $today, $fare, $tsid, $sid, $journeyDate);
                    if (!$insStmt->execute()) {
                        throw new Exception("Failed while reserving your seat(s).");
                    }
                    $createdIds[] = (int)$Con->insert_id;
                }

                $checkSeatStmt->close();
                $checkBookedStmt->close();
                $insStmt->close();
                $Con->commit();

                redirect_to("Payment.php?bids=" . implode(",", $createdIds));
            } catch (Exception $ex) {
                $Con->rollback();
                $err = $ex->getMessage();
            }
        }
    }
}

if (isset($_GET['booked'])) {
    $cnt = (int)$_GET['booked'];
    $msg = $cnt . " ticket(s) confirmed and paid!";
}
if (isset($_GET['cancelled'])) {
    $msg = "Booking cancelled successfully. Seat(s) released and any paid fare is eligible for refund.";
}

// Fetch seats grouped by bogie/compartment with live status for this route & date
$coaches = [];
if ($route) {
    $seatStatusMap = [];
    $stmtBk = $Con->prepare("SELECT seat_id, booking_status FROM tbl_booking WHERE trainstation_id = ? AND booking_todate = ? AND booking_status != 2");
    $stmtBk->bind_param("is", $tsid, $journeyDate);
    $stmtBk->execute();
    $resBk = $stmtBk->get_result();
    while ($bkRow = $resBk->fetch_assoc()) {
        $seatStatusMap[(int)$bkRow['seat_id']] = ((int)$bkRow['booking_status'] === 0) ? 'pending' : 'booked';
    }
    $stmtBk->close();

    $stmtSeats = $Con->prepare("SELECT s.seat_id, s.seat_number, tc.traincompartment_id, b.boggy_id, b.boggy_number, c.compartment_name
                                FROM tbl_seat s
                                INNER JOIN tbl_traincompartment tc ON tc.traincompartment_id = s.traincompartment_id
                                INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
                                INNER JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
                                WHERE b.train_id = ?
                                ORDER BY b.boggy_number, c.compartment_name, CAST(s.seat_number AS UNSIGNED), s.seat_number");
    $trainIdInt = (int)$route['train_id'];
    $stmtSeats->bind_param("i", $trainIdInt);
    $stmtSeats->execute();
    $resSeats = $stmtSeats->get_result();
    while ($sr = $resSeats->fetch_assoc()) {
        $key = $sr['boggy_id'] . '_' . $sr['traincompartment_id'];
        if (!isset($coaches[$key])) {
            $compLower = strtolower($sr['compartment_name']);
            $isSleeper = (strpos($compLower, 'sleeper') !== false || strpos($compLower, 'tier') !== false || strpos($compLower, '3a') !== false || strpos($compLower, '2a') !== false || strpos($compLower, '1a') !== false || strpos($compLower, '(sl)') !== false);
            $coaches[$key] = [
                'key' => $key,
                'boggy_number' => $sr['boggy_number'],
                'compartment_name' => $sr['compartment_name'],
                'layout' => $isSleeper ? 'sleeper' : 'chair',
                'total' => 0,
                'available' => 0,
                'seats' => [],
            ];
        }
        $sid = (int)$sr['seat_id'];
        $status = $seatStatusMap[$sid] ?? 'available';
        $sr['status'] = $status;
        $coaches[$key]['total']++;
        if ($status === 'available') {
            $coaches[$key]['available']++;
        } elseif ($status === 'booked') {
            $coaches[$key]['booked'] = ($coaches[$key]['booked'] ?? 0) + 1;
        } else {
            $coaches[$key]['pending'] = ($coaches[$key]['pending'] ?? 0) + 1;
        }
        $coaches[$key]['seats'][] = $sr;
    }
    $stmtSeats->close();
}

// Fetch user's booking history with payment info
$myBookings = [];
$pendingIds = [];
$stmtHist = $Con->prepare("SELECT b.booking_id, b.booking_date, b.booking_todate, b.booking_amount, b.booking_status, b.payment_id,
                                  t.train_name, t.train_number,
                                  s1.station_name AS from_name, s2.station_name AS to_name,
                                  st.seat_number, bg.boggy_number, c.compartment_name,
                                  p.payment_ref, p.payment_method
                           FROM tbl_booking b
                           LEFT JOIN tbl_trainstation ts ON ts.trainstation_id = b.trainstation_id
                           LEFT JOIN tbl_train t ON t.train_id = ts.train_id
                           LEFT JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
                           LEFT JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
                           LEFT JOIN tbl_seat st ON st.seat_id = b.seat_id
                           LEFT JOIN tbl_traincompartment tc ON tc.traincompartment_id = st.traincompartment_id
                           LEFT JOIN tbl_boggy bg ON bg.boggy_id = tc.boggy_id
                           LEFT JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
                           LEFT JOIN tbl_payment p ON p.payment_id = b.payment_id
                           WHERE b.user_id = ?
                           ORDER BY b.booking_id DESC");
$stmtHist->bind_param("i", $uid);
$stmtHist->execute();
$resHist = $stmtHist->get_result();
while ($hr = $resHist->fetch_assoc()) {
    $myBookings[] = $hr;
    if ((int)$hr['booking_status'] === 0) {
        $pendingIds[] = (int)$hr['booking_id'];
    }
}
$stmtHist->close();

$pageTitle = "Seat Selection & Booking";
include("../Assets/Includes/UserLayoutTop.php");
?>

<style>
  /* Stepper */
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
    background: rgba(255,255,255,0.22);
  }
  .rc-step-arrow { color: #adb5bd; font-weight: 700; }

  /* Train Coach Strip */
  .rc-train-strip {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    padding: 12px 14px;
    background: #f4f6fa;
    border: 1px solid #dee2e6;
    border-radius: 10px;
    margin-bottom: 18px;
  }
  .rc-locomotive {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #1a2238, #2c3e50);
    color: #fff;
    padding: 10px 16px;
    border-radius: 26px 8px 8px 14px;
    font-weight: 700;
    font-size: 0.85rem;
    white-space: nowrap;
    box-shadow: 0 3px 10px rgba(26,34,56,0.22);
  }
  .rc-coupler {
    width: 14px;
    height: 4px;
    background: #9aa5b1;
    border-radius: 2px;
    flex-shrink: 0;
  }
  .rc-coach-tab {
    border: 2px solid #cbd5e1;
    background: #fff;
    border-radius: 10px;
    padding: 8px 14px;
    cursor: pointer;
    text-align: left;
    transition: all 0.18s ease;
    white-space: nowrap;
    min-width: 145px;
  }
  .rc-coach-tab:hover {
    border-color: #3b82f6;
    transform: translateY(-1px);
  }
  .rc-coach-tab.active {
    border-color: #1a2238;
    background: #1a2238;
    color: #fff;
    box-shadow: 0 6px 16px rgba(26,34,56,0.2);
  }
  .rc-coach-tab .coach-code { font-weight: 700; font-size: 0.95rem; display: block; }
  .rc-coach-tab .coach-meta { font-size: 0.75rem; opacity: 0.85; }

  /* Legend */
  .rc-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    padding: 10px 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 0.86rem;
  }
  .rc-legend-item { display: inline-flex; align-items: center; gap: 7px; font-weight: 500; color: #334155; }
  .rc-legend-box {
    width: 20px;
    height: 20px;
    border-radius: 5px;
    border: 2px solid;
    display: inline-block;
  }
  .rc-legend-box.avail { background: #ecfdf5; border-color: #10b981; }
  .rc-legend-box.sel { background: #2563eb; border-color: #1d4ed8; }
  .rc-legend-box.booked { background: #fee2e2; border-color: #ef4444; }
  .rc-legend-box.pending { background: #fef3c7; border-color: #f59e0b; }

  /* Coach Carriage Graphical Shell */
  .rc-coach-panel { display: none; }
  .rc-coach-panel.active { display: block; }

  .rc-carriage {
    position: relative;
    background: #f8fafc;
    border: 3px solid #334155;
    border-radius: 26px;
    padding: 0;
    overflow: hidden;
    box-shadow: inset 0 0 0 4px #e2e8f0, 0 10px 24px rgba(15,23,42,0.08);
  }
  .rc-carriage-end {
    background: #1e293b;
    color: #e2e8f0;
    padding: 8px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.5px;
  }
  .rc-door-tag {
    background: rgba(255,255,255,0.14);
    padding: 2px 10px;
    border-radius: 4px;
    font-size: 0.72rem;
  }
  .rc-carriage-body {
    position: relative;
    padding: 20px 22px;
    border-left: 6px dashed #cbd5e1;
    border-right: 6px dashed #cbd5e1;
    background:
      linear-gradient(90deg, rgba(148,163,184,0.06) 0%, rgba(255,255,255,0) 12%, rgba(255,255,255,0) 88%, rgba(148,163,184,0.06) 100%);
  }

  /* Chair Car 2+2 Aisle Grid */
  .rc-chair-row {
    display: grid;
    grid-template-columns: 1fr 1fr 44px 1fr 1fr;
    gap: 8px;
    align-items: center;
    margin-bottom: 8px;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
  }
  .rc-aisle-col {
    text-align: center;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 1px;
    color: #94a3b8;
    user-select: none;
  }

  /* Sleeper / Tier Bay Layout */
  .rc-bay {
    background: #fff;
    border: 1.5px solid #cbd5e1;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 14px;
    max-width: 640px;
    margin-left: auto;
    margin-right: auto;
  }
  .rc-bay-header {
    font-size: 0.75rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 10px;
    display: flex;
    justify-content: space-between;
  }
  .rc-bay-grid {
    display: grid;
    grid-template-columns: 1fr 38px 135px;
    gap: 10px;
    align-items: center;
  }
  .rc-bay-main {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .rc-bay-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
  }
  .rc-bay-side {
    display: flex;
    flex-direction: column;
    gap: 8px;
    border-left: 2px dashed #e2e8f0;
    padding-left: 10px;
  }

  /* Graphical Seat Tile */
  .rc-seat-label {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin: 0;
    padding: 6px 4px 5px;
    border-radius: 9px;
    border: 2px solid #10b981;
    background: #ecfdf5;
    color: #065f46;
    cursor: pointer;
    transition: all 0.16s ease;
    user-select: none;
    min-height: 58px;
  }
  .rc-seat-label input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
  }
  .rc-seat-label:hover:not(.is-disabled) {
    transform: translateY(-2px);
    box-shadow: 0 5px 12px rgba(16,185,129,0.22);
    border-color: #059669;
  }
  .rc-seat-label.is-selected {
    background: linear-gradient(145deg, #2563eb, #1d4ed8);
    border-color: #1e40af;
    color: #fff;
    box-shadow: 0 6px 14px rgba(37,99,235,0.32);
  }
  .rc-seat-label.is-booked {
    background: #fee2e2;
    border-color: #ef4444;
    color: #b91c1c;
    cursor: not-allowed;
  }
  .rc-seat-label.is-booked .rc-seat-pos {
    background: #ef4444;
    color: #fff;
    padding: 1px 5px;
    border-radius: 4px;
    margin-top: 2px;
    opacity: 1;
  }
  .rc-seat-label.is-pending {
    background: #fef3c7;
    border-color: #f59e0b;
    color: #92400e;
    cursor: not-allowed;
  }
  .rc-seat-label.is-pending .rc-seat-pos {
    background: #f59e0b;
    color: #fff;
    padding: 1px 5px;
    border-radius: 4px;
    margin-top: 2px;
    opacity: 1;
  }
  .rc-seat-svg {
    width: 24px;
    height: 20px;
    margin-bottom: 2px;
    fill: currentColor;
  }
  .rc-seat-num {
    font-weight: 700;
    font-size: 0.82rem;
    line-height: 1.1;
  }
  .rc-seat-pos {
    font-size: 0.62rem;
    font-weight: 600;
    opacity: 0.82;
    text-transform: uppercase;
  }
  .rc-seat-slot-empty {
    min-height: 58px;
  }

  /* Summary Sidebar */
  .rc-summary-box {
    background: #f8fafc;
    border: 1px solid #dbe2ea;
    border-radius: 12px;
    padding: 20px;
    position: sticky;
    top: 86px;
  }
  .rc-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #1a2238;
    color: #fff;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 600;
    margin: 0 6px 6px 0;
  }
  .rc-chip button {
    background: none;
    border: none;
    color: #fca5a5;
    font-weight: 700;
    cursor: pointer;
    padding: 0;
    line-height: 1;
  }
  @media (max-width: 767px) {
    .rc-chair-row { grid-template-columns: 1fr 1fr 24px 1fr 1fr; gap: 6px; }
    .rc-bay-grid { grid-template-columns: 1fr; }
    .rc-bay-side { border-left: none; border-top: 2px dashed #e2e8f0; padding-left: 0; padding-top: 10px; flex-direction: row; }
    .rc-bay-side > * { flex: 1; }
  }
</style>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<?php if ($route): ?>
<div class="rc-stepper">
  <div class="rc-step active"><span class="rc-step-num">1</span> Select Seats</div>
  <span class="rc-step-arrow">&rarr;</span>
  <div class="rc-step"><span class="rc-step-num">2</span> Payment</div>
  <span class="rc-step-arrow">&rarr;</span>
  <div class="rc-step"><span class="rc-step-num">3</span> E-Ticket</div>
</div>

<div class="rc-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 pb-3 border-bottom">
    <div>
      <h4 class="mb-1"><?php echo e($route['train_name'] . ' (' . $route['train_number'] . ')'); ?></h4>
      <p class="mb-0 text-muted">
        <strong>Route:</strong> <?php echo e($route['from_name']); ?> &rarr; <?php echo e($route['to_name']); ?>
        &nbsp;|&nbsp; <strong>Fare per Seat:</strong> &#8377;<?php echo (int)$route['trainstation_ticketprice']; ?>
      </p>
    </div>
    <a href="TrainStation.php" class="btn btn-outline-secondary btn-sm mt-2 mt-md-0">Change Train</a>
  </div>

  <form method="get" action="Booking.php" class="form-inline mb-4">
    <input type="hidden" name="tsid" value="<?php echo (int)$tsid; ?>">
    <label for="date_pick" class="mr-2 font-weight-bold">Journey Date:</label>
    <input type="date" id="date_pick" name="date" class="form-control mr-2" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($journeyDate); ?>" onchange="this.form.submit()">
    <small class="text-muted">Live seat availability updates for the selected date</small>
  </form>

  <?php if (empty($coaches)): ?>
    <div class="alert alert-warning mb-0">No seats have been configured for this train yet. Please contact the administrator or choose another train.</div>
  <?php else: ?>
    <form method="post" action="Booking.php?tsid=<?php echo (int)$tsid; ?>&date=<?php echo urlencode($journeyDate); ?>" id="seatBookingForm">
      <input type="hidden" name="txt_tsid" value="<?php echo (int)$tsid; ?>">
      <input type="hidden" name="txt_journey_date" value="<?php echo e($journeyDate); ?>">

      <!-- Train Coach Selector Strip -->
      <div class="rc-train-strip" role="tablist" aria-label="Train Coaches">
        <div class="rc-locomotive">&#128642; ENGINE</div>
        <?php $cIdx = 0; foreach ($coaches as $coach): $cIdx++; $bkCnt = (int)($coach['booked'] ?? 0) + (int)($coach['pending'] ?? 0); ?>
          <div class="rc-coupler"></div>
          <button type="button"
                  class="rc-coach-tab <?php echo $cIdx === 1 ? 'active' : ''; ?>"
                  data-coach-target="coach-<?php echo e($coach['key']); ?>">
            <span class="coach-code">Coach <?php echo e($coach['boggy_number']); ?></span>
            <span class="coach-meta"><?php echo e($coach['compartment_name']); ?> (<?php echo (int)$coach['total']; ?> Seats)</span><br>
            <span class="badge <?php echo $coach['available'] > 0 ? 'badge-success' : 'badge-secondary'; ?> mt-1">
              <?php echo (int)$coach['available']; ?> Free
            </span>
            <span class="badge badge-danger mt-1">
              <?php echo $bkCnt; ?> Booked
            </span>
          </button>
        <?php endforeach; ?>
        <?php if (count($coaches) > 1): ?>
          <div class="rc-coupler"></div>
          <button type="button" class="rc-coach-tab" data-coach-target="all">
            <span class="coach-code">All Coaches</span>
            <span class="coach-meta">Full Train View</span><br>
            <span class="badge badge-info mt-1"><?php echo count($coaches); ?> Coaches</span>
          </button>
        <?php endif; ?>
      </div>

      <!-- Seat Legend -->
      <div class="rc-legend">
        <span class="rc-legend-item"><span class="rc-legend-box avail"></span> Available</span>
        <span class="rc-legend-item"><span class="rc-legend-box sel"></span> Selected</span>
        <span class="rc-legend-item"><span class="rc-legend-box booked"></span> Booked</span>
        <span class="rc-legend-item"><span class="rc-legend-box pending"></span> Payment Pending (Held)</span>
      </div>

      <div class="row">
        <!-- Left: Graphical Coach Layout -->
        <div class="col-lg-8 mb-4 mb-lg-0">
          <?php
          function render_seat_tile(array $seat, string $coachLabel, string $posLabel): string {
              $sid = (int)$seat['seat_id'];
              $snum = $seat['seat_number'];
              $st = $seat['status'];
              $cls = '';
              $disabled = '';
              $displayPos = $posLabel;
              $title = 'Seat ' . $snum . ' (' . $posLabel . ') - Available';
              if ($st === 'booked') {
                  $cls = 'is-booked is-disabled';
                  $disabled = 'disabled';
                  $displayPos = 'BOOKED';
                  $title = 'Seat ' . $snum . ' (' . $posLabel . ') - Already Booked';
              } elseif ($st === 'pending') {
                  $cls = 'is-pending is-disabled';
                  $disabled = 'disabled';
                  $displayPos = 'HELD';
                  $title = 'Seat ' . $snum . ' (' . $posLabel . ') - Held for Payment';
              }
              $svgChair = '<svg class="rc-seat-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm-3 9h2v5h12v-5h2v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7z"/></svg>';
              $html = '<label class="rc-seat-label ' . $cls . '" title="' . e($title) . '">';
              $html .= '<input type="checkbox" class="seat-checkbox" name="seat_ids[]" value="' . $sid . '" data-seat-label="' . e($coachLabel . ' - Seat ' . $snum) . '" ' . $disabled . '>';
              $html .= $svgChair;
              $html .= '<span class="rc-seat-num">' . e($snum) . '</span>';
              $html .= '<span class="rc-seat-pos">' . e($displayPos) . '</span>';
              $html .= '</label>';
              return $html;
          }

          $cIdx = 0;
          foreach ($coaches as $coach):
              $cIdx++;
              $seats = $coach['seats'];
              $coachLabel = $coach['boggy_number'];
          ?>
            <div class="rc-coach-panel <?php echo $cIdx === 1 ? 'active' : ''; ?>" id="coach-<?php echo e($coach['key']); ?>">
              <div class="rc-carriage">
                <div class="rc-carriage-end">
                  <span class="rc-door-tag">FRONT DOOR</span>
                  <span>COACH <?php echo e($coach['boggy_number']); ?> &bull; <?php echo e($coach['compartment_name']); ?></span>
                  <span class="rc-door-tag">ENTRY</span>
                </div>

                <div class="rc-carriage-body">
                  <?php if ($coach['layout'] === 'chair'): ?>
                    <?php
                    $posLabels = ['Win', 'Aisle', 'Aisle', 'Win'];
                    $rows = array_chunk($seats, 4);
                    foreach ($rows as $rIdx => $rowSeats):
                    ?>
                      <div class="rc-chair-row">
                        <?php
                        for ($col = 0; $col < 4; $col++) {
                            if ($col === 2) {
                                echo '<div class="rc-aisle-col">' . ($rIdx === 0 ? 'AISLE' : '&bull;') . '</div>';
                            }
                            if (isset($rowSeats[$col])) {
                                echo render_seat_tile($rowSeats[$col], $coachLabel, $posLabels[$col]);
                            } else {
                                echo '<div class="rc-seat-slot-empty"></div>';
                            }
                        }
                        ?>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <?php
                    // Sleeper / AC Tier Bay layout (up to 8 berths per bay: 3+3 main + 2 side)
                    $bays = array_chunk($seats, 8);
                    foreach ($bays as $bIdx => $baySeats):
                    ?>
                      <div class="rc-bay">
                        <div class="rc-bay-header">
                          <span>Bay <?php echo $bIdx + 1; ?></span>
                          <span>Main Berths | Side Berths</span>
                        </div>
                        <div class="rc-bay-grid">
                          <div class="rc-bay-main">
                            <div class="rc-bay-row">
                              <?php
                              $topBerths = [0 => 'LB', 1 => 'MB', 2 => 'UB'];
                              foreach ($topBerths as $idx => $lbl) {
                                  echo isset($baySeats[$idx]) ? render_seat_tile($baySeats[$idx], $coachLabel, $lbl) : '<div class="rc-seat-slot-empty"></div>';
                              }
                              ?>
                            </div>
                            <?php if (count($baySeats) > 3): ?>
                            <div class="rc-bay-row">
                              <?php
                              $botBerths = [3 => 'LB', 4 => 'MB', 5 => 'UB'];
                              foreach ($botBerths as $idx => $lbl) {
                                  echo isset($baySeats[$idx]) ? render_seat_tile($baySeats[$idx], $coachLabel, $lbl) : '<div class="rc-seat-slot-empty"></div>';
                              }
                              ?>
                            </div>
                            <?php endif; ?>
                          </div>
                          <div class="rc-aisle-col">AISLE</div>
                          <div class="rc-bay-side">
                            <?php
                            echo isset($baySeats[6]) ? render_seat_tile($baySeats[6], $coachLabel, 'SL') : '<div class="rc-seat-slot-empty"></div>';
                            echo isset($baySeats[7]) ? render_seat_tile($baySeats[7], $coachLabel, 'SU') : '<div class="rc-seat-slot-empty"></div>';
                            ?>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>

                <div class="rc-carriage-end">
                  <span class="rc-door-tag">EXIT</span>
                  <span>Total: <?php echo (int)$coach['total']; ?> &bull; Available: <?php echo (int)$coach['available']; ?> &bull; Booked: <?php echo (int)($coach['booked'] ?? 0) + (int)($coach['pending'] ?? 0); ?></span>
                  <span class="rc-door-tag">REAR DOOR</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Right: Live Selected Seats & Proceed to Payment -->
        <div class="col-lg-4">
          <div class="rc-summary-box">
            <h5 class="mb-3 font-weight-bold">Booking Summary</h5>
            <div class="small text-muted mb-2">
              <strong>Train:</strong> <?php echo e($route['train_name']); ?><br>
              <strong>Date:</strong> <?php echo e($journeyDate); ?><br>
              <strong>Route:</strong> <?php echo e($route['from_name']); ?> &rarr; <?php echo e($route['to_name']); ?>
            </div>
            <hr>
            <div class="mb-2 font-weight-bold small text-uppercase text-muted">Selected Seats</div>
            <div id="selected_chips" class="mb-3">
              <span class="text-muted small">Click any green seat on the coach map to select it.</span>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span>Seats Selected:</span>
              <strong id="sel_count">0</strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span>Fare per Seat:</span>
              <strong>&#8377;<?php echo (int)$route['trainstation_ticketprice']; ?></strong>
            </div>
            <hr>
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="h6 mb-0">Total Payable:</span>
              <span class="h4 mb-0 text-primary font-weight-bold">&#8377;<span id="sel_total">0</span></span>
            </div>
            <button type="submit" name="btn_book" id="btn_book" class="btn btn-primary btn-lg btn-block" disabled>
              Proceed to Payment &rarr;
            </button>
            <small class="d-block text-center text-muted mt-2">
              Seats are reserved once you proceed and confirmed upon payment.
            </small>
          </div>
        </div>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php else: ?>
<div class="rc-card d-flex justify-content-between align-items-center flex-wrap">
  <div>
    <h5 class="mb-1">Want to book a new ticket?</h5>
    <p class="text-muted mb-0">Search available trains, view the interactive coach seat map, and pay securely.</p>
  </div>
  <a href="TrainStation.php" class="btn btn-primary mt-2 mt-md-0">Search Trains</a>
</div>
<?php endif; ?>

<div class="rc-card">
  <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
    <h4 class="mb-0">My Bookings</h4>
    <?php if (count($pendingIds) > 1): ?>
      <a href="Payment.php?bids=<?php echo implode(',', $pendingIds); ?>" class="btn btn-warning btn-sm font-weight-bold mt-2 mt-md-0">
        Pay All Pending (<?php echo count($pendingIds); ?>)
      </a>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-bordered table-hover">
      <thead class="thead-dark">
        <tr>
          <th>#</th>
          <th>Train</th>
          <th>Route</th>
          <th>Coach / Seat</th>
          <th>Journey Date</th>
          <th>Fare</th>
          <th>Status &amp; Payment</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($myBookings)): ?>
          <tr><td colspan="8" class="text-center text-muted">You have not booked any tickets yet.</td></tr>
        <?php else: foreach ($myBookings as $b): $stCode = (int)$b['booking_status']; ?>
          <tr>
            <td>#<?php echo (int)$b['booking_id']; ?></td>
            <td><?php echo e(($b['train_name'] ?? 'N/A') . ' (' . ($b['train_number'] ?? '-') . ')'); ?></td>
            <td><?php echo e(($b['from_name'] ?? '-') . ' → ' . ($b['to_name'] ?? '-')); ?></td>
            <td>
              <?php if (!empty($b['seat_number'])): ?>
                <?php echo e(($b['boggy_number'] ?? '') . ' / Seat ' . $b['seat_number']); ?><br>
                <small class="text-muted"><?php echo e($b['compartment_name'] ?? ''); ?></small>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
            <td><?php echo e($b['booking_todate']); ?></td>
            <td>&#8377;<?php echo (int)$b['booking_amount']; ?></td>
            <td>
              <?php echo format_booking_status_badge($stCode); ?>
              <?php if ($stCode === 1 && !empty($b['payment_ref'])): ?>
                <br><small class="text-muted"><?php echo e($b['payment_method'] . ' · ' . $b['payment_ref']); ?></small>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($stCode === 0): ?>
                <a href="Payment.php?bids=<?php echo (int)$b['booking_id']; ?>" class="btn btn-xs btn-success mb-1">Pay Now</a>
                <a href="Booking.php?cancel=<?php echo (int)$b['booking_id']; ?>" class="btn btn-xs btn-outline-danger mb-1" onclick="return confirm('Cancel this pending booking?')">Cancel</a>
              <?php elseif ($stCode === 1): ?>
                <a href="Payment.php?bid=<?php echo (int)$b['booking_id']; ?>" class="btn btn-xs btn-info mb-1">E-Ticket</a>
                <a href="Booking.php?cancel=<?php echo (int)$b['booking_id']; ?>" class="btn btn-xs btn-outline-danger mb-1" onclick="return confirm('Cancel this confirmed ticket?')">Cancel</a>
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($route): ?>
<script>
(function() {
  var pricePerSeat = <?php echo (int)$route['trainstation_ticketprice']; ?>;
  var checkboxes = document.querySelectorAll('.seat-checkbox');
  var countEl = document.getElementById('sel_count');
  var totalEl = document.getElementById('sel_total');
  var chipsEl = document.getElementById('selected_chips');
  var submitBtn = document.getElementById('btn_book');

  // Coach tab switching
  var coachTabs = document.querySelectorAll('.rc-coach-tab');
  var coachPanels = document.querySelectorAll('.rc-coach-panel');
  coachTabs.forEach(function(tab) {
    tab.addEventListener('click', function() {
      var targetId = tab.getAttribute('data-coach-target');
      coachTabs.forEach(function(t) { t.classList.remove('active'); });
      tab.classList.add('active');
      if (targetId === 'all') {
        coachPanels.forEach(function(p) { p.classList.add('active'); p.style.marginBottom = '20px'; });
      } else {
        coachPanels.forEach(function(p) { p.classList.remove('active'); p.style.marginBottom = ''; });
        var targetPanel = document.getElementById(targetId);
        if (targetPanel) targetPanel.classList.add('active');
      }
    });
  });

  function updateSummary() {
    var selected = [];
    checkboxes.forEach(function(cb) {
      var lbl = cb.closest('.rc-seat-label');
      if (cb.checked) {
        if (lbl) lbl.classList.add('is-selected');
        selected.push(cb);
      } else {
        if (lbl) lbl.classList.remove('is-selected');
      }
    });

    if (countEl) countEl.textContent = selected.length;
    if (totalEl) totalEl.textContent = (selected.length * pricePerSeat).toLocaleString('en-IN');
    if (submitBtn) submitBtn.disabled = selected.length === 0;

    if (chipsEl) {
      chipsEl.innerHTML = '';
      if (selected.length === 0) {
        var emptySpan = document.createElement('span');
        emptySpan.className = 'text-muted small';
        emptySpan.textContent = 'Click any green seat on the coach map to select it.';
        chipsEl.appendChild(emptySpan);
      } else {
        selected.forEach(function(cb) {
          var chip = document.createElement('span');
          chip.className = 'rc-chip';
          var txt = document.createTextNode(cb.getAttribute('data-seat-label') + ' ');
          var rem = document.createElement('button');
          rem.type = 'button';
          rem.innerHTML = '&times;';
          rem.setAttribute('aria-label', 'Remove seat');
          rem.addEventListener('click', function() {
            cb.checked = false;
            updateSummary();
          });
          chip.appendChild(txt);
          chip.appendChild(rem);
          chipsEl.appendChild(chip);
        });
      }
    }
  }

  checkboxes.forEach(function(cb) {
    cb.addEventListener('change', updateSummary);
  });
  updateSummary();
})();
</script>
<?php endif; ?>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
