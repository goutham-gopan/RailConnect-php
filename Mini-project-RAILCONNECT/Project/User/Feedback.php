<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
$uid = require_user();

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $feedbackContent = trim($_POST["txt_content"] ?? '');
    if ($feedbackContent === '') {
        $err = "Please enter your feedback.";
    } else {
        $today = date('Y-m-d');
        $stmt = $Con->prepare("INSERT INTO tbl_feedback (feedback_content, user_id, feedback_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $feedbackContent, $uid, $today);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Feedback.php?added=1");
        }
        $err = "Failed to submit feedback.";
        $stmt->close();
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_feedback WHERE feedback_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $did, $uid);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Feedback.php?deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Thank you for your feedback!";
if (isset($_GET['deleted'])) $msg = "Feedback deleted.";

$feedbacks = [];
$stmtList = $Con->prepare("SELECT * FROM tbl_feedback WHERE user_id = ? ORDER BY feedback_id DESC");
$stmtList->bind_param("i", $uid);
$stmtList->execute();
$resList = $stmtList->get_result();
while ($row = $resList->fetch_assoc()) $feedbacks[] = $row;
$stmtList->close();

$pageTitle = "Feedback";
include("../Assets/Includes/UserLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-5">
    <div class="rc-card">
      <h4 class="mb-3">Share Feedback</h4>
      <form method="post" action="">
        <div class="form-group">
          <label for="txt_content">Your Feedback</label>
          <textarea class="form-control" name="txt_content" id="txt_content" rows="5" required placeholder="Tell us about your journey experience..."></textarea>
        </div>
        <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block">Submit Feedback</button>
      </form>
    </div>
  </div>

  <div class="col-md-7">
    <div class="rc-card">
      <h4 class="mb-3">Your Submitted Feedback</h4>
      <div class="table-responsive">
        <table class="table table-bordered">
          <thead class="thead-dark">
            <tr>
              <th>#</th>
              <th>Date</th>
              <th>Feedback</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($feedbacks)): ?>
              <tr><td colspan="4" class="text-center text-muted">No feedback submitted yet.</td></tr>
            <?php else: $i = 0; foreach ($feedbacks as $row): $i++; ?>
              <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo e($row['feedback_date']); ?></td>
                <td><?php echo e($row['feedback_content']); ?></td>
                <td>
                  <a href="Feedback.php?did=<?php echo (int)$row['feedback_id']; ?>" class="btn btn-xs btn-outline-danger" onclick="return confirm('Delete this feedback?')">Delete</a>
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
