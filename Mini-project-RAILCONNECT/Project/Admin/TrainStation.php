<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$trains = [];
if ($tRes = $Con->query("SELECT train_id, train_name, train_number FROM tbl_train ORDER BY train_name")) {
    while ($tRow = $tRes->fetch_assoc()) $trains[] = $tRow;
}

$districts = [];
if ($dRes = $Con->query("SELECT district_id, district_name FROM tbl_district ORDER BY district_name")) {
    while ($dRow = $dRes->fetch_assoc()) $districts[] = $dRow;
}

$selectedTid = isset($_GET['tid']) ? (int)$_GET['tid'] : 0;
$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $trainId = (int)($_POST["sel_train"] ?? 0);
    $fromStation = (int)($_POST["sel_fromstation"] ?? 0);
    $toStation = (int)($_POST["sel_tostation"] ?? 0);
    $price = (int)($_POST["txt_price"] ?? 0);

    if ($trainId <= 0 || $fromStation <= 0 || $toStation <= 0 || $price <= 0) {
        $err = "Please select train, departure station, destination station, and a valid fare.";
    } elseif ($fromStation === $toStation) {
        $err = "Departure and destination stations must be different.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_trainstation (fromstation_id, tostation_id, train_id, trainstation_ticketprice) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiii", $fromStation, $toStation, $trainId, $price);
        if ($stmt->execute()) {
            $stmt->close();
            $redir = "TrainStation.php?added=1" . ($selectedTid > 0 ? "&tid=" . $selectedTid : "");
            redirect_to($redir);
        }
        $err = "Failed to add route.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_trainstation WHERE trainstation_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        $redir = "TrainStation.php?deleted=1" . ($selectedTid > 0 ? "&tid=" . $selectedTid : "");
        redirect_to($redir);
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Train route added successfully.";
if (isset($_GET['deleted'])) $msg = "Train route deleted successfully.";

$routes = [];
$rSql = "SELECT ts.trainstation_id, ts.trainstation_ticketprice, t.train_name, t.train_number,
                s1.station_name AS from_station, s2.station_name AS to_station
         FROM tbl_trainstation ts
         INNER JOIN tbl_train t ON t.train_id = ts.train_id
         INNER JOIN tbl_station s1 ON s1.station_id = ts.fromstation_id
         INNER JOIN tbl_station s2 ON s2.station_id = ts.tostation_id";
if ($selectedTid > 0) {
    $rSql .= " WHERE ts.train_id = " . $selectedTid;
}
$rSql .= " ORDER BY t.train_name, s1.station_name";
if ($rRes = $Con->query($rSql)) {
    while ($rRow = $rRes->fetch_assoc()) $routes[] = $rRow;
}

$pageTitle = "Manage Train Routes & Fares";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-5 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Assign Train Route</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="sel_train">Train</label>
            <select name="sel_train" id="sel_train" class="form-control" required>
              <option value="">---Select Train---</option>
              <?php foreach ($trains as $tr): ?>
                <option value="<?php echo (int)$tr['train_id']; ?>" <?php echo ($selectedTid === (int)$tr['train_id']) ? 'selected' : ''; ?>>
                  <?php echo e($tr['train_name'] . ' (' . $tr['train_number'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="sel_fromdistrict">From District</label>
            <select name="sel_fromdistrict" id="sel_fromdistrict" class="form-control" onchange="getStation(this.value, 'from')" required>
              <option value="">---Select District---</option>
              <?php foreach ($districts as $d): ?>
                <option value="<?php echo (int)$d['district_id']; ?>"><?php echo e($d['district_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="sel_fromstation">From Station</label>
            <select name="sel_fromstation" id="sel_fromstation" class="form-control" required>
              <option value="">---Select Station---</option>
            </select>
          </div>
          <div class="form-group">
            <label for="sel_todistrict">To District</label>
            <select name="sel_todistrict" id="sel_todistrict" class="form-control" onchange="getStation(this.value, 'to')" required>
              <option value="">---Select District---</option>
              <?php foreach ($districts as $d): ?>
                <option value="<?php echo (int)$d['district_id']; ?>"><?php echo e($d['district_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="sel_tostation">To Station</label>
            <select name="sel_tostation" id="sel_tostation" class="form-control" required>
              <option value="">---Select Station---</option>
            </select>
          </div>
          <div class="form-group">
            <label for="txt_price">Ticket Fare (&#8377;)</label>
            <input type="number" min="1" class="form-control" name="txt_price" id="txt_price" required placeholder="e.g. 450">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Add Route</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-7 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="card-title mb-0">Configured Train Routes</h4>
          <?php if ($selectedTid > 0): ?>
            <a href="TrainStation.php" class="btn btn-xs btn-outline-secondary">Show All Trains</a>
          <?php endif; ?>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Train</th>
                <th>From</th>
                <th>To</th>
                <th>Fare</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($routes)): ?>
                <tr><td colspan="6" class="text-center text-muted">No routes configured yet.</td></tr>
              <?php else: $i = 0; foreach ($routes as $r): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($r['train_name'] . ' (' . $r['train_number'] . ')'); ?></td>
                  <td><?php echo e($r['from_station']); ?></td>
                  <td><?php echo e($r['to_station']); ?></td>
                  <td>&#8377;<?php echo (int)$r['trainstation_ticketprice']; ?></td>
                  <td>
                    <a href="TrainStation.php?did=<?php echo (int)$r['trainstation_id']; ?><?php echo $selectedTid > 0 ? '&tid=' . $selectedTid : ''; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this route?')">Delete</a>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../Assets/JQ/jQuery.js"></script>
<script>
function getStation(did, type) {
  var target = (type === 'from') ? '#sel_fromstation' : '#sel_tostation';
  $.ajax({
    url: '../Assets/AjaxPages/AjaxStation.php?did=' + encodeURIComponent(did),
    success: function(html) {
      $(target).html(html);
    }
  });
}
</script>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
