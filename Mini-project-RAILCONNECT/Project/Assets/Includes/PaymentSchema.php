<?php
/**
 * Ensures payment table, booking payment linkage, and full 72-seat coach
 * layouts exist in MySQL without requiring manual SQL re-import.
 */
function ensure_payment_schema(mysqli $con): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $con->query("CREATE TABLE IF NOT EXISTS `tbl_payment` (
        `payment_id` int(11) NOT NULL AUTO_INCREMENT,
        `booking_ids` varchar(255) NOT NULL,
        `user_id` int(11) NOT NULL,
        `payment_amount` int(11) NOT NULL,
        `payment_method` varchar(40) NOT NULL,
        `payment_ref` varchar(80) NOT NULL,
        `payment_status` int(11) NOT NULL DEFAULT 1,
        `payment_date` varchar(60) NOT NULL,
        PRIMARY KEY (`payment_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $colRes = $con->query("SHOW COLUMNS FROM `tbl_booking` LIKE 'payment_id'");
    if ($colRes && $colRes->num_rows === 0) {
        $con->query("ALTER TABLE `tbl_booking` ADD COLUMN `payment_id` int(11) NOT NULL DEFAULT 0 AFTER `booking_status`");
    }
    if ($colRes) {
        $colRes->free();
    }

    ensure_full_coach_seats($con);
}

/**
 * Ensures any compartment still on a tiny legacy seed (< 20 seats) is
 * expanded to a realistic 72-seat coach and seeds sample bookings by other
 * passengers for today/tomorrow if the database still has <= 1 legacy booking.
 */
function ensure_full_coach_seats(mysqli $con): void
{
    $tcRes = $con->query("SELECT tc.traincompartment_id, COUNT(s.seat_id) AS cnt
                          FROM tbl_traincompartment tc
                          LEFT JOIN tbl_seat s ON s.traincompartment_id = tc.traincompartment_id
                          GROUP BY tc.traincompartment_id");
    if ($tcRes) {
        $smallTcs = [];
        while ($row = $tcRes->fetch_assoc()) {
            if ((int)$row['cnt'] < 20) {
                $smallTcs[] = (int)$row['traincompartment_id'];
            }
        }
        $tcRes->free();

        if (!empty($smallTcs)) {
            $stmtEx = $con->prepare("SELECT seat_number FROM tbl_seat WHERE traincompartment_id = ?");
            $stmtIns = $con->prepare("INSERT INTO tbl_seat (seat_number, traincompartment_id) VALUES (?, ?)");
            foreach ($smallTcs as $tcid) {
                $existing = [];
                $stmtEx->bind_param("i", $tcid);
                $stmtEx->execute();
                $resEx = $stmtEx->get_result();
                while ($er = $resEx->fetch_assoc()) {
                    $existing[(string)$er['seat_number']] = true;
                }
                for ($n = 1; $n <= 72; $n++) {
                    $sNum = (string)$n;
                    if (!isset($existing[$sNum])) {
                        $stmtIns->bind_param("si", $sNum, $tcid);
                        $stmtIns->execute();
                    }
                }
            }
            $stmtEx->close();
            $stmtIns->close();
        }
    }

    // If database only has the single legacy 2026-12-10 booking, seed sample
    // bookings by other passengers on today & tomorrow so booked seats appear.
    $bkCntRes = $con->query("SELECT COUNT(*) AS c FROM tbl_booking");
    $bkCount = 0;
    if ($bkCntRes) {
        $bkRow = $bkCntRes->fetch_assoc();
        $bkCount = (int)($bkRow['c'] ?? 0);
        $bkCntRes->free();
    }

    if ($bkCount <= 1) {
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $nowStr = date('Y-m-d H:i:s');

        $sampleTargets = [
            // [user_id, tsid, boggy_number, seat_numbers[], status, date]
            [5, 1, 'B1', ['2', '3', '7', '12', '15', '18', '24', '31', '42', '56'], 1, $today],
            [6, 1, 'B1', ['22', '38'], 0, $today],
            [8, 1, 'B2', ['5', '9', '14', '21', '28', '35', '49'], 1, $today],
            [5, 1, 'B1', ['4', '11', '19', '27', '44'], 1, $tomorrow],
            [6, 2, 'B1', ['4', '8', '16', '25', '33'], 1, $today],
            [5, 3, 'S1', ['1', '2', '6', '10', '18', '26', '34', '45'], 1, $today],
            [6, 3, 'S2', ['3', '9', '15', '21'], 1, $today],
            [8, 4, 'A1', ['1', '4', '7', '14', '22', '30', '41'], 1, $today],
            [5, 5, 'S1', ['5', '12', '20', '29'], 1, $today],
        ];

        $stmtUserChk = $con->prepare("SELECT user_id FROM tbl_user WHERE user_id = ? LIMIT 1");
        $stmtRouteChk = $con->prepare("SELECT train_id, trainstation_ticketprice FROM tbl_trainstation WHERE trainstation_id = ? LIMIT 1");
        $stmtSeatFind = $con->prepare("SELECT s.seat_id FROM tbl_seat s
                                       INNER JOIN tbl_traincompartment tc ON tc.traincompartment_id = s.traincompartment_id
                                       INNER JOIN tbl_boggy b ON b.boggy_id = tc.boggy_id
                                       WHERE b.train_id = ? AND b.boggy_number = ? AND s.seat_number = ?
                                       LIMIT 1");
        $stmtBkIns = $con->prepare("INSERT INTO tbl_booking (user_id, booking_date, booking_status, payment_id, booking_amount, booking_count, trainstation_id, seat_id, booking_todate)
                                    VALUES (?, ?, ?, 0, ?, 1, ?, ?, ?)");
        $stmtPayIns = $con->prepare("INSERT INTO tbl_payment (booking_ids, user_id, payment_amount, payment_method, payment_ref, payment_status, payment_date)
                                     VALUES (?, ?, ?, 'UPI (demo@okaxis)', ?, 1, ?)");
        $stmtBkUpd = $con->prepare("UPDATE tbl_booking SET payment_id = ? WHERE booking_id = ?");

        foreach ($sampleTargets as $t) {
            [$uId, $tsId, $boggyNum, $seatNums, $stCode, $jDate] = $t;
            $stmtUserChk->bind_param("i", $uId);
            $stmtUserChk->execute();
            if ($stmtUserChk->get_result()->num_rows === 0) {
                continue;
            }

            $stmtRouteChk->bind_param("i", $tsId);
            $stmtRouteChk->execute();
            $rInfo = $stmtRouteChk->get_result()->fetch_assoc();
            if (!$rInfo) {
                continue;
            }
            $trId = (int)$rInfo['train_id'];
            $fare = (int)$rInfo['trainstation_ticketprice'];

            $createdForGroup = [];
            foreach ($seatNums as $sNum) {
                $stmtSeatFind->bind_param("iss", $trId, $boggyNum, $sNum);
                $stmtSeatFind->execute();
                $sInfo = $stmtSeatFind->get_result()->fetch_assoc();
                if (!$sInfo) {
                    continue;
                }
                $seatId = (int)$sInfo['seat_id'];
                $stmtBkIns->bind_param("isiiiis", $uId, $today, $stCode, $fare, $tsId, $seatId, $jDate);
                if ($stmtBkIns->execute()) {
                    $createdForGroup[] = (int)$con->insert_id;
                }
            }

            if ($stCode === 1 && !empty($createdForGroup)) {
                $bidsStr = implode(',', $createdForGroup);
                $totAmt = $fare * count($createdForGroup);
                $ref = 'RC' . date('Ymd') . strtoupper(substr(md5($bidsStr . $uId), 0, 6));
                $stmtPayIns->bind_param("siiss", $bidsStr, $uId, $totAmt, $ref, $nowStr);
                if ($stmtPayIns->execute()) {
                    $pid = (int)$con->insert_id;
                    foreach ($createdForGroup as $bidVal) {
                        $stmtBkUpd->bind_param("ii", $pid, $bidVal);
                        $stmtBkUpd->execute();
                    }
                }
            }
        }

        $stmtUserChk->close();
        $stmtRouteChk->close();
        $stmtSeatFind->close();
        $stmtBkIns->close();
        $stmtPayIns->close();
        $stmtBkUpd->close();
    }
}

function format_booking_status_badge(int $status): string
{
    if ($status === 2) {
        return '<span class="badge badge-danger">Cancelled</span>';
    }
    if ($status === 0) {
        return '<span class="badge badge-warning text-dark">Payment Pending</span>';
    }
    return '<span class="badge badge-success">Confirmed</span>';
}
?>
