<?php
declare(strict_types=1);

$pageTitle = 'កំណត់';

/**
 * @return array<int, string>
 */
function fetch_all_tables(mysqli $conn): array
{
    $tables = [];
    $res = $conn->query('SHOW TABLES');
    while ($row = $res->fetch_row()) {
        if (isset($row[0])) {
            $tables[] = (string)$row[0];
        }
    }
    return $tables;
}

function sql_literal(?string $value, mysqli $conn): string
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . $conn->real_escape_string($value) . "'";
}

function download_sql_backup(mysqli $conn): void
{
    $tables = fetch_all_tables($conn);
    $stamp = date('Ymd_His');
    $filename = 'lms-backup-' . $stamp . '.sql';

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "-- LMS SQL Backup\n";
    echo "-- Generated at: " . date('Y-m-d H:i:s') . "\n";
    echo "-- Database: " . DB_NAME . "\n\n";
    echo "SET NAMES utf8mb4;\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $safeTable = '`' . str_replace('`', '``', $table) . '`';
        $createRes = $conn->query('SHOW CREATE TABLE ' . $safeTable);
        $createRow = $createRes->fetch_assoc();
        $createSql = (string)($createRow['Create Table'] ?? '');

        echo "-- ----------------------------\n";
        echo "-- Table structure for " . $table . "\n";
        echo "-- ----------------------------\n";
        echo "DROP TABLE IF EXISTS " . $safeTable . ";\n";
        echo $createSql . ";\n\n";

        $rows = $conn->query('SELECT * FROM ' . $safeTable);
        if (!$rows || $rows->num_rows === 0) {
            continue;
        }

        echo "-- Data for table " . $table . "\n";
        while ($row = $rows->fetch_assoc()) {
            $columns = [];
            $values = [];
            foreach ($row as $col => $val) {
                $columns[] = '`' . str_replace('`', '``', (string)$col) . '`';
                $values[] = sql_literal($val === null ? null : (string)$val, $conn);
            }
            echo 'INSERT INTO ' . $safeTable . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n";
        }
        echo "\n";
    }

    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

function download_json_backup(mysqli $conn): void
{
    $tables = fetch_all_tables($conn);
    $data = [
        'meta' => [
            'generated_at' => date('c'),
            'database' => DB_NAME,
            'app' => APP_NAME,
        ],
        'tables' => [],
    ];

    foreach ($tables as $table) {
        $safeTable = '`' . str_replace('`', '``', $table) . '`';
        $rows = [];
        $res = $conn->query('SELECT * FROM ' . $safeTable);
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $data['tables'][$table] = $rows;
    }

    $stamp = date('Ymd_His');
    $filename = 'lms-backup-' . $stamp . '.json';

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($u = current_user()) === null || (($u['role'] ?? '') !== 'Admin')) {
        http_response_code(403);
        exit('Forbidden');
    }
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash_set('danger', t('សំណើមិនត្រឹមត្រូវ (CSRF)។'));
        redirect('/index.php?page=settings');
    }

    $action = post_string('action');
    try {
        $conn = db();
        if ($action === 'backup_sql') {
            download_sql_backup($conn);
        } elseif ($action === 'backup_json') {
            download_json_backup($conn);
        } else {
            flash_set('warning', t('មុខងារនេះមិនទាន់មាននៅឡើយទេ។'));
            redirect('/index.php?page=settings');
        }
    } catch (Throwable $e) {
        flash_set('danger', t('មិនអាចបង្កើត Backup បានទេ។ សូមព្យាយាមម្តងទៀត។'));
        redirect('/index.php?page=settings');
    }
}

$u = current_user();
$isAdmin = (($u['role'] ?? '') === 'Admin');
?>

<div class="row">
  <div class="col-lg-6">
    <div class="card card-outline card-primary">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('Backup Data')) ?></h3>
      </div>
      <div class="card-body">
        <p class="text-muted"><?= e(t('អាចទាញយកទិន្នន័យទាំងមូល ដើម្បីរក្សាទុក ឬស្ដារវិញពេលចាំបាច់។')) ?></p>

        <form method="post" class="mb-2 js-loading">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="backup_sql">
          <button type="submit" class="btn btn-success btn-block" <?= $isAdmin ? '' : 'disabled' ?>>
            <i class="fas fa-database mr-1"></i> <?= e(t('ទាញយក SQL Backup')) ?>
          </button>
        </form>

        <form method="post" class="js-loading">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="backup_json">
          <button type="submit" class="btn btn-info btn-block" <?= $isAdmin ? '' : 'disabled' ?>>
            <i class="fas fa-file-code mr-1"></i> <?= e(t('ទាញយក JSON Backup')) ?>
          </button>
        </form>

        <?php if (!$isAdmin): ?>
          <small class="text-danger"><?= e(t('តែ Admin ប៉ុណ្ណោះដែលអាចទាញយក Backup បាន។')) ?></small>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card card-outline card-secondary">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('ព័ត៌មានប្រព័ន្ធ')) ?></h3>
      </div>
      <div class="card-body">
        <p class="mb-1"><strong>App:</strong> <?= e(APP_NAME) ?></p>
        <p class="mb-1"><strong>Database:</strong> <?= e(DB_NAME) ?></p>
        <p class="mb-1"><strong>Host:</strong> <?= e(DB_HOST) ?></p>
        <p class="mb-1"><strong><?= e(t('អ្នកប្រើ:')) ?></strong> <?= e((string)($u['username'] ?? '')) ?></p>
        <p class="mb-0"><strong><?= e(t('តួនាទី:')) ?></strong> <?= e((string)($u['role'] ?? '')) ?></p>
      </div>
    </div>

    <div class="card card-outline card-warning">
      <div class="card-header">
        <h3 class="card-title"><?= e(t('Quick Actions')) ?></h3>
      </div>
      <div class="card-body">
        <a href="<?= e(BASE_URL) ?>/index.php?page=reports" class="btn btn-warning btn-sm mr-2 mb-2">
          <i class="fas fa-file-alt mr-1"></i> <?= e(t('របាយការណ៍')) ?>
        </a>
        <a href="<?= e(BASE_URL) ?>/index.php?page=users" class="btn btn-secondary btn-sm mb-2 <?= $isAdmin ? '' : 'disabled' ?>">
          <i class="fas fa-users mr-1"></i> <?= e(t('គ្រប់គ្រងអ្នកប្រើ')) ?>
        </a>
      </div>
    </div>
  </div>
</div>
