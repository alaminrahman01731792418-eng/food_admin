<?php
include('database_server/connection.php'); // Include database connection file

// Fetch Categories data
$categories = [];
$sql_categories = "SELECT * FROM `categories`";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) {
    while ($row = $result_categories->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Fetch Items data
$items = [];
$sql_items = "SELECT items.*, categories.name as category_name FROM `items` LEFT JOIN `categories` ON items.category_id = categories.id";
$result_items = $conn->query($sql_items);
if ($result_items->num_rows > 0) {
    while ($row = $result_items->fetch_assoc()) {
        $items[] = $row;
    }
}

// Check if form is submitted for adding new item
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'];
    $item_price = $_POST['item_price'];
    $item_category_id = $_POST['item_category_id'];
    
    // Handle image upload
    $item_image_url = null;
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploadProduct/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $uploadFile = $uploadDir . $fileName;
        
        // Check if file is an actual image
        $check = getimagesize($_FILES['item_image']['tmp_name']);
        if ($check !== false) {
            // Move uploaded file to destination
            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $uploadFile)) {
                $item_image_url = $uploadFile;
            } else {
                $error_message = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error_message = "File is not an image.";
        }
    }

    // If no image uploaded but URL provided, use URL
    if (!$item_image_url && !empty($_POST['item_image_url'])) {
        $item_image_url = $_POST['item_image_url'];
    }

    $stmt = $conn->prepare("INSERT INTO `items` (`name`, `price`, `category_id`, `imageUrl`) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdis", $item_name, $item_price, $item_category_id, $item_image_url);

    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit();
    } else {
        $error_message = "Error adding item: " . $stmt->error;
    }
    $stmt->close();
}

// Check if form is submitted for updating item
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_item'])) {
    $item_id = $_POST['item_id'];
    $item_name = $_POST['item_name'];
    $item_price = $_POST['item_price'];
    $item_category_id = $_POST['item_category_id'];
    
    // Handle image upload
    $item_image_url = $_POST['current_image'];
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploadProduct/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $uploadFile = $uploadDir . $fileName;
        
        $check = getimagesize($_FILES['item_image']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $uploadFile)) {
                // Delete old image if it exists and is not a URL
                if (!empty($_POST['current_image']) && !filter_var($_POST['current_image'], FILTER_VALIDATE_URL) && file_exists($_POST['current_image'])) {
                    unlink($_POST['current_image']);
                }
                $item_image_url = $uploadFile;
            } else {
                $error_message = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error_message = "File is not an image.";
        }
    }

    // If URL is provided and no file uploaded, use URL
    if (empty($_FILES['item_image']['name']) && !empty($_POST['item_image_url'])) {
        // Delete old image if it exists and is not a URL
        if (!empty($_POST['current_image']) && !filter_var($_POST['current_image'], FILTER_VALIDATE_URL) && file_exists($_POST['current_image'])) {
            unlink($_POST['current_image']);
        }
        $item_image_url = $_POST['item_image_url'];
    }

    $stmt = $conn->prepare("UPDATE `items` SET `name` = ?, `price` = ?, `category_id` = ?, `imageUrl` = ? WHERE `id` = ?");
    $stmt->bind_param("sdisi", $item_name, $item_price, $item_category_id, $item_image_url, $item_id);

    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=3");
        exit();
    } else {
        $error_message = "Error updating item: " . $stmt->error;
    }
    $stmt->close();
}

// Check if form is submitted for adding new category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $category_name = $_POST['category_name'];
    
    $stmt = $conn->prepare("INSERT INTO `categories` (`name`) VALUES (?)");
    $stmt->bind_param("s", $category_name);

    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=2");
        exit();
    } else {
        $error_message = "Error adding category: " . $stmt->error;
    }
    $stmt->close();
}

// Check if form is submitted for updating category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_category'])) {
    $category_id = $_POST['category_id'];
    $category_name = $_POST['category_name'];
    
    $stmt = $conn->prepare("UPDATE `categories` SET `name` = ? WHERE `id` = ?");
    $stmt->bind_param("si", $category_name, $category_id);

    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=4");
        exit();
    } else {
        $error_message = "Error updating category: " . $stmt->error;
    }
    $stmt->close();
}

// Handle item deletion
if (isset($_GET['delete_item'])) {
    $item_id = $_GET['delete_item'];
    
    // Get item data to delete image file
    $stmt = $conn->prepare("SELECT imageUrl FROM items WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();
    
    // Delete image file if it exists and is not a URL
    if (!empty($item['imageUrl']) && !filter_var($item['imageUrl'], FILTER_VALIDATE_URL) && file_exists($item['imageUrl'])) {
        unlink($item['imageUrl']);
    }
    
    // Delete item from database
    $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    
    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=5");
        exit();
    } else {
        $error_message = "Error deleting item: " . $stmt->error;
    }
    $stmt->close();
}

// Handle category deletion
if (isset($_GET['delete_category'])) {
    $category_id = $_GET['delete_category'];
    
    // First, delete all items in this category and their images
    $stmt = $conn->prepare("SELECT imageUrl FROM items WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($item = $result->fetch_assoc()) {
        if (!empty($item['imageUrl']) && !filter_var($item['imageUrl'], FILTER_VALIDATE_URL) && file_exists($item['imageUrl'])) {
            unlink($item['imageUrl']);
        }
    }
    $stmt->close();
    
    // Delete all items in this category
    $stmt = $conn->prepare("DELETE FROM items WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->close();
    
    // Delete the category
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    
    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=6");
        exit();
    } else {
        $error_message = "Error deleting category: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - Unique Design</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
        }
        .navbar {
            background-color: #2c3e50 !important;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .navbar-brand, .navbar-nav .nav-link {
            color: #ecf0f1 !important;
            font-weight: 600;
        }
        .navbar-nav .nav-link.active, .navbar-nav .nav-link:hover {
            color: #1abc9c !important;
        }

        .container.mt-5 {
            padding-top: 30px;
        }

        h1 {
            font-family: 'Roboto', sans-serif;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 40px;
            position: relative;
        }
        h1::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background-color: #1abc9c;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .nav-tabs {
            border-bottom: none;
            margin-bottom: 30px;
        }
        .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #7f8c8d;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
            position: relative;
        }
        .nav-tabs .nav-link.active {
            color: #1abc9c;
            background-color: transparent;
            border-bottom: 3px solid #1abc9c;
        }
        .nav-tabs .nav-link:hover {
            color: #34495e;
            border-bottom: 3px solid #1abc9c;
        }

        .item-card {
            background-color: #ffffff;
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            position: relative;
        }
        .item-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }
        .item-card img {
            height: 200px;
            width: 100%;
            object-fit: cover;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }
        .card-body {
            padding: 20px;
            text-align: center;
        }
        .card-title {
            font-family: 'Roboto', sans-serif;
            font-size: 1.35rem;
            font-weight: 600;
            color: #34495e;
            margin-bottom: 10px;
        }
        .price {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #e74c3c;
            margin-top: 10px;
        }
        .price::before {
            content: '$ ';
        }

        .btn-primary {
            background-color: #1abc9c;
            border-color: #1abc9c;
            font-weight: 600;
        }
        .btn-primary:hover {
            background-color: #16a085;
            border-color: #16a085;
        }
        .btn-outline-primary {
            color: #1abc9c;
            border-color: #1abc9c;
            font-weight: 600;
        }
        .btn-outline-primary:hover {
            background-color: #1abc9c;
            color: #fff;
        }
        .btn-success {
            background-color: #27ae60;
            border-color: #27ae60;
            font-weight: 600;
        }
        .btn-success:hover {
            background-color: #219653;
            border-color: #219653;
        }
        .btn-warning {
            background-color: #f39c12;
            border-color: #f39c12;
            font-weight: 600;
        }
        .btn-warning:hover {
            background-color: #e67e22;
            border-color: #e67e22;
        }
        .btn-danger {
            background-color: #e74c3c;
            border-color: #e74c3c;
            font-weight: 600;
        }
        .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
        }

        .action-buttons {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            gap: 5px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .item-card:hover .action-buttons {
            opacity: 1;
        }
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: white;
            font-size: 0.8rem;
        }

        .category-actions {
            position: absolute;
            top: 5px;
            right: 5px;
            display: flex;
            gap: 5px;
        }
        .category-action-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: white;
            font-size: 0.7rem;
        }

        .modal-content {
            border-radius: 15px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        .modal-header {
            background-color: #2c3e50;
            color: #ecf0f1;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
            border-bottom: none;
        }
        .modal-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }
        .modal-header .btn-close {
            filter: invert(1);
        }
        .modal-body {
            padding: 30px;
            background-color: #f8f9fa;
        }
        .modal-footer {
            border-top: none;
            padding: 15px 30px;
            background-color: #f8f9fa;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
        }

        .form-label {
            font-weight: 600;
            color: #34495e;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ced4da;
            padding: 10px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #1abc9c;
            box-shadow: 0 0 0 0.25rem rgba(26, 188, 156, 0.25);
        }

        .file-upload-container {
            border: 2px dashed #1abc9c;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .file-upload-container:hover {
            background-color: #e8f5e8;
        }
        .file-upload-label {
            cursor: pointer;
            display: block;
        }
        .file-upload-icon {
            font-size: 2rem;
            color: #1abc9c;
            margin-bottom: 10px;
        }
        .file-preview {
            max-width: 100%;
            max-height: 200px;
            margin-top: 15px;
            border-radius: 8px;
            display: none;
        }

        .no-items-message {
            padding: 40px;
            background-color: #e9ecef;
            border-radius: 10px;
            color: #495057;
            font-style: italic;
        }

        .category-badge {
            background-color: #3498db;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 10px;
        }

        footer {
            background-color: #34495e;
            color: #ecf0f1;
            padding: 40px 0;
            margin-top: 60px;
            box-shadow: 0 -4px 8px rgba(0, 0, 0, 0.1);
        }
        footer h5 {
            color: #1abc9c;
            font-weight: 600;
            margin-bottom: 20px;
        }
        footer a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        footer a:hover {
            color: #1abc9c;
        }
        footer .text-center {
            background-color: rgba(0, 0, 0, 0.3);
            padding: 15px 0;
            margin-top: 20px;
            color: #bdc3c7;
        }
        
        .file-input-hidden {
            display: none;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-store me-2"></i> My Site
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="#"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-box me-1"></i> Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-envelope me-1"></i> Contact</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="fas fa-plus me-1"></i> Add Category
                        </button>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                            <i class="fas fa-plus-circle me-1"></i> Add Product
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Product added successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 2): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Category added successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 3): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Product updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 4): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Category updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 5): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Product deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 6): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Category and all its products deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <h1 class="mb-4 text-center">Our Products</h1>

        <!-- Tabs for Categories -->
        <ul class="nav nav-tabs mb-4 justify-content-center" id="myTab" role="tablist">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $index => $category): ?>
                    <li class="nav-item" role="presentation" style="position: relative;">
                        <button class="nav-link <?= $index === 0 ? 'active' : '' ?>" id="tab-<?= $category['id'] ?>" data-bs-toggle="tab" data-bs-target="#content-<?= $category['id'] ?>" type="button" role="tab" aria-controls="content-<?= $category['id'] ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>">
                            <?= htmlspecialchars($category['name']) ?>
                            <span class="category-badge">
                                <?php 
                                $count = 0;
                                foreach ($items as $item) {
                                    if ($item['category_id'] == $category['id']) {
                                        $count++;
                                    }
                                }
                                echo $count;
                                ?>
                            </span>
                        </button>
                        <div class="category-actions">
                            <button class="category-action-btn btn-warning" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editCategoryModal"
                                    data-category-id="<?= $category['id'] ?>"
                                    data-category-name="<?= htmlspecialchars($category['name']) ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="category-action-btn btn-danger" 
                                    onclick="confirmCategoryDelete(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name']) ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="nav-item">
                    <button class="nav-link active" disabled>No Categories</button>
                </li>
            <?php endif; ?>
        </ul>

        <!-- Tab Content for Items -->
        <div class="tab-content" id="myTabContent">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $index => $category): ?>
                    <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>" id="content-<?= $category['id'] ?>" role="tabpanel" aria-labelledby="tab-<?= $category['id'] ?>">
                        <div class="row">
                            <?php
                            $category_has_items = false;
                            foreach ($items as $item):
                                if ($item['category_id'] == $category['id']):
                                    $category_has_items = true;
                            ?>
                                    <div class="col-sm-6 col-md-4 col-lg-3 mb-4">
                                        <div class="card item-card h-100">
                                            <div class="action-buttons">
                                                <button class="action-btn btn-warning" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editItemModal"
                                                        data-item-id="<?= $item['id'] ?>"
                                                        data-item-name="<?= htmlspecialchars($item['name']) ?>"
                                                        data-item-price="<?= $item['price'] ?>"
                                                        data-item-category="<?= $item['category_id'] ?>"
                                                        data-item-image="<?= htmlspecialchars($item['imageUrl']) ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="action-btn btn-danger" 
                                                        onclick="confirmDelete(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                            <?php if (!empty($item['imageUrl'])): ?>
                                                <?php if (filter_var($item['imageUrl'], FILTER_VALIDATE_URL)): ?>
                                                    <img src="<?= htmlspecialchars($item['imageUrl']) ?>" class="card-img-top" alt="<?= htmlspecialchars($item['name']) ?>">
                                                <?php else: ?>
                                                    <img src="<?= htmlspecialchars($item['imageUrl']) ?>" class="card-img-top" alt="<?= htmlspecialchars($item['name']) ?>">
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <img src="https://via.placeholder.com/200x150/f0f0f0/333333?text=No+Image" class="card-img-top" alt="No Image">
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <h5 class="card-title"><?= htmlspecialchars($item['name']) ?></h5>
                                                <p class="card-text price"><?= number_format($item['price'], 2) ?></p>
                                                <a href="#" class="btn btn-primary btn-sm mt-2">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php
                                endif;
                            endforeach;
                            if (!$category_has_items):
                                ?>
                                <div class="col-12">
                                    <p class="text-center text-muted no-items-message">No products in this category.</p>
                                </div>
                                <?php
                            endif;
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-center text-muted no-items-message">No category data found. Please add a category first.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addItemModalLabel"><i class="fas fa-plus-circle me-2"></i> Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="itemName" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="itemName" name="item_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="itemPrice" class="form-label">Price ($)</label>
                            <input type="number" step="0.01" class="form-control" id="itemPrice" name="item_price" required>
                        </div>
                        <div class="mb-3">
                            <label for="itemCategory" class="form-label">Category</label>
                            <select class="form-select" id="itemCategory" name="item_category_id" required>
                                <option value="">Select a Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($categories)): ?>
                                <div class="form-text text-warning">
                                    No categories available. Please <a href="#" data-bs-toggle="modal" data-bs-target="#addCategoryModal">add a category</a> first.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- File Upload Section -->
                        <div class="mb-3">
                            <label class="form-label">Upload Image</label>
                            <div class="file-upload-container" id="addFileUploadContainer">
                                <div class="file-upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="file-upload-text">
                                    <p class="mb-1">Click to upload or drag and drop</p>
                                    <p class="text-muted small">PNG, JPG, JPEG up to 5MB</p>
                                </div>
                                <input type="file" class="file-input-hidden" id="itemImage" name="item_image" accept="image/*">
                                <img id="imagePreview" class="file-preview" alt="Image preview">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="itemImageUrl" class="form-label">Or Image URL (Optional)</label>
                            <input type="url" class="form-control" id="itemImageUrl" name="item_image_url" placeholder="e.g., https://example.com/image.jpg">
                            <div class="form-text">Use either file upload or URL, not both.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_item" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Item Modal -->
    <div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editItemModalLabel"><i class="fas fa-edit me-2"></i> Edit Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="editItemId" name="item_id">
                        <input type="hidden" id="editCurrentImage" name="current_image">
                        <div class="mb-3">
                            <label for="editItemName" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="editItemName" name="item_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="editItemPrice" class="form-label">Price ($)</label>
                            <input type="number" step="0.01" class="form-control" id="editItemPrice" name="item_price" required>
                        </div>
                        <div class="mb-3">
                            <label for="editItemCategory" class="form-label">Category</label>
                            <select class="form-select" id="editItemCategory" name="item_category_id" required>
                                <option value="">Select a Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- File Upload Section -->
                        <div class="mb-3">
                            <label class="form-label">Upload New Image</label>
                            <div class="file-upload-container" id="editFileUploadContainer">
                                <div class="file-upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="file-upload-text">
                                    <p class="mb-1">Click to upload or drag and drop</p>
                                    <p class="text-muted small">PNG, JPG, JPEG up to 5MB</p>
                                </div>
                                <input type="file" class="file-input-hidden" id="editItemImage" name="item_image" accept="image/*">
                                <img id="editImagePreview" class="file-preview" alt="Image preview">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="editItemImageUrl" class="form-label">Or Image URL (Optional)</label>
                            <input type="url" class="form-control" id="editItemImageUrl" name="item_image_url" placeholder="e.g., https://example.com/image.jpg">
                            <div class="form-text">Use either file upload or URL, not both. Leave both empty to keep current image.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_item" class="btn btn-primary">Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCategoryModalLabel"><i class="fas fa-folder-plus me-2"></i> Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="categoryName" name="category_name" placeholder="Enter category name" required>
                            <div class="form-text">This will be used to organize your products.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_category" class="btn btn-success">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editCategoryModalLabel"><i class="fas fa-edit me-2"></i> Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="editCategoryId" name="category_id">
                        <div class="mb-3">
                            <label for="editCategoryName" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="editCategoryName" name="category_name" placeholder="Enter category name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_category" class="btn btn-success">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="text-center text-lg-start">
        <div class="container p-4">
            <div class="row">
                <div class="col-lg-6 col-md-12 mb-4 mb-md-0">
                    <h5 class="text-uppercase"><i class="fas fa-store me-2"></i> My Site</h5>
                    <p>
                        This is an example website built with Bootstrap and PHP to showcase your products.
                    </p>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase">Links</h5>
                    <ul class="list-unstyled mb-0">
                        <li>
                            <a href="#" class="text-white"><i class="fas fa-angle-right me-2"></i> Home</a>
                        </li>
                        <li>
                            <a href="#" class="text-white"><i class="fas fa-angle-right me-2"></i> Products</a>
                        </li>
                        <li>
                            <a href="#" class="text-white"><i class="fas fa-angle-right me-2"></i> Contact</a>
                        </li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5 class="text-uppercase">Social Media</h5>
                    <ul class="list-unstyled mb-0">
                        <li><a href="#" class="text-white"><i class="fab fa-facebook-f me-2"></i> Facebook</a></li>
                        <li><a href="#" class="text-white"><i class="fab fa-twitter me-2"></i> Twitter</a></li>
                        <li><a href="#" class="text-white"><i class="fab fa-instagram me-2"></i> Instagram</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="text-center p-3">
            © <?= date('Y') ?> My Site:
            <a class="text-white" href="#">yourwebsite.com</a>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle (includes popper.js) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Image preview functionality for add modal
        document.getElementById('itemImage').addEventListener('change', function(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });

        // Image preview functionality for edit modal
        document.getElementById('editItemImage').addEventListener('change', function(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('editImagePreview');
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });

        // Improved drag and drop functionality without double click issue
        const setupDragAndDrop = (containerId, inputId, previewId) => {
            const container = document.querySelector(containerId);
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);

            // Prevent default behavior for drag events
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                container.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Highlight drop area when item is dragged over it
            ['dragenter', 'dragover'].forEach(eventName => {
                container.addEventListener(eventName, highlight, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                container.addEventListener(eventName, unhighlight, false);
            });

            function highlight(e) {
                container.style.backgroundColor = '#e8f5e8';
                container.style.borderColor = '#1abc9c';
            }

            function unhighlight(e) {
                container.style.backgroundColor = '#f8f9fa';
                container.style.borderColor = '#1abc9c';
            }

            // Handle dropped files
            container.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files.length > 0) {
                    input.files = files;
                    
                    // Trigger change event to show preview
                    const event = new Event('change');
                    input.dispatchEvent(event);
                }
            }

            // Handle click - only trigger file input on direct click
            container.addEventListener('click', function(e) {
                // Only trigger if the click is directly on the container, not on child elements
                if (e.target === container || e.target.classList.contains('file-upload-icon') || 
                    e.target.classList.contains('file-upload-text') || e.target.tagName === 'P') {
                    input.click();
                }
            });
        };

        // Setup drag and drop for both modals
        setupDragAndDrop('#addFileUploadContainer', 'itemImage', 'imagePreview');
        setupDragAndDrop('#editFileUploadContainer', 'editItemImage', 'editImagePreview');

        // Edit Item Modal functionality
        const editItemModal = document.getElementById('editItemModal');
        editItemModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const itemId = button.getAttribute('data-item-id');
            const itemName = button.getAttribute('data-item-name');
            const itemPrice = button.getAttribute('data-item-price');
            const itemCategory = button.getAttribute('data-item-category');
            const itemImage = button.getAttribute('data-item-image');

            document.getElementById('editItemId').value = itemId;
            document.getElementById('editItemName').value = itemName;
            document.getElementById('editItemPrice').value = itemPrice;
            document.getElementById('editItemCategory').value = itemCategory;
            document.getElementById('editCurrentImage').value = itemImage;

            // Reset file input and preview
            document.getElementById('editItemImage').value = '';
            document.getElementById('editItemImageUrl').value = '';

            // Set current image in URL field if it's a URL
            if (itemImage && itemImage.startsWith('http')) {
                document.getElementById('editItemImageUrl').value = itemImage;
            }

            // Show current image preview
            const preview = document.getElementById('editImagePreview');
            if (itemImage) {
                preview.src = itemImage;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        });

        // Edit Category Modal functionality
        const editCategoryModal = document.getElementById('editCategoryModal');
        editCategoryModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const categoryId = button.getAttribute('data-category-id');
            const categoryName = button.getAttribute('data-category-name');

            document.getElementById('editCategoryId').value = categoryId;
            document.getElementById('editCategoryName').value = categoryName;
        });

        // Delete confirmation functions
        function confirmDelete(itemId, itemName) {
            if (confirm(`Are you sure you want to delete "${itemName}"? This action cannot be undone.`)) {
                window.location.href = `?delete_item=${itemId}`;
            }
        }

        function confirmCategoryDelete(categoryId, categoryName) {
            if (confirm(`Are you sure you want to delete "${categoryName}"? This will also delete all products in this category. This action cannot be undone.`)) {
                window.location.href = `?delete_category=${categoryId}`;
            }
        }

        // Auto-open category modal if no categories exist and user tries to add product
        document.addEventListener('DOMContentLoaded', function() {
            const addProductBtn = document.querySelector('[data-bs-target="#addItemModal"]');
            const categorySelect = document.getElementById('itemCategory');
            
            if (addProductBtn && categorySelect) {
                addProductBtn.addEventListener('click', function() {
                    if (categorySelect.options.length <= 1) {
                        setTimeout(function() {
                            const addItemModal = bootstrap.Modal.getInstance(document.getElementById('addItemModal'));
                            const addCategoryModal = new bootstrap.Modal(document.getElementById('addCategoryModal'));
                            
                            if (addItemModal) addItemModal.hide();
                            addCategoryModal.show();
                        }, 500);
                    }
                });
            }

            // Reset file inputs when modals are closed
            const addModal = document.getElementById('addItemModal');
            const editModal = document.getElementById('editItemModal');
            
            if (addModal) {
                addModal.addEventListener('hidden.bs.modal', function() {
                    document.getElementById('itemImage').value = '';
                    document.getElementById('imagePreview').style.display = 'none';
                    document.getElementById('itemImageUrl').value = '';
                });
            }
            
            if (editModal) {
                editModal.addEventListener('hidden.bs.modal', function() {
                    document.getElementById('editItemImage').value = '';
                    document.getElementById('editItemImageUrl').value = '';
                });
            }
        });
    </script>
</body>
</html>