<?php
require_once "config.php";
require_login();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

$files = get_images($id);

$stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

delete_uploaded_files($files);

header("Location: products.php?deleted=1");
exit;
