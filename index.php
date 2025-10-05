<?php
require_once __DIR__ . '/config.php';

// Increment and get visitor count
$visitCount = incrementVisitorCount();

// Filters and sorting from query string
$filterCategory = $_GET['category'] ?? '';
$filterLife = $_GET['life'] ?? '';
$sort = $_GET['sort'] ?? 'date_desc'; // default latest

$validSorts = [
    'date_desc' => 'created_at DESC',
    'date_asc' => 'created_at ASC',
    'name_asc' => 'name ASC',
    'name_desc' => 'name DESC',
];

// Build SQL with optional filters
$where = [];
$params = [];
$types = '';

if ($filterCategory && in_array($filterCategory, getCategories(), true)) {
    $where[] = 'category = ?';
    $types .= 's';
    $params[] = $filterCategory;
}
if ($filterLife && in_array($filterLife, getLifeExpectancyOptions(), true)) {
    $where[] = 'life_expectancy = ?';
    $types .= 's';
    $params[] = $filterLife;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$orderSql = $validSorts[$sort] ?? $validSorts['date_desc'];

$sql = "SELECT id, name, category, image_path, description, life_expectancy, created_at FROM animals $whereSql ORDER BY $orderSql";
$stmt = $mysqli->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$animals = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

$categories = getCategories();
$lifeOptions = getLifeExpectancyOptions();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Animals List</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .topbar { display:flex; align-items:center; justify-content:space-between; gap: 12px; }
  </style>
  </head>
<body>
  <header>
    <div class="topbar">
      <div>
        <h1>Animals</h1>
        <p class="muted">Visitor count: <?php echo (int)$visitCount; ?></p>
      </div>
      <div class="actions">
        <a class="btn" href="submission.php">+ Submit Animal</a>
      </div>
    </div>
  </header>

  <main>
    <div class="card">
      <form method="get" class="filters">
        <div>
          <label for="category">Filter by Category</label>
          <select id="category" name="category">
            <option value="">All</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo e($cat); ?>" <?php echo $filterCategory === $cat ? 'selected' : ''; ?>><?php echo e(ucfirst($cat)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="life">Filter by Life Expectancy</label>
          <select id="life" name="life">
            <option value="">All</option>
            <?php foreach ($lifeOptions as $opt): ?>
              <option value="<?php echo e($opt); ?>" <?php echo $filterLife === $opt ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
            <option value="date_desc" <?php echo $sort==='date_desc'?'selected':''; ?>>Date (Latest)</option>
            <option value="date_asc" <?php echo $sort==='date_asc'?'selected':''; ?>>Date (Oldest)</option>
            <option value="name_asc" <?php echo $sort==='name_asc'?'selected':''; ?>>Name (A–Z)</option>
            <option value="name_desc" <?php echo $sort==='name_desc'?'selected':''; ?>>Name (Z–A)</option>
          </select>
        </div>
        <div class="actions">
          <button type="submit">Apply</button>
          <a class="btn secondary" href="index.php">Reset</a>
        </div>
      </form>
    </div>

    <?php if (!$animals): ?>
      <div class="card"><p class="muted">No animals found.</p></div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($animals as $a): ?>
          <div class="item">
            <img src="<?php echo e($a['image_path']); ?>" alt="<?php echo e($a['name']); ?>">
            <div class="meta">
              <h3 style="margin: 6px 0;"><?php echo e($a['name']); ?></h3>
              <p class="muted" style="margin: 0 0 8px;">
                <?php echo e(ucfirst($a['category'])); ?> • <?php echo e($a['life_expectancy']); ?>
              </p>
              <p style="margin: 0 0 8px;"><?php echo nl2br(e($a['description'])); ?></p>
              <p class="muted" style="margin: 0 0 12px;">Submitted: <?php echo e(date('Y-m-d H:i', strtotime($a['created_at']))); ?></p>
              <div class="actions">
                <a class="btn secondary" href="edit.php?id=<?php echo (int)$a['id']; ?>">Edit</a>
                <a class="btn danger" href="delete.php?id=<?php echo (int)$a['id']; ?>" onclick="return confirm('Delete this animal?');">Delete</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <footer>
    <p>&copy; <?php echo date('Y'); ?> Animals App</p>
  </footer>
</body>
</html>


