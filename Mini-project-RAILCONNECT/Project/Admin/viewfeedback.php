<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_feedback WHERE feedback_id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $stmt->close();
    redirect_to("viewfeedback.php?deleted=1");
}
if (isset($_GET['deleted'])) $msg = "Feedback deleted successfully.";

$feedbacks = [];
$sql = "SELECT f.*, u.user_name, u.user_email
        FROM tbl_feedback f
        LEFT JOIN tbl_user u ON u.user_id = f.user_id
        ORDER BY f.feedback_id DESC";
if ($res = $Con->query($sql)) {
    while ($row = $res->fetch_assoc()) $feedbacks[] = $row;
}

$pageTitle = "Passenger Feedback";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <h4 class="card-title">Feedback Received</h4>
    <div class="table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Passenger</th>
            <th>Date</th>
            <th>Feedback</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($feedbacks)): ?>
            <tr><td colspan="5" class="text-center text-muted">No feedback submitted yet.</td></tr>
          <?php else: $i = 0; foreach ($feedbacks as $row): $i++; ?>
            <tr>
              <td><?php echo $i; ?></td>
              <td>
                <?php echo e($row['user_name'] ?? 'Guest'); ?><br>
                <small class="text-muted"><?php echo e($row['user_email'] ?? ''); ?></small>
              </td>
              <td><?php echo e($row['feedback_date']); ?></td>
              <td><?php echo e($row['feedback_content']); ?></td>
              <td>
                <a href="viewfeedback.php?did=<?php echo (int)$row['feedback_id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this feedback?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
