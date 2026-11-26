<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "Schoolie_db");

if (!$conn) {
    die("Could not connect to the database.");
}

mysqli_set_charset($conn, "utf8mb4");

$categories = ["Writing", "Paper", "Desk Accessories", "Correction & Adhesives"];
$units = ["piece", "box", "ream", "pad", "pack"];

$category_units = [
    "Writing" => ["piece", "box", "pack"],
    "Paper" => ["ream", "pad", "piece", "pack"],
    "Desk Accessories" => ["piece", "box", "pack"],
    "Correction & Adhesives" => ["piece", "box", "pack"]
];

$low_stock_level = 20;
$max_images = 4;
$upload_folder = __DIR__ . "/uploads/All Uploads";
$upload_url = "uploads/All%20Uploads";

function is_logged_in() {
    return isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] == true;
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: admin.php");
        exit;
    }
}

function get_images($product_id) {
    global $conn;
    $files = [];
    $result = mysqli_query($conn, "SELECT filename FROM product_images WHERE product_id = $product_id ORDER BY id");
    while ($row = mysqli_fetch_assoc($result)) {
        $files[] = $row["filename"];
    }
    return $files;
}

function image_file($filename) {
    global $upload_folder;
    return $upload_folder . "/" . basename($filename);
}

function image_url($filename) {
    global $upload_url;
    return $upload_url . "/" . rawurlencode(basename($filename));
}

function image_exists($filename) {
    return $filename != "" && is_file(image_file($filename));
}

function save_image($file, &$error) {
    global $upload_folder;

    $error = "";
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];

    if ($file["error"] != 0) {
        $error = "Image upload failed. Please try again.";
        return "";
    }
    if ($file["size"] <= 0 || $file["size"] > 5 * 1024 * 1024) {
        $error = "Image must be less than 5 MB.";
        return "";
    }

    $info = getimagesize($file["tmp_name"]);
    if ($info == false || !isset($allowed[$info["mime"]])) {
        $error = "Only JPG, PNG, GIF or WebP image files are allowed.";
        return "";
    }

    if (!is_dir($upload_folder)) {
        mkdir($upload_folder, 0777, true);
    }

    $name = pathinfo($file["name"], PATHINFO_FILENAME);
    $name = trim(preg_replace("/[^A-Za-z0-9_-]+/", "_", $name), "_");
    if ($name == "") {
        $name = "product";
    }
    $filename = time() . "_" . rand(1000, 9999) . "_" . $name . "." . $allowed[$info["mime"]];

    if (move_uploaded_file($file["tmp_name"], $upload_folder . "/" . $filename)) {
        return $filename;
    }

    $error = "Could not save the uploaded image. Check the permissions of the uploads/All Uploads/ folder.";
    return "";
}

function add_images($product_id, $files) {
    global $conn;
    foreach ($files as $filename) {
        $stmt = mysqli_prepare($conn, "INSERT INTO product_images (product_id, filename) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "is", $product_id, $filename);
        mysqli_stmt_execute($stmt);
    }
}

function remove_image($product_id, $filename) {
    global $conn;
    $stmt = mysqli_prepare($conn, "DELETE FROM product_images WHERE product_id = ? AND filename = ?");
    mysqli_stmt_bind_param($stmt, "is", $product_id, $filename);
    mysqli_stmt_execute($stmt);
    if (image_exists($filename)) {
        unlink(image_file($filename));
    }
}

function delete_uploaded_files($files) {
    foreach ($files as $filename) {
        if (image_exists($filename)) {
            unlink(image_file($filename));
        }
    }
}
