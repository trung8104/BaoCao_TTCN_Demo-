<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Trang chủ';
$active = 'home';
[$latest] = get_posts([], 1, 3);
$cats = get_categories();
$stages = get_stages();
$homeUser = current_user();
$homeCurrentPlan = null;
$homeCurrentStageIndex = null;
$homeCompletedTaskCount = 0;
$homeTaskCount = 10;
if ($homeUser) {
    // Lấy vụ đang canh tác mới nhất để hiển thị tiến độ cá nhân trên trang chủ.
    $homeCurrentPlan = q(
        "SELECT gp.*, v.harvest_min_days_after_transplant
         FROM garden_plans gp
         JOIN tomato_varieties v ON v.id = gp.variety_id
         WHERE gp.user_id = ? AND gp.status = 'active'
         ORDER BY gp.created_at DESC, gp.id DESC
         LIMIT 1",
        [(int)$homeUser['id']]
    )->fetch() ?: null;

    if ($homeCurrentPlan) {
        $daysSinceSowing = max(
            0,
            (int)(new DateTimeImmutable($homeCurrentPlan['sow_date']))
                ->diff(new DateTimeImmutable(date('Y-m-d')))
                ->format('%r%a')
        );
        $harvestStartDay = 25 + (int)$homeCurrentPlan['harvest_min_days_after_transplant'];

        // Các giai đoạn trên thanh tiến độ tương ứng với cách ước tính ở lịch canh tác.
        if ($homeCurrentPlan['stage_override'] === 'harvest' || (!$homeCurrentPlan['stage_override'] && $daysSinceSowing >= $harvestStartDay)) {
            $homeCurrentStageIndex = 5;
        } elseif (in_array($homeCurrentPlan['stage_override'], ['flowering', 'fruiting'], true) || (!$homeCurrentPlan['stage_override'] && $daysSinceSowing >= 48)) {
            $homeCurrentStageIndex = 4;
        } elseif ($homeCurrentPlan['stage_override'] === 'vegetative') {
            $homeCurrentStageIndex = $daysSinceSowing < 38 ? 2 : 3;
        } elseif ($homeCurrentPlan['stage_override'] === 'nursery' || $daysSinceSowing < 25) {
            $homeCurrentStageIndex = 1;
        } elseif ($daysSinceSowing < 38) {
            $homeCurrentStageIndex = 2;
        } else {
            $homeCurrentStageIndex = 3;
        }

        $completedTaskKeys = q(
            'SELECT task_key FROM garden_plan_tasks WHERE plan_id = ?',
            [(int)$homeCurrentPlan['id']]
        )->fetchAll(PDO::FETCH_COLUMN);
        $homeTaskKeys = [
            'sow', 'germination', 'true-leaves', 'harden', 'transplant',
            'support', 'flowering', 'fruit-set', 'first-harvest', 'harvest-review',
        ];
        $homeCompletedTaskCount = count(array_intersect($completedTaskKeys, $homeTaskKeys));
    }
}
$pests = q("SELECT name, slug, type FROM pests ORDER BY created_at DESC LIMIT 4")->fetchAll();
$symptoms = get_symptoms();
$stats = [
  'posts' => (int)q("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn(),
  'pests' => (int)q("SELECT COUNT(*) FROM pests")->fetchColumn(),
  'stages' => count($stages),
];
$symptomLinks = ['Lá vàng', 'Lá héo rũ', 'Lá xoăn, co rút', 'Đốm nâu trên lá', 'Quả nứt', 'Quả có lỗ đục, bị sâu ăn', 'Đốm đen hoặc thối ở đáy quả'];
$quickSymptoms = [];
$quickSymptomsByPart = [];
foreach ($symptoms as $symptom) {
    if (in_array($symptom['name'], $symptomLinks, true)) {
        $quickSymptoms[] = $symptom;
        $quickSymptomsByPart[$symptom['body_part']][] = $symptom;
    }
}
require __DIR__ . '/../includes/header.php';
?>
<section class="home-hero mb-5">
  <div class="hero-copy">
    <span class="eyebrow"><span class="eyebrow-dot"></span> CẨM NANG CÀ CHUA · TỪ GIEO HẠT ĐẾN THU HOẠCH</span>
    <h1>Trồng cà chua<br><span>tự tin hơn mỗi ngày.</span></h1>
    <p>Hướng dẫn chăm cây theo từng giai đoạn, nhận biết sâu bệnh qua dấu hiệu và chủ động lên lịch chăm sóc cho vườn của bạn.</p>
    <div class="hero-actions">
      <a class="btn-forest" href="<?= url('public/pests.php') ?>">Tra cứu sâu bệnh</a>
      <a class="hero-secondary-link" href="#growth-stages">Xem các giai đoạn <span aria-hidden="true">↓</span></a>
    </div>
    <form action="<?= url('public/search.php') ?>" method="get" class="hero-search">
      <span aria-hidden="true">⌕</span>
      <input type="search" name="q" aria-label="Tìm kiếm kiến thức" placeholder="Bạn muốn tìm hiểu điều gì? Ví dụ: lá vàng, tỉa cành…">
      <button type="submit">Tìm kiếm <span aria-hidden="true">→</span></button>
    </form>
    <div class="search-suggestions"><span>Tìm nhanh:</span>
      <a href="<?= url('public/search.php?q=' . rawurlencode('lá vàng')) ?>">lá vàng</a>
      <a href="<?= url('public/search.php?q=' . rawurlencode('bón phân')) ?>">bón phân</a>
      <a href="<?= url('public/search.php?q=' . rawurlencode('mốc sương')) ?>">mốc sương</a>
    </div>
  </div>
  <div class="hero-art" aria-hidden="true">
    <div class="sun-disc"></div><div class="art-leaf leaf-one"></div><div class="art-leaf leaf-two"></div>
    <div class="tomato tomato-one"><i></i></div><div class="tomato tomato-two"><i></i></div>
    <div class="art-stem"></div><div class="art-caption"><span>01</span><div><b>Vườn khỏe</b><small>Bắt đầu từ hiểu đúng</small></div></div>
  </div>
</section>

<section class="feature-grid mb-5" aria-label="Chức năng chính">
  <a class="feature-card feature-guide" href="<?= url('public/posts.php') ?>">
    <span class="feature-icon">✳</span><span class="feature-index">01 / CẨM NANG</span>
    <h2>Hướng dẫn canh tác</h2><p>Gieo ươm, tưới nước, dinh dưỡng, tỉa cành và thu hoạch.</p><span class="feature-link">Khám phá bài viết</span>
  </a>
  <a class="feature-card feature-diagnose" href="<?= url('public/pests.php') ?>">
    <span class="feature-icon">⌕</span><span class="feature-index">02 / CHẨN ĐOÁN</span>
    <h2>Tra cứu sâu bệnh</h2><p>Đối chiếu dấu hiệu trên lá, thân, hoa, quả và rễ.</p><span class="feature-link">Tìm theo triệu chứng</span>
  </a>
  <a class="feature-card feature-calendar" href="<?= url('public/calendar.php') ?>">
    <span class="feature-icon">▦</span><span class="feature-index">03 / THEO DÕI</span>
    <h2>Khu vườn của bạn</h2><p>Đăng nhập để lưu vụ, theo dõi sâu bệnh và xem gợi ý theo giống cùng lịch sử khu vườn.</p><span class="feature-link">Mở lịch cá nhân</span>
  </a>
</section>

<section class="stage-section mb-5" id="growth-stages">
  <div class="section-heading">
    <div>
      <span class="eyebrow">ĐI CÙNG CÂY QUA TỪNG CHẶNG</span>
      <h2>Hôm nay, vườn đang ở giai đoạn nào?</h2>
      <?php if ($homeCurrentPlan): ?>
        <p class="stage-progress-summary">
          <?= e($homeCurrentPlan['title']) ?> ·
          <?= $homeCompletedTaskCount ?>/<?= $homeTaskCount ?> mốc đã hoàn thành
        </p>
      <?php elseif ($homeUser): ?>
        <p class="stage-progress-summary">Tạo lịch canh tác để theo dõi tiến độ khu vườn của bạn.</p>
      <?php endif; ?>
    </div>
    <a class="text-link" href="<?= url($homeUser ? 'public/calendar.php' : 'public/account.php?return=calendar') ?>">
      Xem lịch chăm sóc <b>→</b>
    </a>
  </div>
  <div class="stage-track">
    <?php foreach ($stages as $i => $stage): ?>
      <?php
      $stageState = '';
      if ($homeCurrentStageIndex !== null) {
          $stageState = $i < $homeCurrentStageIndex
              ? ' is-complete'
              : ($i === $homeCurrentStageIndex ? ' is-current' : '');
      }
      ?>
      <?php if (!$homeUser): ?>
        <div class="stage-step">
          <span class="stage-number"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="stage-name"><?= e($stage['name']) ?></span>
          <span class="stage-count"><?= (int)$stage['post_count'] ?> bài hướng dẫn</span>
        </div>
      <?php elseif ($homeCurrentPlan): ?>
        <a
          class="stage-step<?= $stageState ?>"
          href="<?= url('public/posts.php?stage=' . (int)$stage['id']) ?>"
          <?= $stageState === ' is-current' ? 'aria-current="step"' : '' ?>
        >
          <span class="stage-number"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="stage-name"><?= e($stage['name']) ?></span>
          <span class="stage-count">
            <?= $i < $homeCurrentStageIndex ? 'Đã qua' : ($i === $homeCurrentStageIndex ? 'Đang thực hiện' : 'Sắp tới') ?>
          </span>
        </a>
      <?php else: ?>
        <a class="stage-step" href="<?= url('public/posts.php?stage=' . (int)$stage['id']) ?>">
          <span class="stage-number"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="stage-name"><?= e($stage['name']) ?></span>
          <span class="stage-count"><?= (int)$stage['post_count'] ?> bài hướng dẫn</span>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="diagnose-section mb-5">
  <div class="diagnose-intro"><span class="eyebrow">QUAN SÁT · ĐỐI CHIẾU · XỬ LÝ</span><h2>Cây đang muốn<br><span>nói điều gì?</span></h2><p>Chọn dấu hiệu gần giống nhất để xem các nguyên nhân thường gặp và cách chăm sóc phù hợp.</p><a class="btn-forest" href="<?= url('public/pests.php') ?>">Mở thư viện chẩn đoán <b>→</b></a></div>
  <div class="symptom-panel"><div class="symptom-panel-head"><span>CHỌN DẤU HIỆU THEO BỘ PHẬN CÂY</span><span><?= count($quickSymptoms) ?> dấu hiệu</span></div>
    <div class="symptom-groups">
      <?php foreach ($quickSymptomsByPart as $part => $partSymptoms): ?>
        <div class="symptom-group">
          <h3><?= e(body_part_label($part)) ?><span><?= count($partSymptoms) ?></span></h3>
          <div class="symptom-chips">
            <?php foreach ($partSymptoms as $symptom): ?>
              <a href="<?= url('public/pests.php?symptoms%5B%5D=' . (int)$symptom['id']) ?>"><span class="symptom-mark" aria-hidden="true">+</span><?= e($symptom['name']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="symptom-foot"><span>Chưa chắc triệu chứng là gì?</span><a href="<?= url('public/pests.php') ?>">Chọn nhiều dấu hiệu để đối chiếu →</a></div>
  </div>
</section>

<section class="mb-5">
  <div class="section-heading"><div><span class="eyebrow">KIẾN THỨC ĐỂ BẮT ĐẦU</span><h2>Khám phá theo chủ đề</h2></div><a class="text-link" href="<?= url('public/posts.php') ?>">Tất cả bài viết <b>→</b></a></div>
  <div class="topic-grid">
    <?php foreach ($cats as $i => $category): ?>
      <a class="topic-card" href="<?= url('public/posts.php?category=' . (int)$category['id']) ?>"><span class="topic-no"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="topic-title"><?= e($category['name']) ?></span><span class="topic-meta"><?= (int)$category['post_count'] ?> bài viết</span></a>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
