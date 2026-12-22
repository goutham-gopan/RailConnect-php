<?php
include("../Connection/Connection.php");
include("../Includes/Auth.php");

$did = isset($_GET['did']) ? (int)$_GET['did'] : 0;
echo '<option value="">---Select Place---</option>';

if ($did > 0) {
    $stmt = $Con->prepare("SELECT place_id, place_name FROM tbl_place WHERE district_id = ? ORDER BY place_name");
    if ($stmt) {
        $stmt->bind_param("i", $did);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            echo '<option value="' . (int)$row['place_id'] . '">' . e($row['place_name']) . '</option>';
        }
        $stmt->close();
    }
}
?>
