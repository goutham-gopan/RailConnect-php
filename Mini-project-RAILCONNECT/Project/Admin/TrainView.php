<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
include("../Assets/Includes/PaymentSchema.php");
require_admin();
ensure_payment_schema($Con);

$msg = "";

if (isset($_GET['cancel'])) {
    $bid = (int)$_GET['cancel'];
    $stmt = $Con->prepare("UPDATE tbl_booking SET booking_status = 2 WHERE booking_id = ?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $stmt->close();
    redirect_to("TrainView.php?updated=1");
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_booking WHERE booking_id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $stmt->close();
    redirect_to("TrainView.php?deleted=1");
}

if (isset($_GET['updated'])) $msg = "Booking status updated.";
if (isset($_GET['deleted'])) $msg = "Booking deleted.";

$filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : -1;

$stats = ['total' => 0, 'confirmed' => 0, 'pending' => 0, 'cancelled' => 0, 'revenue' => 0];
$bookings = [];
$sql = "SELECT b.booking_id, b.booking_date, b.booking_todate, b.booking_amount, b.booking_count, b.booking_status, b.payment_id,
               u.user_name, u.user_email,
               t.train_name, t.train_number,
               s1.station_name AS from_station, s2.station_name AS to_station,
               st.seat_number, bg.boggy_number, c.compartment_name,
               p.payment_ref, p.payment_method
        FROM tbl_booking b
        LEFT JOIN tbl_user u ON u.user_id = b.user_id
        LEFT JOIN tbl_trainstation ts ON ts.trainstation_id = b.trainstation_id
        LEFT JOIN tbl_train t ON t.train_id = ts.train_id
        LEFT JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
        LEFT JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
        LEFT JOIN tbl_seat st ON st.seat_id = b.seat_id
        LEFT JOIN tbl_traincompartment tc ON tc.traincompartment_id = st.traincompartment_id
        LEFT JOIN tbl_boggy bg ON bg.boggy_id = tc.boggy_id
        LEFT JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
        LEFT JOIN tbl_payment p ON p.payment_id = b.payment_id
        ORDER BY b.booking_id DESC";
if ($res = $Con->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $stVal = (int)$row['booking_status'];
        $stats['total']++;
        if ($stVal === 1) {
            $stats['confirmed']++;
            $stats['revenue'] += (int)$row['booking_amount'];
        } elseif ($stVal === 0) {
            $stats['pending']++;
        } elseif ($stVal === 2) {
            $stats['cancelled']++;
        }
        if ($filterStatus === -1 || $stVal === $filterStatus) {
            $bookings[] = $row;
        }
    }
}

$pageTitle = "Bookings Overview";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>

<div class="row mb-3">
  <div class="col-md-3 col-sm-6 mb-2">
    <div class="card"><div class="card-body py-3 text-center">
      <div class="text-muted small">Confirmed &amp; Paid</div>
      <h4 class="mb-0 text-success font-weight-bold"><?php echo $stats['confirmed']; ?> (&#8377;<?php echo number_format($stats['revenue']); ?>)</h4>
    </div></div>
  </div>
  <div class="col-md-3 col-sm-6 mb-2">
    <div class="card"><div class="card-body py-3 text-center">
      <div class="text-muted small">Payment Pending</div>
      <h4 class="mb-0 text-warning font-weight-bold"><?php echo $stats['pending']; ?></h4>
    </div></div>
  </div>
  <div class="col-md-3 col-sm-6 mb-2">
    <div class="card"><div class="card-body py-3 text-center">
      <div class="text-muted small">Cancelled</div>
      <h4 class="mb-0 text-danger font-weight-bold"><?php echo $stats['cancelled']; ?></h4>
    </div></div>
  </div>
  <div class="col-md-3 col-sm-6 mb-2">
    <div class="card"><div class="card-body py-3 text-center">
      <div class="text-muted small">Total Records</div>
      <h4 class="mb-0 text-dark font-weight-bold"><?php echo $stats['total']; ?></h4>
    </div></div>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
      <h4 class="card-title mb-0">All Passenger Bookings</h4>
      <div class="btn-group btn-group-sm mt-2 mt-md-0" role="group">
        <a href="TrainView.php" class="btn <?php echo $filterStatus === -1 ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
        <a href="TrainView.php?status=1" class="btn <?php echo $filterStatus === 1 ? 'btn-success' : 'btn-outline-success'; ?>">Confirmed</a>
        <a href="TrainView.php?status=0" class="btn <?php echo $filterStatus === 0 ? 'btn-warning' : 'btn-outline-warning'; ?>">Pending</a>
        <a href="TrainView.php?status=2" class="btn <?php echo $filterStatus === 2 ? 'btn-danger' : 'btn-outline-danger'; ?>">Cancelled</a>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Passenger</th>
            <th>Train</th>
            <th>Route</th>
            <th>Seat</th>
            <th>Journey Date</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bookings)): ?>
            <tr><td colspan="9" class="text-center text-muted">No bookings found.</td></tr>
          <?php else: $i = 0; foreach ($bookings as $row): $i++; ?>
            <tr>
              <td><?php echo $i; ?></td>
              <td>
                <?php echo e($row['user_name'] ?? 'Unknown'); ?><br>
                <small class="text-muted"><?php echo e($row['user_email'] ?? ''); ?></small>
              </td>
              <td><?php echo e(($row['train_name'] ?? 'N/A') . ' (' . ($row['train_number'] ?? '-') . ')'); ?></td>
              <td><?php echo e(($row['from_station'] ?? '-') . ' → ' . ($row['to_station'] ?? '-')); ?></td>
              <td>
                <?php if (!empty($row['seat_number'])): ?>
                  <?php echo e(($row['boggy_number'] ?? '') . ' / Seat ' . $row['seat_number']); ?><br>
                  <small class="text-muted"><?php echo e($row['compartment_name'] ?? ''); ?></small>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><?php echo e($row['booking_todate']); ?></td>
              <td>&#8377;<?php echo (int)$row['booking_amount']; ?></td>
              <td>
                <?php echo format_booking_status_badge((int)$row['booking_status']); ?>
                <?php if ((int)$row['booking_status'] === 1 && !empty($row['payment_ref'])): ?>
                  <br><small class="text-muted"><?php echo e($row['payment_method'] . ' · ' . $row['payment_ref']); ?></small>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int)$row['booking_status'] !== 2): ?>
                  <a href="TrainView.php?cancel=<?php echo (int)$row['booking_id']; ?>" class="btn btn-xs btn-warning mb-1" onclick="return confirm('Cancel this booking?')">Cancel</a>
                <?php endif; ?>
                <a href="TrainView.php?did=<?php echo (int)$row['booking_id']; ?>" class="btn btn-xs btn-danger mb-1" onclick="return confirm('Delete this booking record?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
