<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $name = trim($_POST["txt_name"] ?? '');
    if ($name === '') {
        $err = "Please enter a compartment type name.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_compartment (compartment_name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Compartment.php?added=1");
        }
        $err = "Failed to add compartment.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_compartment WHERE compartment_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Compartment.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Compartment type added.";
if (isset($_GET['deleted'])) $msg = "Compartment type deleted.";

$compartments = [];
if ($res = $Con->query("SELECT * FROM tbl_compartment ORDER BY compartment_name")) {
    while ($row = $res->fetch_assoc()) $compartments[] = $row;
}

$pageTitle = "Manage Compartment Types";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add Compartment Type</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="txt_name">Compartment Name</label>
            <input type="text" class="form-control" name="txt_name" id="txt_name" required placeholder="e.g. Sleeper (SL)">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Add Compartment</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Compartment Types</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Compartment Name</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($compartments)): ?>
                <tr><td colspan="3" class="text-center text-muted">No compartments found.</td></tr>
              <?php else: $i = 0; foreach ($compartments as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['compartment_name']); ?></td>
                  <td>
                    <a href="Compartment.php?did=<?php echo (int)$row['compartment_id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this compartment type?')">Delete</a>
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
