<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");

$errorMsg = "";
$districts = [];
$districtResult = $Con->query("SELECT district_id, district_name FROM tbl_district ORDER BY district_name");
if ($districtResult) {
    while ($dRow = $districtResult->fetch_assoc()) {
        $districts[] = $dRow;
    }
}

if (isset($_POST["btn_submit"])) {
    $name = trim($_POST["txt_name"] ?? '');
    $email = trim($_POST["txt_email"] ?? '');
    $contact = trim($_POST["txt_contact"] ?? '');
    $address = trim($_POST["txt_address"] ?? '');
    $place = (int)($_POST["sel_place"] ?? 0);
    $password = (string)($_POST["txt_password"] ?? '');
    $confirmPassword = (string)($_POST["txt_confirm_password"] ?? '');

    if ($name === '' || $email === '' || $contact === '' || $address === '' || $place <= 0 || $password === '') {
        $errorMsg = "Please fill in all required fields including District and Place.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Please enter a valid email address.";
    } elseif ($password !== $confirmPassword) {
        $errorMsg = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $errorMsg = "Password must be at least 6 characters long.";
    } else {
        // Check duplicate email across users and admins
        $dupStmt = $Con->prepare("SELECT user_id FROM tbl_user WHERE user_email = ? LIMIT 1");
        $dupStmt->bind_param("s", $email);
        $dupStmt->execute();
        $dupRes = $dupStmt->get_result();
        $exists = $dupRes && $dupRes->num_rows > 0;
        $dupStmt->close();

        if ($exists) {
            $errorMsg = "An account with this email already exists.";
        } else {
            $photoName = "default_user.png";
            if (!empty($_FILES['file_photo']['name']) && $_FILES['file_photo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file_photo']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (!in_array($ext, $allowed, true)) {
                    $errorMsg = "Photo must be a JPG, PNG, GIF, or WEBP image.";
                } else {
                    $uploadDir = __DIR__ . "/../Assets/Files/User/Photos/";
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $photoName = uniqid("user_", true) . "." . $ext;
                    if (!move_uploaded_file($_FILES['file_photo']['tmp_name'], $uploadDir . $photoName)) {
                        $errorMsg = "Failed to upload photo.";
                    }
                }
            }

            if ($errorMsg === "") {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insStmt = $Con->prepare("INSERT INTO tbl_user (user_name, user_email, user_contact, user_address, user_photo, user_password, place_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($insStmt) {
                    $insStmt->bind_param("ssssssi", $name, $email, $contact, $address, $photoName, $hashedPassword, $place);
                    if ($insStmt->execute()) {
                        $insStmt->close();
                        redirect_to("Login.php?registered=1");
                    } else {
                        $errorMsg = "Registration failed: " . $Con->error;
                    }
                    $insStmt->close();
                } else {
                    $errorMsg = "Could not prepare registration query.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>User Registration - RAILCONNECT</title>
  <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" rel="stylesheet">
  <link rel="stylesheet" href="../Assets/Templates/Main/css/open-iconic-bootstrap.min.css">
  <link rel="stylesheet" href="../Assets/Templates/Main/css/style.css">
  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, rgba(26,34,56,0.92), rgba(44,62,80,0.88)), url('../Assets/Templates/Main/images/Train1.jpg') center/cover no-repeat;
    }
    .reg-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 15px 40px rgba(0,0,0,0.25);
      padding: 36px;
      margin: 24px auto;
      max-width: 680px;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-transparent py-3">
    <div class="container">
      <a class="navbar-brand font-weight-bold text-white" href="../Index.php">RAILCONNECT</a>
      <div class="ml-auto">
        <a href="../Index.php" class="btn btn-outline-light btn-sm mr-2">Home</a>
        <a href="Login.php" class="btn btn-primary btn-sm">Login</a>
      </div>
    </div>
  </nav>

  <div class="container pb-5">
    <div class="reg-card">
      <h3 class="mb-1 text-dark font-weight-bold">Create Passenger Account</h3>
      <p class="text-muted mb-4">Register to search trains and book tickets on RAILCONNECT</p>

      <?php if ($errorMsg !== ""): ?>
        <div class="alert alert-danger"><?php echo e($errorMsg); ?></div>
      <?php endif; ?>

      <form action="" method="post" enctype="multipart/form-data">
        <div class="row">
          <div class="col-md-6 form-group">
            <label for="txt_name">Full Name</label>
            <input type="text" class="form-control" name="txt_name" id="txt_name" required value="<?php echo e($_POST['txt_name'] ?? ''); ?>" placeholder="Your name">
          </div>
          <div class="col-md-6 form-group">
            <label for="txt_email">Email</label>
            <input type="email" class="form-control" name="txt_email" id="txt_email" required value="<?php echo e($_POST['txt_email'] ?? ''); ?>" placeholder="you@example.com">
          </div>
          <div class="col-md-6 form-group">
            <label for="txt_contact">Contact Number</label>
            <input type="text" class="form-control" name="txt_contact" id="txt_contact" required pattern="[0-9]{10}" title="Enter a 10-digit phone number" value="<?php echo e($_POST['txt_contact'] ?? ''); ?>" placeholder="10-digit mobile number">
          </div>
          <div class="col-md-6 form-group">
            <label for="file_photo">Profile Photo (Optional)</label>
            <input type="file" class="form-control-file" name="file_photo" id="file_photo" accept="image/*">
          </div>
          <div class="col-md-6 form-group">
            <label for="sel_district">District</label>
            <select name="sel_district" id="sel_district" class="form-control" required onchange="getPlace(this.value)">
              <option value="">---Select District---</option>
              <?php foreach ($districts as $districtRow): ?>
                <option value="<?php echo (int)$districtRow['district_id']; ?>"><?php echo e($districtRow['district_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 form-group">
            <label for="sel_place">Place</label>
            <select name="sel_place" id="sel_place" class="form-control" required>
              <option value="">---Select Place---</option>
            </select>
          </div>
          <div class="col-12 form-group">
            <label for="txt_address">Address</label>
            <textarea name="txt_address" id="txt_address" class="form-control" rows="3" required placeholder="Your address"><?php echo e($_POST['txt_address'] ?? ''); ?></textarea>
          </div>
          <div class="col-md-6 form-group">
            <label for="txt_password">Password</label>
            <input type="password" class="form-control" name="txt_password" id="txt_password" required minlength="6" placeholder="Minimum 6 characters">
          </div>
          <div class="col-md-6 form-group">
            <label for="txt_confirm_password">Confirm Password</label>
            <input type="password" class="form-control" name="txt_confirm_password" id="txt_confirm_password" required minlength="6" placeholder="Retype password">
          </div>
        </div>
        <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block py-2 mt-2">Register</button>
      </form>

      <div class="text-center mt-3">
        <small class="text-muted">Already registered? <a href="Login.php">Login here</a></small>
      </div>
    </div>
  </div>

  <script src="../Assets/JQ/jQuery.js"></script>
  <script>
    function getPlace(did) {
      $.ajax({
        url: "../Assets/AjaxPages/AjaxPlace.php?did=" + encodeURIComponent(did),
        success: function(html) {
          $("#sel_place").html(html);
        }
      });
    }
  </script>
</body>
</html>
