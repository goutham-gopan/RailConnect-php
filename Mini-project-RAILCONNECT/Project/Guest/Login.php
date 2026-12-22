<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");

if (!empty($_SESSION['uid'])) {
    redirect_to("../User/HomePage.php");
}
if (!empty($_SESSION['aid'])) {
    redirect_to("../Admin/Homepage.php");
}

$errorMsg = "";
$successMsg = isset($_GET['registered']) ? "Registration successful! Please log in with your email and password." : "";

if (isset($_POST["btn_login"])) {
    $email = trim($_POST['txt_email'] ?? '');
    $password = (string)($_POST['txt_password'] ?? '');

    if ($email === '' || $password === '') {
        $errorMsg = "Please enter both email and password.";
    } else {
        $loggedIn = false;

        // Check User login
        $stmtUser = $Con->prepare("SELECT user_id, user_password FROM tbl_user WHERE user_email = ? LIMIT 1");
        if ($stmtUser) {
            $stmtUser->bind_param("s", $email);
            $stmtUser->execute();
            $resUser = $stmtUser->get_result();
            if ($userData = $resUser->fetch_assoc()) {
                if (verify_password_and_upgrade($Con, 'tbl_user', 'user_id', 'user_password', (int)$userData['user_id'], $password, $userData['user_password'])) {
                    session_regenerate_id(true);
                    $_SESSION['uid'] = (int)$userData['user_id'];
                    $stmtUser->close();
                    redirect_to("../User/HomePage.php");
                }
            }
            $stmtUser->close();
        }

        // Check Admin login
        if (!$loggedIn) {
            $stmtAdmin = $Con->prepare("SELECT admin_id, admin_password FROM tbl_admin WHERE admin_email = ? LIMIT 1");
            if ($stmtAdmin) {
                $stmtAdmin->bind_param("s", $email);
                $stmtAdmin->execute();
                $resAdmin = $stmtAdmin->get_result();
                if ($adminData = $resAdmin->fetch_assoc()) {
                    if (verify_password_and_upgrade($Con, 'tbl_admin', 'admin_id', 'admin_password', (int)$adminData['admin_id'], $password, $adminData['admin_password'])) {
                        session_regenerate_id(true);
                        $_SESSION['aid'] = (int)$adminData['admin_id'];
                        $stmtAdmin->close();
                        redirect_to("../Admin/Homepage.php");
                    }
                }
                $stmtAdmin->close();
            }
        }

        $errorMsg = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Login - RAILCONNECT</title>
  <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" rel="stylesheet">
  <link rel="stylesheet" href="../Assets/Templates/Main/css/open-iconic-bootstrap.min.css">
  <link rel="stylesheet" href="../Assets/Templates/Main/css/style.css">
  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, rgba(26,34,56,0.92), rgba(44,62,80,0.88)), url('../Assets/Templates/Main/images/Train1.jpg') center/cover no-repeat;
      display: flex;
      flex-direction: column;
    }
    .login-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 15px 40px rgba(0,0,0,0.25);
      padding: 36px;
      width: 100%;
      max-width: 430px;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark bg-transparent py-3">
    <div class="container">
      <a class="navbar-brand font-weight-bold text-white" href="../Index.php">RAILCONNECT</a>
      <div class="ml-auto">
        <a href="../Index.php" class="btn btn-outline-light btn-sm mr-2">Home</a>
        <a href="UserRegistration.php" class="btn btn-primary btn-sm">Register</a>
      </div>
    </div>
  </nav>

  <div class="container flex-grow-1 d-flex align-items-center justify-content-center py-4">
    <div class="login-card">
      <h3 class="mb-1 text-dark font-weight-bold">Welcome Back</h3>
      <p class="text-muted mb-4">Sign in to your RAILCONNECT account</p>

      <?php if ($successMsg !== ""): ?>
        <div class="alert alert-success"><?php echo e($successMsg); ?></div>
      <?php endif; ?>
      <?php if ($errorMsg !== ""): ?>
        <div class="alert alert-danger"><?php echo e($errorMsg); ?></div>
      <?php endif; ?>

      <form method="post" action="">
        <div class="form-group">
          <label for="txt_email">Email Address</label>
          <input type="email" class="form-control" name="txt_email" id="txt_email" required value="<?php echo e($_POST['txt_email'] ?? ''); ?>" placeholder="Enter your email">
        </div>
        <div class="form-group">
          <label for="txt_password">Password</label>
          <input type="password" class="form-control" name="txt_password" id="txt_password" required placeholder="Enter your password">
        </div>
        <button type="submit" name="btn_login" id="btn_login" class="btn btn-primary btn-block py-2 mt-3">Login</button>
      </form>

      <div class="text-center mt-4">
        <small class="text-muted">Don't have an account? <a href="UserRegistration.php">Register here</a></small>
      </div>
    </div>
  </div>
</body>
</html>
