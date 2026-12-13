<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__.'/config/config.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); exit('Please log in before exporting data.'); }
$_role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? '')));
if (!in_array($_role, ['admin','manager'], true)) { http_response_code(403); exit('Export is available only to administrators and managers.'); }
$pdo=db(); $entity=$_GET['entity']??'';
$maps=['products'=>['table'=>'products','fields'=>['sku','name','barcode','category','brand','unit','purchase_price','selling_price','wholesale_price','reorder_level','min_stock','max_stock','description']], 'suppliers'=>['table'=>'suppliers','fields'=>['name','phone','email','address','tax_no','payment_terms']], 'customers'=>['table'=>'customers','fields'=>['name','phone','email','address','credit_limit']], 'warehouses'=>['table'=>'warehouses','fields'=>['name','code','address']], 'vehicles'=>['table'=>'vehicles','fields'=>['make','model','year','engine','transmission','notes']], 'expenses'=>['table'=>'expenses','fields'=>['category','amount','notes','expense_date']], 'users'=>['table'=>'users','fields'=>['username','name','role','active']]];
if($entity==='inventory'){$fields=['sku','name','warehouse','quantity','reorder_level'];$rows=$pdo->query("SELECT p.sku,p.name,COALESCE(w.name,'Main Store') warehouse,CAST(COALESCE(s.quantity,0) AS UNSIGNED) quantity,CAST(p.reorder_level AS UNSIGNED) reorder_level FROM products p LEFT JOIN stock s ON s.product_id=p.id LEFT JOIN warehouses w ON w.id=s.warehouse_id WHERE p.active=1 ORDER BY p.name")->fetchAll();}
elseif($entity==='sales'){$fields=['invoice_no','customer_id','subtotal','discount','tax','total','payment_method','payment_status','created_at'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM sales ORDER BY id DESC')->fetchAll();}
elseif($entity==='purchases'){$fields=['purchase_no','supplier_id','total','payment_status','created_at'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM purchases ORDER BY id DESC')->fetchAll();}
elseif(isset($maps[$entity])){$fields=$maps[$entity]['fields'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM '.$maps[$entity]['table'].' ORDER BY id DESC')->fetchAll();}
else{http_response_code(400);exit('Invalid export entity.');}
while(ob_get_level()) ob_end_clean();
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$entity.'_export_'.date('Y-m-d_H-i-s').'.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
echo "\xEF\xBB\xBF";
$out=fopen('php://output','w'); fputcsv($out,$fields); foreach($rows as $row){$line=[];foreach($fields as $field)$line[]=$row[$field]??'';fputcsv($out,$line);} fclose($out); exit;
