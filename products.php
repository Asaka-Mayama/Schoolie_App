<?php
require_once "config.php";
require_once "nav.php";
require_login();

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$category = isset($_GET["category"]) ? $_GET["category"] : "";
$filtered = ($search != "" || $category != "");

$sql = "SELECT id, item_code, item_name, category, unit, price, stock FROM products WHERE 1=1";
$types = "";
$params = [];

if ($search != "") {
    $sql .= " AND (item_name LIKE ? OR item_code LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
    $types .= "ss";
}
if ($category != "" && in_array($category, $categories)) {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}
$sql .= " ORDER BY item_code ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($types != "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$total_result = mysqli_query($conn, "SELECT COUNT(*) AS n FROM products");
$total_all = (int) mysqli_fetch_assoc($total_result)["n"];

$badge_class = [
    "Writing" => "cat-writing",
    "Paper" => "cat-paper",
    "Desk Accessories" => "cat-desk",
    "Correction & Adhesives" => "cat-correction"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Products - Schoolie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php seller_page_start("products"); ?>

<?php breadcrumb([["Seller Centre", "dashboard.php"], ["Products", ""], ["Manage Products", ""]]); ?>

<div class="page-head">
    <div>
        <h1>Manage Products</h1>
        <p class="page-sub">Search, edit or remove items from your inventory.</p>
    </div>
    <a class="btn btn-primary" href="add.php">+ Add New Product</a>
</div>

<?php show_flash(); ?>

<section class="panel">
    <div class="panel-head">
        <h2>Product List</h2>
        <form class="filters" method="get" action="products.php">
            <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                   placeholder="Search item name or code&hellip;">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat) { ?>
                    <option value="<?= htmlspecialchars($cat) ?>"<?= $category == $cat ? " selected" : "" ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a class="btn btn-ghost" href="products.php">Reset</a>
        </form>
    </div>

    <div class="table-wrap">
        <table class="stack-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($products) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($products)) {
                    $first_image = "";
                    $img_result = mysqli_query($conn, "SELECT filename FROM product_images WHERE product_id = " . (int) $row["id"] . " ORDER BY id LIMIT 1");
                    $img_row = mysqli_fetch_assoc($img_result);
                    if ($img_row) {
                        $first_image = $img_row["filename"];
                    }
                ?>
                    <tr>
                        <td class="cell-img">
                            <?php if (image_exists($first_image)) { ?>
                                <img class="thumb" src="<?= image_url($first_image) ?>" alt="<?= htmlspecialchars($row["item_name"]) ?>">
                            <?php } else { ?>
                                <div class="thumb thumb-empty" title="No image">
                                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-4.5-4.5L9 19"/>
                                    </svg>
                                </div>
                            <?php } ?>
                        </td>
                        <td data-label="Item Code"><span class="code"><?= htmlspecialchars($row["item_code"]) ?></span></td>
                        <td class="item-name" data-label="Item Name"><?= htmlspecialchars($row["item_name"]) ?></td>
                        <td data-label="Category">
                            <span class="badge <?= isset($badge_class[$row["category"]]) ? $badge_class[$row["category"]] : "" ?>">
                                <?= htmlspecialchars($row["category"]) ?>
                            </span>
                        </td>
                        <td data-label="Unit"><?= htmlspecialchars($row["unit"]) ?></td>
                        <td class="price" data-label="Price">&#8369;<?= number_format((float) $row["price"], 2) ?></td>
                        <td data-label="Stock">
                            <span class="cell-val">
                            <?php if ((int) $row["stock"] <= $low_stock_level) { ?>
                                <span class="stock-low"><?= (int) $row["stock"] ?></span>
                                <span class="pill-low">Low</span>
                            <?php } else { ?>
                                <?= (int) $row["stock"] ?>
                            <?php } ?>
                            </span>
                        </td>
                        <td class="actions cell-actions">
                            <a class="btn btn-sm btn-edit" href="edit.php?id=<?= (int) $row["id"] ?>">Edit</a>
                            <a class="btn btn-sm btn-delete" href="delete.php?id=<?= (int) $row["id"] ?>"
                               onclick="return confirm('Delete <?= htmlspecialchars($row["item_code"]) ?> (<?= htmlspecialchars($row["item_name"]) ?>)? Its image files will also be removed.');">Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="8" class="empty">
                        <div class="empty-icon">&#128269;</div>
                        <?php if ($filtered) { ?>
                            No products match your search or filter.
                        <?php } else { ?>
                            No products yet. <a href="add.php">Add your first product</a>.
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="table-foot">
        <?php if ($total_all > 0) { ?>
            Showing <?= mysqli_num_rows($products) ?> of <?= $total_all ?> product<?= $total_all == 1 ? "" : "s" ?><?= $filtered ? " (filtered)" : "" ?>.
        <?php } else { ?>
            Inventory is empty.
        <?php } ?>
    </div>
</section>

<?php seller_page_end(); ?>

</body>
</html>
