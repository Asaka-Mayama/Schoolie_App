<?php

function user_menu($show_view_market) {
    $name = htmlspecialchars($_SESSION["admin_username"]);
    echo '<div class="user-menu">';
    echo '<button type="button" class="user-menu-btn">';
    echo '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/></svg>';
    echo "<span>$name</span>";
    echo '<svg class="caret" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
    echo '</button>';
    echo '<nav class="dropdown-menu">';
    echo '<a href="dashboard.php"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>My Dashboard</a>';
    echo '<a href="products.php"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7"/><path d="M12 13v9"/></svg>Manage Products</a>';
    echo '<a href="add.php"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M8 11h6M11 8v6"/></svg>Add New Product</a>';
    if ($show_view_market) {
        echo '<a href="index.php"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1.5 13.5a1 1 0 0 1-1 1.1H5.5a1 1 0 0 1-1-1.1z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/></svg>View Market</a>';
    }
    echo '<a class="dd-logout" href="logout.php"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>Logout</a>';
    echo '</nav>';
    echo '</div>';
}

function menu_script() {
    echo '<script>
    var buttons = document.querySelectorAll(".user-menu-btn");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].addEventListener("click", function (e) {
            e.stopPropagation();
            this.parentElement.classList.toggle("open");
        });
    }
    document.addEventListener("click", function () {
        var openMenus = document.querySelectorAll(".user-menu.open");
        for (var i = 0; i < openMenus.length; i++) {
            openMenus[i].classList.remove("open");
        }
    });
    </script>';
}

function seller_page_start($active) {
    echo '<header class="topbar topbar-seller">';
    echo '<div class="topbar-inner">';
    echo '<a class="brand" href="index.php">';
    echo '<img class="brand-logo" src="uploads/logo/logo.png" alt="Schoolie logo">';
    echo '<span class="brand-name">Schoolie</span>';
    echo '<span class="brand-divider"></span><span class="brand-sub">Seller Centre</span>';
    echo '</a>';
    echo '<nav class="topbar-actions">';
    echo '<a class="topbar-link" href="index.php">&larr; Back to Market</a>';
    user_menu(true);
    echo '</nav>';
    echo '</div>';
    echo '</header>';
    echo '<div class="layout">';
    echo '<aside class="sidebar"><nav class="side-nav">';
    echo '<a class="side-item' . ($active == "dashboard" ? " active" : "") . '" href="dashboard.php"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h8v8H3z"/><path d="M13 3h8v5h-8z"/><path d="M13 12h8v9h-8z"/><path d="M3 15h8v6H3z"/></svg><span>Dashboard</span></a>';
    echo '<a class="side-item' . ($active == "products" ? " active" : "") . '" href="products.php"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7"/><path d="M12 13v9"/></svg><span>Manage Products</span></a>';
    echo '<a class="side-item' . ($active == "add" ? " active" : "") . '" href="add.php"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M8 11h6M11 8v6"/></svg><span>Add New Product</span></a>';
    echo '</nav></aside>';
    echo '<main class="content">';
    menu_script();
}

function seller_page_end() {
    echo '</main></div>';
}

function product_page_start() {
    echo '<header class="topbar topbar-seller">';
    echo '<div class="topbar-inner">';
    echo '<a class="brand" href="index.php">';
    echo '<img class="brand-logo" src="uploads/logo/logo.png" alt="Schoolie logo">';
    echo '<span class="brand-name">Schoolie</span>';
    echo '</a>';
    echo '<nav class="topbar-actions">';
    echo '<a class="topbar-link" href="index.php">&larr; Back to Market</a>';
    user_menu(true);
    echo '</nav>';
    echo '</div>';
    echo '</header>';
    echo '<main class="product-page">';
    menu_script();
}

function product_page_end() {
    echo '</main>';
}

function breadcrumb($items) {
    echo '<nav class="crumbs">';
    $last = count($items) - 1;
    foreach ($items as $i => $item) {
        $label = htmlspecialchars($item[0]);
        if ($i == $last) {
            echo '<span class="crumb-here">' . $label . '</span>';
        } else {
            echo '<a class="crumb-link" href="' . $item[1] . '">' . $label . '</a><span class="crumb-sep">&rsaquo;</span>';
        }
    }
    echo '</nav>';
}

function show_flash() {
    if (isset($_GET["added"])) {
        echo '<div class="alert alert-success" role="status">Product added successfully.</div>';
    }
    if (isset($_GET["updated"])) {
        echo '<div class="alert alert-success" role="status">Product updated successfully.</div>';
    }
    if (isset($_GET["deleted"])) {
        echo '<div class="alert alert-success" role="status">Product deleted.</div>';
    }
}
