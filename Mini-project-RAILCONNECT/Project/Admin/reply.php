<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$cid = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
if ($cid <= 0) {
    redirect_to("ViewComplaint.php");
}

$err = "";
if (isset($_POST["btn_submit"])) {
    $reply = trim($_POST["txt_reply"] ?? '');
    if ($reply === '') {
        $err = "Please enter a reply message.";
    } else {
        $stmt = $Con->prepare("UPDATE tbl_complaint SET complaint_replay = ?, complaint_status = 1 WHERE complaint_id = ?");
        $stmt->bind_param("si", $reply, $cid);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("ViewComplaint.php?replied=1");
        }
        $err = "Failed to save reply.";
        $stmt->close();
    }
}

$complaint = null;
$stmtSel = $Con->prepare("SELECT c.*, u.user_name, u.user_email FROM tbl_complaint c LEFT JOIN tbl_user u ON u.user_id = c.user_id WHERE c.complaint_id = ?");
$stmtSel->bind_param("i", $cid);
$stmtSel->execute();
$resSel = $stmtSel->get_result();
$complaint = $resSel->fetch_assoc();
$stmtSel->close();

if (!$complaint) {
    redirect_to("ViewComplaint.php");
}

$pageTitle = "Reply to Complaint";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Complaint #<?php echo (int)$complaint['complaint_id']; ?></h4>
        <p><strong>Passenger:</strong> <?php echo e($complaint['user_name'] ?? 'Guest'); ?> (<?php echo e($complaint['user_email'] ?? '-'); ?>)</p>
        <p><strong>Date:</strong> <?php echo e($complaint['complaint_date']); ?></p>
        <div class="p-3 bg-light border rounded mb-4">
          <?php echo e($complaint['complaint_content']); ?>
        </div>

        <form method="post" action="">
          <div class="form-group">
            <label for="txt_reply">Your Reply</label>
            <textarea class="form-control" name="txt_reply" id="txt_reply" rows="5" required placeholder="Write your response..."><?php echo e($complaint['complaint_replay']); ?></textarea>
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary">Send Reply</button>
          <a href="ViewComplaint.php" class="btn btn-light ml-2">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
