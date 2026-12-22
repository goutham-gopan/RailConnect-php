<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $statename = trim($_POST["txt_statename"] ?? '');
    if ($statename === '') {
        $err = "Please enter a state name.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_state (state_name) VALUES (?)");
        $stmt->bind_param("s", $statename);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("State.php?added=1");
        }
        $err = "Failed to add state.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_state WHERE state_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("State.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "State added successfully.";
if (isset($_GET['deleted'])) $msg = "State deleted successfully.";

$states = [];
if ($res = $Con->query("SELECT * FROM tbl_state ORDER BY state_name")) {
    while ($row = $res->fetch_assoc()) {
        $states[] = $row;
    }
}

$pageTitle = "Manage States";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add State</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="txt_statename">State Name</label>
            <input type="text" class="form-control" name="txt_statename" id="txt_statename" required placeholder="e.g. Kerala">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Add State</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">State List</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>State Name</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($states)): ?>
                <tr><td colspan="3" class="text-center text-muted">No states found.</td></tr>
              <?php else: $i = 0; foreach ($states as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['state_name']); ?></td>
                  <td>
                    <a href="State.php?did=<?php echo (int)$row['state_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this state?')">Delete</a>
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
