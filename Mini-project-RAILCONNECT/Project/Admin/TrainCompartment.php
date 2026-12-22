<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$bogiesAll = [];
$bSql = "SELECT b.boggy_id, b.boggy_number, t.train_id, t.train_name FROM tbl_boggy b INNER JOIN tbl_train t ON t.train_id = b.train_id ORDER BY t.train_name, b.boggy_number";
if ($bRes = $Con->query($bSql)) {
    while ($bRow = $bRes->fetch_assoc()) $bogiesAll[] = $bRow;
}

$bid = isset($_GET['bid']) ? (int)$_GET['bid'] : (isset($_POST['sel_boggy']) ? (int)$_POST['sel_boggy'] : 0);
if ($bid <= 0 && !empty($bogiesAll)) {
    $bid = (int)$bogiesAll[0]['boggy_id'];
}

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $boggyPost = (int)($_POST["sel_boggy"] ?? $bid);
    $compartment = (int)($_POST["sel_compartment"] ?? 0);
    if ($boggyPost <= 0 || $compartment <= 0) {
        $err = "Please select both a bogie and a compartment type.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_traincompartment (compartment_id, boggy_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $compartment, $boggyPost);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("TrainCompartment.php?bid=" . $boggyPost . "&added=1");
        }
        $err = "Failed to assign compartment.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_traincompartment WHERE traincompartment_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("TrainCompartment.php?bid=" . $bid . "&deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Compartment assigned to bogie.";
if (isset($_GET['deleted'])) $msg = "Assignment removed.";

$compTypes = [];
if ($cRes = $Con->query("SELECT * FROM tbl_compartment ORDER BY compartment_name")) {
    while ($cRow = $cRes->fetch_assoc()) $compTypes[] = $cRow;
}

$assigned = [];
if ($bid > 0) {
    $stmtList = $Con->prepare("SELECT tc.traincompartment_id, b.boggy_number, b.train_id, c.compartment_name, t.train_name
                               FROM tbl_traincompartment tc
                               INNER JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
                               INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
                               INNER JOIN tbl_train t ON t.train_id = b.train_id
                               WHERE tc.boggy_id = ?");
    $stmtList->bind_param("i", $bid);
    $stmtList->execute();
    $resList = $stmtList->get_result();
    while ($row = $resList->fetch_assoc()) $assigned[] = $row;
    $stmtList->close();
}

$pageTitle = "Bogie Compartments";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Assign Compartment</h4>
        <form method="post" action="TrainCompartment.php?bid=<?php echo (int)$bid; ?>">
          <div class="form-group">
            <label for="sel_boggy">Train &amp; Bogie</label>
            <select name="sel_boggy" id="sel_boggy" class="form-control" onchange="window.location='TrainCompartment.php?bid='+this.value" required>
              <?php foreach ($bogiesAll as $b): ?>
                <option value="<?php echo (int)$b['boggy_id']; ?>" <?php echo ((int)$b['boggy_id'] === $bid) ? 'selected' : ''; ?>>
                  <?php echo e($b['train_name'] . ' - Bogie ' . $b['boggy_number']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="sel_compartment">Compartment Type</label>
            <select name="sel_compartment" id="sel_compartment" class="form-control" required>
              <option value="">---Select Compartment---</option>
              <?php foreach ($compTypes as $c): ?>
                <option value="<?php echo (int)$c['compartment_id']; ?>"><?php echo e($c['compartment_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Assign</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Assigned Compartments</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Train</th>
                <th>Bogie</th>
                <th>Compartment</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($assigned)): ?>
                <tr><td colspan="5" class="text-center text-muted">No compartments assigned to this bogie yet.</td></tr>
              <?php else: $i = 0; foreach ($assigned as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['train_name']); ?></td>
                  <td><?php echo e($row['boggy_number']); ?></td>
                  <td><?php echo e($row['compartment_name']); ?></td>
                  <td>
                    <a href="Seat.php?tcid=<?php echo (int)$row['traincompartment_id']; ?>" class="btn btn-xs btn-info">Manage Seats</a>
                    <a href="TrainCompartment.php?did=<?php echo (int)$row['traincompartment_id']; ?>&bid=<?php echo (int)$bid; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Remove this assignment?')">Delete</a>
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
