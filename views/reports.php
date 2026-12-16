<?php
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$reportType = $_GET['type'] ?? 'overview';
$validTypes = ['overview','sales','purchases','products','expenses','inventory'];
if (!in_array($reportType, $validTypes, true)) $reportType = 'overview';
$run = static function(string $sql, array $args = []) use ($pdo) {
    $q = $pdo->prepare($sql); $q->execute($args); return $q;
};

$sales = (float)$run("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$invoiceCount = (int)$run("SELECT COUNT(*) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$unitsSold = (int)$run("SELECT COALESCE(SUM(si.quantity),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$grossProfit = (float)$run("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*si.quantity),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$purchases = (float)$run("SELECT COALESCE(SUM(total),0) FROM purchases WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$purchaseCount = (int)$run("SELECT COUNT(*) FROM purchases WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$expenses = (float)$run("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$expenseCount = (int)$run("SELECT COUNT(*) FROM expenses WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])->fetchColumn();
$netEstimate = $grossProfit - $expenses;
$stockSummary = $pdo->query("SELECT COALESCE(SUM(x.qty),0) units, COALESCE(SUM(x.qty*p.purchase_price),0) value, SUM(CASE WHEN x.qty<=p.reorder_level THEN 1 ELSE 0 END) low_count FROM products p LEFT JOIN (SELECT product_id,SUM(quantity) qty FROM stock GROUP BY product_id) x ON x.product_id=p.id WHERE p.active=1")->fetch();
$activeProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=1")->fetchColumn();

$topProducts = $run("SELECT p.sku,p.name,SUM(si.quantity) qty,SUM(si.unit_price*si.quantity) revenue,SUM((si.unit_price-si.cost_price)*si.quantity) profit FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY p.id,p.sku,p.name ORDER BY qty DESC,p.name LIMIT 10",[$from,$to])->fetchAll();
$recentSales = $run("SELECT s.invoice_no,COALESCE(c.name,'Walk-in Customer') customer,s.total,s.payment_method,s.payment_status,s.created_at FROM sales s LEFT JOIN customers c ON c.id=s.customer_id WHERE DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC,s.id DESC LIMIT 15",[$from,$to])->fetchAll();
$purchaseRows = $run("SELECT p.purchase_no,COALESCE(sp.name,'Unassigned supplier') supplier,p.total,p.payment_status,p.created_at FROM purchases p LEFT JOIN suppliers sp ON sp.id=p.supplier_id WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC,p.id DESC LIMIT 15",[$from,$to])->fetchAll();
$expenseRows = $run("SELECT COALESCE(NULLIF(category,''),'Uncategorized') category,COUNT(*) entries,SUM(amount) amount FROM expenses WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY category ORDER BY amount DESC",[$from,$to])->fetchAll();
$inventoryRows = $pdo->query("SELECT p.sku,p.name,p.category,p.brand,COALESCE(x.qty,0) qty,p.reorder_level,p.purchase_price,p.selling_price,COALESCE(x.qty,0)*p.purchase_price stock_value FROM products p LEFT JOIN (SELECT product_id,SUM(quantity) qty FROM stock GROUP BY product_id) x ON x.product_id=p.id WHERE p.active=1 ORDER BY p.name")->fetchAll();
$lowStock = array_values(array_filter($inventoryRows, static fn($r) => (int)$r['qty'] <= (int)$r['reorder_level']));
$averageSale = $invoiceCount ? $sales / $invoiceCount : 0;
$periodLabel = date('d M Y', strtotime($from)).' – '.date('d M Y', strtotime($to));
$title = 'Reports & Insights';
require __DIR__.'/../partials/header.php';
?>
<div class="report-hero"><div><span class="eyebrow report-eyebrow"><span class="report-en">JILALU BUSINESS REPORTING</span><span class="report-am">የጂላሉ የንግድ ሪፖርት</span></span><h1><span class="report-en">Reports &amp; Insights</span><span class="report-am">ሪፖርቶች</span></h1><p><span class="report-en">Review sales, purchases, expenses and stock performance using recorded transactions.</span><span class="report-am">የተመዘገቡ ሽያጮችን፣ ግዢዎችን፣ ወጪዎችን እና የእቃ ክምችት አፈጻጸምን ይመልከቱ።</span></p></div><div class="report-hero-icon">📊</div></div>

<div class="panel report-filter">
  <form class="formgrid" method="get">
    <input type="hidden" name="page" value="reports">
    <label>From date<input type="date" name="from" value="<?=e($from)?>" required></label>
    <label>To date<input type="date" name="to" value="<?=e($to)?>" required></label>
    <label>Report type<select name="type">
      <option value="overview" <?=$reportType==='overview'?'selected':''?>>Business overview</option>
      <option value="sales" <?=$reportType==='sales'?'selected':''?>>Sales report</option>
      <option value="purchases" <?=$reportType==='purchases'?'selected':''?>>Purchase report</option>
      <option value="products" <?=$reportType==='products'?'selected':''?>>Product performance</option>
      <option value="expenses" <?=$reportType==='expenses'?'selected':''?>>Expense report</option>
      <option value="inventory" <?=$reportType==='inventory'?'selected':''?>>Current inventory</option>
    </select></label>
    <button class="btn primary">Apply filters</button>
    <a class="btn" href="app.php?page=reports">This month</a>
    <a class="btn" href="report_export.php?type=<?=e($reportType)?>&from=<?=e($from)?>&to=<?=e($to)?>">Export CSV</a>
    <button type="button" class="btn" onclick="window.print()">Print / Save PDF</button>
  </form>
  <p class="muted" style="margin:10px 0 0">Report period: <strong><?=e($periodLabel)?></strong>. CSV files open in Excel and other spreadsheet applications.</p>
</div>

<div class="report-metrics">
  <div class="report-metric blue"><span>Sales Revenue</span><b><?=money($sales)?></b><small><?=$invoiceCount?> invoices · <?=number_format($unitsSold)?> units sold</small></div>
  <div class="report-metric green"><span>Estimated Gross Profit</span><b><?=money($grossProfit)?></b><small>Based on item selling price less recorded cost</small></div>
  <div class="report-metric purple"><span>Purchases</span><b><?=money($purchases)?></b><small><?=$purchaseCount?> purchase records</small></div>
  <div class="report-metric orange"><span>Operating Expenses</span><b><?=money($expenses)?></b><small><?=$expenseCount?> expense records</small></div>
</div>
<div class="report-metrics">
  <div class="report-metric"><span>Estimated Net Result</span><b><?=money($netEstimate)?></b><small>Gross profit less recorded expenses</small></div>
  <div class="report-metric"><span>Average Sale</span><b><?=money($averageSale)?></b><small>Average value per invoice</small></div>
  <div class="report-metric"><span>Current Stock Value</span><b><?=money($stockSummary['value']??0)?></b><small>Calculated at purchase cost</small></div>
  <div class="report-metric"><span>Low Stock Products</span><b><?=count($lowStock)?></b><small><?=$activeProducts?> active products · <?=number_format((float)($stockSummary['units']??0))?> units on hand</small></div>
</div>

<?php if($reportType==='overview'||$reportType==='products'):?>
<div class="report-grid">
  <div class="panel"><div class="panel-title"><div><h2>Top-Selling Products</h2><p class="muted">Ranked by units sold in the selected period.</p></div><span class="report-badge">Top 10</span></div>
    <div class="table-wrap"><table><thead><tr><th>SKU</th><th>Product</th><th>Units sold</th><th>Sales value</th><th>Gross profit</th></tr></thead><tbody>
    <?php foreach($topProducts as $r):?><tr><td><?=e($r['sku'])?></td><td><strong><?=e($r['name'])?></strong></td><td><?=number_format((int)$r['qty'])?></td><td><?=money($r['revenue'])?></td><td><?=money($r['profit'])?></td></tr><?php endforeach;?>
    <?php if(!$topProducts):?><tr><td colspan="5" class="muted">No product sales recorded in this period.</td></tr><?php endif;?>
    </tbody></table></div>
  </div>
  <div class="panel"><div class="panel-title"><div><h2>Stock Reorder Watchlist</h2><p class="muted">Current products at or below their reorder level.</p></div><span class="report-badge"><?=count($lowStock)?> items</span></div>
    <div class="table-wrap"><table><thead><tr><th>SKU</th><th>Product</th><th>Available</th><th>Reorder at</th></tr></thead><tbody>
    <?php foreach(array_slice($lowStock,0,12) as $r):?><tr><td><?=e($r['sku'])?></td><td><?=e($r['name'])?></td><td><span class="stock-warning"><?=number_format((int)$r['qty'])?></span></td><td><?=number_format((int)$r['reorder_level'])?></td></tr><?php endforeach;?>
    <?php if(!$lowStock):?><tr><td colspan="4" class="muted">No active products are currently at or below reorder level.</td></tr><?php endif;?>
    </tbody></table></div>
    <a class="btn" href="app.php?page=inventory">Open inventory</a>
  </div>
</div>
<?php endif;?>

<?php if($reportType==='overview'||$reportType==='sales'):?>
<div class="panel report-section"><div class="panel-title"><div><h2>Sales Transactions</h2><p class="muted">Invoices recorded during the selected period.</p></div><span class="report-badge"><?=count($recentSales)?> shown</span></div>
  <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Payment method</th><th>Status</th><th>Total</th></tr></thead><tbody>
  <?php foreach($recentSales as $r):?><tr><td><strong><?=e($r['invoice_no'])?></strong></td><td><?=e($r['customer'])?></td><td><?=e(date('d M Y H:i',strtotime($r['created_at'])))?></td><td><?=e($r['payment_method']?:'—')?></td><td><?=e($r['payment_status'])?></td><td><?=money($r['total'])?></td></tr><?php endforeach;?>
  <?php if(!$recentSales):?><tr><td colspan="6" class="muted">No sales recorded in this period.</td></tr><?php endif;?>
  </tbody></table></div>
</div>
<?php endif;?>

<?php if($reportType==='overview'||$reportType==='purchases'):?>
<div class="panel report-section"><div class="panel-title"><div><h2>Purchase Records</h2><p class="muted">Purchases and supplier commitments recorded in the selected period.</p></div><span class="report-badge"><?=count($purchaseRows)?> shown</span></div>
  <div class="table-wrap"><table><thead><tr><th>Purchase no.</th><th>Supplier</th><th>Date</th><th>Payment status</th><th>Total</th></tr></thead><tbody>
  <?php foreach($purchaseRows as $r):?><tr><td><strong><?=e($r['purchase_no'])?></strong></td><td><?=e($r['supplier'])?></td><td><?=e(date('d M Y H:i',strtotime($r['created_at'])))?></td><td><?=e($r['payment_status'])?></td><td><?=money($r['total'])?></td></tr><?php endforeach;?>
  <?php if(!$purchaseRows):?><tr><td colspan="5" class="muted">No purchases recorded in this period.</td></tr><?php endif;?>
  </tbody></table></div>
</div>
<?php endif;?>

<?php if($reportType==='overview'||$reportType==='expenses'):?>
<div class="panel report-section"><div class="panel-title"><div><h2>Expenses by Category</h2><p class="muted">Recorded operating costs grouped by category.</p></div><span class="report-badge"><?=count($expenseRows)?> categories</span></div>
  <div class="table-wrap"><table><thead><tr><th>Category</th><th>Entries</th><th>Total expense</th></tr></thead><tbody>
  <?php foreach($expenseRows as $r):?><tr><td><?=e($r['category'])?></td><td><?=number_format((int)$r['entries'])?></td><td><?=money($r['amount'])?></td></tr><?php endforeach;?>
  <?php if(!$expenseRows):?><tr><td colspan="3" class="muted">No expenses recorded in this period.</td></tr><?php endif;?>
  </tbody></table></div>
</div>
<?php endif;?>

<?php if($reportType==='inventory'):?>
<div class="panel report-section"><div class="panel-title"><div><h2>Current Inventory Valuation</h2><p class="muted">Live stock balance and estimated value at purchase cost. This is not limited by the date filter.</p></div><span class="report-badge"><?=$activeProducts?> products</span></div>
  <div class="table-wrap"><table><thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Brand</th><th>Qty</th><th>Reorder</th><th>Unit cost</th><th>Stock value</th></tr></thead><tbody>
  <?php foreach($inventoryRows as $r):?><tr><td><?=e($r['sku'])?></td><td><strong><?=e($r['name'])?></strong></td><td><?=e($r['category']?:'—')?></td><td><?=e($r['brand']?:'—')?></td><td><?=number_format((int)$r['qty'])?></td><td><?=number_format((int)$r['reorder_level'])?></td><td><?=money($r['purchase_price'])?></td><td><?=money($r['stock_value'])?></td></tr><?php endforeach;?>
  <?php if(!$inventoryRows):?><tr><td colspan="8" class="muted">No active products found.</td></tr><?php endif;?>
  </tbody></table></div>
</div>
<?php endif;?>

<div class="insight-card report-section"><span class="insight-icon">ℹ️</span><div><h3>How to read these figures</h3><p class="report-explanation"><span class="report-explanation-en">Gross profit is estimated from recorded item selling prices and purchase costs. Estimated net result subtracts recorded expenses only; it is not a formal accounting profit and may exclude taxes, returned goods, unpaid balances and other unrecorded expenses. Stock value is calculated by multiplying current stock quantity by purchase cost.</span><span class="report-explanation-am"><strong>ጠቅላላ ትርፍ</strong> የሚገመተው በተመዘገቡት የእቃ መሸጫ ዋጋዎች እና የግዢ (የወጪ) ዋጋዎች ላይ ተመስርቶ ነው። የሚገመተው የተጣራ ውጤት የተመዘገቡ ወጪዎችን ብቻ ይቀንሳል፤ ይህ መደበኛ የሂሳብ ትርፍ ስላልሆነ ታክስን፣ የተመለሱ እቃዎችን፣ ያልተከፈሉ ቀሪ ሂሳቦችን እና ሌሎች ያልተመዘገቡ ወጪዎችን ላያካትት ይችላል። <strong>የክምችት ዋጋ</strong> የሚሰላው አሁን ያለውን የእቃ ብዛት በግዢ ዋጋ በማባዛት ነው።</span></p></div></div>
<?php require __DIR__.'/../partials/footer.php';?>
