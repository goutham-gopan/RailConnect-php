<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$uid = require_user();

$stmt = $Con->prepare("SELECT u.*, p.place_name, d.district_name
                       FROM tbl_user u
                       LEFT JOIN tbl_place p ON p.place_id = u.place_id
                       LEFT JOIN tbl_district d ON d.district_id = p.district_id
                       WHERE u.user_id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$userData) {
    redirect_to("../Guest/Logout.php");
}

$photoPath = "../Assets/Files/User/Photos/" . $userData['user_photo'];
$hasPhoto = !empty($userData['user_photo']) && file_exists(__DIR__ . "/../Assets/Files/User/Photos/" . $userData['user_photo']);

$pageTitle = "My Profile";
include("../Assets/Includes/UserLayoutTop.php");
?>

<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="rc-card">
      <div class="row align-items-center">
        <div class="col-md-4 text-center mb-3 mb-md-0">
          <?php if ($hasPhoto): ?>
            <img src="<?php echo e($photoPath); ?>" alt="Profile Photo" class="img-fluid rounded-circle shadow-sm" style="width: 160px; height: 160px; object-fit: cover;">
          <?php else: ?>
            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 140px; height: 140px; font-size: 3rem;">
              <?php echo e(strtoupper(substr($userData['user_name'], 0, 1))); ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="col-md-8">
          <h3 class="mb-3"><?php echo e($userData['user_name']); ?></h3>
          <table class="table table-sm table-borderless mb-3">
            <tr><th style="width: 120px;">Email</th><td><?php echo e($userData['user_email']); ?></td></tr>
            <tr><th>Contact</th><td><?php echo e($userData['user_contact']); ?></td></tr>
            <tr><th>Address</th><td><?php echo e($userData['user_address']); ?></td></tr>
            <tr><th>District</th><td><?php echo e($userData['district_name'] ?? 'N/A'); ?></td></tr>
            <tr><th>Place</th><td><?php echo e($userData['place_name'] ?? 'N/A'); ?></td></tr>
          </table>
          <a href="EditProfile.php" class="btn btn-primary btn-sm mr-2">Edit Profile</a>
          <a href="ChangePassword.php" class="btn btn-outline-secondary btn-sm">Change Password</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
