<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_user();

$districts = [];
if ($dRes = $Con->query("SELECT district_id, district_name FROM tbl_district ORDER BY district_name")) {
    while ($dRow = $dRes->fetch_assoc()) $districts[] = $dRow;
}

$fromDistrict = (int)($_POST['sel_fromdistrict'] ?? 0);
$toDistrict = (int)($_POST['sel_todistrict'] ?? 0);
$fromStation = (int)($_POST['sel_station'] ?? ($_GET['from_station'] ?? 0));
$toStation = (int)($_POST['sel_station2'] ?? ($_GET['to_station'] ?? 0));
$travelDate = trim($_POST['travel_date'] ?? ($_GET['travel_date'] ?? date('Y-m-d')));
if ($travelDate === '') {
    $travelDate = date('Y-m-d');
}

// Pre-populate districts if navigated via GET from HomePage/Index
if ($fromStation > 0 && $fromDistrict === 0) {
    $stD = $Con->prepare("SELECT district_id FROM tbl_station WHERE station_id = ?");
    $stD->bind_param("i", $fromStation);
    $stD->execute();
    if ($rD = $stD->get_result()->fetch_assoc()) $fromDistrict = (int)$rD['district_id'];
    $stD->close();
}
if ($toStation > 0 && $toDistrict === 0) {
    $stD2 = $Con->prepare("SELECT district_id FROM tbl_station WHERE station_id = ?");
    $stD2->bind_param("i", $toStation);
    $stD2->execute();
    if ($rD2 = $stD2->get_result()->fetch_assoc()) $toDistrict = (int)$rD2['district_id'];
    $stD2->close();
}

$fromStations = [];
if ($fromDistrict > 0) {
    $stmtS1 = $Con->prepare("SELECT station_id, station_name FROM tbl_station WHERE district_id = ? ORDER BY station_name");
    $stmtS1->bind_param("i", $fromDistrict);
    $stmtS1->execute();
    $resS1 = $stmtS1->get_result();
    while ($row = $resS1->fetch_assoc()) $fromStations[] = $row;
    $stmtS1->close();
}

$toStations = [];
if ($toDistrict > 0) {
    $stmtS2 = $Con->prepare("SELECT station_id, station_name FROM tbl_station WHERE district_id = ? ORDER BY station_name");
    $stmtS2->bind_param("i", $toDistrict);
    $stmtS2->execute();
    $resS2 = $stmtS2->get_result();
    while ($row = $resS2->fetch_assoc()) $toStations[] = $row;
    $stmtS2->close();
}

$searchTriggered = isset($_POST["btn_search"]) || ($fromStation > 0 && $toStation > 0);
$trains = [];

if ($searchTriggered && $fromStation > 0 && $toStation > 0) {
    $stmtTr = $Con->prepare("SELECT ts.trainstation_id, ts.trainstation_ticketprice,
                                    t.train_id, t.train_name, t.train_number, t.train_details,
                                    s1.station_name AS from_name, s2.station_name AS to_name,
                                    (SELECT COUNT(*) FROM tbl_seat st
                                     INNER JOIN tbl_traincompartment tc ON tc.traincompartment_id = st.traincompartment_id
                                     INNER JOIN tbl_boggy bg ON bg.boggy_id = tc.boggy_id
                                     WHERE bg.train_id = t.train_id) AS total_seats,
                                    (SELECT COUNT(*) FROM tbl_booking bk
                                     WHERE bk.trainstation_id = ts.trainstation_id
                                       AND bk.booking_todate = ?
                                       AND bk.booking_status != 2) AS booked_seats
                             FROM tbl_trainstation ts
                             INNER JOIN tbl_train t ON t.train_id = ts.train_id
                             INNER JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
                             INNER JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
                             WHERE ts.fromstation_id = ? AND ts.tostation_id = ?");
    $stmtTr->bind_param("sii", $travelDate, $fromStation, $toStation);
    $stmtTr->execute();
    $resTr = $stmtTr->get_result();
    while ($trRow = $resTr->fetch_assoc()) {
        $trains[] = $trRow;
    }
    $stmtTr->close();
}

// Also list all available routes below for easy browsing
$allRoutes = [];
$allSql = "SELECT ts.trainstation_id, ts.trainstation_ticketprice, t.train_name, t.train_number,
                  s1.station_name AS from_name, s2.station_name AS to_name
           FROM tbl_trainstation ts
           INNER JOIN tbl_train t ON t.train_id = ts.train_id
           INNER JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
           INNER JOIN tbl_station s2 ON s2.station_id = ts.tostation_id
           ORDER BY s1.station_name, s2.station_name";
if ($allRes = $Con->query($allSql)) {
    while ($ar = $allRes->fetch_assoc()) $allRoutes[] = $ar;
}

$pageTitle = "Search Trains";
include("../Assets/Includes/UserLayoutTop.php");
?>

<div class="rc-card">
  <h4 class="mb-3">Find Trains by Route</h4>
  <form method="post" action="TrainStation.php">
    <div class="row">
      <div class="col-md-3 form-group">
        <label for="sel_fromdistrict">From District</label>
        <select name="sel_fromdistrict" id="sel_fromdistrict" class="form-control" onchange="getStation(this.value, 'from')" required>
          <option value="">---Select District---</option>
          <?php foreach ($districts as $d): ?>
            <option value="<?php echo (int)$d['district_id']; ?>" <?php echo ($fromDistrict === (int)$d['district_id']) ? 'selected' : ''; ?>>
              <?php echo e($d['district_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 form-group">
        <label for="sel_station">From Station</label>
        <select name="sel_station" id="sel_station" class="form-control" required>
          <option value="">---Select Station---</option>
          <?php foreach ($fromStations as $st): ?>
            <option value="<?php echo (int)$st['station_id']; ?>" <?php echo ($fromStation === (int)$st['station_id']) ? 'selected' : ''; ?>>
              <?php echo e($st['station_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 form-group">
        <label for="sel_todistrict">To District</label>
        <select name="sel_todistrict" id="sel_todistrict" class="form-control" onchange="getStation(this.value, 'to')" required>
          <option value="">---Select District---</option>
          <?php foreach ($districts as $d): ?>
            <option value="<?php echo (int)$d['district_id']; ?>" <?php echo ($toDistrict === (int)$d['district_id']) ? 'selected' : ''; ?>>
              <?php echo e($d['district_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 form-group">
        <label for="sel_station2">To Station</label>
        <select name="sel_station2" id="sel_station2" class="form-control" required>
          <option value="">---Select Station---</option>
          <?php foreach ($toStations as $st): ?>
            <option value="<?php echo (int)$st['station_id']; ?>" <?php echo ($toStation === (int)$st['station_id']) ? 'selected' : ''; ?>>
              <?php echo e($st['station_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="row align-items-end">
      <div class="col-md-3 form-group mb-md-0">
        <label for="travel_date">Journey Date</label>
        <input type="date" name="travel_date" id="travel_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($travelDate); ?>" required>
      </div>
      <div class="col-md-3">
        <button type="submit" name="btn_search" id="btn_search" class="btn btn-primary btn-block">Search Trains</button>
      </div>
    </div>
  </form>
</div>

<?php if ($searchTriggered): ?>
  <div class="rc-card">
    <h4 class="mb-3">Available Trains for <?php echo e($travelDate); ?></h4>
    <?php if (!empty($trains)): ?>
      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead class="thead-dark">
            <tr>
              <th>#</th>
              <th>Train Name</th>
              <th>Number</th>
              <th>Route</th>
              <th>Details</th>
              <th>Fare</th>
              <th>Available Seats</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 0; foreach ($trains as $train): $i++; ?>
              <tr>
                <td><?php echo $i; ?></td>
                <td><strong><?php echo e($train['train_name']); ?></strong></td>
                <td><?php echo e($train['train_number']); ?></td>
                <td><?php echo e($train['from_name']); ?> &rarr; <?php echo e($train['to_name']); ?></td>
                <td><?php echo e($train['train_details']); ?></td>
                <td>&#8377;<?php echo (int)$train['trainstation_ticketprice']; ?></td>
                <td>
                  <?php
                  $totS = (int)$train['total_seats'];
                  $availS = max(0, $totS - (int)$train['booked_seats']);
                  ?>
                  <span class="badge <?php echo $availS > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                    <?php echo $availS; ?> / <?php echo $totS; ?>
                  </span>
                </td>
                <td>
                  <a href="Booking.php?tsid=<?php echo (int)$train['trainstation_id']; ?>&date=<?php echo urlencode($travelDate); ?>" class="btn btn-sm btn-success">
                    Select Seat &amp; Book
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-warning mb-0">No trains found for the selected route. Check the active routes list below.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="rc-card">
  <h5 class="mb-3">All Active Railway Routes</h5>
  <div class="table-responsive">
    <table class="table table-sm table-bordered">
      <thead>
        <tr>
          <th>Train</th>
          <th>From</th>
          <th>To</th>
          <th>Fare</th>
          <th>Quick Book</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($allRoutes)): ?>
          <tr><td colspan="5" class="text-center text-muted">No routes configured yet.</td></tr>
        <?php else: foreach ($allRoutes as $ar): ?>
          <tr>
            <td><?php echo e($ar['train_name'] . ' (' . $ar['train_number'] . ')'); ?></td>
            <td><?php echo e($ar['from_name']); ?></td>
            <td><?php echo e($ar['to_name']); ?></td>
            <td>&#8377;<?php echo (int)$ar['trainstation_ticketprice']; ?></td>
            <td>
              <a href="Booking.php?tsid=<?php echo (int)$ar['trainstation_id']; ?>&date=<?php echo urlencode($travelDate); ?>" class="btn btn-xs btn-primary">Book</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="../Assets/JQ/jQuery.js"></script>
<script>
function getStation(did, type) {
  var targetSelect = (type === 'from') ? "#sel_station" : "#sel_station2";
  $.ajax({
    url: "../Assets/AjaxPages/AjaxStation.php?did=" + encodeURIComponent(did),
    success: function(html) {
      $(targetSelect).html(html);
    }
  });
}
</script>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
