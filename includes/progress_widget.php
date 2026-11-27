<?php
/** Shared body-progress tracker: progress_handle() before output, progress_render() in the page body. */
function progress_handle(int $mid, string $backUrl): void {
    global $conn;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['form'] ?? '') !== 'measure') return;
    if (!csrf_ok()) { set_flash('error', 'Security token expired.'); redirect($backUrl); }
    $w = (float)($_POST['weight'] ?? 0); $h = (float)($_POST['height'] ?? 0);
    $bf = ($_POST['bf'] ?? '') === '' ? null : (float)$_POST['bf'];
    $gw = ($_POST['goal'] ?? '') === '' ? null : (float)$_POST['goal'];
    $d = $_POST['date'] ?? date('Y-m-d');
    if ($w < 20 || $w > 300 || $h < 100 || $h > 250) { set_flash('error', 'Enter a realistic weight (20-300 kg) and height (100-250 cm).'); redirect($backUrl); }
    $s = $conn->prepare("INSERT INTO MEASUREMENTS (MID,WEIGHT_KG,HEIGHT_CM,BODY_FAT,GOAL_WEIGHT,MEASURED_ON) VALUES (?,?,?,?,?,?)");
    $s->bind_param("idddds", $mid, $w, $h, $bf, $gw, $d); $s->execute(); $s->close();
    set_flash('success', 'Measurement saved.'); redirect($backUrl);
}
function bmi_label(float $b): array {
    if ($b < 18.5) return ['Underweight', 'badge-blue'];
    if ($b < 25)   return ['Healthy', 'badge-green'];
    if ($b < 30)   return ['Overweight', 'badge-amber'];
    return ['Obese', 'badge-red'];
}
function progress_render(int $mid): void {
    global $conn;
    $s = $conn->prepare("SELECT * FROM MEASUREMENTS WHERE MID=? ORDER BY MEASURED_ON ASC, MEID ASC");
    $s->bind_param("i", $mid); $s->execute(); $rows = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
    $last = $rows ? end($rows) : null; $first = $rows ? $rows[0] : null;
    $labels = []; $weights = []; $goals = [];
    foreach ($rows as $r) { $labels[] = date('d M', strtotime($r['MEASURED_ON'])); $weights[] = (float)$r['WEIGHT_KG']; $goals[] = $r['GOAL_WEIGHT'] !== null ? (float)$r['GOAL_WEIGHT'] : null; }
    ?>
    <div class="grid-side">
      <div class="card"><div class="card-header"><h2>➕ Log Measurement</h2></div><div class="card-body">
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="form" value="measure">
          <div class="form-grid">
            <div class="form-group"><label>Weight (kg)</label><input class="form-control" type="number" step="0.1" name="weight" value="<?= $last['WEIGHT_KG'] ?? '' ?>" required></div>
            <div class="form-group"><label>Height (cm)</label><input class="form-control" type="number" step="0.1" name="height" value="<?= $last['HEIGHT_CM'] ?? '' ?>" required></div>
            <div class="form-group"><label>Body fat %</label><input class="form-control" type="number" step="0.1" name="bf"></div>
            <div class="form-group"><label>Goal weight (kg)</label><input class="form-control" type="number" step="0.1" name="goal" value="<?= $last['GOAL_WEIGHT'] ?? '' ?>"></div>
            <div class="form-group span-2"><label>Date</label><input class="form-control" type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
          </div><br><button class="btn btn-primary btn-full">💾 Save</button>
        </form></div></div>
      <div>
        <?php if ($last): $bmi = $last['WEIGHT_KG'] / pow($last['HEIGHT_CM'] / 100, 2); [$bl, $bc] = bmi_label($bmi); $chg = $last['WEIGHT_KG'] - $first['WEIGHT_KG']; ?>
        <div class="stats-grid">
          <div class="stat-card"><div class="stat-label">Current BMI</div><div class="stat-value"><?= number_format($bmi, 1) ?></div><span class="badge <?= $bc ?>"><?= $bl ?></span></div>
          <div class="stat-card blue"><div class="stat-label">Weight</div><div class="stat-value"><?= $last['WEIGHT_KG'] ?> kg</div><span class="td-muted"><?= ($chg >= 0 ? '+' : '') . number_format($chg, 1) ?> kg since start</span></div>
          <?php if ($last['GOAL_WEIGHT']): ?><div class="stat-card green"><div class="stat-label">To goal</div><div class="stat-value"><?= number_format(abs($last['WEIGHT_KG'] - $last['GOAL_WEIGHT']), 1) ?> kg</div><span class="td-muted">Goal <?= $last['GOAL_WEIGHT'] ?> kg</span></div><?php endif; ?>
        </div>
        <div class="card"><div class="card-header"><h2>📈 Weight Progress</h2></div><div class="card-body"><canvas id="wChart" height="110"></canvas></div></div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>Chart.defaults.color='#8a8fa8';Chart.defaults.borderColor='#252836';
        new Chart(document.getElementById('wChart'),{type:'line',data:{labels:<?= json_encode($labels) ?>,datasets:[
          {label:'Weight (kg)',data:<?= json_encode($weights) ?>,borderColor:'#f5a623',backgroundColor:'rgba(245,166,35,.12)',fill:true,tension:.35},
          {label:'Goal',data:<?= json_encode($goals) ?>,borderColor:'#27c96e',borderDash:[6,6],pointRadius:0}]},options:{responsive:true}});</script>
        <?php else: ?><div class="card"><div class="empty-state"><span class="empty-icon">⚖️</span><p>No measurements yet. Log the first one.</p></div></div><?php endif; ?>
      </div>
    </div>
    <?php
}
