<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";

if (isset($_POST["txt_btn"])) {
    $state = (int)($_POST['sel_state'] ?? 0);
    $district = trim($_POST['txt_district'] ?? '');
    if ($state <= 0 || $district === '') {
        $err = "Please select a state and enter a district name.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_district (district_name, state_id) VALUES (?, ?)");
        $stmt->bind_param("si", $district, $state);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("District.php?added=1");
        }
        $err = "Failed to add district.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_district WHERE district_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("District.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "District added successfully.";
if (isset($_GET['deleted'])) $msg = "District deleted successfully.";

$states = [];
if ($sRes = $Con->query("SELECT * FROM tbl_state ORDER BY state_name")) {
    while ($sRow = $sRes->fetch_assoc()) $states[] = $sRow;
}

$districts = [];
$dSql = "SELECT d.district_id, d.district_name, s.state_name FROM tbl_district d LEFT JOIN tbl_state s ON s.state_id = d.state_id ORDER BY s.state_name, d.district_name";
if ($dRes = $Con->query($dSql)) {
    while ($dRow = $dRes->fetch_assoc()) $districts[] = $dRow;
}

$pageTitle = "Manage Districts";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add District</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="sel_state">State</label>
            <select name="sel_state" id="sel_state" class="form-control" required>
              <option value="">---Select State---</option>
              <?php foreach ($states as $s): ?>
                <option value="<?php echo (int)$s['state_id']; ?>"><?php echo e($s['state_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="txt_district">District Name</label>
            <input type="text" class="form-control" name="txt_district" id="txt_district" required placeholder="e.g. Ernakulam">
          </div>
          <button type="submit" name="txt_btn" id="txt_btn" class="btn btn-primary btn-block">Add District</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">District List</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>State</th>
                <th>District</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($districts)): ?>
                <tr><td colspan="4" class="text-center text-muted">No districts found.</td></tr>
              <?php else: $i = 0; foreach ($districts as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['state_name'] ?? 'N/A'); ?></td>
                  <td><?php echo e($row['district_name']); ?></td>
                  <td>
                    <a href="District.php?did=<?php echo (int)$row['district_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this district?')">Delete</a>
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
