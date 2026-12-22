<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$uid = require_user();

$err = "";
$msg = "";

$stmt = $Con->prepare("SELECT * FROM tbl_user WHERE user_id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$userData) {
    redirect_to("../Guest/Logout.php");
}

if (isset($_POST['txt_submit'])) {
    $name = trim($_POST['txt_name'] ?? '');
    $email = trim($_POST['txt_email'] ?? '');
    $contact = trim($_POST['txt_contact'] ?? '');
    $address = trim($_POST['txt_address'] ?? '');

    if ($name === '' || $email === '' || $contact === '' || $address === '') {
        $err = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "Please enter a valid email address.";
    } else {
        $dupStmt = $Con->prepare("SELECT user_id FROM tbl_user WHERE user_email = ? AND user_id != ? LIMIT 1");
        $dupStmt->bind_param("si", $email, $uid);
        $dupStmt->execute();
        $exists = $dupStmt->get_result()->num_rows > 0;
        $dupStmt->close();

        if ($exists) {
            $err = "This email is already in use by another account.";
        } else {
            $upStmt = $Con->prepare("UPDATE tbl_user SET user_name = ?, user_email = ?, user_contact = ?, user_address = ? WHERE user_id = ?");
            $upStmt->bind_param("ssssi", $name, $email, $contact, $address, $uid);
            if ($upStmt->execute()) {
                $upStmt->close();
                redirect_to("EditProfile.php?updated=1");
            }
            $err = "Failed to update profile.";
            $upStmt->close();
        }
    }
}

if (isset($_GET['updated'])) {
    $msg = "Profile updated successfully.";
}

$pageTitle = "Edit Profile";
include("../Assets/Includes/UserLayoutTop.php");
?>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="rc-card">
      <h4 class="mb-3">Update Profile Details</h4>
      <?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

      <form method="post" action="">
        <div class="form-group">
          <label for="txt_name">Full Name</label>
          <input type="text" class="form-control" name="txt_name" id="txt_name" required value="<?php echo e($userData['user_name']); ?>">
        </div>
        <div class="form-group">
          <label for="txt_email">Email</label>
          <input type="email" class="form-control" name="txt_email" id="txt_email" required value="<?php echo e($userData['user_email']); ?>">
        </div>
        <div class="form-group">
          <label for="txt_contact">Contact Number</label>
          <input type="text" class="form-control" name="txt_contact" id="txt_contact" required value="<?php echo e($userData['user_contact']); ?>">
        </div>
        <div class="form-group">
          <label for="txt_address">Address</label>
          <textarea name="txt_address" id="txt_address" class="form-control" rows="4" required><?php echo e($userData['user_address']); ?></textarea>
        </div>
        <button type="submit" name="txt_submit" id="txt_submit" class="btn btn-primary">Save Changes</button>
        <a href="MyProfile.php" class="btn btn-outline-secondary ml-2">Back to Profile</a>
      </form>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
