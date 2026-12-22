<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$currentAid = require_admin();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $name = trim($_POST["txt_name"] ?? '');
    $email = trim($_POST["txt_email"] ?? '');
    $password = (string)($_POST["txt_pass"] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $err = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $err = "Password must be at least 6 characters.";
    } else {
        $dupStmt = $Con->prepare("SELECT admin_id FROM tbl_admin WHERE admin_email = ? LIMIT 1");
        $dupStmt->bind_param("s", $email);
        $dupStmt->execute();
        $dupRes = $dupStmt->get_result();
        $exists = $dupRes && $dupRes->num_rows > 0;
        $dupStmt->close();

        if ($exists) {
            $err = "An admin with that email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $Con->prepare("INSERT INTO tbl_admin (admin_name, admin_email, admin_password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $hash);
            if ($stmt->execute()) {
                $stmt->close();
                redirect_to("AdminRegistration.php?added=1");
            }
            $err = "Failed to add admin.";
            $stmt->close();
        }
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    if ($did === $currentAid) {
        $err = "You cannot delete your own currently logged-in admin account.";
    } else {
        $stmt = $Con->prepare("DELETE FROM tbl_admin WHERE admin_id = ?");
        $stmt->bind_param("i", $did);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("AdminRegistration.php?deleted=1");
        }
        $stmt->close();
    }
}

if (isset($_GET['added'])) $msg = "Admin account created successfully.";
if (isset($_GET['deleted'])) $msg = "Admin account deleted.";

$admins = [];
if ($res = $Con->query("SELECT admin_id, admin_name, admin_email FROM tbl_admin ORDER BY admin_name")) {
    while ($row = $res->fetch_assoc()) $admins[] = $row;
}

$pageTitle = "Manage Admins";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Register New Admin</h4>
        <form method="post" action="">
          <div class="form-group">
            <label for="txt_name">Name</label>
            <input type="text" class="form-control" name="txt_name" id="txt_name" required pattern="^[A-Za-z ]+$" title="Letters and spaces only" placeholder="Admin name">
          </div>
          <div class="form-group">
            <label for="txt_email">Email</label>
            <input type="email" class="form-control" name="txt_email" id="txt_email" required placeholder="admin@railconnect.com">
          </div>
          <div class="form-group">
            <label for="txt_pass">Password</label>
            <input type="password" class="form-control" name="txt_pass" id="txt_pass" required minlength="6" placeholder="Minimum 6 characters">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Create Admin</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Admin Accounts</h4>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 0; foreach ($admins as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td>
                    <?php echo e($row['admin_name']); ?>
                    <?php if ((int)$row['admin_id'] === $currentAid): ?>
                      <span class="badge badge-info ml-1">You</span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo e($row['admin_email']); ?></td>
                  <td>
                    <?php if ((int)$row['admin_id'] !== $currentAid): ?>
                      <a href="AdminRegistration.php?did=<?php echo (int)$row['admin_id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this admin?')">Delete</a>
                    <?php else: ?>
                      <span class="text-muted">Active</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
