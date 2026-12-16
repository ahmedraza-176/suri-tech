<?php
require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/../../config/connection.php';

function pcBuildEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function pcBuildMoney($value): string
{
    return 'Rs. ' . number_format((float)$value, 2);
}

$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$allowedStatuses = ['draft', 'ready', 'ordered'];

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = '(pb.build_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}

if (in_array($status, $allowedStatuses, true)) {
    $where[] = 'pb.status = ?';
    $params[] = $status;
    $types .= 's';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$sql = "
    SELECT pb.id, pb.user_id, pb.build_name, pb.total_price, pb.status,
           pb.created_at, pb.updated_at, u.full_name, u.email,
           COUNT(pbi.id) AS item_count
    FROM pc_builds pb
    INNER JOIN users u ON u.id = pb.user_id
    LEFT JOIN pc_build_items pbi ON pbi.build_id = pb.id
    $whereSql
    GROUP BY pb.id, pb.user_id, pb.build_name, pb.total_price, pb.status,
             pb.created_at, pb.updated_at, u.full_name, u.email
    ORDER BY pb.created_at DESC, pb.id DESC
";

$stmt = $conn->prepare($sql);
$builds = [];
$queryError = '';

if (!$stmt) {
    $queryError = 'PC builds could not be loaded: ' . $conn->error;
} else {
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $queryError = 'PC builds could not be loaded: ' . $stmt->error;
    } else {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $builds[] = $row;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PC Builds | Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
    <style>
        .pc-builds-page { margin-left: 260px; min-height: 100vh; padding: 32px; background: #f5f7fb; }
        .pc-builds-header { display:flex; justify-content:space-between; align-items:flex-end; gap:20px; margin-bottom:24px; }
        .pc-builds-header h1 { margin:0; color:#101828; font-size:30px; }
        .pc-builds-header p { margin:8px 0 0; color:#667085; }
        .pc-builds-filters { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:20px; padding:16px; background:#fff; border:1px solid #e4e7ec; border-radius:12px; }
        .pc-builds-filters input,.pc-builds-filters select { min-height:42px; padding:9px 12px; border:1px solid #d0d5dd; border-radius:8px; }
        .pc-builds-filters input { min-width:280px; }
        .pc-builds-filters button,.pc-build-view { display:inline-flex; align-items:center; justify-content:center; min-height:42px; padding:9px 15px; border:0; border-radius:8px; background:#1769e0; color:#fff; font-weight:700; text-decoration:none; cursor:pointer; }
        .pc-builds-card { overflow:auto; background:#fff; border:1px solid #e4e7ec; border-radius:12px; }
        .pc-builds-table { width:100%; min-width:850px; border-collapse:collapse; }
        .pc-builds-table th,.pc-builds-table td { padding:15px 16px; border-bottom:1px solid #eef0f3; text-align:left; vertical-align:middle; }
        .pc-builds-table th { background:#f8fafc; color:#475467; font-size:12px; text-transform:uppercase; letter-spacing:.04em; }
        .pc-builds-table td { color:#344054; }
        .pc-builds-table small { color:#667085; }
        .pc-build-status { display:inline-flex; padding:5px 10px; border-radius:999px; font-size:12px; font-weight:700; text-transform:capitalize; }
        .pc-build-status.draft { background:#f2f4f7; color:#475467; }.pc-build-status.ready { background:#ecfdf3; color:#027a48; }.pc-build-status.ordered { background:#eff8ff; color:#175cd3; }
        .pc-build-empty { padding:38px; text-align:center; color:#667085; }
        @media(max-width:800px){.pc-builds-page{margin-left:0;padding:20px}.pc-builds-header{align-items:flex-start;flex-direction:column}.pc-builds-filters input{min-width:100%;width:100%}}
    </style>
</head>
<body>
<?php include '../partials/menu.php'; ?>
<main class="pc-builds-page">
    <div class="pc-builds-header">
        <div>
            <h1>PC Builds</h1>
            <p>View saved custom PC builds and their selected components.</p>
        </div>
        <strong><?php echo count($builds); ?> build<?php echo count($builds) === 1 ? '' : 's'; ?></strong>
    </div>

    <?php if ($queryError !== ''): ?>
        <div class="alert alert-error"><?php echo pcBuildEscape($queryError); ?></div>
    <?php endif; ?>

    <form class="pc-builds-filters" method="get">
        <input type="search" name="search" value="<?php echo pcBuildEscape($search); ?>" placeholder="Search build or customer">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach ($allowedStatuses as $option): ?>
                <option value="<?php echo $option; ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo ucfirst($option); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <?php if ($search !== '' || $status !== ''): ?><a class="pc-build-view" href="index.php">Clear</a><?php endif; ?>
    </form>

    <section class="pc-builds-card">
        <?php if (!$builds && $queryError === ''): ?>
            <div class="pc-build-empty">No PC builds found.</div>
        <?php else: ?>
            <table class="pc-builds-table">
                <thead><tr><th>Build</th><th>Customer</th><th>Components</th><th>Total</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($builds as $build): ?>
                    <tr>
                        <td><strong><?php echo pcBuildEscape($build['build_name'] ?: 'Unnamed build'); ?></strong><br><small>#<?php echo (int)$build['id']; ?></small></td>
                        <td><?php echo pcBuildEscape($build['full_name']); ?><br><small><?php echo pcBuildEscape($build['email']); ?></small></td>
                        <td><?php echo (int)$build['item_count']; ?></td>
                        <td><?php echo pcBuildMoney($build['total_price']); ?></td>
                        <td><span class="pc-build-status <?php echo pcBuildEscape($build['status']); ?>"><?php echo pcBuildEscape($build['status']); ?></span></td>
                        <td><?php echo pcBuildEscape(date('d M Y, h:i A', strtotime($build['created_at']))); ?></td>
                        <td><a class="pc-build-view" href="view.php?id=<?php echo (int)$build['id']; ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
