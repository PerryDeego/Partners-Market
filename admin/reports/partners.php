<?php
session_start();
include '../includes/auth.php';
require '../includes/db_connection.php';
require '../includes/helpers.php';

$filters = [];
$whereClauses = [];

$status = $_POST['status'] ?? '';
$date_from = $_POST['date_from'] ?? '';
$date_to = $_POST['date_to'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($status !== '') {
        $whereClauses[] = "status = :status";
        $filters[':status'] = $status;
    }
    if ($date_from !== '') {
        $whereClauses[] = "created_at >= :date_from";
        $filters[':date_from'] = $date_from;
    }
    if ($date_to !== '') {
        $whereClauses[] = "created_at <= :date_to";
        $filters[':date_to'] = $date_to;
    }
}

$whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

try {
    $stmt = $pdo->prepare("SELECT * FROM partners $whereSQL");
    if ($filters) {
        foreach ($filters as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->execute();
    $partners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching partners");
}
?>

<?php include '../includes/header.php'; ?>

<h2>Partners Report</h2>

<form method="POST" class="form-inline mb-3">
    <label class="mr-2">Status:</label>
    <select name="status" class="form-control mr-2">
        <option value="" <?= ($status=='')?'selected':'' ?>>All</option>
        <option value="active" <?= ($status=='active')?'selected':'' ?>>Active</option>
        <option value="inactive" <?= ($status=='inactive')?'selected':'' ?>>Inactive</option>
        <option value="pending" <?= ($status=='pending')?'selected':'' ?>>Pending</option>
    </select>
    <label class="mr-2">From:</label>
    <input type="date" name="date_from" class="form-control mr-2" value="<?= html($date_from) ?>">
    <label class="mr-2">To:</label>
    <input type="date" name="date_to" class="form-control mr-2" value="<?= html($date_to) ?>">
    <button type="submit" class="btn btn-primary">Filter</button>
    <button type="button" class="btn btn-secondary ml-2" onclick="exportCSV()">Export CSV</button>
</form>

<table class="table table-striped table-bordered">
    <thead>
        <tr>
            <th>Name</th><th>Email</th><th>Status</th><th>Created At</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($partners as $p): ?>
        <tr>
            <td><?= html($p['name']) ?></td>
            <td><?= html($p['email']) ?></td>
            <td><?= html($p['status']) ?></td>
            <td><?= html($p['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h4>Partner Status Distribution</h4>
<canvas id="partnerChart" style="height: 300px;"></canvas>
<script>
fetch('charts/partner_status.php?<?= build_query($_POST) ?>')
  .then(res => res.json())
  .then(data => {
      const ctx = document.getElementById('partnerChart').getContext('2d');
      new Chart(ctx, {
          type: 'pie',
          data: {
              labels: Object.keys(data),
              datasets: [{
                  data: Object.values(data),
                  backgroundColor: ['#28a745', '#dc3545', '#ffc107']
              }]
          }
      });
  });

function exportCSV() {
    const params = new URLSearchParams(<?= json_encode(build_query($_POST)) ?>);
    window.location.href = 'export.php?report=partners&' + params.toString();
}
</script>
<?php include '../includes/footer.php'; ?>