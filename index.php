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
$total_products = (int) mysqli_fetch_assoc($total_result)["n"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Schoolie - School &amp; Office Supplies</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-inner market-head">
        <a class="brand" href="index.php">
            <img class="brand-logo" src="uploads/logo/logo.png" alt="Schoolie logo">
            <span class="brand-name">Schoolie</span>
        </a>

        <form class="market-search" method="get" action="index.php">
            <div class="search-box">
                <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search for products">
                <button type="submit">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>
                    </svg>
                </button>
            </div>
        </form>

        <?php user_menu(false); ?>
    </div>

    <nav class="trending">
        <span class="trending-label">Categories:</span>
        <?php foreach ($categories as $cat) { ?>
            <a href="index.php?category=<?= rawurlencode($cat) ?>"><?= htmlspecialchars($cat) ?></a>
        <?php } ?>
    </nav>
</header>

<main class="market-main">
    <div class="section-band">
        <?php if ($filtered) { ?>
            <h1>Search Results</h1>
            <p class="band-sub">
                &ldquo;<?= htmlspecialchars($search != "" ? $search : $category) ?>&rdquo;
                &mdash; <a href="index.php">clear filter</a>
            </p>
        <?php } else { ?>
            <h1>Daily Discover</h1>
            <p class="band-sub"><?= $total_products ?> school &amp; office essentials available</p>
        <?php } ?>
    </div>

    <?php if (mysqli_num_rows($products) > 0) { ?>
        <div class="market-grid">
            <?php while ($row = mysqli_fetch_assoc($products)) {
                $first_image = "";
                $img_result = mysqli_query($conn, "SELECT filename FROM product_images WHERE product_id = " . (int) $row["id"] . " ORDER BY id LIMIT 1");
                $img_row = mysqli_fetch_assoc($img_result);
                if ($img_row) {
                    $first_image = $img_row["filename"];
                }
            ?>
                <a class="p-card" href="product.php?id=<?= (int) $row["id"] ?>">
                    <div class="p-img-wrap">
                        <?php if (image_exists($first_image)) { ?>
                            <img class="p-img" src="<?= image_url($first_image) ?>"
                                 alt="<?= htmlspecialchars($row["item_name"]) ?>">
                        <?php } else { ?>
                            <div class="p-img-empty">
                                <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-4.5-4.5L9 19"/>
                                </svg>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="p-body">
                        <p class="p-name"><?= htmlspecialchars($row["item_name"]) ?></p>
                        <div class="p-meta">
                            <span class="p-price"><span class="cur">&#8369;</span><?= number_format((float) $row["price"], 2) ?></span>
                            <span class="p-stock"><?= (int) $row["stock"] ?> in stock</span>
                        </div>
                        <span class="p-tag"><?= htmlspecialchars($row["category"]) ?> &middot; <?= htmlspecialchars($row["unit"]) ?></span>
                    </div>
                </a>
            <?php } ?>
        </div>
        <p class="market-foot">
            Showing <?= mysqli_num_rows($products) ?> of <?= $total_products ?> product<?= $total_products == 1 ? "" : "s" ?>.
        </p>
    <?php } else { ?>
        <div class="market-empty">
            <div class="empty-icon">&#128269;</div>
            <?php if ($filtered) { ?>
                No products match your search. <a href="index.php">Browse everything instead</a>.
            <?php } else { ?>
                The market is empty. <a href="add.php">Add your first product</a>.
            <?php } ?>
        </div>
    <?php } ?>
</main>

<?php menu_script(); ?>

</body>
</html>
