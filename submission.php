<?php
require_once __DIR__ . '/config.php';

// Generate captcha numbers on first load or when requested
if (!isset($_SESSION['captcha_a'], $_SESSION['captcha_b'])) {
    $_SESSION['captcha_a'] = rand(1, 9);
    $_SESSION['captcha_b'] = rand(1, 9);
}

$errors = [];
$old = [
    'name' => '',
    'category' => '',
    'description' => '',
    'life_expectancy' => '',
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic sanitization
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $life = $_POST['life_expectancy'] ?? '';
    $captcha_answer = trim($_POST['captcha'] ?? '');

    $old['name'] = $name;
    $old['category'] = $category;
    $old['description'] = $description;
    $old['life_expectancy'] = $life;

    // Validate fields
    if ($name === '') { $errors[] = 'Please enter the name of the animal.'; }
    if (!in_array($category, getCategories(), true)) { $errors[] = 'Please select a valid category.'; }
    if ($description === '') { $errors[] = 'Please provide a description.'; }
    if (!in_array($life, getLifeExpectancyOptions(), true)) { $errors[] = 'Please select life expectancy.'; }

    // Validate captcha
    $correct = (string)($_SESSION['captcha_a'] + $_SESSION['captcha_b']);
    if ($captcha_answer === '' || $captcha_answer !== $correct) {
        $errors[] = 'Captcha answer is incorrect.';
    }

    // Validate image file
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please upload an image.';
    }

    $imagePath = '';
    if (!$errors) {
        $file = $_FILES['image'];

        // Security: limit size (~2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image is too large (max 2MB).';
        }

        // Validate MIME type using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) { finfo_close($finfo); }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            $errors[] = 'Only JPG, PNG, or GIF images are allowed.';
        }

        if (!$errors) {
            // Build a unique filename
            $ext = $allowed[$mime];
            $basename = preg_replace('/[^A-Za-z0-9_-]/', '_', strtolower($name));
            $unique = $basename . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $target = UPLOAD_DIR . $unique;

            if (!move_uploaded_file($file['tmp_name'], $target)) {
                $errors[] = 'Failed to save uploaded image.';
            } else {
                // Relative path for storing in DB
                $imagePath = 'uploads/' . $unique;
            }
        }
    }

    // Insert data into MySQL
    if (!$errors) {
        $stmt = $mysqli->prepare('INSERT INTO animals (name, category, image_path, description, life_expectancy) VALUES (?, ?, ?, ?, ?)');
        if (!$stmt) {
            $errors[] = 'Database error: failed to prepare statement.';
        } else {
            $stmt->bind_param('sssss', $name, $category, $imagePath, $description, $life);
            if ($stmt->execute()) {
                // Reset captcha for next time
                unset($_SESSION['captcha_a'], $_SESSION['captcha_b']);
                redirect('index.php');
            } else {
                $errors[] = 'Database error: failed to insert record.';
            }
            $stmt->close();
        }
    }
}

// Always regenerate captcha numbers on GET or after errors to avoid reuse
if ($_SERVER['REQUEST_METHOD'] === 'GET' || $errors) {
    $_SESSION['captcha_a'] = rand(1, 9);
    $_SESSION['captcha_b'] = rand(1, 9);
}

// Prepare select options
$categories = getCategories();
$lifeOptions = getLifeExpectancyOptions();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Submit Animal</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Submit Animal</h1>
    <p class="muted">Add a new animal to the list.</p>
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
            <label for="image">Image upload</label>
            <input type="file" id="image" name="image" accept="image/*" required>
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

        <div class="row">
          <div class="field">
            <label>Captcha</label>
            <div class="actions">
              <span><?php echo (int)$_SESSION['captcha_a']; ?> + <?php echo (int)$_SESSION['captcha_b']; ?> =</span>
              <input type="text" name="captcha" placeholder="?" style="width:120px" required>
            </div>
          </div>
        </div>

        <div class="actions">
          <button type="submit">Submit</button>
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


