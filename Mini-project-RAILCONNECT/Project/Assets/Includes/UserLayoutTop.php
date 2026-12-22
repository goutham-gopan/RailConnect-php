<?php
if (!isset($pageTitle)) {
    $pageTitle = "RAILCONNECT";
}
$currentPage = basename($_SERVER['PHP_SELF']);
$userNameNav = "Passenger";
if (!empty($_SESSION['uid']) && isset($Con)) {
    $uidTmp = (int)$_SESSION['uid'];
    $stmtNav = $Con->prepare("SELECT user_name FROM tbl_user WHERE user_id = ?");
    if ($stmtNav) {
        $stmtNav->bind_param("i", $uidTmp);
        $stmtNav->execute();
        $resNav = $stmtNav->get_result();
        if ($rowNav = $resNav->fetch_assoc()) {
            $userNameNav = $rowNav['user_name'];
        }
        $stmtNav->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <title><?php echo e($pageTitle); ?> - RAILCONNECT</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://fonts.googleapis.com/css?family=Poppins:200,300,400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="../Assets/Templates/Main/css/open-iconic-bootstrap.min.css">
    <link rel="stylesheet" href="../Assets/Templates/Main/css/animate.css">
    <link rel="stylesheet" href="../Assets/Templates/Main/css/icomoon.css">
    <link rel="stylesheet" href="../Assets/Templates/Main/css/ionicons.min.css">
    <link rel="stylesheet" href="../Assets/Templates/Main/css/style.css">
    <style>
      .rc-inner-hero {
        background: linear-gradient(135deg, rgba(24,33,52,0.88), rgba(44,62,80,0.82)), url('../Assets/Templates/Main/images/Train1.jpg') center/cover no-repeat;
        padding: 110px 0 45px;
        color: #fff;
      }
      .rc-card {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        padding: 28px;
        margin-bottom: 24px;
      }
      .ftco-navbar-light { background: #1a2238 !important; position: fixed; top: 0; left: 0; right: 0; z-index: 1030; }
      .ftco-navbar-light .navbar-brand, .ftco-navbar-light .navbar-nav > .nav-item > .nav-link { color: #fff !important; }
      .ftco-navbar-light .navbar-nav > .nav-item.active > .nav-link { color: #f85959 !important; font-weight: 600; }
    </style>
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark ftco_navbar ftco-navbar-light" id="ftco-navbar">
      <div class="container">
        <a class="navbar-brand" href="HomePage.php">RAILCONNECT</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#ftco-nav" aria-controls="ftco-nav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="oi oi-menu"></span> Menu
        </button>
        <div class="collapse navbar-collapse" id="ftco-nav">
          <ul class="navbar-nav ml-auto">
            <li class="nav-item <?php echo $currentPage === 'HomePage.php' ? 'active' : ''; ?>"><a href="HomePage.php" class="nav-link">Home</a></li>
            <li class="nav-item <?php echo $currentPage === 'TrainStation.php' ? 'active' : ''; ?>"><a href="TrainStation.php" class="nav-link">Search Trains</a></li>
            <li class="nav-item <?php echo $currentPage === 'Booking.php' ? 'active' : ''; ?>"><a href="Booking.php" class="nav-link">My Bookings</a></li>
            <li class="nav-item <?php echo $currentPage === 'Payment.php' ? 'active' : ''; ?>"><a href="Payment.php" class="nav-link">Payments</a></li>
            <li class="nav-item <?php echo $currentPage === 'Complaint.php' ? 'active' : ''; ?>"><a href="Complaint.php" class="nav-link">Complaint</a></li>
            <li class="nav-item <?php echo $currentPage === 'Feedback.php' ? 'active' : ''; ?>"><a href="Feedback.php" class="nav-link">Feedback</a></li>
            <li class="nav-item <?php echo in_array($currentPage, ['MyProfile.php', 'EditProfile.php', 'ChangePassword.php'], true) ? 'active' : ''; ?>"><a href="MyProfile.php" class="nav-link"><?php echo e($userNameNav); ?></a></li>
            <li class="nav-item"><a href="../Guest/Logout.php" class="nav-link">Logout</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <div class="rc-inner-hero">
      <div class="container">
        <h2 class="mb-1 text-white"><?php echo e($pageTitle); ?></h2>
        <p class="mb-0 text-white-50">RAILCONNECT Passenger Portal</p>
      </div>
    </div>

    <section class="py-5">
      <div class="container">
