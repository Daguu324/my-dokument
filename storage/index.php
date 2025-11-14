<?php
// /c:/xampp/htdocs/storage/index.php

// Database configuration - adjust if your MySQL root has a password
$dbHost = '127.0.0.1';
$dbName = 'storage';
$dbUser = 'root';
$dbPass = '';

// Connect with PDO
try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    // If DB doesn't exist or credentials are wrong, show a friendly message
    die("DB connection failed: " . htmlspecialchars($e->getMessage()));
}

// Create table if not exists
$pdo->exec("
CREATE TABLE IF NOT EXISTS inventory_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(255) NOT NULL,
    sku VARCHAR(100) DEFAULT NULL,
    quantity INT NOT NULL,
    unit VARCHAR(50) DEFAULT 'pcs',
    shift ENUM('morning','afternoon','night') NOT NULL,
    worker VARCHAR(150) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Handle form submission
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simple validation and trimming
    $product_name = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 0);
    $unit = trim($_POST['unit'] ?? 'pcs');
    $shift = $_POST['shift'] ?? 'morning';
    $worker = trim($_POST['worker'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($product_name === '') {
        $errors[] = 'Вкажіть назву товару.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Кількість повинна бути більше нуля.';
    }
    if (!in_array($shift, ['morning','afternoon','night'])) {
        $errors[] = 'Невірна зміна.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO inventory_records
            (product_name, sku, quantity, unit, shift, worker, notes)
            VALUES (:product_name, :sku, :quantity, :unit, :shift, :worker, :notes)
        ");
        $stmt->execute([
            ':product_name' => $product_name,
            ':sku' => $sku ?: null,
            ':quantity' => $quantity,
            ':unit' => $unit ?: 'pcs',
            ':shift' => $shift,
            ':worker' => $worker ?: null,
            ':notes' => $notes ?: null,
        ]);
        $success = true;
        // Clear POST values to reset form
        $_POST = [];
    }
}

// Fetch last 50 records
$stmt = $pdo->query("SELECT * FROM inventory_records ORDER BY created_at DESC, id DESC LIMIT 50");
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper for escaping
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Облік товару — Зміна</title>
<style>
    body { font-family: Arial, sans-serif; background:#f4f6f8; color:#222; padding:20px; }
    .container { max-width:900px; margin:0 auto; background:white; padding:20px; border-radius:6px; box-shadow:0 2px 8px rgba(0,0,0,0.06); }
    h1 { margin:0 0 10px; font-size:20px; }
    form { display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:end; margin-bottom:18px; }
    label { display:block; font-size:13px; margin-bottom:6px; }
    input[type="text"], input[type="number"], select, textarea { width:100%; padding:8px; border:1px solid #ccd; border-radius:4px; box-sizing:border-box; }
    textarea { resize:vertical; grid-column:1 / -1; min-height:80px; }
    .full { grid-column:1 / -1; }
    .actions { display:flex; gap:8px; align-items:center; }
    button { padding:10px 14px; border:0; background:#007bff; color:white; border-radius:4px; cursor:pointer; }
    button.secondary { background:#6c757d; }
    .msg { padding:10px; border-radius:4px; margin-bottom:12px; }
    .msg.error { background:#fdecea; color:#611; }
    .msg.ok { background:#e6ffed; color:#063; }
    table { width:100%; border-collapse:collapse; margin-top:10px; font-size:13px; }
    th, td { padding:8px 10px; border-bottom:1px solid #eee; text-align:left; }
    th { background:#fafafa; font-weight:600; }
    .meta { font-size:12px; color:#666; }
    .small { font-size:12px; color:#666; }
</style>
</head>
<body>
<div class="container">
    <h1>Облік товару за зміну</h1>
    <p class="small">Заповніть форму після кожної операції. Дані зберігаються в базі storage.</p>

    <?php if ($errors): ?>
        <div class="msg error">
            <?php foreach ($errors as $err): ?>
                <div><?php echo e($err); ?></div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($success): ?>
        <div class="msg ok">Запис збережено.</div>
    <?php endif; ?>

    <form method="post" action="">
        <div>
            <label>Назва товару</label>
            <input type="text" name="product_name" required value="<?php echo e($_POST['product_name'] ?? ''); ?>">
        </div>

        <div>
            <label>Артикул / SKU</label>
            <input type="text" name="sku" value="<?php echo e($_POST['sku'] ?? ''); ?>">
        </div>

        <div>
            <label>Кількість</label>
            <input type="number" name="quantity" min="1" required value="<?php echo e($_POST['quantity'] ?? '1'); ?>">
        </div>

        <div>
            <label>Одиниця</label>
            <input type="text" name="unit" value="<?php echo e($_POST['unit'] ?? 'pcs'); ?>">
        </div>

        <div>
            <label>Зміна</label>
            <select name="shift">
                <option value="morning" <?php if(($_POST['shift'] ?? '')==='morning') echo 'selected'; ?>>Ранкова</option>
                <option value="afternoon" <?php if(($_POST['shift'] ?? '')==='afternoon') echo 'selected'; ?>>Денна</option>
                <option value="night" <?php if(($_POST['shift'] ?? '')==='night') echo 'selected'; ?>>Нічна</option>
            </select>
        </div>

        <div>
            <label>Працівник</label>
            <input type="text" name="worker" value="<?php echo e($_POST['worker'] ?? ''); ?>">
        </div>

        <div class="full">
            <label>Примітки</label>
            <textarea name="notes"><?php echo e($_POST['notes'] ?? ''); ?></textarea>
        </div>

        <div class="actions full">
            <button type="submit">Зберегти запис</button>
            <button type="button" class="secondary" onclick="document.querySelector('form').reset()">Очистити</button>
            <div style="margin-left:auto;" class="meta">Останні 50 записів</div>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Товар</th>
                <th>SKU</th>
                <th>К-ть</th>
                <th>Одиниця</th>
                <th>Зміна</th>
                <th>Працівник</th>
                <th>Час</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($records)): ?>
                <tr><td colspan="8" class="small">Записів ще немає.</td></tr>
            <?php else: ?>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?php echo e($r['id']); ?></td>
                        <td><?php echo e($r['product_name']); ?><div class="small"><?php echo nl2br(e($r['notes'])); ?></div></td>
                        <td><?php echo e($r['sku']); ?></td>
                        <td><?php echo e($r['quantity']); ?></td>
                        <td><?php echo e($r['unit']); ?></td>
                        <td><?php echo e($r['shift']); ?></td>
                        <td><?php echo e($r['worker']); ?></td>
                        <td><?php echo e($r['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

</div>
<?php
// CSV export (client-side from DOM) - adds an "Експорт CSV" button and script
?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var actions = document.querySelector('.actions.full');
    if (!actions) return;

    // Create a vertical column that will contain filters and buttons stacked
    var controlsCol = document.createElement('div');
    controlsCol.style.display = 'flex';
    controlsCol.style.flexDirection = 'column';
    controlsCol.style.gap = '8px';
    controlsCol.style.marginRight = '8px';

    // Row with filter inputs (kept inline)
    var filtersRow = document.createElement('div');
    filtersRow.style.display = 'flex';
    filtersRow.style.gap = '8px';
    filtersRow.style.alignItems = 'center';

    var dateFrom = document.createElement('input');
    dateFrom.type = 'date';
    dateFrom.title = 'Дата від';
    dateFrom.style.padding = '6px';
    dateFrom.className = 'filter-date-from';

    var dateTo = document.createElement('input');
    dateTo.type = 'date';
    dateTo.title = 'Дата до';
    dateTo.style.padding = '6px';
    dateTo.className = 'filter-date-to';

    var workerInput = document.createElement('input');
    workerInput.type = 'text';
    workerInput.placeholder = 'Працівник';
    workerInput.style.padding = '6px';
    workerInput.className = 'filter-worker';

    filtersRow.appendChild(dateFrom);
    filtersRow.appendChild(dateTo);
    filtersRow.appendChild(workerInput);

    // Column with export buttons (stacked vertically)
    var buttonsCol = document.createElement('div');
    buttonsCol.style.display = 'flex';
    buttonsCol.style.flexDirection = 'column';
    buttonsCol.style.gap = '6px';

    var btnExportByDate = document.createElement('button');
    btnExportByDate.type = 'button';
    btnExportByDate.className = 'secondary';
    btnExportByDate.textContent = 'Експорт за датою';
    btnExportByDate.style.width = '160px';

    var btnExportByWorker = document.createElement('button');
    btnExportByWorker.type = 'button';
    btnExportByWorker.className = 'secondary';
    btnExportByWorker.textContent = 'Експорт за працівником';
    btnExportByWorker.style.width = '160px';

    buttonsCol.appendChild(btnExportByDate);
    buttonsCol.appendChild(btnExportByWorker);

    controlsCol.appendChild(filtersRow);
    controlsCol.appendChild(buttonsCol);

    var meta = actions.querySelector('.meta');
    actions.insertBefore(controlsCol, meta);

    // Helper: escape CSV cell
    function escapeCell(v){
        if (v == null) v = '';
        v = String(v).replace(/\r\n/g, '\n').replace(/\r/g, '\n');
        v = v.replace(/"/g, '""');
        if (/[",\n]/.test(v)) v = '"' + v + '"';
        return v;
    }

    // Helper: collect rows from table (ID, product, sku, qty, unit, shift, worker, created, notes)
    function collectTableRows(){
        var out = [];
        var trs = document.querySelectorAll('table tbody tr');
        trs.forEach(function(tr){
            var firstTd = tr.querySelector('td');
            if (!firstTd) return;
            if (firstTd.hasAttribute('colspan')) return; // "no records" row
            var tds = tr.querySelectorAll('td');
            if (tds.length < 8) return;
            var productCell = tds[1];
            var productName = '';
            for (var i = 0; i < productCell.childNodes.length; i++) {
                var node = productCell.childNodes[i];
                if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
                    productName = node.textContent.trim();
                    break;
                }
            }
            if (!productName) productName = productCell.textContent.trim();
            var notesEl = productCell.querySelector('.small');
            var notes = notesEl ? notesEl.innerText.trim() : '';

            out.push([
                tds[0].innerText.trim(),
                productName,
                tds[2].innerText.trim(),
                tds[3].innerText.trim(),
                tds[4].innerText.trim(),
                tds[5].innerText.trim(),
                tds[6].innerText.trim(),
                tds[7].innerText.trim(),
                notes
            ]);
        });
        return out;
    }

    // Helper: build CSV from rows
    function buildCsv(rows){
        var header = ['ID','Товар','SKU','К-ть','Одиниця','Зміна','Працівник','Час','Примітки'];
        var lines = [header.map(escapeCell).join(',')];
        rows.forEach(function(r){
            lines.push(r.map(escapeCell).join(','));
        });
        return lines.join('\r\n');
    }

    // Helper: download file with BOM
    function downloadCsv(content, filename){
        var bom = '\uFEFF';
        var blob = new Blob([bom + content], {type: 'text/csv;charset=utf-8;'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(function(){
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }, 100);
    }

    function pad(n){ return (n < 10 ? '0' : '') + n; }

    // Handler: export filtered by date range
    btnExportByDate.addEventListener('click', function(){
        var fromVal = dateFrom.value;
        var toVal = dateTo.value;
        if (!fromVal && !toVal) {
            alert('Вкажіть дату від або до.');
            return;
        }
        var rows = collectTableRows();
        var filtered = rows.filter(function(r){
            var createdStr = r[7]; // created at
            var created = new Date(createdStr);
            if (isNaN(created)) {
                // try to parse "YYYY-MM-DD HH:MM:SS" by replacing space with 'T'
                created = new Date(createdStr.replace(' ', 'T'));
            }
            if (isNaN(created)) {
                // if still invalid, include the row (can't determine)
                return true;
            }
            if (fromVal) {
                var fromDate = new Date(fromVal + 'T00:00:00');
                if (created < fromDate) return false;
            }
            if (toVal) {
                var toDate = new Date(toVal + 'T23:59:59');
                if (created > toDate) return false;
            }
            return true;
        });

        if (!filtered.length) {
            alert('Немає записів за вказаним проміжком.');
            return;
        }
        var csv = buildCsv(filtered);
        var d = new Date();
        var fname = 'export_by_date_' + d.getFullYear() + pad(d.getMonth()+1) + pad(d.getDate()) + '.csv';
        downloadCsv(csv, fname);
    });

    // Handler: export filtered by worker
    btnExportByWorker.addEventListener('click', function(){
        var workerVal = workerInput.value.trim().toLowerCase();
        if (!workerVal) {
            alert('Вкажіть працівника для фільтра.');
            return;
        }
        var rows = collectTableRows();
        var filtered = rows.filter(function(r){
            return r[6].toLowerCase().indexOf(workerVal) !== -1;
        });
        if (!filtered.length) {
            alert('Немає записів для вказаного працівника.');
            return;
        }
        var csv = buildCsv(filtered);
        var d = new Date();
        var fname = 'export_by_worker_' + d.getFullYear() + pad(d.getMonth()+1) + pad(d.getDate()) + '.csv';
        downloadCsv(csv, fname);
    });
});
</script>
<script>
(function(){
    // Create Export button and insert into actions bar
    var actions = document.querySelector('.actions.full');
    if (!actions) return;
    var meta = actions.querySelector('.meta');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'secondary';
    btn.textContent = 'Експорт CSV';
    btn.style.marginRight = '8px';
    actions.insertBefore(btn, meta);

    function csvEscape(s) {
        if (s == null) s = '';
        s = String(s).replace(/\r\n/g, "\n").replace(/\r/g, "\n");
        s = s.replace(/"/g, '""');
        if (/[",\n]/.test(s)) s = '"' + s + '"';
        return s;
    }

    function getRowsFromTable() {
        var rows = [];
        var tbody = document.querySelector('table tbody');
        if (!tbody) return rows;
        var trs = tbody.querySelectorAll('tr');
        trs.forEach(function(tr){
            // skip "no records" row
            var firstTd = tr.querySelector('td');
            if (!firstTd) return;
            if (firstTd.hasAttribute('colspan')) return;

            var tds = tr.querySelectorAll('td');
            if (tds.length < 8) return;

            var id = tds[0].innerText.trim();

            // product name is the first text node inside the cell (notes shown in .small)
            var productCell = tds[1];
            var productName = '';
            for (var i = 0; i < productCell.childNodes.length; i++) {
                var node = productCell.childNodes[i];
                if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
                    productName = node.textContent.trim();
                    break;
                }
            }
            if (!productName) productName = productCell.childNodes[0] ? productCell.childNodes[0].textContent.trim() : productCell.innerText.trim();

            var notesEl = productCell.querySelector('.small');
            var notes = notesEl ? notesEl.innerText.trim() : '';

            var sku = tds[2].innerText.trim();
            var qty = tds[3].innerText.trim();
            var unit = tds[4].innerText.trim();
            var shift = tds[5].innerText.trim();
            var worker = tds[6].innerText.trim();
            var created = tds[7].innerText.trim();

            rows.push([id, productName, sku, qty, unit, shift, worker, created, notes]);
        });
        return rows;
    }

    function buildCsv(rows) {
        var headers = ['ID','Товар','SKU','К-ть','Одиниця','Зміна','Працівник','Час','Примітки'];
        var lines = [];
        lines.push(headers.map(csvEscape).join(','));
        rows.forEach(function(r){
            lines.push(r.map(csvEscape).join(','));
        });
        return lines.join('\r\n');
    }

    function downloadCsv(csv, filename) {
        var bom = '\uFEFF'; // UTF-8 BOM for Excel
        var blob = new Blob([bom + csv], {type: 'text/csv;charset=utf-8;'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(function(){
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }, 100);
    }

    btn.addEventListener('click', function(){
        var rows = getRowsFromTable();
        if (!rows.length) {
            alert('Немає записів для експорту.');
            return;
        }
        var csv = buildCsv(rows);
        var d = new Date();
        var pad = function(n){ return (n<10?'0':'')+n; };
        var fname = 'inventory_export_' + d.getFullYear() + pad(d.getMonth()+1) + pad(d.getDate()) + '_' + pad(d.getHours()) + pad(d.getMinutes()) + pad(d.getSeconds()) + '.csv';
        downloadCsv(csv, fname);
    });
})();
</script>
</body>
</html>