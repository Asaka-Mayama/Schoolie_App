<?php
require_once "config.php";
require_once "nav.php";
require_login();

$errors = [];
$item_name = "";
$description = "";
$category = "";
$unit = "";
$price = "";
$stock = "";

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
    } elseif (!in_array($unit, $category_units[$category])) {
        $errors[] = "Please choose a valid unit for " . $category . ".";
    }

    if ($price == "" || !is_numeric($price) || (float) $price < 0) {
        $errors[] = "Enter a valid price (0 or greater).";
    }
    if ($stock == "" || !ctype_digit($stock)) {
        $errors[] = "Enter a valid whole-number stock quantity (0 or greater).";
    }

    $image_files = [];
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
                    $image_files[] = $filename;
                }
            }
        }
    }

    if ($errors) {
        delete_uploaded_files($image_files);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO products (item_code, item_name, description, category, unit, price, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $item_code = "";
        mysqli_stmt_bind_param($stmt, "sssssdi", $item_code, $item_name, $description, $category, $unit, $price, $stock);
        mysqli_stmt_execute($stmt);

        $new_id = mysqli_insert_id($conn);
        $item_code = "SUP-" . str_pad($new_id, 3, "0", STR_PAD_LEFT);

        $update = mysqli_prepare($conn, "UPDATE products SET item_code = ? WHERE id = ?");
        mysqli_stmt_bind_param($update, "si", $item_code, $new_id);
        mysqli_stmt_execute($update);

        add_images($new_id, $image_files);

        header("Location: products.php?added=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add New Product - Schoolie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php seller_page_start("add"); ?>

<?php breadcrumb([["Seller Centre", "dashboard.php"], ["Products", "products.php"], ["Add New Product", ""]]); ?>

<div class="page-head">
    <div>
        <h1>Add New Product</h1>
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
    <form class="form-card" method="post" action="add.php" enctype="multipart/form-data">
        <div class="form-card-head">Product Information</div>

        <div class="form-grid">
            <div class="field">
                <label for="item_name">Item Name <span class="req">*</span></label>
                <input type="text" id="item_name" name="item_name" maxlength="100"
                       value="<?= htmlspecialchars($item_name) ?>" required>
            </div>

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

            <div class="field">
                <label for="unit">Unit <span class="req">*</span></label>
                <?php $unit_list = isset($category_units[$category]) ? $category_units[$category] : []; ?>
                <select id="unit" name="unit" required<?= $unit_list ? "" : " disabled" ?>>
                    <?php if (!$unit_list) { ?>
                        <option value="">&mdash; Select category first &mdash;</option>
                    <?php } else { ?>
                        <option value="">&mdash; Select unit &mdash;</option>
                        <?php foreach ($unit_list as $u) { ?>
                            <option value="<?= htmlspecialchars($u) ?>"<?= $unit == $u ? " selected" : "" ?>>
                                <?= htmlspecialchars($u) ?>
                            </option>
                        <?php } ?>
                    <?php } ?>
                </select>
                <p class="help-text">Choose a category first &mdash; the unit list depends on it.</p>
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
                <label for="images">Product Images</label>
                <input type="file" id="images" name="images[]" accept="image/*" multiple>
                <p class="help-text">Up to 4 images per product.</p>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Product</button>
            <a class="btn btn-ghost" href="products.php">Cancel</a>
        </div>
    </form>
</div>

<?php seller_page_end(); ?>

<script>
var categoryUnits = <?= json_encode($category_units) ?>;
var categorySelect = document.getElementById("category");
var unitSelect = document.getElementById("unit");

function updateUnits() {
    var units = categoryUnits[categorySelect.value] || [];
    unitSelect.innerHTML = "";
    if (units.length === 0) {
        unitSelect.disabled = true;
        unitSelect.add(new Option("\u2014 Select category first \u2014", ""));
    } else {
        unitSelect.disabled = false;
        unitSelect.add(new Option("\u2014 Select unit \u2014", ""));
        for (var i = 0; i < units.length; i++) {
            unitSelect.add(new Option(units[i], units[i]));
        }
    }
}

categorySelect.addEventListener("change", updateUnits);

document.getElementById("images").addEventListener("change", function () {
    if (this.files.length > 4) {
        alert("You can upload up to 4 images.");
        this.value = "";
    }
});
</script>

</body>
</html>
