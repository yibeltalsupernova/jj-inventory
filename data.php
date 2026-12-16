<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/config/config.php';if(is_file(__DIR__.'/vendor/autoload.php'))require_once __DIR__.'/vendor/autoload.php';auth();$pdo=db();$action=$_GET['action']??'';$entity=$_GET['entity']??'';
$maps=['products'=>['table'=>'products','fields'=>['sku','name','barcode','category','brand','unit','purchase_price','selling_price','wholesale_price','reorder_level','min_stock','max_stock','description']], 'suppliers'=>['table'=>'suppliers','fields'=>['name','phone','email','address','tax_no','payment_terms']], 'customers'=>['table'=>'customers','fields'=>['name','phone','email','address','credit_limit']], 'warehouses'=>['table'=>'warehouses','fields'=>['name','code','address']], 'vehicles'=>['table'=>'vehicles','fields'=>['make','model','year','engine','transmission','notes']], 'expenses'=>['table'=>'expenses','fields'=>['description','amount','category']], 'users'=>['table'=>'users','fields'=>['username','name','role','active']]];
function excel_rows($file){
    $name=strtolower((string)($file['name']??''));
    $ext=pathinfo($name,PATHINFO_EXTENSION);
    $tmp=(string)($file['tmp_name']??'');
    if(!is_uploaded_file($tmp) && PHP_SAPI!=='cli') throw new RuntimeException('The uploaded file could not be verified.');
    if(!in_array($ext,['csv','xls','xlsx'],true)) throw new RuntimeException('Choose a .csv, .xls or .xlsx file.');
    if(($file['size']??0)>10*1024*1024) throw new RuntimeException('The import file must be 10 MB or smaller.');
    if($ext==='csv'){
        $fh=fopen($tmp,'r');
        if(!$fh) throw new RuntimeException('Could not open the CSV file.');
        $first=fgets($fh);
        if($first===false){fclose($fh);return [];}
        $delimiters=[',' , ';', "\t"];
        $delimiter=',';
        $max=-1;
        foreach($delimiters as $candidate){
            $columns=count(str_getcsv(rtrim($first,"\r\n"),$candidate,'"','\\'));
            if($columns>$max){$max=$columns;$delimiter=$candidate;}
        }
        rewind($fh);
        $rows=[];
        while(($row=fgetcsv($fh,0,$delimiter,'"','\\'))!==false){
            if(isset($row[0])) $row[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$row[0]);
            $rows[]=$row;
            if(count($rows)>50001){fclose($fh);throw new RuntimeException('The file exceeds the 50,000-row import limit.');}
        }
        fclose($fh);
        return $rows;
    }
    if($ext==='xlsx'){
        if(!class_exists(\Shuchkin\SimpleXLSX::class)){
            throw new RuntimeException('XLSX import support is not installed. Please try CSV or contact the system administrator.');
        }
        $workbook=\Shuchkin\SimpleXLSX::parse($tmp);
        if(!$workbook) throw new RuntimeException('Could not read the XLSX workbook: '.\Shuchkin\SimpleXLSX::parseError());
        $rows=$workbook->rows();
        if(count($rows)>50001) throw new RuntimeException('The file exceeds the 50,000-row import limit.');
        return $rows;
    }
    if($ext==='xls'){
        if(!class_exists(\Shuchkin\SimpleXLS::class)){
            throw new RuntimeException('XLS import support is not installed. Please try CSV or contact the system administrator.');
        }
        $workbook=\Shuchkin\SimpleXLS::parseFile($tmp);
        if(!$workbook) throw new RuntimeException('Could not read the XLS workbook: '.\Shuchkin\SimpleXLS::parseError());
        $rows=$workbook->rows();
        if(count($rows)>50001) throw new RuntimeException('The file exceeds the 50,000-row import limit.');
        return $rows;
    }
    return $rows;
}
function csv_download($entity,$fields,$rows){$filename=$entity.'_export_'.date('Y-m-d_H-i-s').'.csv';header('Content-Type:text/csv; charset=utf-8');header('Content-Disposition:attachment; filename="'.$filename.'"');$fh=fopen('php://output','w');fwrite($fh,"\xEF\xBB\xBF");fputcsv($fh,$fields);foreach($rows as $r){$line=[];foreach($fields as $f)$line[]=$r[$f]??'';fputcsv($fh,$line);}exit;}
if($action==='export'){require_data_manager();$fields=[];$rows=[];if($entity==='inventory'){$fields=['sku','name','warehouse','quantity','reorder_level'];$rows=$pdo->query("SELECT p.sku,p.name,COALESCE(w.name,'Main Store') warehouse,CAST(COALESCE(s.quantity,0) AS UNSIGNED) quantity,CAST(p.reorder_level AS UNSIGNED) reorder_level FROM products p LEFT JOIN stock s ON s.product_id=p.id LEFT JOIN warehouses w ON w.id=s.warehouse_id WHERE p.active=1 ORDER BY p.name")->fetchAll();}elseif($entity==='sales'){$fields=['invoice_no','customer_id','subtotal','discount','tax','total','payment_method','payment_status','created_at'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM sales ORDER BY id DESC')->fetchAll();}elseif($entity==='purchases'){$fields=['purchase_no','supplier_id','total','payment_status','created_at'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM purchases ORDER BY id DESC')->fetchAll();}elseif(isset($maps[$entity])){$fields=$maps[$entity]['fields'];$rows=$pdo->query('SELECT '.implode(',',$fields).' FROM '.$maps[$entity]['table'].' ORDER BY id DESC')->fetchAll();}else{http_response_code(400);exit('Invalid export entity');}csv_download($entity,$fields,$rows);}
if($action==='update_selling_price'){
    require_admin();
    check_csrf();
    $id=(int)($_POST['id']??0);
    $raw=trim((string)($_POST['selling_price']??''));
    if($id<1||$raw===''||!is_numeric($raw)||(float)$raw<0||!is_finite((float)$raw)){
        flash('Enter a valid selling price of zero or more.','danger');
        go('app.php?page=products');
    }
    $st=$pdo->prepare('SELECT sku,name,selling_price FROM products WHERE id=? AND active=1');
    $st->execute([$id]);
    $product=$st->fetch();
    if(!$product){
        flash('Product not found or inactive.','danger');
        go('app.php?page=products');
    }
    $newPrice=round((float)$raw,2);
    $pdo->prepare('UPDATE products SET selling_price=? WHERE id=?')->execute([$newPrice,$id]);
    audit('UPDATE_PRICE','product',$id,'Selling price: '.$product['selling_price'].' -> '.$newPrice);
    flash('Selling price updated for '.$product['sku'].'.');
    go('app.php?page=products');
}
if($action==='delete'){require_data_manager();check_csrf();$id=(int)($_POST['id']??0);if($entity==='products')$pdo->prepare('UPDATE products SET active=0 WHERE id=?')->execute([$id]);elseif(isset($maps[$entity])){try{$pdo->prepare('DELETE FROM '.$maps[$entity]['table'].' WHERE id=?')->execute([$id]);}catch(Throwable $e){flash('Cannot remove this record because it is used by other transactions.','danger');go('app.php?page='.$entity);}}else exit('Invalid delete entity');audit('DELETE',$entity,$id);flash(ucfirst($entity).' record removed.');go('app.php?page='.$entity);}
if($action==='delete_inventory'){require_data_manager();check_csrf();$pid=(int)($_POST['product_id']??0);$st=$pdo->prepare('SELECT quantity FROM stock WHERE product_id=? AND warehouse_id=1');$st->execute([$pid]);$qty=(float)($st->fetchColumn()?:0);if($qty!=0){flash('Inventory can only be removed when its quantity is zero.','danger');go('app.php?page=inventory');}$pdo->prepare('DELETE FROM stock WHERE product_id=? AND warehouse_id=1')->execute([$pid]);audit('DELETE','inventory',$pid);flash('Inventory record removed.');go('app.php?page=inventory');}
if($action==='import'){
    require_data_manager();
    check_csrf();
    $file=$_FILES['excel']??$_FILES['csv']??null;
    if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||empty($file['tmp_name'])){
        flash('Please choose a valid CSV or Excel file.','danger');
        go('app.php?page='.$entity);
    }
    if(!in_array($entity,['products','suppliers','customers','warehouses','vehicles','expenses','inventory'],true)){
        flash('Import is not supported for this menu. User accounts and transaction history must be managed inside the application.','danger');
        go('app.php?page='.$entity);
    }
    $count=0;$errors=[];
    try{
        $all=excel_rows($file);
        if(!$all) throw new RuntimeException('The selected file is empty.');
        $headers=array_map(fn($v)=>strtolower(trim((string)$v)),array_shift($all)?:[]);
        $headers=array_map(fn($v)=>preg_replace('/^\xEF\xBB\xBF/','',$v),$headers);
        if(!$headers||count(array_filter($headers))!==count($headers)||count(array_unique($headers))!==count($headers)){
            throw new RuntimeException('The first row must contain unique column headings.');
        }
        $pdo->beginTransaction();
        if($entity==='inventory'){
            $required=['sku','quantity','type'];
            foreach($required as $r) if(!in_array($r,$headers,true)) throw new RuntimeException('Inventory import requires sku, quantity and type columns. Use IN or OUT for type.');
            $lookup=$pdo->prepare('SELECT id FROM products WHERE sku=? AND active=1');
            $move=$pdo->prepare('INSERT INTO stock_movements(product_id,type,quantity,before_qty,after_qty,reference,user_id)VALUES(?,?,?,?,?,?,?)');
            $stock=$pdo->prepare('SELECT quantity FROM stock WHERE product_id=? AND warehouse_id=1 FOR UPDATE');
            $up=$pdo->prepare('INSERT INTO stock(product_id,warehouse_id,quantity)VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)');
            foreach($all as $index=>$row){
                $row=array_slice(array_pad($row,count($headers),''),0,count($headers));
                $d=array_combine($headers,$row);
                $lookup->execute([trim((string)($d['sku']??''))]);
                $pid=(int)$lookup->fetchColumn();
                $qty=filter_var($d['quantity']??null,FILTER_VALIDATE_INT);
                $type=strtoupper(trim((string)($d['type']??'')));
                if(!$pid||$qty===false||$qty<=0||!in_array($type,['IN','OUT'],true)){
                    $errors[]='Invalid inventory row '.($index+2).'.';continue;
                }
                $stock->execute([$pid]);$old=(float)($stock->fetchColumn()?:0);
                $new=$type==='IN'?$old+$qty:$old-$qty;
                if($new<0){$errors[]='Insufficient stock for SKU '.($d['sku']??'');continue;}
                $up->execute([$pid,1,$new]);
                $move->execute([$pid,$type,$qty,$old,$new,trim((string)($d['reference']??'File import')),$_SESSION['user_id']]);
                $count++;
            }
        }else{
            $fields=$maps[$entity]['fields'];
            $sql='INSERT INTO '.$maps[$entity]['table'].'('.implode(',',$fields).') VALUES ('.implode(',',array_fill(0,count($fields),'?')).')';
            $ins=$pdo->prepare($sql);
            foreach($all as $index=>$row){
                $row=array_slice(array_pad($row,count($headers),''),0,count($headers));
                $d=array_combine($headers,$row);
                $vals=[];foreach($fields as $field)$vals[]=array_key_exists($field,$d)?$d[$field]:null;
                try{$ins->execute($vals);$count++;}
                catch(Throwable $e){$errors[]='Skipped row '.($index+2).': '.$e->getMessage();}
            }
        }
        $pdo->commit();
        flash("Imported $count record(s).".($errors?' '.count($errors).' row(s) skipped.':''),$errors?'warning':'success');
    }catch(Throwable $e){
        if($pdo->inTransaction())$pdo->rollBack();
        flash('Import failed: '.$e->getMessage(),'danger');
    }
    go('app.php?page='.$entity);
}
http_response_code(400);echo 'Invalid request';