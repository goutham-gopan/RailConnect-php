<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $name = trim($_POST['txt_name'] ?? '');
    $district = (int)($_POST['sel_district'] ?? 0);
    if ($name === '' || $district <= 0) {
        $err = "Please enter a station name and select a district.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_station (station_name, district_id) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $district);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Station.php?added=1");
        }
        $err = "Failed to add station.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_station WHERE station_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Station.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Station added successfully.";
if (isset($_GET['deleted'])) $msg = "Station deleted successfully.";

$districts = [];
if ($dRes = $Con->query("SELECT * FROM tbl_district ORDER BY district_name")) {
    while ($dRow = $dRes->fetch_assoc()) $districts[] = $dRow;
}

$stations = [];
$sSql = "SELECT s.station_id, s.station_name, d.district_name FROM tbl_station s LEFT JOIN tbl_district d ON d.district_id = s.district_id ORDER BY d.district_name, s.station_name";
if ($sRes = $Con->query($sSql)) {
    while ($sRow = $sRes->fetch_assoc()) $stations[] = $sRow;
}

$pageTitle = "Manage Stations";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add Station</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="txt_name">Station Name</label>
            <input type="text" class="form-control" name="txt_name" id="txt_name" required placeholder="e.g. Ernakulam Junction">
          </div>
          <div class="form-group">
            <label for="sel_district">District</label>
            <select name="sel_district" id="sel_district" class="form-control" required>
              <option value="">---Select District---</option>
              <?php foreach ($districts as $d): ?>
                <option value="<?php echo (int)$d['district_id']; ?>"><?php echo e($d['district_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Add Station</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Station List</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Station Name</th>
                <th>District</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($stations)): ?>
                <tr><td colspan="4" class="text-center text-muted">No stations found.</td></tr>
              <?php else: $i = 0; foreach ($stations as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['station_name']); ?></td>
                  <td><?php echo e($row['district_name'] ?? 'N/A'); ?></td>
                  <td>
                    <a href="Station.php?did=<?php echo (int)$row['station_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this station?')">Delete</a>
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

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
