<?php
require_admin();

function backup_sql(): string {
    $pdo = db();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $out = "-- Spare Parts ERP database backup\n-- Generated: ".date('Y-m-d H:i:s')."\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $table) {
        $safe = str_replace('`','``',$table);
        $create = $pdo->query("SHOW CREATE TABLE `{$safe}`")->fetch(PDO::FETCH_ASSOC);
        $createSql = $create['Create Table'] ?? $create['Create View'] ?? '';
        $out .= "DROP TABLE IF EXISTS `{$safe}`;\n";
        $out .= $createSql . ";\n\n";
        $rows = $pdo->query("SELECT * FROM `{$safe}`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $cols=[]; $vals=[];
            foreach ($row as $col=>$val) {
                $cols[]='`'.str_replace('`','``',$col).'`';
                $vals[] = $val === null ? 'NULL' : $pdo->quote((string)$val);
            }
            $out .= "INSERT INTO `{$safe}` (".implode(',', $cols).") VALUES (".implode(',', $vals).");\n";
        }
        $out .= "\n";
    }
    return $out."SET FOREIGN_KEY_CHECKS=1;\n";
}

if (isset($_GET['download']) && $_GET['download']==='database') {
    $sql = backup_sql();
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="spareparts_backup_'.date('Y-m-d_H-i-s').'.sql"');
    header('Content-Length: '.strlen($sql));
    echo $sql; exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if (isset($_POST['action']) && $_POST['action']==='restore') {
        if (empty($_FILES['backup_file']['tmp_name']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            flash('Please select a valid SQL backup file.','error');
        } else {
            $name = strtolower($_FILES['backup_file']['name']);
            if (!str_ends_with($name,'.sql')) {
                flash('Only .sql backup files are allowed.','error');
            } else {
                $sql = file_get_contents($_FILES['backup_file']['tmp_name']);
                try {
                    db()->exec($sql);
                    audit('RESTORE','database',0,'Database restored from uploaded SQL backup');
                    flash('Database restore completed successfully.','success');
                } catch (Throwable $x) {
                    flash('Restore failed: '.$x->getMessage(),'error');
                }
            }
        }
        go('app.php?page=backup');
    }
}

require __DIR__.'/../partials/header.php';
?>
<h1>Backup & Restore / ምትክ አና መመለሻ</h1>
<div class="grid2">
  <div class="panel">
    <h2>Download database backup</h2>
    <p class="muted">Creates a complete SQL copy of your products, inventory, sales, purchases, users, settings and other records. Store the downloaded file somewhere safe.</p>
    <a class="btn primary" href="app.php?page=backup&amp;download=database">⬇ Download SQL Backup</a>
  </div>
  <div class="panel">
    <h2>Restore database</h2>
    <p class="muted">Upload a SQL backup created by this system. <b>Warning:</b> restoring replaces existing tables and data with the backup contents.</p>
    <form method="post" enctype="multipart/form-data" onsubmit="return confirm('Restore this backup? Existing data may be replaced.');">
      <input type="hidden" name="csrf" value="<?=e(csrf())?>">
      <input type="hidden" name="action" value="restore">
      <label>SQL backup file</label>
      <input type="file" name="backup_file" accept=".sql,application/sql" required>
      <button class="btn danger" type="submit">↻ Restore Backup</button>
    </form>
  </div>
</div>
<div class="panel">
  <h2>Recommended backup routine</h2>
  <ol>
    <li>Download a database backup at the end of each business day.</li>
    <li>Keep at least one copy on another drive or cloud storage.</li>
    <li>Before major updates, create an additional backup.</li>
    <li>Test restoring a backup periodically on a separate database.</li>
  </ol>
  <p class="muted">This feature backs up the database. To back up uploaded logos and application files, also copy the <code>spareparts</code> folder.</p>
</div>
<?php require __DIR__.'/../partials/footer.php'; ?>
