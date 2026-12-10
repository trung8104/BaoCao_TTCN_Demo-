<?php
require_once __DIR__ . '/../includes/functions_public.php';

$page_title = 'Tra cứu sâu bệnh';
$active = 'pests';
$page_layout = 'wide';
$rawQuery = $_GET['q'] ?? '';
$rawType = $_GET['type'] ?? '';
$f = ['q'=>is_string($rawQuery)?trim($rawQuery):'', 'type'=>is_string($rawType)?$rawType:'', 'symptoms'=>is_array($_GET['symptoms'] ?? null)?$_GET['symptoms']:[]];
$partLabels = ['leaf'=>'Lá','stem'=>'Thân','flower'=>'Hoa','fruit'=>'Quả','root'=>'Rễ','whole_plant'=>'Toàn cây'];
$symptomRows = get_symptoms();
$groups = [];
foreach ($symptomRows as $symptom) {
    foreach ($symptom['body_parts'] as $bodyPart) $groups[$bodyPart][] = $symptom;
}
$symptomsById = [];
foreach ($symptomRows as $symptom) $symptomsById[(int)$symptom['id']] = $symptom;
$selected = [];
foreach ($f['symptoms'] as $value) {
    if (is_scalar($value) && isset($symptomsById[(int)$value])) $selected[] = (int)$value;
}
$selected = array_values(array_unique($selected));
$f['symptoms'] = $selected;
$rawParts = $_GET['parts'] ?? [];
if (!is_array($rawParts)) $rawParts = [];
if (!$rawParts && is_string($_GET['part'] ?? null)) $rawParts[] = $_GET['part'];
$selectedParts = [];
foreach ($rawParts as $value) {
    if (is_string($value) && isset($groups[$value])) $selectedParts[] = $value;
}
if (!$selectedParts && $selected) {
    foreach ($selected as $symptomId) {
        foreach ($symptomsById[$symptomId]['body_parts'] as $bodyPart) $selectedParts[] = $bodyPart;
    }
}
$selectedParts = array_values(array_unique($selectedParts));
if (!$selectedParts) $selectedParts = array_slice(array_keys($groups), 0, 1);
[$pests, $nSym] = search_pests($f);
$selectedSymptoms = array_map(fn($id) => $symptomsById[$id], $selected);
$varieties = q('SELECT code,name,group_label,description,evidence_note,source_url,secondary_source_url FROM tomato_varieties ORDER BY sort_order,id')->fetchAll();
$varietyValue = $_GET['variety'] ?? '';
$varietyCode = is_string($varietyValue) ? $varietyValue : '';
$variety = null;
foreach ($varieties as $candidate) if ($candidate['code'] === $varietyCode) $variety = $candidate;
$stages = ['nursery'=>'Ươm cây con','vegetative'=>'Sinh trưởng thân lá','flowering'=>'Ra hoa','fruiting'=>'Đậu quả','harvest'=>'Thu hoạch'];
$stageValue = $_GET['stage'] ?? '';
$stage = is_string($stageValue) ? $stageValue : '';
if (!isset($stages[$stage])) $stage = '';
$stageWatch = [
    'nursery'=>['sau-xam','au-trung-bo-re-bo-dua','benh-thoi-goc-moc-trang'],
    'vegetative'=>['benh-suong-mai-som','benh-suong-mai-muon','bo-phan-trang','bo-nhay'],
    'flowering'=>['bo-tri','rep-moi','rung-hoa-sinh-ly'],
    'fruiting'=>['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
    'harvest'=>['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
];
$watchPests = [];
if ($stage && !empty($stageWatch[$stage])) {
    $slugs = $stageWatch[$stage];
    $marks = implode(',', array_fill(0, count($slugs), '?'));
    $watchPests = q("SELECT name,slug,type,prevention FROM pests WHERE slug IN ($marks) ORDER BY FIELD(slug," . implode(',', array_fill(0, count($slugs), '?')) . ')', array_merge($slugs,$slugs))->fetchAll();
}
require __DIR__ . '/../includes/header.php';
?>
<div class="pest-page diagnosis-page">
  <aside class="pest-sidebar">
    <form method="get" class="filter-panel diagnosis-form" id="diagnosisForm" data-start-step="<?= $nSym ? '3' : '1' ?>">
      <div class="filter-panel__scroll">
        <h1 class="filter-panel__title">Đối chiếu dấu hiệu cây</h1>
        <p class="filter-panel__hint">Trả lời từng bước để lọc hồ sơ sâu bệnh trong CSDL. Kết quả là gợi ý đối chiếu, không thay thế chẩn đoán tại vườn.</p>
        <ol class="diagnosis-progress" aria-label="Các bước tra cứu">
          <li data-progress-step="1">Bộ phận</li><li data-progress-step="2">Triệu chứng</li><li data-progress-step="3">Bối cảnh</li>
        </ol>

        <section class="diagnosis-step" data-step="1" aria-labelledby="step1-title">
          <h2 id="step1-title">1. Bộ phận bị ảnh hưởng</h2>
          <p class="small text-muted">Chọn một hoặc nhiều nơi thấy dấu hiệu rõ nhất.</p>
          <div class="body-part-choices">
            <?php foreach ($groups as $bodyPart=>$list): ?>
              <label class="body-part-choice"><input type="checkbox" name="parts[]" value="<?= e($bodyPart) ?>" <?= in_array($bodyPart,$selectedParts,true)?'checked':'' ?>><span><b><?= e($partLabels[$bodyPart] ?? body_part_label($bodyPart)) ?></b><small><?= count($list) ?> dấu hiệu</small></span></label>
            <?php endforeach; ?>
          </div>
          <button class="btn-forest diagnosis-next" type="button" data-next>Chọn triệu chứng <b>→</b></button>
        </section>

        <section class="diagnosis-step" data-step="2" aria-labelledby="step2-title">
          <h2 id="step2-title">2. Chọn dấu hiệu quan sát được</h2>
          <p class="small text-muted">Chọn một hoặc nhiều dấu hiệu đúng với cây. Chọn càng sát, kết quả càng hữu ích.</p>
          <?php foreach ($groups as $bodyPart=>$list): ?>
            <?php $groupSelectedCount = count(array_filter($list, fn($symptom) => in_array((int)$symptom['id'], $selected, true))); ?>
            <details class="symptom-group symptom-step-group" data-symptom-part="<?= e($bodyPart) ?>" <?= in_array($bodyPart,$selectedParts,true)?'':'hidden' ?> <?= $groupSelectedCount ? 'open' : '' ?>>
              <summary class="symptom-group__head"><span><?= e($partLabels[$bodyPart] ?? body_part_label($bodyPart)) ?> · Triệu chứng</span><span class="symptom-group__count" data-symptom-count><?= $groupSelectedCount ?></span></summary>
              <div class="symptom-group__body">
                <?php foreach ($list as $symptom): ?>
                  <label class="symptom-option" for="symptom-<?= (int)$symptom['id'] ?>-<?= e($bodyPart) ?>"><input class="symptom-option__box" type="checkbox" name="symptoms[]" value="<?= (int)$symptom['id'] ?>" id="symptom-<?= (int)$symptom['id'] ?>-<?= e($bodyPart) ?>" <?= in_array((int)$symptom['id'],$selected,true)?'checked':'' ?>><span class="symptom-option__text"><?= e($symptom['name']) ?></span></label>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endforeach; ?>
          <div class="diagnosis-step-actions"><button class="btn btn-outline-secondary" type="button" data-back>Quay lại</button><button class="btn-forest" type="button" data-next>Xem bối cảnh <b>→</b></button></div>
        </section>

        <section class="diagnosis-step" data-step="3" aria-labelledby="step3-title">
          <h2 id="step3-title">3. Giống và giai đoạn</h2>
          <p class="small text-muted">Thông tin này giúp giải thích bối cảnh theo dõi; không làm thay đổi thứ tự khớp triệu chứng.</p>
          <div class="filter-field"><label class="filter-field__label" for="diagnosis-variety">Nhóm giống</label><select class="filter-field__input" id="diagnosis-variety" name="variety"><option value="">Chưa chọn</option><?php foreach ($varieties as $v): ?><option value="<?= e($v['code']) ?>" <?= $varietyCode===$v['code']?'selected':'' ?>><?= e($v['name']) ?></option><?php endforeach; ?></select></div>
          <div class="filter-field"><label class="filter-field__label" for="diagnosis-stage">Giai đoạn cây</label><select class="filter-field__input" id="diagnosis-stage" name="stage"><option value="">Chưa rõ</option><?php foreach ($stages as $key=>$label): ?><option value="<?= e($key) ?>" <?= $stage===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="filter-field"><label class="filter-field__label" for="diagnosis-type">Ưu tiên tra cứu</label><select class="filter-field__input" id="diagnosis-type" name="type"><option value="" <?= $f['type']===''?'selected':'' ?>>Sâu hại và bệnh</option><option value="pest" <?= $f['type']==='pest'?'selected':'' ?>>Sâu hại</option><option value="disease" <?= $f['type']==='disease'?'selected':'' ?>>Bệnh</option></select></div>
          <div class="filter-field"><label class="filter-field__label" for="diagnosis-query">Từ khóa (không bắt buộc)</label><input class="filter-field__input" id="diagnosis-query" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ví dụ: mốc sương"></div>
          <div class="diagnosis-step-actions"><button class="btn btn-outline-secondary" type="button" data-back>Quay lại</button><button class="filter-btn" type="submit">Đối chiếu kết quả <b>→</b></button></div>
        </section>
      </div>
      <div class="filter-panel__actions"><a class="filter-btn filter-btn--ghost" href="<?= url('public/pests.php') ?>">Làm lại từ đầu</a></div>
    </form>
  </aside>

  <section class="pest-results" aria-label="Kết quả đối chiếu">
    <?php if ($variety || $stage): ?>
      <div class="diagnosis-context">
        <?php if ($variety): ?><div><span class="eyebrow">NHÓM GIỐNG ĐÃ CHỌN</span><h2><?= e($variety['name']) ?></h2><p><strong><?= e($variety['group_label']) ?></strong> · <?= e($variety['description']) ?></p><small><?= e($variety['evidence_note']) ?></small><p class="source-links mt-2"><a href="<?= e($variety['source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn tham khảo</a><?php if ($variety['secondary_source_url']): ?><a href="<?= e($variety['secondary_source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn bổ sung</a><?php endif; ?></p></div><?php endif; ?>
        <?php if ($stage): ?><div><span class="eyebrow">GIAI ĐOẠN ĐÃ CHỌN</span><h2><?= e($stages[$stage]) ?></h2><?php if ($watchPests): ?><p>Trong thư viện hiện có các hồ sơ nên quan sát ở giai đoạn này:</p><div class="watch-chip-list"><?php foreach ($watchPests as $item): ?><a href="<?= url('public/pest.php?slug='.rawurlencode($item['slug'])) ?>"><?= e($item['name']) ?> ↗</a><?php endforeach; ?></div><?php else: ?><p>Hãy chọn triệu chứng bên trái để đối chiếu với hồ sơ trong CSDL.</p><?php endif; ?></div><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($selectedSymptoms): ?>
      <section class="diagnosis-selected" aria-labelledby="selected-symptoms-title">
        <h2 id="selected-symptoms-title">Triệu chứng đã chọn</h2>
        <ul class="diagnosis-selected__list">
          <?php foreach ($selectedSymptoms as $symptom): ?>
            <?php $symptomParts = array_values(array_intersect($symptom['body_parts'], $selectedParts)); ?>
            <li>
              <?php if ($symptom['image']): ?><img src="<?= e(upload_url($symptom['image'])) ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:8px"><?php endif; ?>
              <span><?= e($symptom['name']) ?></span><?php if ($symptomParts): ?><small><?= e(body_part_label($symptomParts)) ?></small><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <p class="pest-results__count"><strong><?= count($pests) ?></strong> kết quả<?= $nSym ? ' · khớp theo '.$nSym.' triệu chứng':'' ?></p>
    <?php if (!$pests): ?><p class="pest-empty">Không có hồ sơ khớp với lựa chọn hiện tại. Thử bỏ bớt dấu hiệu hoặc chọn thêm bộ phận khác.</p><?php endif; ?>
    <div class="pest-grid">
      <?php foreach ($pests as $pest): ?>
        <a class="pest-card" href="<?= url('public/pest.php?slug='.rawurlencode($pest['slug'])) ?>">
          <div class="pest-card__cover"><?php if ($pest['thumb']): ?><img class="pest-card__img" src="<?= e(upload_url($pest['thumb'])) ?>" alt="" loading="lazy"><?php else: ?><span class="pest-card__placeholder" aria-hidden="true"><?= $pest['type']==='pest'?'🐛':'🍂' ?></span><?php endif; ?></div>
          <div class="pest-card__body"><div class="pest-card__tags"><span class="pest-card__tag <?= $pest['type']==='pest'?'badge-pest':'badge-disease' ?>"><?= e(pest_type_label($pest['type'])) ?></span><?php if ($nSym): ?><span class="pest-card__tag pest-card__tag--match">Khớp <?= (int)$pest['matched'] ?>/<?= $nSym ?></span><?php endif; ?></div><h2 class="pest-card__title"><?= e($pest['name']) ?></h2><p class="pest-card__desc"><?= e(excerpt($pest['description'] ?? '',150)) ?></p></div>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="diagnosis-disclaimer">Đây là danh sách để đối chiếu triệu chứng, không phải kết luận bệnh. Nếu cây héo nhanh, bệnh lan rộng hoặc cần xử lý thuốc, hãy trao đổi với cán bộ khuyến nông và đọc kỹ nhãn sản phẩm.</p>
  </section>
</div>
<script src="<?= url('assets/js/diagnosis.js?v=' . filemtime(__DIR__ . '/../assets/js/diagnosis.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
