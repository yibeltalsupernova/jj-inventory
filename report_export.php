<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__.'/config/config.php';
auth();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$type = $_GET['type'] ?? 'overview';
$allowed = ['overview','sales','purchases','products','expenses','inventory'];
if (!in_array($type, $allowed, true)) { http_response_code(400); exit('Invalid report type.'); }
$pdo = db();
$run = static function(string $sql, array $args = []) use ($pdo): array {
    $q = $pdo->prepare($sql); $q->execute($args); return $q->fetchAll(PDO::FETCH_ASSOC);
};
$headers = [];
$rows = [];
switch ($type) {
    case 'sales':
        $headers = ['Invoice No','Customer','Date','Subtotal','Discount','Tax','Total','Payment Method','Payment Status'];
        $rows = $run("SELECT s.invoice_no,COALESCE(c.name,'Walk-in Customer') customer,s.created_at,s.subtotal,s.discount,s.tax,s.total,s.payment_method,s.payment_status FROM sales s LEFT JOIN customers c ON c.id=s.customer_id WHERE DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC,s.id DESC",[$from,$to]);
        break;
    case 'purchases':
        $headers = ['Purchase No','Supplier','Date','Total','Payment Status'];
        $rows = $run("SELECT p.purchase_no,COALESCE(sp.name,'Unassigned supplier') supplier,p.created_at,p.total,p.payment_status FROM purchases p LEFT JOIN suppliers sp ON sp.id=p.supplier_id WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC,p.id DESC",[$from,$to]);
        break;
    case 'products':
        $headers = ['SKU','Product','Units Sold','Sales Value','Estimated Gross Profit'];
        $rows = $run("SELECT p.sku,p.name,SUM(si.quantity) units_sold,SUM(si.unit_price*si.quantity) sales_value,SUM((si.unit_price-si.cost_price)*si.quantity) gross_profit FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY p.id,p.sku,p.name ORDER BY units_sold DESC,p.name",[$from,$to]);
        break;
    case 'expenses':
        $headers = ['Date','Category','Description','Amount'];
        $rows = $run("SELECT created_at,COALESCE(NULLIF(category,''),'Uncategorized') category,description,amount FROM expenses WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC,id DESC",[$from,$to]);
        break;
    case 'inventory':
        $headers = ['SKU','Product','Category','Brand','Available Quantity','Reorder Level','Unit Purchase Cost','Unit Selling Price','Stock Cost Value'];
        $rows = $run("SELECT p.sku,p.name,p.category,p.brand,COALESCE(x.qty,0) available_quantity,p.reorder_level,p.purchase_price,p.selling_price,COALESCE(x.qty,0)*p.purchase_price stock_cost_value FROM products p LEFT JOIN (SELECT product_id,SUM(quantity) qty FROM stock GROUP BY product_id) x ON x.product_id=p.id WHERE p.active=1 ORDER BY p.name");
        break;
    case 'overview':
        $sales = (float)$pdo->prepare("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?")->execute([$from,$to]);
        $q=$pdo->prepare("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$sales=(float)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COALESCE(SUM((si.unit_price-si.cost_price)*si.quantity),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.created_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$profit=(float)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COALESCE(SUM(total),0) FROM purchases WHERE DATE(created_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$purchases=(float)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE(created_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$expenses=(float)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COUNT(*) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$invoices=(int)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM stock");$q->execute();$stockUnits=(int)$q->fetchColumn();
        $q=$pdo->prepare("SELECT COALESCE(SUM(st.quantity*p.purchase_price),0) FROM stock st JOIN products p ON p.id=st.product_id WHERE p.active=1");$q->execute();$stockValue=(float)$q->fetchColumn();
        $headers = ['Metric','Value','Notes'];
        $rows = [
            ['Sales Revenue',$sales,'Selected period'],
            ['Invoices',$invoices,'Selected period'],
            ['Purchases',$purchases,'Selected period'],
            ['Estimated Gross Profit',$profit,'Item-level selling price less recorded cost'],
            ['Operating Expenses',$expenses,'Selected period'],
            ['Estimated Net Result',$profit-$expenses,'Gross profit less recorded expenses'],
            ['Current Stock Units',$stockUnits,'Current balance; not date-filtered'],
            ['Current Stock Cost Value',$stockValue,'Current balance at purchase cost; not date-filtered']
        ];
        break;
}
while (ob_get_level()) ob_end_clean();
$filename = 'jilalu_'.$type.'_report_'.$from.'_to_'.$to.'.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Cache-Control: no-store, no-cache, must-revalidate');
echo "\xEF\xBB\xBF";
$out = fopen('php://output','w');
fputcsv($out,$headers);
foreach ($rows as $row) {
    $line = [];
    foreach ($row as $value) {
        if (is_string($value) && preg_match('/^[=+@\-\t\r]/', $value)) $value = "'".$value;
        $line[] = $value ?? '';
    }
    fputcsv($out,$line);
}
fclose($out);
exit;
