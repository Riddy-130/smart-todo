<?php
// dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$today     = date('Y-m-d');

$theme      = $_SESSION['theme'] ?? 'dark';
$themeClass = $theme === 'light' ? 'theme-light' : 'theme-dark';

// ---------------- HANDLE POST -------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    // Add
    if ($action === 'add') {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = $_POST['priority'] ?? 'Medium';
        $due_date    = $_POST['due_date'] ?? null;
        if ($due_date === '') $due_date = null;

        if ($title !== '') {
            $stmt = $conn->prepare(
                "INSERT INTO tasks (user_id, title, description, due_date, priority)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("issss", $user_id, $title, $description, $due_date, $priority);
            $stmt->execute();
            $stmt->close();

            add_activity("Added task: " . $title);
        }
    }

    // Toggle
    if ($action === 'toggle') {
        $id      = (int)($_POST['task_id'] ?? 0);
        $is_done = (int)($_POST['is_done'] ?? 0);
        $new     = $is_done ? 0 : 1;
        $title   = $_POST['task_title'] ?? '';

        $stmt = $conn->prepare(
            "UPDATE tasks SET is_completed = ? WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("iii", $new, $id, $user_id);
        $stmt->execute();
        $stmt->close();

        if ($title !== '') {
            if ($new === 1) add_activity("Completed task: " . $title);
            else            add_activity("Marked pending: " . $title);
        }
    }

    // Delete
    if ($action === 'delete') {
        $id    = (int)($_POST['task_id'] ?? 0);
        $title = $_POST['task_title'] ?? '';

        $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $stmt->close();

        if ($title !== '') {
            add_activity("Deleted task: " . $title);
        }
    }

    header("Location: dashboard.php");
    exit;
}

// ---------------- FILTERS -------------------
$statusFilter   = $_GET['status']   ?? 'all';
$priorityFilter = $_GET['priority'] ?? 'all';
$searchQuery    = trim($_GET['search'] ?? '');

// ---------------- FETCH TASKS -------------------
$stmt = $conn->prepare(
    "SELECT id, title, description, due_date, priority, is_completed
     FROM tasks
     WHERE user_id = ?
     ORDER BY due_date IS NULL, due_date ASC, id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$tasks = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---------------- STATS -------------------
$total     = count($tasks);
$completed = $pending = $overdue = 0;

foreach ($tasks as $t) {
    if ($t['is_completed']) $completed++;
    else $pending++;

    if (
        !$t['is_completed'] &&
        !empty($t['due_date']) &&
        $t['due_date'] < $today
    ) {
        $overdue++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Smart ToDo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dash-body <?php echo $themeClass; ?>">

<div class="dash-container">

    <!-- Header -->
    <div class="dash-header">
        <div>
            <div class="dash-title">Smart To-Do</div>
            <div class="dash-subtitle">Welcome, <?php echo htmlspecialchars($user_name); ?> 👋</div>
            <!-- Real-time clock -->
            <div id="liveClock" style="font-size:14px;color:#9ca3af;margin-top:4px;"></div>
        </div>

        <div style="display:flex;gap:8px;align-items:center;">
            <a href="?theme=light" class="btn-filter">Light</a>
            <a href="?theme=dark" class="btn-filter">Dark</a>
            <a href="profile.php" class="btn-filter">Profile</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <!-- Stats -->
    <div class="dash-stats">
        <div class="stat-box">
            <span class="stat-label">Total</span>
            <span class="stat-value"><?php echo $total; ?></span>
        </div>
        <div class="stat-box">
            <span class="stat-label">Completed</span>
            <span class="stat-value"><?php echo $completed; ?></span>
        </div>
        <div class="stat-box">
            <span class="stat-label">Pending</span>
            <span class="stat-value"><?php echo $pending; ?></span>
        </div>
        <div class="stat-box">
            <span class="stat-label">Overdue</span>
            <span class="stat-value"><?php echo $overdue; ?></span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="dash-grid">

        <!-- Add Task -->
        <div class="card">
            <div class="card-title">Add New Task</div>

            <form class="add-task-form" method="POST" action="">
                <input type="hidden" name="action" value="add">

                <input
                    type="text"
                    name="title"
                    placeholder="Task title"
                    required
                >

                <textarea
                    name="description"
                    rows="3"
                    placeholder="Description (optional)"
                ></textarea>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <input type="date" name="due_date" style="flex:1 1 120px;">
                    <select name="priority" style="flex:1 1 120px;">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>

                <button class="btn-add" type="submit">+ Add Task</button>
            </form>
        </div>

        <!-- Tasks + Activity -->
        <div class="card">
            <div class="card-title">Your Tasks</div>

            <!-- Filters -->
            <form method="GET" class="filter-row">
                <select name="status" class="filter-select">
                    <option value="all"      <?php if($statusFilter==='all') echo 'selected'; ?>>All</option>
                    <option value="pending"  <?php if($statusFilter==='pending') echo 'selected'; ?>>Pending</option>
                    <option value="completed"<?php if($statusFilter==='completed') echo 'selected'; ?>>Completed</option>
                </select>

                <select name="priority" class="filter-select">
                    <option value="all"    <?php if($priorityFilter==='all') echo 'selected'; ?>>All Priority</option>
                    <option value="Low"    <?php if($priorityFilter==='Low') echo 'selected'; ?>>Low</option>
                    <option value="Medium" <?php if($priorityFilter==='Medium') echo 'selected'; ?>>Medium</option>
                    <option value="High"   <?php if($priorityFilter==='High') echo 'selected'; ?>>High</option>
                </select>

                <input
                    type="text"
                    name="search"
                    placeholder="Search..."
                    value="<?php echo htmlspecialchars($searchQuery); ?>"
                >

                <button class="btn-filter" type="submit">Apply</button>
            </form>

            <!-- Task List -->
            <ul class="task-list">
                <?php foreach ($tasks as $t): ?>
                    <?php
                        if ($statusFilter === 'pending' && $t['is_completed']) continue;
                        if ($statusFilter === 'completed' && !$t['is_completed']) continue;
                        if ($priorityFilter !== 'all' && $t['priority'] !== $priorityFilter) continue;
                        if ($searchQuery !== '' &&
                            stripos($t['title'], $searchQuery) === false &&
                            stripos($t['description'], $searchQuery) === false
                        ) continue;
                    ?>
                    <li class="task-item">
                        <div>
                            <div class="task-title <?php echo $t['is_completed'] ? 'done' : ''; ?>">
                                <?php echo htmlspecialchars($t['title']); ?>
                            </div>
                        </div>

                        <div class="task-actions">
                            <!-- Toggle -->
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                                <input type="hidden" name="is_done" value="<?php echo $t['is_completed']; ?>">
                                <input type="hidden" name="task_title" value="<?php echo htmlspecialchars($t['title']); ?>">
                                <button class="btn-small btn-toggle" type="submit">
                                    <?php echo $t['is_completed'] ? 'Pending' : 'Done'; ?>
                                </button>
                            </form>

                            <!-- Delete -->
                            <form method="POST" action="" onsubmit="return confirm('Delete this task?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                                <input type="hidden" name="task_title" value="<?php echo htmlspecialchars($t['title']); ?>">
                                <button class="btn-small btn-delete" type="submit">Delete</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Activity Log -->
            <div class="card-title" style="margin-top:20px;">Recent Activity</div>
            <?php if (empty($_SESSION['activity_log'])): ?>
                <p class="task-empty">No recent activity yet.</p>
            <?php else: ?>
                <ul class="task-list">
                    <?php foreach ($_SESSION['activity_log'] as $log): ?>
                        <li class="task-item">
                            <div class="task-meta-text"><?php echo htmlspecialchars($log); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

        </div>
    </div>

</div>

<!-- REAL-TIME CLOCK SCRIPT -->
<script>
function updateClock() {
    const now = new Date();
    let h = now.getHours();
    let m = now.getMinutes();
    let s = now.getSeconds();
    const ampm = h >= 12 ? "PM" : "AM";
    h = h % 12 || 12;

    const pad = (x) => (x < 10 ? "0" + x : x);

    const str = pad(h) + ":" + pad(m) + ":" + pad(s) + " " + ampm;
    const el = document.getElementById("liveClock");
    if (el) el.textContent = str;
}
setInterval(updateClock, 1000);
updateClock();
</script>

</body>
</html>
