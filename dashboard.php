<?php
require_once "config.php";
require_once "nav.php";
require_login();

$totals_result = mysqli_query($conn, "SELECT COUNT(*) AS total_products, SUM(price * stock) AS inventory_value FROM products");
$totals = mysqli_fetch_assoc($totals_result);
$total_products = (int) $totals["total_products"];
$total_value = (float) $totals["inventory_value"];

$low_result = mysqli_query($conn, "SELECT COUNT(*) AS n FROM products WHERE stock <= $low_stock_level");
$low_stock = (int) mysqli_fetch_assoc($low_result)["n"];

$watch = mysqli_query($conn, "SELECT id, item_code, item_name, category, stock FROM products WHERE stock <= $low_stock_level ORDER BY stock ASC, item_code ASC LIMIT 8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seller Dashboard - Schoolie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php seller_page_start("dashboard"); ?>

<?php breadcrumb([["Seller Centre", "dashboard.php"], ["Dashboard", ""]]); ?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-sub">Overview of your school &amp; office supplies inventory.</p>
    </div>
    <a class="btn btn-primary" href="add.php">+ Add New Product</a>
</div>

<?php show_flash(); ?>

<section class="cards">
    <div class="card">
        <span class="card-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7"/><path d="M12 13v9"/></svg>
        </span>
        <div>
            <div class="card-label">Total Products</div>
            <div class="card-value"><?= $total_products ?></div>
        </div>
    </div>
    <div class="card">
        <span class="card-icon warn">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"/><path d="M12 10v5"/><path d="M12 18h.01"/></svg>
        </span>
        <div>
            <div class="card-label">Low Stock (&le; <?= $low_stock_level ?>)</div>
            <div class="card-value <?= $low_stock > 0 ? "warn" : "" ?>"><?= $low_stock ?></div>
        </div>
    </div>
    <div class="card">
        <span class="card-icon money">&#8369;</span>
        <div>
            <div class="card-label">Total Inventory Value</div>
            <div class="card-value">&#8369;<?= number_format($total_value, 2) ?></div>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-head"><h2>Quick Actions</h2></div>
    <div class="quick-actions">
        <a class="btn btn-primary" href="add.php">+ Add New Product</a>
        <a class="btn btn-ghost" href="products.php">Manage Products</a>
        <a class="btn btn-ghost" href="index.php">View Market</a>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Low Stock Watchlist (&le; <?= $low_stock_level ?>)</h2>
        <a class="btn btn-sm btn-ghost" href="products.php">Open Manage Products</a>
    </div>
    <div class="table-wrap">
        <table class="stack-table">
            <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($watch) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($watch)) { ?>
                    <tr>
                        <td data-label="Item Code"><span class="code"><?= htmlspecialchars($row["item_code"]) ?></span></td>
                        <td class="item-name" data-label="Item Name"><?= htmlspecialchars($row["item_name"]) ?></td>
                        <td data-label="Category"><?= htmlspecialchars($row["category"]) ?></td>
                        <td data-label="Stock">
                            <span class="cell-val">
                                <span class="stock-low"><?= (int) $row["stock"] ?></span>
                                <span class="pill-low">Low</span>
                            </span>
                        </td>
                        <td class="actions cell-actions">
                            <a class="btn btn-sm btn-edit" href="edit.php?id=<?= (int) $row["id"] ?>">Edit</a>
                            <a class="btn btn-sm btn-delete" href="delete.php?id=<?= (int) $row["id"] ?>"
                               onclick="return confirm('Delete <?= htmlspecialchars($row["item_code"]) ?> (<?= htmlspecialchars($row["item_name"]) ?>)? Its image file will also be removed.');">Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="5" class="empty">
                        <div class="empty-icon">&#127881;</div>
                        All stocked up &mdash; no low-stock items right now.
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php seller_page_end(); ?>

</body>
</html>
