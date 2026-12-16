(function(){
  window.toggleSidebar=function(){document.getElementById('side').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show')};
  window.closeSidebar=function(){document.getElementById('side').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show')};
  var lang=localStorage.getItem('nova_lang')||'en', helpOn=localStorage.getItem('nova_help')!=='off';
  function updateDashboardDate(){var source=document.getElementById('gregorianDate')||document.getElementById('ethiopianDate')||document.getElementById('hijriDate');if(!source)return;var raw=source.getAttribute('data-gregorian')||'';var date=new Date(raw+'T12:00:00');if(isNaN(date.getTime()))return;var formats=[{id:'gregorianDate',locale:lang==='am'?'am-ET-u-ca-gregory':'en-GB-u-ca-gregory',options:{weekday:'long',day:'numeric',month:'long',year:'numeric'}},{id:'ethiopianDate',locale:lang==='am'?'am-ET-u-ca-ethiopic':'en-GB-u-ca-ethiopic',options:{weekday:'long',day:'numeric',month:'long',year:'numeric'}},{id:'hijriDate',locale:'ar-SA-u-ca-islamic-umalqura-nu-arab',options:{weekday:'long',day:'numeric',month:'long',year:'numeric'}}];formats.forEach(function(item){var el=document.getElementById(item.id);if(!el)return;try{var value=new Intl.DateTimeFormat(item.locale,item.options).format(date);if(item.id==='ethiopianDate')value+=lang==='am'?' ዓ.ም.':' E.C.';if(item.id==='hijriDate'){el.setAttribute('lang','ar');el.setAttribute('dir','rtl');}el.textContent=value;}catch(e){if(item.id==='hijriDate'){try{el.textContent=new Intl.DateTimeFormat('ar-SA-u-ca-islamic-nu-arab',item.options).format(date);el.setAttribute('lang','ar');el.setAttribute('dir','rtl');}catch(ignore){el.textContent='';}}else{el.textContent='';}}});}
  function applyPrefs(){document.body.classList.toggle('help-hidden',!helpOn);document.body.classList.toggle('amharic-mode',lang==='am');var lt=document.getElementById('languageToggle');if(lt){lt.setAttribute('aria-pressed',lang==='am'?'true':'false');var lv=lt.querySelector('.toggle-value');if(lv)lv.textContent=lang==='am'?'አማ':'EN';lt.classList.toggle('is-on',lang==='am');}translatePage();updateDashboardDate();var ht=document.getElementById('helpToggle');if(ht){ht.setAttribute('aria-pressed',helpOn?'true':'false');var hv=ht.querySelector('.toggle-value');if(hv)hv.textContent=helpOn?'ON':'OFF';ht.classList.toggle('is-on',helpOn);}}
  function bindPreferenceToggles(){
    var lt=document.getElementById('languageToggle'),ht=document.getElementById('helpToggle');
    if(lt&&!lt.dataset.bound){lt.dataset.bound='1';lt.addEventListener('click',function(ev){ev.preventDefault();lang=lang==='en'?'am':'en';localStorage.setItem('nova_lang',lang);applyPrefs();});}
    if(ht&&!ht.dataset.bound){ht.dataset.bound='1';ht.addEventListener('click',function(ev){ev.preventDefault();helpOn=!helpOn;localStorage.setItem('nova_help',helpOn?'on':'off');applyPrefs();});}
  }
  document.addEventListener('click',function(e){if(e.target.closest('.sidebar .nav-link')&&window.innerWidth<=850)closeSidebar()});

  document.querySelectorAll('.alert').forEach(function(x){setTimeout(function(){x.remove()},5000)});

  var help={
    sku:'A unique stock keeping unit or manufacturer part number used to identify this spare part.',
    name:'Enter the clear name of the spare part, for example: Toyota Corolla Oil Filter.',
    barcode:'Optional barcode scanned from the product package.',
    category:'Group the part into a category such as Engine, Electrical, Body, Brake or Suspension.',
    brand:'Manufacturer or brand of the spare part, for example Toyota, Bosch or SKF.',
    unit:'The unit used to count the item, such as pcs, set, litre, box or pair.',
    purchase_price:'The cost paid to acquire one unit from the supplier. Use numbers only.',
    selling_price:'The normal retail selling price for one unit.',
    wholesale_price:'The discounted price used for bulk or wholesale customers.',
    reorder_level:'When available stock reaches this level, the item is flagged as low stock.',
    min_stock:'The minimum quantity you want to keep available in the warehouse.',
    max_stock:'The maximum quantity you normally want to keep in stock.',
    description:'Additional details such as specifications, dimensions, material, cross-reference numbers or usage notes.',
    product_id:'Select the spare part affected by this transaction.',
    type:'Choose STOCK IN when adding stock or STOCK OUT when issuing/selling stock.',
    quantity:'Enter the exact quantity being received, issued, transferred or counted.',
    reference:'Document number, invoice number, supplier reference or reason for the movement.',
    warehouse_id:'Select the warehouse where the physical count will be performed.',
    from:'The warehouse from which stock will be moved.',
    to:'The warehouse receiving the transferred stock.',
    party_id:'Enter the customer or supplier record ID associated with this payment.',
    method:'Select how the payment was made, such as Cash, Bank or Mobile Money.',
    notes:'Optional internal notes that provide context for this record.',
    amount:'The monetary value of the expense or payment.',
    category_expense:'Classify the expense, for example Rent, Transport, Utilities or Salary.',
    make:'Vehicle manufacturer, for example Toyota, Isuzu or Hyundai.',
    model:'Vehicle model, for example Corolla, D-Max or Tucson.',
    year:'Manufacturing model year of the vehicle.',
    engine:'Engine size, code or fuel type used to identify compatibility.',
    transmission:'Transmission type, for example Manual, Automatic or CVT.',
    code:'A short unique code for the warehouse.',
    address:'Physical address or location of the customer, supplier, warehouse or shop.',
    tax_no:'Tax identification number of the supplier or customer, if applicable.',
    payment_terms:'Agreed payment conditions, for example Cash, 30 days or 50% deposit.',
    username:'A unique name used by the employee to sign in.',
    password:'A strong password used to protect the account.',
    new_password:'Enter the replacement password for this user.',
    role:'Controls what the user is allowed to access and manage in the system.',
    email:'Optional email address for communication and records.',
    phone:'Telephone number used to contact the person or business.',
    search:'Type a keyword to filter the displayed records.',
    q:'Search by SKU, product name or barcode.',
    items:'Enter the quantity physically counted for this product. The system compares it with the recorded quantity.'
  };
  function keyFor(el){
    var n=(el.getAttribute('name')||'').replace(/^items\[.*\]$/,'items');
    if(n==='category' && el.closest('form') && /expense/i.test(el.closest('form').textContent||'')) return 'category_expense';
    return n || (el.getAttribute('placeholder')||'').toLowerCase().split(/[ /]/)[0];
  }
  document.querySelectorAll('form').forEach(function(form){
    form.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(function(el){
      if(el.dataset.helpReady) return;
      el.dataset.helpReady='1';
      var key=keyFor(el), text=help[key] || ('Enter the '+((el.getAttribute('placeholder')||el.getAttribute('name')||'value').replace(/[_-]/g,' '))+'.');
      var wrap=document.createElement('div'); wrap.className='field-help';
      el.parentNode.insertBefore(wrap,el); wrap.appendChild(el);
      /* Reuse a label already supplied by the page; only generate one for unlabeled fields. */
      var existingLabel=el.closest('label') || (el.id?form.querySelector('label[for="'+el.id+'"]'):null);
      if(!existingLabel){
        var label=document.createElement('label'); label.className='field-label';
        var raw=el.getAttribute('placeholder') || el.getAttribute('name') || 'Field';
        raw=raw.replace(/^items\[.*\]$/,'Physical quantity').replace(/[_-]/g,' ');
        label.textContent=raw.charAt(0).toUpperCase()+raw.slice(1);
        label.htmlFor=el.id || ('field_'+Math.random().toString(36).slice(2)); el.id=label.htmlFor;
        wrap.insertBefore(label,el);
      }
      var small=document.createElement('small'); small.className='field-description'; small.textContent=text;
      wrap.appendChild(small);
      el.title=text;
    });
  });


  document.querySelectorAll('.nav-accordion').forEach(function(btn){
    var panel=document.getElementById(btn.dataset.accordion);
    var key='nova_accordion_v4_'+btn.dataset.accordion;
    var hasActive=!!(panel && panel.querySelector('.nav-link.active'));
    var saved=localStorage.getItem(key);
    var open=hasActive || saved!=='off';
    function render(){
      btn.classList.toggle('collapsed',!open);
      btn.setAttribute('aria-expanded',open?'true':'false');
      var arrow=btn.querySelector('b');if(arrow)arrow.textContent=open?'⌄':'›';
      if(panel){panel.hidden=!open;panel.style.display=open?'flex':'none';}
    }
    btn.addEventListener('click',function(){open=!open;localStorage.setItem(key,open?'on':'off');render();});
    render();
  });
  /* English -> Amharic UI dictionary. Applied to existing and dynamically added page content. */
  var amharic={
    'Dashboard':'ዳሽቦርድ','Daily Operations':'ዕለታዊ ኦፕሬሽኖች','Business Management':'የንግድ አስተዳደር','Analysis':'ትንተና','Administration':'አስተዳደር',
    'Products':'ምርቶች','Inventory':'የእቃ ክምችት','POS Sales':'የሽያጭ አገልግሎት','Purchases':'ግዢዎች','Stock Count':'የእቃ ቆጠራ',
    'Customers':'ደንበኞች','Suppliers':'አቅራቢዎች','Vehicle Compatibility':'የመኪና ተስማሚነት','Storage Rooms':'የማከማቻ ክፍሎች','Expenses':'ወጪዎች','Business Analytics':'የንግድ ትንተና','Reports':'ሪፖርቶች',
    'User Management':'የተጠቃሚ አስተዳደር','Audit Logs':'የኦዲት መዝገቦች','Backup & Restore':'ምትኬ እና መመለስ','Settings':'ቅንብሮች','Logout':'ውጣ',
    'Data Management':'የመረጃ አስተዳደር','Catalogue Management':'የምርቶች አስተዳደር','Add Spare Part':'አዲስ መለዋወጫ እቃ ያስገቡ',
    'Manage spare-part details, pricing and stock information.':'የመለዋወጫ እቃዎችን ዝርዝር፣ ዋጋ እና የክምችት መረጃ ያስተዳድሩ።',
    'Enter the part details below to add it to your catalogue.':'እቃውን ወደ ዝርዝርዎ ለመጨመር ከታች ያሉትን መረጃዎች ያስገቡ።',
    'SKU / Part No.':'የእቃ መለያ ቁጥር','Category':'ምድብ','Purchase price':'የግዢ ዋጋ','Selling price':'የሽያጭ ዋጋ','Wholesale price':'የጅምላ ዋጋ','Reorder level':'የድጋሚ ማዘዣ ደረጃ','Description':'መግለጫ',
    'Product name':'የእቃ ስም','Barcode':'ባርኮድ','Brand':'ብራንድ','Unit':'መለኪያ','Quantity':'ብዛት','Available quantity':'ያለው ብዛት','Save Product':'እቃውን መዝግብ','Update Product':'እቃውን አሻሽል','Add Product':'እቃ ጨምር','Search':'ፈልግ','Search products':'እቃዎችን ፈልግ',
    'From date':'ከቀን','To date':'እስከ ቀን','Update Analysis':'ትንተናውን አድስ','This Month':'ይህ ወር','Print':'አትም','Sales Revenue':'የሽያጭ ገቢ','Gross Profit':'ጠቅላላ ትርፍ','Operating Expenses':'የሥራ ወጪዎች','Estimated Net Profit':'ግምታዊ የተጣራ ትርፍ',
    'Purchases':'ግዢዎች','Average Sale':'አማካይ ሽያጭ','Inventory Cost Value':'የክምችት የግዢ ዋጋ','Low Stock Items':'ዝቅተኛ ክምችት ያላቸው እቃዎች','Sales Trend':'የሽያጭ አዝማሚያ','Top Customers':'ከፍተኛ ደንበኞች','Top Suppliers':'ከፍተኛ አቅራቢዎች','Reorder Watchlist':'ድጋሚ ማዘዝ የሚያስፈልጋቸው እቃዎች',
    'Name':'ስም','Phone':'ስልክ','Address':'አድራሻ','Email':'ኢሜይል','Date':'ቀን','Status':'ሁኔታ','Actions':'ተግባሮች','Amount':'መጠን','Total':'ድምር','Notes':'ማስታወሻ','Save':'አስቀምጥ','Cancel':'ሰርዝ','Edit':'አስተካክል','Delete':'አጥፋ','View':'ተመልከት','Add New':'አዲስ ጨምር',
    'Language':'ቋንቋ','Help':'እገዛ','ON':'በርቷል','OFF':'ጠፍቷል'
  };
  Object.assign(amharic,{'IN':'የገባ','In':'የገባ','in':'የገባ','OUT':'የወጣ','Out':'የወጣ','out':'የወጣ','OK':'ጥሩ','Ok':'ጥሩ','ok':'ጥሩ'});
  Object.assign(amharic,{
    "A unique stock keeping unit or manufacturer part number used to identify this spare part.":"ይህን መለዋወጫ እቃ ለመለየት የሚያገለግል ልዩ የእቃ መለያ ወይም የአምራች ክፍል ቁጥር ያስገቡ።",
    "Enter the clear name of the spare part, for example: Toyota Corolla Oil Filter.":"የመለዋወጫውን ሙሉ ስም ያስገቡ፤ ለምሳሌ፦ Toyota Corolla Oil Filter።",
    "Optional barcode scanned from the product package.":"ከእቃው ማሸጊያ ላይ የተቃኘ ባርኮድ ካለ ያስገቡ።",
    "Group the part into a category such as Engine, Electrical, Body, Brake or Suspension.":"እቃውን እንደ ሞተር፣ ኤሌክትሪክ፣ አካል፣ ብሬክ ወይም ሰስፔንሽን ባሉ ምድቦች ውስጥ ይመድቡ።",
    "Manufacturer or brand of the spare part, for example Toyota, Bosch or SKF.":"የመለዋወጫውን አምራች ወይም ብራንድ ያስገቡ፤ ለምሳሌ Toyota፣ Bosch ወይም SKF።",
    "The unit used to count the item, such as pcs, set, litre, box or pair.":"እቃውን ለመቁጠር የሚጠቀሙበትን መለኪያ ይምረጡ፤ ለምሳሌ ቁራጭ፣ ስብስብ፣ ሊትር፣ ሳጥን ወይም ጥንድ።",
    "The cost paid to acquire one unit from the supplier. Use numbers only.":"ከአቅራቢው አንድ እቃ ለመግዛት የተከፈለውን ዋጋ ያስገቡ። ቁጥር ብቻ ይጠቀሙ።",
    "The normal retail selling price for one unit.":"የአንድ እቃ መደበኛ የችርቻሮ መሸጫ ዋጋ ያስገቡ።",
    "The discounted price used for bulk or wholesale customers.":"ለጅምላ ወይም ብዙ እቃ ለሚገዙ ደንበኞች የሚሰጠውን ቅናሽ ዋጋ ያስገቡ።",
    "When available stock reaches this level, the item is flagged as low stock.":"ያለው ክምችት ወደዚህ መጠን ሲደርስ እቃው እንደ ዝቅተኛ ክምችት ይጠቆማል።",
    "The minimum quantity you want to keep available in the warehouse.":"በማከማቻ ክፍሉ ውስጥ ሁልጊዜ እንዲኖር የሚፈልጉትን ዝቅተኛ ብዛት ያስገቡ።",
    "The maximum quantity you normally want to keep in stock.":"በክምችት ውስጥ በመደበኛነት ማቆየት የሚፈልጉትን ከፍተኛ ብዛት ያስገቡ።",
    "Additional details such as specifications, dimensions, material, cross-reference numbers or usage notes.":"እንደ መግለጫ፣ ልኬት፣ የተሠራበት ቁሳቁስ፣ ተመሳሳይ የእቃ ቁጥሮች ወይም የአጠቃቀም ማስታወሻ ያሉ ተጨማሪ መረጃዎችን ያስገቡ።",
    "Select the spare part affected by this transaction.":"በዚህ ግብይት የሚመለከተውን መለዋወጫ እቃ ይምረጡ።",
    "Choose STOCK IN when adding stock or STOCK OUT when issuing/selling stock.":"ክምችት ሲጨምሩ STOCK IN፣ እቃ ሲያወጡ ወይም ሲሸጡ STOCK OUT ይምረጡ።",
    "Enter the exact quantity being received, issued, transferred or counted.":"የሚቀበሉትን፣ የሚያወጡትን፣ የሚያዛውሩትን ወይም የቆጠሩትን ትክክለኛ ብዛት ያስገቡ።",
    "Document number, invoice number, supplier reference or reason for the movement.":"የሰነድ ቁጥር፣ የደረሰኝ ቁጥር፣ የአቅራቢ ማጣቀሻ ወይም የእቃ እንቅስቃሴውን ምክንያት ያስገቡ።",
    "Select the warehouse where the physical count will be performed.":"በአካል ቆጠራው የሚካሄድበትን ማከማቻ ክፍል ይምረጡ።",
    "The warehouse from which stock will be moved.":"እቃው የሚነሳበትን ማከማቻ ክፍል ይምረጡ።",
    "The warehouse receiving the transferred stock.":"የተዛወረውን እቃ የሚቀበለውን ማከማቻ ክፍል ይምረጡ።",
    "Select how the payment was made, such as Cash, Bank or Mobile Money.":"ክፍያው የተፈጸመበትን ዘዴ ይምረጡ፤ ለምሳሌ ጥሬ ገንዘብ፣ ባንክ ወይም ሞባይል ገንዘብ።",
    "Optional internal notes that provide context for this record.":"ለዚህ መዝገብ ተጨማሪ ማብራሪያ የሚሰጡ አማራጭ ማስታወሻዎችን ያስገቡ።",
    "The monetary value of the expense or payment.":"የወጪውን ወይም የክፍያውን የገንዘብ መጠን ያስገቡ።",
    "Classify the expense, for example Rent, Transport, Utilities or Salary.":"ወጪውን ይመድቡ፤ ለምሳሌ ኪራይ፣ ትራንስፖርት፣ የመገልገያ ክፍያዎች ወይም ደመወዝ።",
    "Vehicle manufacturer, for example Toyota, Isuzu or Hyundai.":"የመኪናውን አምራች ያስገቡ፤ ለምሳሌ Toyota፣ Isuzu ወይም Hyundai።",
    "Vehicle model, for example Corolla, D-Max or Tucson.":"የመኪናውን ሞዴል ያስገቡ፤ ለምሳሌ Corolla፣ D-Max ወይም Tucson።",
    "Manufacturing model year of the vehicle.":"የመኪናውን የተመረተበት ዓመት ያስገቡ።",
    "Engine size, code or fuel type used to identify compatibility.":"ተስማሚነትን ለመለየት የሞተሩን መጠን፣ ኮድ ወይም የነዳጅ ዓይነት ያስገቡ።",
    "Transmission type, for example Manual, Automatic or CVT.":"የማርሽ ዓይነቱን ያስገቡ፤ ለምሳሌ ማንዋል፣ አውቶማቲክ ወይም CVT።",
    "A short unique code for the warehouse.":"ለማከማቻ ክፍሉ አጭርና ልዩ ኮድ ያስገቡ።",
    "Physical address or location of the customer, supplier, warehouse or shop.":"የደንበኛውን፣ የአቅራቢውን፣ የማከማቻ ክፍሉን ወይም የሱቁን አካላዊ አድራሻ ያስገቡ።",
    "Tax identification number of the supplier or customer, if applicable.":"ካለ የአቅራቢውን ወይም የደንበኛውን የግብር ከፋይ መለያ ቁጥር ያስገቡ።",
    "Agreed payment conditions, for example Cash, 30 days or 50% deposit.":"የተስማሙበትን የክፍያ ሁኔታ ያስገቡ፤ ለምሳሌ በጥሬ ገንዘብ፣ በ30 ቀን ወይም 50% ቅድመ ክፍያ።",
    "A unique name used by the employee to sign in.":"ሰራተኛው ወደ ስርዓቱ ለመግባት የሚጠቀምበትን ልዩ የተጠቃሚ ስም ያስገቡ።",
    "A strong password used to protect the account.":"መለያውን ለመጠበቅ ጠንካራ የይለፍ ቃል ያስገቡ።",
    "Enter the replacement password for this user.":"ለዚህ ተጠቃሚ አዲስ የይለፍ ቃል ያስገቡ።",
    "Controls what the user is allowed to access and manage in the system.":"ተጠቃሚው በስርዓቱ ውስጥ ምን ማየትና ማስተዳደር እንደሚችል ይወስናል።",
    "Optional email address for communication and records.":"ለግንኙነትና ለመዝገብ የሚያገለግል አማራጭ የኢሜይል አድራሻ ያስገቡ።",
    "Telephone number used to contact the person or business.":"ግለሰቡን ወይም ድርጅቱን ለማግኘት የሚያገለግል ስልክ ቁጥር ያስገቡ።",
    "Type a keyword to filter the displayed records.":"የሚታዩትን መዝገቦች ለመፈለግ ቁልፍ ቃል ያስገቡ።",
    "Search by SKU, product name or barcode.":"በእቃ መለያ ቁጥር፣ በእቃ ስም ወይም በባርኮድ ይፈልጉ።",
    "Enter the quantity physically counted for this product. The system compares it with the recorded quantity.":"ለዚህ እቃ በአካል የቆጠሩትን ብዛት ያስገቡ። ስርዓቱ ከተመዘገበው ብዛት ጋር ያነጻጽራል።"
  });
  Object.assign(amharic,{'Recent monthly performance':'የቅርብ ወራት አፈጻጸም','Daily performance · Last 7 days':'የዕለታዊ አፈጻጸም · ያለፉት 7 ቀናት','Daily performance · Last 30 days':'የዕለታዊ አፈጻጸም · ያለፉት 30 ቀናት','Monthly performance · Last 6 months':'ወርሃዊ አፈጻጸም · ያለፉት 6 ወራት','Monthly performance · Last 12 months':'ወርሃዊ አፈጻጸም · ያለፉት 12 ወራት','Revenue':'ገቢ','Orders':'ትዕዛዞች','Total revenue':'ጠቅላላ ገቢ','Total orders':'ጠቅላላ ትዕዛዞች','Transactions':'ግብይቶች','Average sale':'አማካይ ሽያጭ','View transactions':'ግብይቶችን ይመልከቱ','Based on completed sales in the selected period.':'በተመረጠው ጊዜ ውስጥ በተጠናቀቁ ሽያጮች ላይ የተመሰረተ።','No sales recorded in this period.':'በዚህ ጊዜ ውስጥ ምንም ሽያጭ አልተመዘገበም።'});

  // User-approved contextual terminology for JILALU Spare Parts.
  Object.assign(amharic,{
    'Dashboard':'ዳሽቦርድ',
    'Products':'ምርቶች',
    'Inventory':'የዕቃ ክምችት',
    'Stock':'ክምችት',
    'Stock Units':'ክምችቶች',
    'Purchases':'ግዢዎች',
    'Suppliers':'አቅራቢዎች',
    'Customers':'ደንበኞች',
    'Stock Count':'የዕቃ ቆጠራ',
    'Expenses':'ወጪዎች',
    'Reports':'ሪፖርቶች',
    'Revenue':'ገቢ',
    'Profit':'ትርፍ',
    'Low':'ዝቅትኛ','Low Stock':'ዝቅተኛ ክምችት',
    'Low Stock Items':'ዝቅተኛ ክምችት ያላቸው እቃዎች',
    'Inventory Value':'የዕቃ ክምችት ዋጋ',
    'Inventory Cost Value':'የዕቃ ክምችት ዋጋ',
    'Vehicle Compatibility':'የተሽከርካሪ ተስማሚነት',
    'Warehouse':'መጋዘን',
    'Storage Room':'የዕቃ ማከማቻ',
    'Storage Rooms':'የዕቃ ማከማቻ',
    'Import':'ዳታ ማስገባት',
    'Export':'ዳታ ማውጣት',
    'Audit Logs':'የእንቅስቃሴ መዝገብ',
    'Backup & Restore':'ምትክ እና መመለሻ',
    'POS Sales':'ሽያጭ',
    'Sales':'ሽያጭ',
    'Sales Overview':'የሽያጭ አጠቃላይ እይታ',
    'Sales History':'የሽያጭ ታሪክ',
    'Sales Report':'የሽያጭ ሪፖርት',
    'Sales Revenue':'የሽያጭ ገቢ',
    'Total Sales':'ጠቅላላ ሽያጭ',
    'Total revenue':'ጠቅላላ ገቢ',
    'Total orders':'ጠቅላላ ትዕዛዞች',
    'Average Sale':'አማካይ የሽያጭ መጠን',
    'Average sale':'አማካይ የሽያጭ መጠን'
  });

  // Complete dashboard metric-card translations (keep each description fully Amharic).
  Object.assign(amharic,{
    "Today's":"የዛሬ",
    "Active spare parts · View products":"ንቁ የመለዋወጫ እቃዎች · ምርቶችን ይመልከቱ",
    "Across all warehouses · View inventory":"በሁሉም ማከማቻዎች ያለው ክምችት · ክምችቱን ይመልከቱ",
    "At purchase cost · View inventory":"በግዢ ዋጋ የተሰላ · ክምችቱን ይመልከቱ",
    "Needs attention · Review stock":"ትኩረት የሚሻ · ክምችቱን ይፈትሹ",
    "Revenue today · View sales":"የዛሬ ገቢ · ሽያጮችን ይመልከቱ",
    "Today's estimated profit · View reports":"የዛሬ ግምታዊ ትርፍ · ሪፖርቶችን ይመልከቱ",
    "Active spare parts":"ንቁ የመለዋወጫ እቃዎች",
    "Across all warehouses":"በሁሉም ማከማቻዎች",
    "At purchase cost":"በግዢ ዋጋ የተሰላ",
    "Needs attention":"ትኩረት የሚሻ",
    "Review stock":"ክምችቱን ይፈትሹ",
    "Revenue today":"የዛሬ ገቢ",
    "Today's estimated profit":"የዛሬ ግምታዊ ትርፍ",
    "View products":"ምርቶችን ይመልከቱ",
    "View inventory":"ክምችቱን ይመልከቱ",
    "View sales":"ሽያጮችን ይመልከቱ",
    "View reports":"ሪፖርቶችን ይመልከቱ",
    "products":"ምርቶች",
    "inventory":"ክምችት",
    "sales":"ሽያጭ",
    "reports":"ሪፖርቶች",
    "stock":"ክምችት"
  });
  // Full-phrase translations for dashboard actions, status and empty states.
  Object.assign(amharic,{
    "No sales recorded yet.":"እስካሁን ምንም ሽያጭ አልተመዘገበም።",
    "No sales recorded yet":"እስካሁን ምንም ሽያጭ አልተመዘገበም",
    "No sales yet":"እስካሁን ሽያጭ የለም",
    "Quick Actions":"ፈጣን ተግባራት",
    "Common daily tasks":"በየቀኑ የሚከናወኑ ተግባራት",
    "Receive Stock":"እቃ መቀበል",
    "Stock Movement":"የእቃ እንቅስቃሴ",
    "Create invoice":"ደረሰኝ መፍጠር",
    "Record purchase":"ግዢ መመዝገብ",
    "Add Part":"መለዋወጫ እቃ መጨመር",
    "New Sale":"አዲስ ሽያጭ",
    "Recent Stock Movements":"በቅርቡ የተደረገ የክምችት እንቅስቃሴ",
    "Latest stock activity":"የቅርብ ጊዜ የክምችት እንቅስቃሴ",
    "View all":"ሁሉንም ተመልከት",
    "Create product":"አዲስ ምርት ፍጠር",
    "Good day":"እንኳን ደህና መጡ",
    "Adjust quantities":"ብዛት ማስተካከል",
    "System Status":"የስርዓቱ ሁኔታ",
    "Your workspace":"የስራ ቦታዎ",
    "Monitor spare-parts inventory and sales performance.":"የመለዋወጫ እቃዎችን ክምችትና የሽያጭ አፈጻጸም ይከታተሉ።",
    "Monitor spare-parts inventory and sales performance":"የመለዋወጫ እቃዎችን ክምችትና የሽያጭ አፈጻጸም ይከታተሉ",
    "Deployment":"የስርዓት ማስተናገድ",
    "Database":"የመረጃ ቋት",
    "Currency":"ገንዘብ አይነት",
    "ETB":"ብር",
    "Access":"የመዳረሻ ፈቃድ"
  });
  // Contextual labels for the expanded business reports.
  Object.assign(amharic,{
    'From date':'ከቀን','To date':'እስከ ቀን','Report type':'የሪፖርት ዓይነት',
    'Apply filters':'ማጣሪያዎችን ተግብር','This month':'ይህ ወር','Export CSV':'ወደ CSV ፋይል አውጣ',
    'Print / Save PDF':'አትም / PDF አስቀምጥ','Report period':'የሪፖርት ጊዜ',
    'Business overview':'የንግድ አጠቃላይ ሪፖርት','Sales report':'የሽያጭ ሪፖርት',
    'Purchase report':'የግዢ ሪፖርት','Product performance':'የምርቶች አፈጻጸም',
    'Expense report':'የወጪ ሪፖርት','Current inventory':'የአሁኑ የዕቃ ክምችት',
    'Estimated Gross Profit':'ግምታዊ ጠቅላላ ትርፍ','Operating Expenses':'የሥራ ማስኬጃ ወጪዎች',
    'Estimated Net Result':'ግምታዊ የተጣራ ውጤት','Average Sale':'አማካይ የሽያጭ መጠን',
    'Current Stock Value':'የአሁኑ የክምችት ዋጋ','Low Stock Products':'ዝቅተኛ ክምችት ያላቸው ምርቶች',
    'Top-Selling Products':'በብዛት የተሸጡ ምርቶች','Units sold':'የተሸጡ ብዛት',
    'Sales value':'የሽያጭ ዋጋ','Gross profit':'ጠቅላላ ትርፍ',
    'Stock Reorder Watchlist':'ዳግም ማዘዝ የሚያስፈልጋቸው እቃዎች',
    'Available':'ያለ ክምችት','Reorder at':'ዳግም የማዘዣ ደረጃ',
    'Sales Transactions':'የሽያጭ ግብይቶች','Invoice':'ደረሰኝ','Customer':'ደንበኛ',
    'Payment method':'የክፍያ ዘዴ','Payment status':'የክፍያ ሁኔታ',
    'Purchase Records':'የግዢ መዝገቦች','Purchase no.':'የግዢ ቁጥር',
    'Expenses by Category':'ወጪዎች በምድብ','Category':'ምድብ','Entries':'መዝገቦች',
    'Total expense':'ጠቅላላ ወጪ','Current Inventory Valuation':'የአሁኑ የክምችት ዋጋ ግምት',
    'Unit cost':'የአንድ እቃ የግዢ ዋጋ','Stock value':'የክምችት ዋጋ',
    'How to read these figures':'እነዚህን ቁጥሮች እንዴት መረዳት ይቻላል',
    'No sales recorded in this period.':'በተመረጠው ጊዜ ምንም ሽያጭ አልተመዘገበም።',
    'No purchases recorded in this period.':'በተመረጠው ጊዜ ምንም ግዢ አልተመዘገበም።',
    'No expenses recorded in this period.':'በተመረጠው ጊዜ ምንም ወጪ አልተመዘገበም።'
  });
  Object.assign(amharic,{'Open ክምችት':'የዕቃ ክምችት ክፈት','Gregorian Calendar':'የጎርጎርዮሳዊ ቀን አቆጣጠር','Ethiopian Calendar':'የኢትዮጵያ ቀን አቆጣጠር','Hijri Calendar':'የሂጅራ ቀን አቆጣጠር','STANDARD DATE':'መደበኛ ቀን','ETHIOPIAN DATE':'የኢትዮጵያ ቀን','ISLAMIC DATE':'የሂጅራ ቀን','International calendar':'ዓለም አቀፍ የቀን አቆጣጠር','Islamic lunar calendar':'የእስልምና የጨረቃ ቀን አቆጣጠር'});
  var english={};Object.keys(amharic).forEach(function(k){english[amharic[k]]=k;});
  function translateValue(value,toAm){
    if(!value)return value;
    var dict=toAm?amharic:english, result=value;
    Object.keys(dict).sort(function(a,b){return b.length-a.length;}).forEach(function(key){
      if(!key)return;
      var pos=0;
      while((pos=result.indexOf(key,pos))!==-1){
        var before=pos>0?result.charAt(pos-1):'';
        var after=result.charAt(pos+key.length);
        var word=/[A-Za-z0-9]/;
        if((!before||!word.test(before))&&(!after||!word.test(after))){
          result=result.slice(0,pos)+dict[key]+result.slice(pos+key.length);
          pos+=dict[key].length;
        }else{pos+=key.length;}
      }
    });
    return result;
  }
  function translatePage(){
    var toAm=lang==='am';
    var walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,{acceptNode:function(n){var p=n.parentElement;if(!p||/^(SCRIPT|STYLE|NOSCRIPT|TEXTAREA|INPUT)$/i.test(p.tagName)||p.closest('[contenteditable="true"],[data-no-translate]'))return NodeFilter.FILTER_REJECT;return NodeFilter.FILTER_ACCEPT;}});
    var nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
    nodes.forEach(function(n){var next=translateValue(n.nodeValue,toAm);if(next!==n.nodeValue)n.nodeValue=next;});
    document.querySelectorAll('input[placeholder],textarea[placeholder],[title],button[value],input[type=button][value],input[type=submit][value]').forEach(function(el){if(el.closest('[data-no-translate]'))return;['placeholder','title','value'].forEach(function(a){var v=el.getAttribute(a);if(v){var next=translateValue(v,toAm);if(next!==v)el.setAttribute(a,next);}});});
    var title=document.querySelector('.shophead small');if(title&&toAm&&title.textContent.trim().toLowerCase()==='admin')title.textContent='አስተዳዳሪ';else if(title&&!toAm&&title.textContent.trim()==='አስተዳዳሪ')title.textContent='admin';
  }
  var translateObserver=new MutationObserver(function(){if(!window.__jjTranslating){window.__jjTranslating=true;translatePage();window.__jjTranslating=false;}});
  function watchTranslations(){translateObserver.observe(document.body,{childList:true,subtree:true,characterData:true});}

  /* Interactive dashboard sales overview */
  function initSalesOverview(){
    var root=document.getElementById('salesOverview');if(!root)return;
    var data={};try{data=JSON.parse(root.getAttribute('data-series')||'{}')}catch(e){return;}
    var period='6m',mode='revenue',chart=root.querySelector('#salesChart');
    var totalEl=root.querySelector('#salesTotalValue'),ordersEl=root.querySelector('#salesOrderCount'),avgEl=root.querySelector('#salesAverage');
    var fmtMoney=function(n){return new Intl.NumberFormat(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}).format(n)+(lang==='am'?' ብር':' ETB');};
    function render(){
      var rows=data[period]||[],sum=0,count=0;
      rows.forEach(function(r){sum+=mode==='revenue'?Number(r.revenue):Number(r.orders);count+=Number(r.orders);});
      var revenue=rows.reduce(function(a,r){return a+Number(r.revenue)},0);
      var max=Math.max(1,...rows.map(function(r){return mode==='revenue'?Number(r.revenue):Number(r.orders)}));
      totalEl.textContent=mode==='revenue'?fmtMoney(sum):new Intl.NumberFormat().format(sum);
      root.querySelector('#salesTotalLabel').textContent=mode==='revenue'?'Total revenue':'Total orders';
      ordersEl.textContent=new Intl.NumberFormat().format(count);
      avgEl.textContent=count?fmtMoney(revenue/count):fmtMoney(0);
      root.querySelector('#salesChartSubtitle').textContent=({ '7d':'Daily performance · Last 7 days','30d':'Daily performance · Last 30 days','6m':'Monthly performance · Last 6 months','12m':'Monthly performance · Last 12 months'})[period];
      chart.innerHTML='';
      if(!rows.length){chart.innerHTML='<div class="empty-chart">No sales recorded in this period.</div>';return;}
      rows.forEach(function(r){
        var value=mode==='revenue'?Number(r.revenue):Number(r.orders),col=document.createElement('div');col.className='sales-bar-col';
        var label=document.createElement('div');label.className='sales-bar-tooltip';label.textContent=mode==='revenue'?fmtMoney(value):value+' orders';
        var bar=document.createElement('div');bar.className='sales-bar';bar.style.height=Math.max(5,Math.round(value/max*128))+'px';bar.setAttribute('aria-label',r.label+': '+label.textContent);
        var x=document.createElement('small');x.textContent=r.label;
        col.appendChild(label);col.appendChild(bar);col.appendChild(x);chart.appendChild(col);
      });
    }
    root.querySelectorAll('[data-period]').forEach(function(b){b.addEventListener('click',function(){period=b.dataset.period;root.querySelectorAll('[data-period]').forEach(function(x){x.classList.toggle('active',x===b)});render();});});
    root.querySelectorAll('[data-mode]').forEach(function(b){b.addEventListener('click',function(){mode=b.dataset.mode;root.querySelectorAll('[data-mode]').forEach(function(x){x.classList.toggle('active',x===b)});render();});});
    render();
  }
  initSalesOverview();
  bindPreferenceToggles();applyPrefs();watchTranslations();
})();
