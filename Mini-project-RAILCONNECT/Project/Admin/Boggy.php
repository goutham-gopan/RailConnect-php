<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$trains = [];
if ($tRes = $Con->query("SELECT train_id, train_name, train_number FROM tbl_train ORDER BY train_name")) {
    while ($tRow = $tRes->fetch_assoc()) $trains[] = $tRow;
}

$trainId = isset($_GET['eid']) ? (int)$_GET['eid'] : (isset($_POST['sel_train']) ? (int)$_POST['sel_train'] : 0);
if ($trainId <= 0 && !empty($trains)) {
    $trainId = (int)$trains[0]['train_id'];
}

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $trainIdPost = (int)($_POST["sel_train"] ?? $trainId);
    $number = trim($_POST["txt_num"] ?? '');
    if ($trainIdPost <= 0 || $number === '') {
        $err = "Please select a train and enter a bogie number.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_boggy (boggy_number, train_id) VALUES (?, ?)");
        $stmt->bind_param("si", $number, $trainIdPost);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Boggy.php?eid=" . $trainIdPost . "&added=1");
        }
        $err = "Failed to add bogie.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_boggy WHERE boggy_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Boggy.php?eid=" . $trainId . "&deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Bogie added successfully.";
if (isset($_GET['deleted'])) $msg = "Bogie deleted successfully.";

$bogies = [];
if ($trainId > 0) {
    $stmtList = $Con->prepare("SELECT b.*, t.train_name FROM tbl_boggy b INNER JOIN tbl_train t ON t.train_id = b.train_id WHERE b.train_id = ? ORDER BY b.boggy_number");
    $stmtList->bind_param("i", $trainId);
    $stmtList->execute();
    $resList = $stmtList->get_result();
    while ($row = $resList->fetch_assoc()) $bogies[] = $row;
    $stmtList->close();
}

$pageTitle = "Manage Train Bogies";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add Bogie</h4>
        <form method="post" action="Boggy.php?eid=<?php echo (int)$trainId; ?>">
          <div class="form-group">
            <label for="sel_train">Train</label>
            <select name="sel_train" id="sel_train" class="form-control" onchange="window.location='Boggy.php?eid='+this.value" required>
              <?php foreach ($trains as $tr): ?>
                <option value="<?php echo (int)$tr['train_id']; ?>" <?php echo ((int)$tr['train_id'] === $trainId) ? 'selected' : ''; ?>>
                  <?php echo e($tr['train_name'] . ' (' . $tr['train_number'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="txt_num">Bogie Number / Code</label>
            <input type="text" class="form-control" name="txt_num" id="txt_num" required placeholder="e.g. B1, S1, A1">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Add Bogie</button>
          <a href="Train.php" class="btn btn-light btn-block mt-2">Back to Trains</a>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Bogies on Selected Train</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Train</th>
                <th>Bogie Number</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($bogies)): ?>
                <tr><td colspan="4" class="text-center text-muted">No bogies added for this train yet.</td></tr>
              <?php else: $i = 0; foreach ($bogies as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['train_name']); ?></td>
                  <td><?php echo e($row['boggy_number']); ?></td>
                  <td>
                    <a href="TrainCompartment.php?bid=<?php echo (int)$row['boggy_id']; ?>" class="btn btn-xs btn-info">Compartments</a>
                    <a href="Boggy.php?did=<?php echo (int)$row['boggy_id']; ?>&eid=<?php echo (int)$trainId; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this bogie?')">Delete</a>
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
