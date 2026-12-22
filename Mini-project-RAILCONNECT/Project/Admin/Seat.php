<?php
include("../Assets/Connection/Connection.php");
include("../Assets/Includes/Auth.php");
require_admin();

$tcList = [];
$tcSql = "SELECT tc.traincompartment_id, t.train_name, t.train_number, b.boggy_number, c.compartment_name
          FROM tbl_traincompartment tc
          INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
          INNER JOIN tbl_train t ON t.train_id = b.train_id
          INNER JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
          ORDER BY t.train_name, b.boggy_number, c.compartment_name";
if ($tcRes = $Con->query($tcSql)) {
    while ($tcRow = $tcRes->fetch_assoc()) $tcList[] = $tcRow;
}

$selectedTcid = isset($_GET['tcid']) ? (int)$_GET['tcid'] : (isset($_POST['sel_tc']) ? (int)$_POST['sel_tc'] : 0);
if ($selectedTcid <= 0 && !empty($tcList)) {
    $selectedTcid = (int)$tcList[0]['traincompartment_id'];
}

$msg = "";
$err = "";

if (isset($_POST["btn_submit"])) {
    $tcid = (int)($_POST["sel_tc"] ?? 0);
    $number = trim($_POST["txt_number"] ?? '');
    if ($tcid <= 0 || $number === '') {
        $err = "Please select a compartment and enter a seat number.";
    } else {
        $stmt = $Con->prepare("INSERT INTO tbl_seat (seat_number, traincompartment_id) VALUES (?, ?)");
        $stmt->bind_param("si", $number, $tcid);
        if ($stmt->execute()) {
            $stmt->close();
            redirect_to("Seat.php?tcid=" . $tcid . "&added=1");
        }
        $err = "Failed to add seat.";
        $stmt->close();
    }
}

if (isset($_POST["btn_bulk_generate"])) {
    $tcid = (int)($_POST["sel_tc_bulk"] ?? 0);
    $countGen = (int)($_POST["txt_bulk_count"] ?? 0);
    if ($tcid <= 0 || $countGen < 1 || $countGen > 80) {
        $err = "Please enter a seat count between 1 and 80.";
    } else {
        $existing = [];
        $stmtEx = $Con->prepare("SELECT seat_number FROM tbl_seat WHERE traincompartment_id = ?");
        $stmtEx->bind_param("i", $tcid);
        $stmtEx->execute();
        $resEx = $stmtEx->get_result();
        while ($er = $resEx->fetch_assoc()) {
            $existing[(string)$er['seat_number']] = true;
        }
        $stmtEx->close();

        $stmtIns = $Con->prepare("INSERT INTO tbl_seat (seat_number, traincompartment_id) VALUES (?, ?)");
        $addedCount = 0;
        for ($n = 1; $n <= $countGen; $n++) {
            $sNum = (string)$n;
            if (!isset($existing[$sNum])) {
                $stmtIns->bind_param("si", $sNum, $tcid);
                if ($stmtIns->execute()) {
                    $addedCount++;
                }
            }
        }
        $stmtIns->close();
        redirect_to("Seat.php?tcid=" . $tcid . "&bulk=" . $addedCount);
    }
}

if (isset($_GET['did'])) {
    $did = (int)$_GET['did'];
    $stmt = $Con->prepare("DELETE FROM tbl_seat WHERE seat_id = ?");
    $stmt->bind_param("i", $did);
    if ($stmt->execute()) {
        $stmt->close();
        redirect_to("Seat.php?tcid=" . $selectedTcid . "&deleted=1");
    }
    $stmt->close();
}

if (isset($_GET['added'])) $msg = "Seat added successfully.";
if (isset($_GET['deleted'])) $msg = "Seat deleted successfully.";
if (isset($_GET['bulk'])) $msg = (int)$_GET['bulk'] . " seat(s) generated successfully.";

$seats = [];
if ($selectedTcid > 0) {
    $stmtSeats = $Con->prepare("SELECT s.seat_id, s.seat_number, tc.traincompartment_id, t.train_name, b.boggy_number, c.compartment_name
                                FROM tbl_seat s
                                INNER JOIN tbl_traincompartment tc ON tc.traincompartment_id = s.traincompartment_id
                                INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
                                INNER JOIN tbl_train t ON t.train_id = b.train_id
                                INNER JOIN tbl_compartment c ON c.compartment_id = tc.compartment_id
                                WHERE s.traincompartment_id = ?
                                ORDER BY CAST(s.seat_number AS UNSIGNED), s.seat_number");
    $stmtSeats->bind_param("i", $selectedTcid);
    $stmtSeats->execute();
    $resSeats = $stmtSeats->get_result();
    while ($row = $resSeats->fetch_assoc()) $seats[] = $row;
    $stmtSeats->close();
}

$pageTitle = "Manage Seats";
include("../Assets/Includes/AdminLayoutTop.php");
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo e($msg); ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?php echo e($err); ?></div><?php endif; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Add Seat</h4>
        <form method="post" action="Seat.php?tcid=<?php echo (int)$selectedTcid; ?>">
          <div class="form-group">
            <label for="sel_tc">Train / Bogie / Compartment</label>
            <select name="sel_tc" id="sel_tc" class="form-control" onchange="window.location='Seat.php?tcid='+this.value" required>
              <?php if (empty($tcList)): ?>
                <option value="">No train compartments configured</option>
              <?php else: ?>
                <?php foreach ($tcList as $tc): ?>
                  <option value="<?php echo (int)$tc['traincompartment_id']; ?>" <?php echo ((int)$tc['traincompartment_id'] === $selectedTcid) ? 'selected' : ''; ?>>
                    <?php echo e($tc['train_name'] . ' | ' . $tc['boggy_number'] . ' | ' . $tc['compartment_name']); ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="txt_number">Seat Number</label>
            <input type="text" class="form-control" name="txt_number" id="txt_number" required placeholder="e.g. 1, 2, 12A">
          </div>
          <button type="submit" name="btn_submit" id="btn_submit" class="btn btn-primary btn-block" <?php echo empty($tcList) ? 'disabled' : ''; ?>>Add Seat</button>
        </form>

        <hr class="my-4">
        <h5 class="card-title mb-2">Quick Generate Seats</h5>
        <form method="post" action="Seat.php?tcid=<?php echo (int)$selectedTcid; ?>">
          <input type="hidden" name="sel_tc_bulk" value="<?php echo (int)$selectedTcid; ?>">
          <div class="form-group">
            <label for="txt_bulk_count">Generate Seats 1 to N</label>
            <input type="number" class="form-control" name="txt_bulk_count" id="txt_bulk_count" min="1" max="80" value="72" required>
          </div>
          <button type="submit" name="btn_bulk_generate" class="btn btn-outline-success btn-block" <?php echo empty($tcList) ? 'disabled' : ''; ?>>Generate Missing Seats</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-8 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Seats in Selected Compartment (<?php echo count($seats); ?>)</h4>
        <?php if (!empty($seats)): ?>
          <div class="border rounded p-3 mb-3 bg-light">
            <div class="small font-weight-bold text-muted mb-2">Graphical Seat Preview</div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
              <?php foreach ($seats as $pv): ?>
                <div class="border rounded bg-white text-center px-2 py-1" style="min-width: 54px; border-color: #10b981 !important;">
                  <i class="mdi mdi-seat-recline-normal text-success d-block" style="font-size: 1.2rem;"></i>
                  <strong style="font-size: 0.8rem;"><?php echo e($pv['seat_number']); ?></strong>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Train</th>
                <th>Bogie</th>
                <th>Compartment</th>
                <th>Seat No</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($seats)): ?>
                <tr><td colspan="6" class="text-center text-muted">No seats added in this compartment yet.</td></tr>
              <?php else: $i = 0; foreach ($seats as $row): $i++; ?>
                <tr>
                  <td><?php echo $i; ?></td>
                  <td><?php echo e($row['train_name']); ?></td>
                  <td><?php echo e($row['boggy_number']); ?></td>
                  <td><?php echo e($row['compartment_name']); ?></td>
                  <td><strong><?php echo e($row['seat_number']); ?></strong></td>
                  <td>
                    <a href="Seat.php?did=<?php echo (int)$row['seat_id']; ?>&tcid=<?php echo (int)$selectedTcid; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this seat?')">Delete</a>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include("../Assets/Includes/AdminLayoutBottom.php"); ?>
