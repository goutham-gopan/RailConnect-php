<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$msg = "";
if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_complaint WHERE complaint_id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $stmt->close();
    redirect_to("ViewComplaint.php?deleted=1");
}
if (isset($_GET['replied'])) $msg = "Reply sent successfully.";
if (isset($_GET['deleted'])) $msg = "Complaint deleted successfully.";

$complaints = [];
$sql = "SELECT c.*, u.user_name, u.user_email
        FROM tbl_complaint c
        LEFT JOIN tbl_user u ON u.user_id = c.user_id
        ORDER BY c.complaint_id DESC";
if ($res = $Con->query($sql)) {
    while ($row = $res->fetch_assoc()) $complaints[] = $row;
}

$pageTitle = "User Complaints";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <h4 class="card-title">Submitted Complaints</h4>
    <div class="table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>User</th>
            <th>Date</th>
            <th>Complaint</th>
            <th>Status</th>
            <th>Reply</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($complaints)): ?>
            <tr><td colspan="7" class="text-center text-muted">No complaints found.</td></tr>
          <?php else: $i = 0; foreach ($complaints as $row): $i++; ?>
            <tr>
              <td><?php echo $i; ?></td>
              <td>
                <?php echo e($row['user_name'] ?? 'Guest'); ?><br>
                <small class="text-muted"><?php echo e($row['user_email'] ?? ''); ?></small>
              </td>
              <td><?php echo e($row['complaint_date']); ?></td>
              <td><?php echo e($row['complaint_content']); ?></td>
              <td>
                <?php if ((int)$row['complaint_status'] === 1): ?>
                  <span class="badge badge-success">Replied</span>
                <?php else: ?>
                  <span class="badge badge-warning">Pending</span>
                <?php endif; ?>
              </td>
              <td><?php echo $row['complaint_replay'] !== '' ? e($row['complaint_replay']) : '<span class="text-muted">Not replied yet</span>'; ?></td>
              <td>
                <a href="reply.php?cid=<?php echo (int)$row['complaint_id']; ?>" class="btn btn-xs btn-primary mb-1">Reply</a>
                <a href="ViewComplaint.php?did=<?php echo (int)$row['complaint_id']; ?>" class="btn btn-xs btn-danger mb-1" onclick="return confirm('Delete this complaint?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
