
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../database.php";

$message = "";

// Add food item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_food"])) {
    $name = trim($_POST["name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $price = (float) ($_POST["price"] ?? 0);
    $description = trim($_POST["description"] ?? "");
    $image = "";
    $uploadPath = "";
    $uploadError = "";

    if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
            $uploadError = "The image could not be uploaded.";
        } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
            $uploadError = "Choose an image smaller than 5 MB.";
        } else {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($_FILES["image"]["tmp_name"]);
            $allowedTypes = [
                "image/jpeg" => ".jpg",
                "image/png" => ".png",
                "image/webp" => ".webp"
            ];

            if (!isset($allowedTypes[$mimeType])) {
                $uploadError = "Choose a JPG, PNG, or WebP image.";
            } else {
                $uploadDirectory = __DIR__ . "/../assets/images/foods/";
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
                    $uploadError = "The image folder could not be created.";
                } else {
                    $fileName = bin2hex(random_bytes(16)) . $allowedTypes[$mimeType];
                    $uploadPath = $uploadDirectory . $fileName;

                    if (move_uploaded_file($_FILES["image"]["tmp_name"], $uploadPath)) {
                        $image = "assets/images/foods/" . $fileName;
                    } else {
                        $uploadError = "The image could not be saved.";
                    }
                }
            }
        }
    }

    if ($uploadError !== "") {
        $message = $uploadError;
    } elseif ($name === "" || $category === "" || $price <= 0) {
        $message = "Please enter a name, category, and valid price.";
        if ($uploadPath !== "" && is_file($uploadPath)) {
            unlink($uploadPath);
        }
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO food_items (name, category, price, image, description)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssdss", $name, $category, $price, $image, $description);

        if ($stmt->execute()) {
            header("Location: foods.php?added=1");
            exit;
        } else {
            $message = "Unable to add food item.";
            if ($uploadPath !== "" && is_file($uploadPath)) {
                unlink($uploadPath);
            }
        }

        $stmt->close();
    }
}

// Delete food item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_food"])) {
    $id = (int) ($_POST["food_id"] ?? 0);

    $stmt = $conn->prepare("DELETE FROM food_items WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        header("Location: foods.php?deleted=1");
        exit;
    } else {
        $message = "Food could not be deleted. It may already be included in an order.";
    }

    $stmt->close();
}

if (isset($_GET["added"])) {
    $message = "Food item added successfully!";
} elseif (isset($_GET["deleted"])) {
    $message = "Food item deleted successfully!";
}

$result = $conn->query("SELECT * FROM food_items ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Food | Obsidian</title>
<link rel="stylesheet" href="admin-theme.css">
</head>

<body>

<header>
    <h2><span class="brand-mark" aria-hidden="true">&#9671;</span> Obsidian Admin</h2>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <a class="back" href="dashboard.php">← Back to Dashboard</a>

    <div class="panel">
        <h1>Manage Food Items</h1>

        <?php if ($message !== ""): ?>
            <p class="notice"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <h2>Add New Food</h2>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">

                <div>
                    <label>Food Name *</label>
                    <input type="text" name="name" required>
                </div>

                <div>
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">Select category</option>
                        <option value="Pizza">Pizza</option>
                        <option value="Burger">Burger</option>
                        <option value="Indian">Indian</option>
                        <option value="Drinks">Drinks</option>
                        <option value="Dessert">Dessert</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div>
                    <label>Price (₹) *</label>
                    <input type="number" name="price" min="0.01" step="0.01" required>
                </div>

                <div>
                    <label for="food-image">Food photo (optional)</label>
                    <input type="file" id="food-image" name="image" accept="image/jpeg,image/png,image/webp">
                    <small class="image-help">JPG, PNG, or WebP, up to 5 MB.</small>
                </div>

                <div class="full">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe the food item"></textarea>
                </div>

                <div class="full">
                    <button type="submit" name="add_food">+ Add Food Item</button>
                </div>

            </div>
        </form>
    </div>

    <div class="panel">
        <h2>Existing Food Items</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($food = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($food["image"])): ?>
                                        <img class="food-image"
                                             src="<?php echo htmlspecialchars($food["image"]); ?>"
                                             alt="<?php echo htmlspecialchars($food["name"]); ?>">
                                    <?php else: ?>
                                        No image
                                    <?php endif; ?>
                                </td>

                                <td><?php echo htmlspecialchars($food["name"]); ?></td>
                                <td><?php echo htmlspecialchars($food["category"]); ?></td>
                                <td>₹<?php echo number_format((float) $food["price"], 2); ?></td>

                                <td>
                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this food item?');">
                                        <input type="hidden" name="food_id"
                                               value="<?php echo (int) $food["id"]; ?>">
                                        <button class="delete" type="submit" name="delete_food">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No food items found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
