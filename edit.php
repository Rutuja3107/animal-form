<?php
require_once __DIR__ . '/config.php';

// Validate and fetch ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    redirect('index.php');
}

// Fetch existing record
$stmt = $mysqli->prepare('SELECT id, name, category, image_path, description, life_expectancy FROM animals WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$animal = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$animal) {
    redirect('index.php');
}

$errors = [];

// Prefill values
$old = [
    'name' => $animal['name'],
    'category' => $animal['category'],
    'description' => $animal['description'],
    'life_expectancy' => $animal['life_expectancy'],
];

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $life = $_POST['life_expectancy'] ?? '';

    $old['name'] = $name;
    $old['category'] = $category;
    $old['description'] = $description;
    $old['life_expectancy'] = $life;

    // Validate basic fields
    if ($name === '') { $errors[] = 'Please enter the name of the animal.'; }
    if (!in_array($category, getCategories(), true)) { $errors[] = 'Please select a valid category.'; }
    if ($description === '') { $errors[] = 'Please provide a description.'; }
    if (!in_array($life, getLifeExpectancyOptions(), true)) { $errors[] = 'Please select life expectancy.'; }

    // Optional image upload; only validate if provided
    $newImageRelPath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload image.';
        } else {
            $file = $_FILES['image'];
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Image is too large (max 2MB).';
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) { finfo_close($finfo); }
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG, or GIF images are allowed.';
            }
            if (!$errors) {
                $ext = $allowed[$mime];
                $basename = preg_replace('/[^A-Za-z0-9_-]/', '_', strtolower($name));
                $unique = $basename . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target = UPLOAD_DIR . $unique;
                if (!move_uploaded_file($file['tmp_name'], $target)) {
                    $errors[] = 'Failed to save uploaded image.';
                } else {
                    $newImageRelPath = 'uploads/' . $unique;
                }
            }
        }
    }

    // Update record in database
    if (!$errors) {
        if ($newImageRelPath !== '') {
            // Replace image: delete old image file
            $oldPath = __DIR__ . DIRECTORY_SEPARATOR . $animal['image_path'];
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            $stmt = $mysqli->prepare('UPDATE animals SET name = ?, category = ?, image_path = ?, description = ?, life_expectancy = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $name, $category, $newImageRelPath, $description, $life, $id);
        } else {
            $stmt = $mysqli->prepare('UPDATE animals SET name = ?, category = ?, description = ?, life_expectancy = ? WHERE id = ?');
            $stmt->bind_param('ssssi', $name, $category, $description, $life, $id);
        }

        if ($stmt && $stmt->execute()) {
            $stmt->close();
            redirect('index.php');
        } else {
            if ($stmt) { $stmt->close(); }
            $errors[] = 'Database error: failed to update record.';
        }
    }
}

$categories = getCategories();
$lifeOptions = getLifeExpectancyOptions();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Animal</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Edit Animal</h1>
    <p class="muted">Update animal details. Image is optional.</p>
    <div class="actions">
      <a class="btn secondary" href="index.php">Back to List</a>
    </div>
  </header>
  <main>
    <div class="card">
      <?php if ($errors): ?>
        <div class="error">
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="" method="post" enctype="multipart/form-data">
        <div class="row">
          <div class="field">
            <label for="name">Name of the animal</label>
            <input type="text" id="name" name="name" value="<?php echo e($old['name']); ?>" required>
          </div>
          <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category" required>
              <option value="">-- Select Category --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo e($cat); ?>" <?php echo $old['category'] === $cat ? 'selected' : ''; ?>><?php echo e(ucfirst($cat)); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="image">Replace image (optional)</label>
            <input type="file" id="image" name="image" accept="image/*">
            <p class="muted">Current image:</p>
            <img src="<?php echo e($animal['image_path']); ?>" alt="Current image" style="max-width:200px;border:1px solid #e5e7eb;border-radius:6px;">
          </div>
          <div class="field">
            <label for="life_expectancy">Life expectancy</label>
            <select id="life_expectancy" name="life_expectancy" required>
              <option value="">-- Select --</option>
              <?php foreach ($lifeOptions as $opt): ?>
                <option value="<?php echo e($opt); ?>" <?php echo $old['life_expectancy'] === $opt ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" required><?php echo e($old['description']); ?></textarea>
          </div>
        </div>

        <div class="actions">
          <button type="submit">Save Changes</button>
          <a class="btn secondary" href="index.php">Cancel</a>
        </div>
      </form>
    </div>
  </main>
  <footer>
    <p>&copy; <?php echo date('Y'); ?> Animals App</p>
  </footer>
</body>
</html>


