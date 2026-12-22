<?php
include("../Connection/Connection.php");
include("../Includes/Auth.php");

$did = isset($_GET['did']) ? (int)$_GET['did'] : 0;
echo '<option value="">---Select Station---</option>';

if ($did > 0) {
    $stmt = $Con->prepare("SELECT station_id, station_name FROM tbl_station WHERE district_id = ? ORDER BY station_name");
    if ($stmt) {
        $stmt->bind_param("i", $did);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            echo '<option value="' . (int)$row['station_id'] . '">' . e($row['station_name']) . '</option>';
        }
        $stmt->close();
    }
}
?>
