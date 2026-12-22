<?php
if (!isset($pageTitle)) {
    $pageTitle = "RAILCONNECT Admin";
}
$adminName = "Admin";
if (!empty($_SESSION['aid']) && isset($Con)) {
    $aidTmp = (int)$_SESSION['aid'];
    $stmtTmp = $Con->prepare("SELECT admin_name FROM tbl_admin WHERE admin_id = ?");
    if ($stmtTmp) {
        $stmtTmp->bind_param("i", $aidTmp);
        $stmtTmp->execute();
        $resTmp = $stmtTmp->get_result();
        if ($rowTmp = $resTmp->fetch_assoc()) {
            $adminName = $rowTmp['admin_name'];
        }
        $stmtTmp->close();
    }
}
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo e($pageTitle); ?> - RAILCONNECT</title>
    <link rel="stylesheet" href="../Assets/Templates/Admin/assets/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../Assets/Templates/Admin/assets/vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="../Assets/Templates/Admin/assets/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../Assets/Templates/Admin/assets/vendors/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="../Assets/Templates/Admin/assets/css/style.css">
    <link rel="shortcut icon" href="../Assets/Templates/Admin/assets/images/favicon.png" />
    <style>
      .navbar-brand-text { font-weight: 700; letter-spacing: 1px; color: #fff !important; font-size: 1.15rem; }
      .content-wrapper { min-height: calc(100vh - 130px); }
    </style>
  </head>
  <body>
    <div class="container-scroller">
      <nav class="navbar default-layout-navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
        <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
          <a class="navbar-brand brand-logo navbar-brand-text" href="Homepage.php"><i class="mdi mdi-train mr-2"></i>RAILCONNECT</a>
          <a class="navbar-brand brand-logo-mini navbar-brand-text" href="Homepage.php"><i class="mdi mdi-train"></i></a>
        </div>
        <div class="navbar-menu-wrapper d-flex align-items-stretch">
          <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="mdi mdi-menu"></span>
          </button>
          <ul class="navbar-nav navbar-nav-right">
            <li class="nav-item nav-profile dropdown">
              <a class="nav-link dropdown-toggle" id="profileDropdown" href="#" data-toggle="dropdown" aria-expanded="false">
                <div class="nav-profile-img">
                  <img src="../Assets/Templates/Admin/assets/images/faces/face28.png" alt="image">
                </div>
                <div class="nav-profile-text">
                  <p class="mb-1 text-black"><?php echo e($adminName); ?></p>
                </div>
              </a>
              <div class="dropdown-menu navbar-dropdown dropdown-menu-right p-0 border-0 font-size-sm" aria-labelledby="profileDropdown" data-x-placement="bottom-end">
                <div class="p-3 text-center bg-primary">
                  <img class="img-avatar img-avatar48 img-avatar-thumb" src="../Assets/Templates/Admin/assets/images/faces/face28.png" alt="">
                  <p class="text-white mt-2 mb-0"><?php echo e($adminName); ?></p>
                </div>
                <div class="p-2">
                  <a class="dropdown-item py-1 d-flex align-items-center justify-content-between" href="AdminRegistration.php">
                    <span>Manage Admins</span>
                    <i class="mdi mdi-account-multiple-plus ml-1"></i>
                  </a>
                  <div role="separator" class="dropdown-divider"></div>
                  <a class="dropdown-item py-1 d-flex align-items-center justify-content-between" href="../Guest/Logout.php">
                    <span>Log Out</span>
                    <i class="mdi mdi-logout ml-1"></i>
                  </a>
                </div>
              </div>
            </li>
          </ul>
          <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
            <span class="mdi mdi-menu"></span>
          </button>
        </div>
      </nav>
      <div class="container-fluid page-body-wrapper">
        <nav class="sidebar sidebar-offcanvas" id="sidebar">
          <ul class="nav">
            <li class="nav-item nav-category">Main</li>
            <li class="nav-item <?php echo $currentPage === 'Homepage.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="Homepage.php">
                <span class="icon-bg"><i class="mdi mdi-view-dashboard menu-icon"></i></span>
                <span class="menu-title">Dashboard</span>
              </a>
            </li>

            <li class="nav-item nav-category">Locations</li>
            <li class="nav-item <?php echo $currentPage === 'State.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="State.php">
                <span class="icon-bg"><i class="mdi mdi-map menu-icon"></i></span>
                <span class="menu-title">States</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'District.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="District.php">
                <span class="icon-bg"><i class="mdi mdi-city menu-icon"></i></span>
                <span class="menu-title">Districts</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'Place.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="Place.php">
                <span class="icon-bg"><i class="mdi mdi-map-marker menu-icon"></i></span>
                <span class="menu-title">Places</span>
              </a>
            </li>

            <li class="nav-item nav-category">Railway Network</li>
            <li class="nav-item <?php echo $currentPage === 'Station.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="Station.php">
                <span class="icon-bg"><i class="mdi mdi-domain menu-icon"></i></span>
                <span class="menu-title">Stations</span>
              </a>
            </li>
            <li class="nav-item <?php echo in_array($currentPage, ['Train.php', 'Boggy.php', 'TrainCompartment.php'], true) ? 'active' : ''; ?>">
              <a class="nav-link" href="Train.php">
                <span class="icon-bg"><i class="mdi mdi-train menu-icon"></i></span>
                <span class="menu-title">Trains &amp; Bogies</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'Compartment.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="Compartment.php">
                <span class="icon-bg"><i class="mdi mdi-view-grid menu-icon"></i></span>
                <span class="menu-title">Compartment Types</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'Seat.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="Seat.php">
                <span class="icon-bg"><i class="mdi mdi-seat-recline-normal menu-icon"></i></span>
                <span class="menu-title">Seats</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'TrainStation.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="TrainStation.php">
                <span class="icon-bg"><i class="mdi mdi-routes menu-icon"></i></span>
                <span class="menu-title">Routes &amp; Fares</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'TrainView.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="TrainView.php">
                <span class="icon-bg"><i class="mdi mdi-ticket-confirmation menu-icon"></i></span>
                <span class="menu-title">Bookings Overview</span>
              </a>
            </li>

            <li class="nav-item nav-category">Support &amp; Admin</li>
            <li class="nav-item <?php echo in_array($currentPage, ['ViewComplaint.php', 'reply.php'], true) ? 'active' : ''; ?>">
              <a class="nav-link" href="ViewComplaint.php">
                <span class="icon-bg"><i class="mdi mdi-comment-alert menu-icon"></i></span>
                <span class="menu-title">Complaints</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'viewfeedback.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="viewfeedback.php">
                <span class="icon-bg"><i class="mdi mdi-message-text menu-icon"></i></span>
                <span class="menu-title">Feedback</span>
              </a>
            </li>
            <li class="nav-item <?php echo $currentPage === 'AdminRegistration.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="AdminRegistration.php">
                <span class="icon-bg"><i class="mdi mdi-shield-account menu-icon"></i></span>
                <span class="menu-title">Admins</span>
              </a>
            </li>
            <li class="nav-item sidebar-user-actions">
              <div class="sidebar-user-menu">
                <a href="../Guest/Logout.php" class="nav-link"><i class="mdi mdi-logout menu-icon"></i>
                  <span class="menu-title">Log Out</span>
                </a>
              </div>
            </li>
          </ul>
        </nav>
        <div class="main-panel">
          <div class="content-wrapper">
            <div class="page-header">
              <h3 class="page-title"><?php echo e($pageTitle); ?></h3>
            </div>
