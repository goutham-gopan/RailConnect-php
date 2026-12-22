<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect_to(string $url): void
{
    header("Location: " . $url);
    exit;
}

function require_user(string $loginPath = "../Guest/Login.php"): int
{
    if (empty($_SESSION['uid'])) {
        redirect_to($loginPath);
    }
    return (int)$_SESSION['uid'];
}

function require_admin(string $loginPath = "../Guest/Login.php"): int
{
    if (empty($_SESSION['aid'])) {
        redirect_to($loginPath);
    }
    return (int)$_SESSION['aid'];
}

/**
 * Verifies either a password_hash() value or a legacy plaintext password.
 * When a legacy plaintext password matches, upgrades it in-place to password_hash().
 */
function verify_password_and_upgrade(mysqli $con, string $table, string $idCol, string $passCol, int $id, string $inputPass, string $storedPass): bool
{
    if ($storedPass === '') {
        return false;
    }

    $info = password_get_info($storedPass);
    if (!empty($info['algo'])) {
        return password_verify($inputPass, $storedPass);
    }

    if (hash_equals($storedPass, $inputPass)) {
        $newHash = password_hash($inputPass, PASSWORD_DEFAULT);
        $sql = "UPDATE `{$table}` SET `{$passCol}` = ? WHERE `{$idCol}` = ?";
        $stmt = $con->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("si", $newHash, $id);
            $stmt->execute();
            $stmt->close();
        }
        return true;
    }

    return false;
}
?>
