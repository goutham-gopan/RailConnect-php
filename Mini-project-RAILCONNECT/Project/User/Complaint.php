<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$uid = require_user();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $content = trim($_POST["txt_content"] ?? '');
    if ($content === '') {
        $err = "Please describe your complaint.";
    } else {
        $today = date('Y-m-d');
        $stmt = $Con->prepare("INSERT INTO tbl_complaint (complaint_content, complaint_date, complaint_status, complaint_replay, user_id) VALUES (?, ?, 0, '', ?)");
        $stmt->bind_param("ssi", $content, $today, $uid);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Complaint.php?added=1");
        }
        $err = "Failed to submit complaint.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_complaint WHERE complaint_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $did, $uid);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Complaint.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Complaint submitted. Our team will reply soon.";
if (isset($_GET['deleted'])) $msg = "Complaint deleted.";

$complaints = [];
$stmtList = $Con->prepare("SELECT * FROM tbl_complaint WHERE user_id = ? ORDER BY complaint_id DESC");
$stmtList->bind_param("i", $uid);
$stmtList->execute();
$resList = $stmtList->get_result();
while ($row = $resList->fetch_assoc()) $complaints[] = $row;
$stmtList->close();

$pageTitle = "My Complaints";
include("../Assets/Includes/UserLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-5">
    <div class="rc-card">
      <h4 class="mb-3">Submit a Complaint</h4>
      <form method="post" action="">
        <div class="form-group">
          <label for="txt_content">Complaint Details</label>
          <textarea class="form-control" name="txt_content" id="txt_content" rows="5" required placeholder="Describe the issue you experienced..."></textarea>
        </div>
        <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Submit Complaint</button>
      </form>
    </div>
  </div>

  <div class="col-md-7">
    <div class="rc-card">
      <h4 class="mb-3">Your Complaint History</h4>
      <div class="table-responsive">
        <table class="table table-bordered">
          <thead class="thead-dark">
            <tr>
              <th>#</th>
              <th>Date</th>
              <th>Complaint</th>
              <th>Status</th>
              <th>Admin Reply</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($complaints)): ?>
              <tr><td colspan="6" class="text-center text-muted">No complaints submitted yet.</td></tr>
            <?php else: $i = 0; foreach ($complaints as $row): $i++; ?>
              <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo e($row['complaint_date']); ?></td>
                <td><?php echo e($row['complaint_content']); ?></td>
                <td>
                  <?php if ((int)$row['complaint_status'] === 1): ?>
                    <span class="badge badge-success">Replied</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Pending</span>
                  <?php endif; ?>
                </td>
                <td><?php echo $row['complaint_replay'] !== '' ? e($row['complaint_replay']) : '<span class="text-muted">Awaiting reply</span>'; ?></td>
                <td>
                  <a href="Complaint.php?did=<?php echo (int)$row['complaint_id']; ?>" class="btn btn-xs btn-outline-danger" onclick="return confirm('Delete this complaint?')">Delete</a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/UserLayoutBottom.php"); ?>
