<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
include("../Assets/Includes/PaymentSchema.php");
require_admin();
ensure_payment_schema($Con);

$counts = [
    'trains' => 0,
    'stations' => 0,
    'routes' => 0,
    'users' => 0,
    'bookings' => 0,
    'paid_revenue' => 0,
    'pending_complaints' => 0,
];

$queries = [
    'trains' => "SELECT COUNT(*) AS c FROM tbl_train",
    'stations' => "SELECT COUNT(*) AS c FROM tbl_station",
    'routes' => "SELECT COUNT(*) AS c FROM tbl_trainstation",
    'users' => "SELECT COUNT(*) AS c FROM tbl_user",
    'bookings' => "SELECT COUNT(*) AS c FROM tbl_booking",
    'paid_revenue' => "SELECT COALESCE(SUM(booking_amount), 0) AS c FROM tbl_booking WHERE booking_status = 1",
    'pending_complaints' => "SELECT COUNT(*) AS c FROM tbl_complaint WHERE complaint_status = 0",
];

foreach ($queries as $k => $sql) {
    if ($res = $Con->query($sql)) {
        $row = $res->fetch_assoc();
        $counts[$k] = (int)($row['c'] ?? 0);
    }
}

$recentBookings = [];
$rbSql = "SELECT b.booking_id, b.booking_date, b.booking_todate, b.booking_amount, b.booking_status,
                 u.user_name, t.train_name, s1.station_name AS from_st, s2.station_name AS to_st
          FROM tbl_booking b
          LEFT JOIN tbl_user u ON b.user_id = u.user_id
          LEFT JOIN tbl_trainstation ts ON b.trainstation_id = ts.trainstation_id
          LEFT JOIN tbl_train t ON ts.train_id = t.train_id
          LEFT JOIN tbl_station s1 ON ts.fromstation_id = s1.station_id
          LEFT JOIN tbl_station s2 ON ts.tostation_id = s2.station_id
          ORDER BY b.booking_id DESC LIMIT 8";
if ($rbRes = $Con->query($rbSql)) {
    while ($rbRow = $rbRes->fetch_assoc()) {
        $recentBookings[] = $rbRow;
    }
}

$pageTitle = "Admin Dashboard";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<div class="row">
  <div class="col-xl-3 col-lg-6 col-sm-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body text-center">
        <h5 class="mb-2 text-dark font-weight-normal">Total Trains</h5>
        <h2 class="mb-2 text-dark font-weight-bold"><?php echo $counts['trains']; ?></h2>
        <a href="Train.php" class="btn btn-sm btn-outline-primary">Manage Trains</a>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-lg-6 col-sm-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body text-center">
        <h5 class="mb-2 text-dark font-weight-normal">Stations &amp; Routes</h5>
        <h2 class="mb-2 text-dark font-weight-bold"><?php echo $counts['stations']; ?> / <?php echo $counts['routes']; ?></h2>
        <a href="TrainStation.php" class="btn btn-sm btn-outline-info">Manage Routes</a>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-lg-6 col-sm-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body text-center">
        <h5 class="mb-2 text-dark font-weight-normal">Bookings &amp; Revenue</h5>
        <h2 class="mb-1 text-dark font-weight-bold"><?php echo $counts['bookings']; ?></h2>
        <p class="text-success font-weight-bold mb-2">&#8377;<?php echo number_format($counts['paid_revenue']); ?> Paid</p>
        <a href="TrainView.php" class="btn btn-sm btn-outline-success">View Bookings</a>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-lg-6 col-sm-6 grid-margin stretch-card">
    <div class="card">
      <div class="card-body text-center">
        <h5 class="mb-2 text-dark font-weight-normal">Pending Complaints</h5>
        <h2 class="mb-2 text-danger font-weight-bold"><?php echo $counts['pending_complaints']; ?></h2>
        <a href="ViewComplaint.php" class="btn btn-sm btn-outline-danger">Resolve Complaints</a>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="card-title mb-0">Recent Ticket Bookings</h4>
          <a href="TrainView.php" class="btn btn-sm btn-primary">All Bookings</a>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-hover">
            <thead>
              <tr>
                <th>Booking #</th>
                <th>Passenger</th>
                <th>Train</th>
                <th>Route</th>
                <th>Journey Date</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentBookings)): ?>
                <tr><td colspan="7" class="text-center text-muted">No bookings recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($recentBookings as $b): ?>
                  <tr>
                    <td>#<?php echo (int)$b['booking_id']; ?></td>
                    <td><?php echo e($b['user_name'] ?? 'Guest'); ?></td>
                    <td><?php echo e($b['train_name'] ?? 'N/A'); ?></td>
                    <td><?php echo e(($b['from_st'] ?? '-') . ' → ' . ($b['to_st'] ?? '-')); ?></td>
                    <td><?php echo e($b['booking_todate']); ?></td>
                    <td>&#8377;<?php echo (int)$b['booking_amount']; ?></td>
                    <td>
                      <?php echo format_booking_status_badge((int)$b['booking_status']); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
