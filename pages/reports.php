<?php
declare(strict_types=1);

$pageTitle = 'របាយការណ៍';
$today = date('Y-m-d H:i');

$books = [];
$sql = "SELECT b.grade, b.title, c.name AS category_name, b.author, b.publisher, b.publish_year, b.quantity, b.status
        FROM books b
        INNER JOIN book_categories c ON c.id=b.category_id
        ORDER BY b.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $books[] = $r;

$borrowed = [];
$sql = "SELECT bb.id, b.grade, b.title, bb.student_name, bb.borrow_date, bb.due_date, bb.qty
        FROM borrow_books bb
        INNER JOIN books b ON b.id=bb.book_id
        WHERE bb.status='ខ្ចី'
        ORDER BY bb.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $borrowed[] = $r;

$returned = [];
$sql = "SELECT rb.id AS return_id, bb.id AS borrow_id, b.grade, b.title, bb.student_name, bb.borrow_date, bb.due_date, rb.return_date, bb.qty
        FROM return_books rb
        INNER JOIN borrow_books bb ON bb.id=rb.borrow_id
        INNER JOIN books b ON b.id=bb.book_id
        ORDER BY rb.id DESC";
$res = db()->query($sql);
while ($r = $res->fetch_assoc()) $returned[] = $r;

$categories = [];
$res = db()->query('SELECT id, name, description, created_at FROM book_categories ORDER BY id DESC');
while ($r = $res->fetch_assoc()) $categories[] = $r;
?>

<style>
  .kh-report-header {
    margin-bottom: 14px;
    line-height: 1.35;
  }
  .kh-report-wrap {
    max-width: none;
    width: 100%;
    margin: 0;
  }
  .kh-report-row-top {
    position: relative;
    display: flex;
    align-items: flex-start;
    width: 100%;
    max-width: none;
    min-height: 78px;
    margin: 0;
  }
  .kh-report-row-top > div:first-child {
    width: 86px;
    z-index: 2;
    margin-left: 82px;
  }
  .kh-report-row-top > div:last-child {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    z-index: 1;
  }
  .kh-report-line {
    font-family: "Khmer OS Moul Light", "Moul", "Khmer OS Battambang", "Battambang", sans-serif !important;
    color: #111;
    margin-top: 2px;
  }
  .kh-report-line.top { font-size: 19px; text-align: center; width: 100%; }
  .kh-report-line.mid { font-size: 18px; text-align: center; width: 100%; }
  .kh-report-line.school,
  .kh-report-line.lib { font-size: 19px; text-align: left; max-width: 700px; margin: 2px 0 0; padding-left: 0; }
  .kh-report-line.title { font-size: 20px; margin-top: 6px; text-align: center; width: 100%; }
  .kh-report-logo { width: 66px; height: auto; }
  .kh-report-date {
    font-size: 14px;
    color: #6c757d;
    margin-top: 4px;
    text-align: center;
  }
  @media (max-width: 767.98px) {
    .kh-report-row-top {
      position: static;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 0;
      gap: 6px;
    }
    .kh-report-row-top > div:first-child {
      width: auto;
      margin-left: 0;
      text-align: center;
    }
    .kh-report-row-top > div:last-child {
      position: static;
      width: 100%;
    }
    .kh-report-logo {
      width: 58px;
    }
    .kh-report-line.top {
      font-size: 16px;
    }
    .kh-report-line.mid {
      font-size: 15px;
    }
    .kh-report-line.school {
      font-size: 16px;
      text-align: center;
      max-width: none;
      margin-top: 4px;
    }
    .kh-report-line.title {
      font-size: 18px;
    }
    .kh-report-date {
      font-size: 13px;
    }
  }
  @media print {
    .kh-report-line { color: #000 !important; }
  }
</style>

<div class="card card-outline card-secondary">
  <div class="card-header">
    <h3 class="card-title">របាយការណ៍ (Print / Excel / PDF)</h3>
    <div class="card-tools">
      <button class="btn btn-secondary btn-sm" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> បោះពុម្ពទំព័រ
      </button>
    </div>
  </div>
  <div class="card-body">
    <ul class="nav nav-tabs" id="reportTabs" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" id="tab-books" data-toggle="tab" href="#pane-books" role="tab">របាយការណ៍សៀវភៅ</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" id="tab-borrowed" data-toggle="tab" href="#pane-borrowed" role="tab">សៀវភៅកំពុងខ្ចី</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" id="tab-returned" data-toggle="tab" href="#pane-returned" role="tab">សៀវភៅបានសង</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" id="tab-categories" data-toggle="tab" href="#pane-categories" role="tab">ប្រភេទសៀវភៅ</a>
      </li>
    </ul>

    <div class="tab-content pt-3">
      <div class="tab-pane fade show active" id="pane-books" role="tabpanel">
        <div class="kh-report-header kh-report-wrap">
          <div class="kh-report-row-top">
            <div><img src="<?= e(BASE_URL . APP_LOGO) ?>" alt="Logo" class="kh-report-logo"></div>
            <div>
              <div class="kh-report-line top">ព្រះរាជាណាចក្រកម្ពុជា</div>
              <div class="kh-report-line mid">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </div>
          </div>
          <div class="kh-report-line lib">មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ</div>
          <div class="kh-report-line school">វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក</div>
          <div class="kh-report-line title">របាយការណ៍សៀវភៅ</div>
          <div class="kh-report-date">កាលបរិច្ឆេទបង្កើតរបាយការណ៍: <?= e($today) ?></div>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable-export">
            <thead>
              <tr>
                <th>ថ្នាក់ (Grade)</th>
                <th>ចំណងជើង</th>
                <th>ប្រភេទ</th>
                <th>អ្នកនិពន្ធ</th>
                <th>ស្ថាប័នបោះពុម្ព</th>
                <th>ឆ្នាំ</th>
                <th>បរិមាណ</th>
                <th>ស្ថានភាព</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($books as $b): ?>
                <tr>
                  <td><?= e((string)$b['grade']) ?></td>
                  <td><?= e((string)$b['title']) ?></td>
                  <td><?= e((string)$b['category_name']) ?></td>
                  <td><?= e((string)($b['author'] ?? '')) ?></td>
                  <td><?= e((string)($b['publisher'] ?? '')) ?></td>
                  <td><?= e((string)($b['publish_year'] ?? '')) ?></td>
                  <td><?= e((string)$b['quantity']) ?></td>
                  <td><?= e((string)$b['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-pane fade" id="pane-borrowed" role="tabpanel">
        <div class="kh-report-header kh-report-wrap">
          <div class="kh-report-row-top">
            <div><img src="<?= e(BASE_URL . APP_LOGO) ?>" alt="Logo" class="kh-report-logo"></div>
            <div>
              <div class="kh-report-line top">ព្រះរាជាណាចក្រកម្ពុជា</div>
              <div class="kh-report-line mid">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </div>
          </div>
          <div class="kh-report-line lib">មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ</div>
          <div class="kh-report-line school">វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក</div>
          <div class="kh-report-line title">របាយការណ៍សៀវភៅ</div>
          <div class="kh-report-date">កាលបរិច្ឆេទបង្កើតរបាយការណ៍: <?= e($today) ?></div>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable-export">
            <thead>
              <tr>
                <th>ID</th>
                <th>សៀវភៅ</th>
                <th>សិស្ស</th>
                <th>ថ្ងៃខ្ចី</th>
                <th>ថ្ងៃត្រូវសង</th>
                <th>ចំនួន</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($borrowed as $bb): ?>
                <tr>
                  <td><?= e((string)$bb['id']) ?></td>
                  <td><?= e((string)$bb['grade']) ?> - <?= e((string)$bb['title']) ?></td>
                  <td><?= e((string)$bb['student_name']) ?></td>
                  <td><?= e((string)$bb['borrow_date']) ?></td>
                  <td><?= e((string)$bb['due_date']) ?></td>
                  <td><?= e((string)$bb['qty']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-pane fade" id="pane-returned" role="tabpanel">
        <div class="kh-report-header kh-report-wrap">
          <div class="kh-report-row-top">
            <div><img src="<?= e(BASE_URL . APP_LOGO) ?>" alt="Logo" class="kh-report-logo"></div>
            <div>
              <div class="kh-report-line top">ព្រះរាជាណាចក្រកម្ពុជា</div>
              <div class="kh-report-line mid">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </div>
          </div>
          <div class="kh-report-line lib">មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ</div>
          <div class="kh-report-line school">វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក</div>
          <div class="kh-report-line title">របាយការណ៍សៀវភៅ</div>
          <div class="kh-report-date">កាលបរិច្ឆេទបង្កើតរបាយការណ៍: <?= e($today) ?></div>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable-export">
            <thead>
              <tr>
                <th>ID សង</th>
                <th>ID ខ្ចី</th>
                <th>សៀវភៅ</th>
                <th>សិស្ស</th>
                <th>ថ្ងៃខ្ចី</th>
                <th>ថ្ងៃត្រូវសង</th>
                <th>ថ្ងៃសង</th>
                <th>ចំនួន</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returned as $r): ?>
                <tr>
                  <td><?= e((string)$r['return_id']) ?></td>
                  <td><?= e((string)$r['borrow_id']) ?></td>
                  <td><?= e((string)$r['grade']) ?> - <?= e((string)$r['title']) ?></td>
                  <td><?= e((string)$r['student_name']) ?></td>
                  <td><?= e((string)$r['borrow_date']) ?></td>
                  <td><?= e((string)$r['due_date']) ?></td>
                  <td><?= e((string)$r['return_date']) ?></td>
                  <td><?= e((string)$r['qty']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-pane fade" id="pane-categories" role="tabpanel">
        <div class="kh-report-header kh-report-wrap">
          <div class="kh-report-row-top">
            <div><img src="<?= e(BASE_URL . APP_LOGO) ?>" alt="Logo" class="kh-report-logo"></div>
            <div>
              <div class="kh-report-line top">ព្រះរាជាណាចក្រកម្ពុជា</div>
              <div class="kh-report-line mid">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
            </div>
          </div>
          <div class="kh-report-line lib">មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ដកំពង់ធំ</div>
          <div class="kh-report-line school">វិទ្យាល័យ ហ៊ុន សែន បល្ល័ង្ក</div>
          <div class="kh-report-line title">របាយការណ៍សៀវភៅ</div>
          <div class="kh-report-date">កាលបរិច្ឆេទបង្កើតរបាយការណ៍: <?= e($today) ?></div>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-striped datatable-export">
            <thead>
              <tr>
                <th>ID</th>
                <th>ឈ្មោះប្រភេទ</th>
                <th>ពិពណ៌នា</th>
                <th>កាលបរិច្ឆេទបង្កើត</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $c): ?>
                <tr>
                  <td><?= e((string)$c['id']) ?></td>
                  <td><?= e((string)$c['name']) ?></td>
                  <td><?= e((string)($c['description'] ?? '')) ?></td>
                  <td><?= e((string)$c['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>
