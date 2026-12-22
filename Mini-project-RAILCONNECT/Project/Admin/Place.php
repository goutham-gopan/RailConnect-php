<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";

if (isset($_POST["txt_btn"])) {
    $district = (int)($_POST['sel_district'] ?? 0);
    $place = trim($_POST['txt_place'] ?? '');
    if ($district <= 0 || $place === '') {
        $err = "Please select a district and enter a place name.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_place (place_name, district_id) VALUES (?, ?)");
        $stmt->bind_param("si", $place, $district);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Place.php?added=1");
        }
        $err = "Failed to add place.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_place WHERE place_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Place.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Place added successfully.";
if (isset($_GET['deleted'])) $msg = "Place deleted successfully.";

$districts = [];
if ($dRes = $Con->query("SELECT * FROM tbl_district ORDER BY district_name")) {
    while ($dRow = $dRes->fetch_assoc()) $districts[] = $dRow;
}

$places = [];
$pSql = "SELECT p.place_id, p.place_name, d.district_name FROM tbl_place p LEFT JOIN tbl_district d ON d.district_id = p.district_id ORDER BY d.district_name, p.place_name";
if ($pRes = $Con->query($pSql)) {
    while ($pRow = $pRes->fetch_assoc()) $places[] = $pRow;
}

$pageTitle = "Manage Places";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add Place</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="sel_district">District</label>
            <select name="sel_district" id="sel_district" class="form-control" required>
              <option value="">---Select District---</option>
              <?php foreach ($districts as $d): ?>
                <option value="<?php echo (int)$d['district_id']; ?>"><?php echo e($d['district_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="txt_place">Place Name</label>
            <input type="text" class="form-control" name="txt_place" id="txt_place" required placeholder="e.g. Muvattupuzha">
          </div>
          <button type="submit" name="txt_btn" id="txt_btn" class="btn btn-primary btn-block">Add Place</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Place List</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>District</th>
                <th>Place</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($places)): ?>
                <tr><td colspan="4" class="text-center text-muted">No places found.</td></tr>
              <?php else: $i = 0; foreach ($places as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['district_name'] ?? 'N/A'); ?></td>
                  <td><?php echo e($row['place_name']); ?></td>
                  <td>
                    <a href="Place.php?did=<?php echo (int)$row['place_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this place?')">Delete</a>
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
