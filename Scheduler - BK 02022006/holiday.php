<?php
include 'inc/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

/* --------------------
   Filters
-------------------- */
$search = $_GET['search'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

/* --------------------
   Holiday Types
-------------------- */
$types = ['Special', 'Regular'];

/* --------------------
   Build WHERE
-------------------- */
$where = "WHERE 1";
if ($search) {
    $where .= " AND holiday_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}
if ($year_filter) {
    $where .= " AND year=" . intval($year_filter);
}

/* --------------------
   Pagination
-------------------- */
$totalRes = mysqli_query($conn, "SELECT COUNT(*) AS total FROM holidays $where");
$totalRows = mysqli_fetch_assoc($totalRes)['total'];
$totalPages = max(1, ceil($totalRows / $perPage));

/* --------------------
   Fetch Holidays
-------------------- */
$sql = "SELECT * FROM holidays $where ORDER BY holiday_date ASC LIMIT $offset,$perPage";
$res = mysqli_query($conn, $sql);
$holidays = mysqli_fetch_all($res, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Holiday Management</title>
    <link rel="stylesheet" href="css/holiday.css">
    <link rel="stylesheet" href="css/switch.css">
</head>

<body>
    <div class="container">

        <?php include 'sidebar.php'; ?>

        <main class="content">
            <h1>Holiday Management</h1>
            <hr><br>

            <!-- Filters -->
            <form id="holidayFilterForm" method="get" class="filter-form">
                <select name="year">
                    <?php for ($y = date('Y'); $y <= date('Y') + 10; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $year_filter ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>

                <input type="text" name="search" placeholder="Holiday name" value="<?= htmlspecialchars($search) ?>">
            </form>

            <br>

            <button id="openAddHoliday" class="add-button">➕ Add Holiday</button>

            <!-- Table -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Date</th>
                        <th>Year</th>
                        <th>Type</th>
                        <th>Skeletal</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($holidays): ?>
                        <?php foreach ($holidays as $h): ?>
                            <tr data-id="<?= $h['ID'] ?>">
                                <td><?= htmlspecialchars($h['holiday_name']) ?></td>
                                <td><?= $h['holiday_date'] ?></td>
                                <td><?= $h['year'] ?></td>
                                <td><?= $h['type'] ?></td>

                                <td>
                                    <label class="switch">
                                        <input type="checkbox" disabled <?= $h['is_skeletal'] === 'yes' ? 'checked' : '' ?>>
                                        <span class="slider"></span>
                                    </label>
                                </td>

                                <td>
                                    <button class="edit-holiday"
                                        data-id="<?= $h['ID'] ?>"
                                        data-name="<?= htmlspecialchars($h['holiday_name']) ?>"
                                        data-date="<?= $h['holiday_date'] ?>"
                                        data-year="<?= $h['year'] ?>"
                                        data-type="<?= $h['type'] ?>"
                                        data-skeletal="<?= $h['is_skeletal']     ?>">
                                        Edit
                                    </button>

                                    <button class="delete-holiday">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;">No holidays found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
                            class="<?= $p == $page ? 'active' : '' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <!-- ADD / EDIT MODAL -->
            <div id="addHolidayModal" class="modal">
                <div class="modal-content">
                    <span class="close" id="closeAddHoliday">&times;</span>
                    <h3 id="modalTitle">Add Holiday</h3>

                    <form id="manualHolidayForm" method="post" action="save_holiday.php">
                        <input type="hidden" name="holiday_id">

                        <label>Name</label>
                        <input type="text" name="holiday_name" required>

                        <label>Date</label>
                        <input type="date" name="holiday_date" required>

                        <label>Year</label>
                        <input type="number" name="year" required>

                        <label>Type</label>
                        <select name="type">
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t ?>"><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>

                        <br><br>
                        <label>Skeletal Holiday</label>
                        <label class="switch">
                            <input type="checkbox" name="is_skeletal" value="1">
                            <span class="slider"></span>
                        </label>

                        <br><br>
                        <button type="submit">Save</button>
                    </form>
                </div>
            </div>

            <!-- DELETE CONFIRM -->
            <div id="deleteConfirm" class="modal">
                <div class="modal-content">
                    <p>Are you sure you want to delete this holiday?</p>
                    <button class="confirm-yes">Yes</button>
                    <button class="confirm-no">No</button>
                </div>
            </div>

        </main>
    </div>

    <script src="js/holiday.js"></script>
</body>

</html>