<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$uid = require_user();

$msg = "";
$err = "";

if (isset($_POST['btn_submit'])) {
    $currentPass = (string)($_POST['txt_oldpassword'] ?? '');
    $newPass = (string)($_POST['txt_newpassword'] ?? '');
    $rePass = (string)($_POST['txt_retypepassword'] ?? '');

    $stmt = $Con->prepare("SELECT user_password FROM tbl_user WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $userData = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$userData) {
        redirect_to("../Guest/Logout.php");
    }

    if (!verify_password_and_upgrade($Con, 'tbl_user', 'user_id', 'user_password', $uid, $currentPass, $userData['user_password'])) {
        $err = "Current password is incorrect.";
    } elseif (strlen($newPass) < 6) {
        $err = "New password must be at least 6 characters long.";
    } elseif ($newPass !== $rePass) {
        $err = "New password and retype password do not match.";
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upStmt = $Con->prepare("UPDATE tbl_user SET user_password = ? WHERE user_id = ?");
        $upStmt->bind_param("si", $newHash, $uid);
        if ($upStmt->execute()) {
            $upStmt->close();
            redirect_to("ChangePassword.php?updated=1");
        }
        $err = "Failed to update password.";
        $upStmt->close();
    }
}

if (isset($_GET['updated'])) {
    $msg = "Password changed successfully.";
}

$pageTitle = "Change Password";
include("../Assets/Includes/UserLayoutTop.php");
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="rc-card">
      <h4 class="mb-3">Update Account Password</h4>
      <?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

      <form method="post" action="">
        <div class="form-group">
          <label for="txt_oldpassword">Current Password</label>
          <input type="password" class="form-control" name="txt_oldpassword" id="txt_oldpassword" required>
        </div>
        <div class="form-group">
          <label for="txt_newpassword">New Password</label>
          <input type="password" class="form-control" name="txt_newpassword" id="txt_newpassword" required minlength="6">
        </div>
        <div class="form-group">
          <label for="txt_retypepassword">Retype New Password</label>
          <input type="password" class="form-control" name="txt_retypepassword" id="txt_retypepassword" required minlength="6">
        </div>
        <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary">Update Password</button>
        <a href="MyProfile.php" class="btn btn-outline-secondary ml-2">Back to Profile</a>
      </form>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
