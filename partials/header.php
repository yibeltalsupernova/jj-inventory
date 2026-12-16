<?php require_once __DIR__.'/../config/config.php';auth();$current_page=$_GET['page']??'dashboard';?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title??brand_name())?></title><link rel="stylesheet" href="assets/css/app.css?v=jilalu-amharic-only-v6"></head>
<body><div class="layout"><div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="sidebar" id="side">
  <div class="brand"><?php if(brand_logo()):?><img src="<?=e(brand_logo())?>"><?php else:?>⚙<?php endif;?><span><?=e(brand_name())?></span><button class="sidebar-close" onclick="closeSidebar()">×</button></div>
  <nav class="nav-group">
    <a class="nav-link <?= $current_page==='dashboard'?'active':''?>" href="app.php?page=dashboard"><span>📊</span><span>Dashboard</span><em>ዳሽቦርድ</em></a>
  </nav>

  <button class="nav-accordion" type="button" data-accordion="dailyOperations" aria-expanded="true"><span>🧾</span><span>Daily Operations</span><b>⌄</b></button>
  <nav class="nav-group accordion-panel" id="dailyOperations">
    <a class="nav-link <?= $current_page==='products'?'active':''?>" href="app.php?page=products"><span>🔧</span><span>Products</span><em>እቃዎች</em></a>
    <a class="nav-link <?= $current_page==='inventory'?'active':''?>" href="app.php?page=inventory"><span>📦</span><span>Inventory</span><em>ክምችት</em></a>
    <a class="nav-link <?= $current_page==='sales'?'active':''?>" href="app.php?page=sales"><span>🧾</span><span>POS Sales</span><em>ሽያጭ</em></a>
    <a class="nav-link <?= $current_page==='purchases'?'active':''?>" href="app.php?page=purchases"><span>🛒</span><span>Purchases</span><em>ግዢ</em></a>
    <a class="nav-link <?= $current_page==='counts'?'active':''?>" href="app.php?page=counts"><span>🧮</span><span>Stock Count</span><em>ቆጠራ</em></a>
  </nav>

  <button class="nav-accordion" type="button" data-accordion="businessManagement" aria-expanded="true"><span>🏪</span><span>Business Management</span><b>⌄</b></button>
  <nav class="nav-group accordion-panel" id="businessManagement">
    <a class="nav-link <?= $current_page==='customers'?'active':''?>" href="app.php?page=customers"><span>👥</span><span>Customers</span><em>ደንበኞች</em></a>
    <a class="nav-link <?= $current_page==='suppliers'?'active':''?>" href="app.php?page=suppliers"><span>🚚</span><span>Suppliers</span><em>አቅራቢዎች</em></a>
    <a class="nav-link <?= $current_page==='vehicles'?'active':''?>" href="app.php?page=vehicles"><span>🚗</span><span>Vehicle Compatibility</span><em>የመኪና ተስማሚነት</em></a>
    <a class="nav-link <?= $current_page==='warehouses'?'active':''?>" href="app.php?page=warehouses"><span>🏬</span><span>Storage Rooms</span><em>የማከማቻ ክፍሎች</em></a>
    <a class="nav-link <?= $current_page==='expenses'?'active':''?>" href="app.php?page=expenses"><span>💸</span><span>Expenses</span><em>ወጪ</em></a>
    <a class="nav-link <?= $current_page==='business_analytics'?'active':''?>" href="app.php?page=business_analytics"><span>📈</span><span>Business Analytics</span><em>የንግድ ትንተና</em></a>
  </nav>

  <button class="nav-accordion" type="button" data-accordion="analysisTools" aria-expanded="true"><span>📈</span><span>Analysis</span><b>⌄</b></button>
  <nav class="nav-group accordion-panel" id="analysisTools">
    <a class="nav-link <?= $current_page==='reports'?'active':''?>" href="app.php?page=reports"><span>📊</span><span>Reports</span><em>ሪፖርቶች</em></a>
  </nav>

  <?php if(admin()):?>
  <button class="nav-accordion" type="button" data-no-translate data-accordion="adminTools" aria-expanded="true"><span>⚙</span><span>Administration</span><b>⌄</b></button>
  <nav class="nav-group accordion-panel" id="adminTools" data-no-translate>
    <a class="nav-link <?= $current_page==='users'?'active':''?>" href="app.php?page=users"><span>🔐</span><span>User Management</span><em>ተጠቃሚዎች</em></a>
    <a class="nav-link <?= $current_page==='audit'?'active':''?>" href="app.php?page=audit"><span>🛡</span><span>Audit Logs</span><em>የኦዲት መዝገብ</em></a>
    <a class="nav-link <?= $current_page==='backup'?'active':''?>" href="app.php?page=backup"><span>💾</span><span>Backup &amp; Restore</span><em>ምትክ እና መመለሻ</em></a>
    <a class="nav-link <?= $current_page==='settings'?'active':''?>" href="app.php?page=settings"><span>⚙</span><span>Settings</span><em>ቅንብሮች</em></a>
  </nav>
  <?php endif;?>
  <a class="nav-link logout-link" href="logout.php"><span>🚪</span><span>Logout</span><em>ውጣ</em></a>
</aside>
<main class="main"><header class="top"><button class="menu" onclick="toggleSidebar()">☰</button>
  <div class="shophead"><?php if(brand_logo()):?><img src="<?=e(brand_logo())?>"><?php endif;?><div><b><?=e($_SESSION['name'])?></b><small><?=e($_SESSION['role'])?></small></div></div>
  <div class="top-actions"><button class="preference-toggle" id="languageToggle" type="button" title="Switch language" aria-pressed="false"><span class="toggle-label">Language</span><span class="toggle-value">EN</span><span class="toggle-track"><i></i></span></button>
  <button class="preference-toggle" id="helpToggle" type="button" title="Show or hide field descriptions" aria-pressed="true"><span class="toggle-label">Help</span><span class="toggle-value">ON</span><span class="toggle-track"><i></i></span></button></div>
</header><section class="content"<?=in_array($current_page,['users','audit','backup','settings'],true)?' data-no-translate':''?>><?php if(!empty($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);?><div class="alert <?=e($f['t'])?>"><?=e($f['m'])?></div><?php }?>
