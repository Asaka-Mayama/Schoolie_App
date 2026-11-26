<?php
require_once "config.php";
require_once "nav.php";
require_login();

$id = isset($_REQUEST["id"]) ? (int) $_REQUEST["id"] : 0;
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, item_code, item_name, description, category, unit, price, stock FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$product) {
    header("Location: products.php");
    exit;
}

$images = get_images($id);
$item_code = $product["item_code"];

$item_name = $product["item_name"];
$description = $product["description"];
$category = $product["category"];
$unit = $product["unit"];
$price = $product["price"];
$stock = $product["stock"];

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $item_name = trim($_POST["item_name"]);
    $description = trim($_POST["description"]);
    $category = $_POST["category"];
    $unit = $_POST["unit"];
    $price = trim($_POST["price"]);
    $stock = trim($_POST["stock"]);

    if ($item_name == "") {
        $errors[] = "Item name is required.";
    } elseif (mb_strlen($item_name) > 100) {
        $errors[] = "Item name must be 100 characters or fewer.";
    }

    if ($description == "") {
        $errors[] = "Description is required.";
    } elseif (mb_strlen($description) > 1000) {
        $errors[] = "Description must be 1000 characters or fewer.";
    }

    if (!in_array($category, $categories)) {
        $errors[] = "Please choose a valid category.";
    }
    if (!in_array($unit, $units)) {
        $errors[] = "Please choose a valid unit.";
    }

    if ($price == "" || !is_numeric($price) || (float) $price < 0) {
        $errors[] = "Enter a valid price (0 or greater).";
    }
    if ($stock == "" || !ctype_digit($stock)) {
        $errors[] = "Enter a valid whole-number stock quantity (0 or greater).";
    }

    $remove_list = [];
    if (isset($_POST["remove_images"])) {
        foreach ($_POST["remove_images"] as $remove) {
            if (in_array($remove, $images) && !in_array($remove, $remove_list)) {
                $remove_list[] = $remove;
            }
        }
    }

    $new_images = [];
    if (!$errors && isset($_FILES["images"])) {
        $total = count($_FILES["images"]["name"]);
        $picked = 0;
        for ($i = 0; $i < $total; $i++) {
            if ($_FILES["images"]["error"][$i] != 4) {
                $picked++;
            }
        }
        if ($picked > $max_images) {
            $errors[] = "You can upload up to $max_images images per product.";
        } else {
            for ($i = 0; $i < $total; $i++) {
                if ($_FILES["images"]["error"][$i] == 4) {
                    continue;
                }
                $file = [
                    "name" => $_FILES["images"]["name"][$i],
                    "type" => $_FILES["images"]["type"][$i],
                    "tmp_name" => $_FILES["images"]["tmp_name"][$i],
                    "error" => $_FILES["images"]["error"][$i],
                    "size" => $_FILES["images"]["size"][$i]
                ];
                $image_error = "";
                $filename = save_image($file, $image_error);
                if ($image_error != "") {
                    $errors[] = $image_error;
                } elseif ($filename != "") {
                    $new_images[] = $filename;
                }
            }
        }
    }

    if (count($images) - count($remove_list) + count($new_images) > $max_images) {
        $errors[] = "You can keep up to $max_images images per product.";
    }

    if ($errors) {
        delete_uploaded_files($new_images);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE products SET item_name = ?, description = ?, category = ?, unit = ?, price = ?, stock = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssssdi", $item_name, $description, $category, $unit, $price, $stock, $id);
        mysqli_stmt_execute($stmt);

        foreach ($remove_list as $remove) {
            remove_image($id, $remove);
        }
        add_images($id, $new_images);

        header("Location: products.php?updated=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit <?= htmlspecialchars($item_code) ?> - Schoolie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php seller_page_start("products"); ?>

<?php breadcrumb([["Seller Centre", "dashboard.php"], ["Products", "products.php"], ["Edit: " . $item_code, ""]]); ?>

<div class="page-head">
    <div>
        <h1>Edit Product</h1>
        <p class="page-sub">Updating <strong><?= htmlspecialchars($item_code) ?></strong>
            &mdash; <?= htmlspecialchars($item_name) ?></p>
    </div>
</div>

<?php if ($errors) { ?>
    <div class="alert alert-error" role="alert">
        <strong>Please fix the following:</strong>
        <ul>
            <?php foreach ($errors as $err) { ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<div class="form-wrap">
    <form class="form-card" method="post" action="edit.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) $product["id"] ?>">
        <div class="form-card-head">Product Information</div>

        <div class="form-grid">
            <div class="field">
                <label for="category">Category <span class="req">*</span></label>
                <select id="category" name="category" required>
                    <option value="">&mdash; Select category &mdash;</option>
                    <?php foreach ($categories as $cat) { ?>
                        <option value="<?= htmlspecialchars($cat) ?>"<?= $category == $cat ? " selected" : "" ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="field span-2">
                <label for="item_name">Item Name <span class="req">*</span></label>
                <input type="text" id="item_name" name="item_name" maxlength="100"
                       value="<?= htmlspecialchars($item_name) ?>" required>
            </div>

            <div class="field">
                <label for="unit">Unit <span class="req">*</span></label>
                <select id="unit" name="unit" required>
                    <option value="">&mdash; Select unit &mdash;</option>
                    <?php foreach ($units as $u) { ?>
                        <option value="<?= htmlspecialchars($u) ?>"<?= $unit == $u ? " selected" : "" ?>>
                            <?= htmlspecialchars($u) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="field">
                <label for="price">Price (&#8369;) <span class="req">*</span></label>
                <input type="number" id="price" name="price" min="0" step="0.01"
                       value="<?= htmlspecialchars($price) ?>" required>
            </div>

            <div class="field">
                <label for="stock">Stock Quantity <span class="req">*</span></label>
                <input type="number" id="stock" name="stock" min="0" step="1"
                       value="<?= htmlspecialchars($stock) ?>" required>
            </div>

            <div class="field span-2">
                <label for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" rows="4" maxlength="1000" required><?= htmlspecialchars($description) ?></textarea>
            </div>

            <div class="field span-2">
                <label>Product Images</label>
                <?php if ($images) { ?>
                    <div class="edit-images">
                        <?php foreach ($images as $img) { ?>
                            <label class="edit-image-item">
                                <img src="<?= image_url($img) ?>" alt="">
                                <span class="edit-image-remove">
                                    <input type="checkbox" name="remove_images[]" value="<?= htmlspecialchars($img) ?>"> Remove
                                </span>
                            </label>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="help-text">No images yet.</p>
                <?php } ?>
                <input type="file" id="images" name="images[]" accept="image/*" multiple>
                <p class="help-text">Tick Remove to delete an image. You can keep up to 4 images per product.</p>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a class="btn btn-ghost" href="products.php">Cancel</a>
        </div>
    </form>
</div>

<?php seller_page_end(); ?>

<script>
document.getElementById("images").addEventListener("change", function () {
    if (this.files.length > 4) {
        alert("You can upload up to 4 images.");
        this.value = "";
    }
});
</script>

</body>
</html>
