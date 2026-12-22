<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";
$eid = 0;
$name = "";
$number = "";
$details = "";

if (isset($_GET['eid'])) {
    $eid = (int)$_GET['eid'];
    $stmtEdit = $Con->prepare("SELECT * FROM tbl_train WHERE train_id = ?");
    $stmtEdit->bind_param("i", $eid);
    $stmtEdit->execute();
    $editRes = $stmtEdit->get_result();
    if ($editRow = $editRes->fetch_assoc()) {
        $name = $editRow['train_name'];
        $number = $editRow['train_number'];
        $details = $editRow['train_details'];
    } else {
        $eid = 0;
    }
    $stmtEdit->close();
}

if (isset($_POST["btn_submit"])) {
    $postEid = (int)($_POST['txt_eid'] ?? 0);
    $name = trim($_POST['txt_name'] ?? '');
    $number = trim($_POST['txt_num'] ?? '');
    $details = trim($_POST['txt_details'] ?? '');

    if ($name === '' || $number === '') {
        $err = "Train name and number are required.";
    } elseif ($postEid === 0) {
        $stmt = $Con->prepare("INSERT INTO tbl_train (train_name, train_number, train_details) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $number, $details);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Train.php?added=1");
        }
        $err = "Failed to insert train.";
        $stmt->close();
    } else {
        $stmt = $Con->prepare("UPDATE tbl_train SET train_name = ?, train_number = ?, train_details = ? WHERE train_id = ?");
        $stmt->bind_param("sssi", $name, $number, $details, $postEid);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Train.php?updated=1");
        }
        $err = "Failed to update train.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_train WHERE train_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Train.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Train added successfully.";
if (isset($_GET['updated'])) $msg = "Train updated successfully.";
if (isset($_GET['deleted'])) $msg = "Train deleted successfully.";

$trains = [];
if ($res = $Con->query("SELECT * FROM tbl_train ORDER BY train_name")) {
    while ($row = $res->fetch_assoc()) $trains[] = $row;
}

$pageTitle = "Manage Trains";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title"><?php echo $eid > 0 ? "Edit Train" : "Add Train"; ?></h4>
        <form method="post" action="Train.php">
          <input type="hidden" name="txt_eid" value="<?php echo (int)$eid; ?>">
          <div class="form-group">
            <label for="txt_name">Train Name</label>
            <input type="text" class="form-control" name="txt_name" id="txt_name" required value="<?php echo e($name); ?>" placeholder="e.g. Vande Bharat Express">
          </div>
          <div class="form-group">
            <label for="txt_num">Train Number</label>
            <input type="text" class="form-control" name="txt_num" id="txt_num" required value="<?php echo e($number); ?>" placeholder="e.g. 20634">
          </div>
          <div class="form-group">
            <label for="txt_details">Details</label>
            <input type="text" class="form-control" name="txt_details" id="txt_details" value="<?php echo e($details); ?>" placeholder="Service type / schedule">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">
            <?php echo $eid > 0 ? "Update Train" : "Add Train"; ?>
          </button>
          <?php if ($eid > 0): ?>
            <a href="Train.php" class="btn btn-light btn-block mt-2">Cancel Edit</a>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Train Fleet</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Number</th>
                <th>Details</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($trains)): ?>
                <tr><td colspan="5" class="text-center text-muted">No trains found.</td></tr>
              <?php else: $i = 0; foreach ($trains as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['train_name']); ?></td>
                  <td><?php echo e($row['train_number']); ?></td>
                  <td><?php echo e($row['train_details']); ?></td>
                  <td>
                    <a href="Train.php?eid=<?php echo (int)$row['train_id']; ?>" class="btn btn-xs btn-warning mb-1">Edit</a>
                    <a href="Boggy.php?eid=<?php echo (int)$row['train_id']; ?>" class="btn btn-xs btn-info mb-1">Bogies</a>
                    <a href="TrainStation.php?tid=<?php echo (int)$row['train_id']; ?>" class="btn btn-xs btn-success mb-1">Routes</a>
                    <a href="Train.php?did=<?php echo (int)$row['train_id']; ?>" class="btn btn-xs btn-danger mb-1" onclick="return confirm('Delete this train?')">Delete</a>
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
