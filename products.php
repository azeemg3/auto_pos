<?php
require_once 'inc.func.php';
$cm->get_header("");

$pdb = $cm->db();
$pdb->set_charset('utf8mb4');
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

$brandOpts = $catOpts = $vendorOpts = '';
$r = $pdb->query("SELECT brand_id, brand_name FROM brands ORDER BY brand_name");
while ($b = $r->fetch_assoc()) $brandOpts .= '<option value="' . (int) $b['brand_id'] . '">' . $e($b['brand_name']) . '</option>';
$r = $pdb->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
while ($c = $r->fetch_assoc()) $catOpts .= '<option value="' . (int) $c['category_id'] . '">' . $e($c['category_name']) . '</option>';
$r = $pdb->query("SELECT trans_acc_id, trans_acc_name FROM trans_acc WHERE trans_acc_type = 'Vendor' ORDER BY trans_acc_name");
while ($v = $r->fetch_assoc()) $vendorOpts .= '<option value="' . (int) $v['trans_acc_id'] . '">' . $e($v['trans_acc_name']) . '</option>';
$units = ['pcs' => 'Pieces', 'set' => 'Set', 'pair' => 'Pair', 'box' => 'Box', 'litre' => 'Litre', 'kg' => 'Kg', 'metre' => 'Metre'];
?>
<script>document.title = 'Products';</script>
<style>
  .pm { --ink:#0f172a; --ink2:#475569; --mute:#94a3b8; --line:#e2e8f0; --bg:#f1f5f9; --card:#fff;
        --pri:#2563eb; --pri-50:#eff6ff; --ok:#16a34a; --ok-50:#f0fdf4; --warn:#d97706; --warn-50:#fffbeb;
        --bad:#dc2626; --bad-50:#fef2f2; --r:10px; color:var(--ink); font-size:13px; }
  .content-wrapper.pm { background:var(--bg); }
  .pm-page { padding:22px 24px 40px; }
  .pm-head { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px; }
  .pm-crumb { font-size:12px; color:var(--mute); margin-bottom:4px; }
  .pm-crumb a { color:var(--ink2); }
  .pm-head h1 { margin:0; font-size:24px; font-weight:700; letter-spacing:-.01em; }
  .pm-head p { margin:4px 0 0; color:var(--ink2); }
  .pm-actions { display:flex; gap:8px; }
  .pm-btn { display:inline-flex; align-items:center; gap:7px; height:36px; padding:0 14px; border-radius:8px; border:1px solid var(--line);
            background:#fff; color:var(--ink); font-weight:600; font-size:13px; cursor:pointer; transition:.15s; }
  .pm-btn:hover { background:#f8fafc; border-color:#cbd5e1; }
  .pm-btn.pri { background:var(--pri); border-color:var(--pri); color:#fff; }
  .pm-btn.pri:hover { background:#1d4ed8; }
  .pm-btn:disabled { opacity:.6; cursor:not-allowed; }
  .pm-btn kbd { background:rgba(255,255,255,.2); box-shadow:none; font-size:10px; padding:1px 5px; }

  .pm-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
  .pm-stat { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:16px; display:flex; gap:14px; align-items:center; }
  .pm-stat.click { cursor:pointer; transition:.15s; } .pm-stat.click:hover { border-color:#cbd5e1; box-shadow:0 4px 12px rgba(15,23,42,.06); }
  .pm-stat.on { border-color:var(--pri); box-shadow:0 0 0 3px var(--pri-50); }
  .pm-ico { width:42px; height:42px; border-radius:10px; display:grid; place-items:center; font-size:18px; flex:none; }
  .pm-stat .lbl { color:var(--ink2); font-size:12px; font-weight:600; }
  .pm-stat .val { font-size:22px; font-weight:700; line-height:1.2; }
  .pm-stat .sub { color:var(--mute); font-size:11.5px; }

  .pm-card { background:var(--card); border:1px solid var(--line); border-radius:var(--r); overflow:hidden; }
  .pm-toolbar { display:flex; gap:8px; padding:14px; border-bottom:1px solid var(--line); flex-wrap:wrap; align-items:center; }
  .pm-search { position:relative; flex:1 1 280px; }
  .pm-search i { position:absolute; left:11px; top:11px; color:var(--mute); }
  .pm-search input { padding-left:32px !important; }
  .pm-in, .pm select, .pm textarea { height:36px; border:1px solid var(--line); border-radius:8px; padding:0 10px; background:#fff;
           font-size:13px; color:var(--ink); width:100%; outline:none; transition:.15s; box-shadow:none; }
  .pm textarea { height:auto; padding:8px 10px; resize:vertical; }
  .pm-in:focus, .pm select:focus, .pm textarea:focus { border-color:var(--pri); box-shadow:0 0 0 3px var(--pri-50); }
  .pm-toolbar select { width:auto; min-width:130px; }
  .pm-link { background:none; border:0; color:var(--pri); font-weight:600; cursor:pointer; padding:0 6px; }

  .pm-table { width:100%; border-collapse:separate; border-spacing:0; }
  .pm-table th { background:#f8fafc; color:var(--ink2); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em;
                 padding:10px 14px; border-bottom:1px solid var(--line); white-space:nowrap; text-align:left; }
  .pm-table td { padding:11px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
  .pm-table tbody tr:hover td { background:#fafcff; }
  .pm-table .num { text-align:right; font-variant-numeric:tabular-nums; }
  .pm-prod { display:flex; gap:11px; align-items:center; min-width:240px; }
  .pm-thumb { width:40px; height:40px; border-radius:8px; background:#f1f5f9; border:1px solid var(--line); flex:none;
              display:grid; place-items:center; color:var(--mute); overflow:hidden; }
  .pm-thumb img { width:100%; height:100%; object-fit:cover; }
  .pm-name { font-weight:600; color:var(--ink); cursor:pointer; }
  .pm-name:hover { color:var(--pri); }
  .pm-ur { font-size:13px; color:var(--ink2); direction:rtl; text-align:left; unicode-bidi:plaintext; }
  .pm-sku { font-family:Consolas,monospace; font-size:11px; color:var(--mute); }
  .pm-tag { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600; background:#f1f5f9; color:var(--ink2); margin:1px 0; }
  .pm-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
  .pm-badge:before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
  .b-ok { background:var(--ok-50); color:var(--ok); } .b-warn { background:var(--warn-50); color:var(--warn); } .b-bad { background:var(--bad-50); color:var(--bad); }
  .pm-qty { font-weight:700; } .pm-qty small { color:var(--mute); font-weight:500; }
  .pm-margin { font-size:11px; font-weight:700; }
  .pm-muted { color:var(--mute); }
  .pm-switch { position:relative; width:34px; height:20px; border-radius:999px; background:#cbd5e1; border:0; cursor:pointer; transition:.2s; padding:0; }
  .pm-switch:after { content:''; position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:50%; background:#fff; transition:.2s; box-shadow:0 1px 2px rgba(0,0,0,.2); }
  .pm-switch.on { background:var(--ok); } .pm-switch.on:after { left:16px; }
  .pm-iconbtn { width:30px; height:30px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink2); cursor:pointer; }
  .pm-iconbtn:hover { color:var(--pri); border-color:var(--pri); }
  .pm-empty { text-align:center; padding:56px 20px; color:var(--ink2); }
  .pm-empty i { font-size:34px; color:#cbd5e1; display:block; margin-bottom:10px; }
  .pm-skel td div { height:12px; border-radius:6px; background:linear-gradient(90deg,#f1f5f9,#e2e8f0,#f1f5f9); background-size:200% 100%; animation:pmsk 1.2s infinite; }
  @keyframes pmsk { to { background-position:-200% 0; } }
  .pm-foot { display:flex; justify-content:space-between; align-items:center; padding:12px 14px; gap:10px; flex-wrap:wrap; color:var(--ink2); }
  .pm-foot select { width:auto; height:30px; }
  .pm-pages { display:flex; gap:4px; }
  .pm-pages button { min-width:30px; height:30px; border-radius:7px; border:1px solid var(--line); background:#fff; font-weight:600; color:var(--ink2); cursor:pointer; }
  .pm-pages button.on { background:var(--pri); border-color:var(--pri); color:#fff; }
  .pm-pages button:disabled { opacity:.45; cursor:default; }

  /* Drawer */
  .pm-overlay { position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:1040; opacity:0; visibility:hidden; transition:.2s; }
  .pm-drawer { position:fixed; top:0; right:0; bottom:0; width:640px; max-width:100%; background:#fff; z-index:1050; transform:translateX(100%);
               transition:transform .25s ease; display:flex; flex-direction:column; box-shadow:-10px 0 30px rgba(15,23,42,.15); }
  .pm-open .pm-overlay { opacity:1; visibility:visible; } .pm-open .pm-drawer { transform:none; }
  .pm-dh { padding:18px 22px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; }
  .pm-dh h3 { margin:0; font-size:17px; font-weight:700; } .pm-dh p { margin:2px 0 0; color:var(--mute); font-size:12px; }
  .pm-db { flex:1; overflow-y:auto; padding:6px 22px 22px; }
  .pm-df { padding:14px 22px; border-top:1px solid var(--line); display:flex; justify-content:flex-end; gap:8px; background:#f8fafc; }
  .pm-sec { padding:16px 0; border-bottom:1px dashed var(--line); } .pm-sec:last-child { border-bottom:0; }
  .pm-sec h4 { margin:0 0 12px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--ink2); display:flex; align-items:center; gap:8px; }
  .pm-sec h4 i { color:var(--pri); }
  .pm-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:12px 14px; } .pm-grid.g3 { grid-template-columns:repeat(3,1fr); }
  .pm-f { display:flex; flex-direction:column; gap:5px; } .pm-f.full { grid-column:1/-1; }
  .pm-f label { font-size:12px; font-weight:600; color:var(--ink2); margin:0; }
  .pm-f label .req { color:var(--bad); }
  .pm-f .hint { font-size:11px; color:var(--mute); }
  .pm-f.err .pm-in { border-color:var(--bad); box-shadow:0 0 0 3px var(--bad-50); }
  .pm-addon { position:relative; } .pm-addon span { position:absolute; left:10px; top:9px; color:var(--mute); font-size:12px; font-weight:600; }
  .pm-addon input { padding-left:30px; } .pm-addon.r input { padding-left:10px; padding-right:28px; } .pm-addon.r span { left:auto; right:10px; }
  .pm-rtl { direction:rtl; font-size:15px !important; }
  .pm-calc { margin-top:12px; display:flex; gap:10px; }
  .pm-calc div { flex:1; background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:8px 12px; }
  .pm-calc small { display:block; color:var(--mute); font-size:11px; font-weight:600; } .pm-calc b { font-size:15px; }
  .pm-img { display:flex; gap:14px; align-items:center; }
  .pm-img .pv { width:84px; height:84px; border-radius:10px; border:1px dashed #cbd5e1; background:#f8fafc; display:grid; place-items:center; color:var(--mute); overflow:hidden; font-size:22px; }
  .pm-img .pv img { width:100%; height:100%; object-fit:cover; }
  .pm-adv { cursor:pointer; user-select:none; } .pm-adv .fa-chevron-down { margin-left:auto; transition:.2s; }
  .pm-adv.collapsed .fa-chevron-down { transform:rotate(-90deg); }
  .pm-toast { position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(30px); background:var(--ink); color:#fff; padding:10px 16px;
              border-radius:8px; font-weight:600; z-index:1100; opacity:0; transition:.25s; pointer-events:none; }
  .pm-toast.show { opacity:1; transform:translateX(-50%); } .pm-toast.bad { background:var(--bad); }
  @media (max-width:1100px) { .pm-stats { grid-template-columns:repeat(2,1fr); } .pm-hide-md { display:none; } }
  @media (max-width:640px)  { .pm-stats { grid-template-columns:1fr; } .pm-grid, .pm-grid.g3 { grid-template-columns:1fr; } .pm-page { padding:14px; } }
</style>

<div class="content-wrapper pm" id="pm">
 <div class="pm-page">

  <div class="pm-head">
    <div>
      <div class="pm-crumb"><a href="index"><i class="fa fa-home"></i> Home</a> &nbsp;/&nbsp; Inventory &nbsp;/&nbsp; Products</div>
      <h1>Products</h1>
      <p>Manage your parts catalogue, pricing and stock levels.</p>
    </div>
    <div class="pm-actions">
      <button class="pm-btn" id="pmExport"><i class="fa fa-download"></i> Export CSV</button>
      <button class="pm-btn pri" id="pmAdd"><i class="fa fa-plus"></i> Add Product <kbd>N</kbd></button>
    </div>
  </div>

  <div class="pm-stats">
    <div class="pm-stat">
      <div class="pm-ico" style="background:#eff6ff;color:#2563eb"><i class="fa fa-cubes"></i></div>
      <div><div class="lbl">Total Products</div><div class="val" id="stTotal">—</div><div class="sub" id="stActive">&nbsp;</div></div>
    </div>
    <div class="pm-stat">
      <div class="pm-ico" style="background:#f0fdf4;color:#16a34a"><i class="fa fa-money"></i></div>
      <div><div class="lbl">Stock Value (at cost)</div><div class="val" id="stValue">—</div><div class="sub">Qty in hand × purchase price</div></div>
    </div>
    <div class="pm-stat click" data-stock="low">
      <div class="pm-ico" style="background:#fffbeb;color:#d97706"><i class="fa fa-exclamation-triangle"></i></div>
      <div><div class="lbl">Low Stock</div><div class="val" id="stLow">—</div><div class="sub">At or below reorder level</div></div>
    </div>
    <div class="pm-stat click" data-stock="out">
      <div class="pm-ico" style="background:#fef2f2;color:#dc2626"><i class="fa fa-ban"></i></div>
      <div><div class="lbl">Out of Stock</div><div class="val" id="stOut">—</div><div class="sub">Zero or negative qty</div></div>
    </div>
  </div>

  <div class="pm-card">
    <form class="pm-toolbar" id="pmFilters" onsubmit="return false">
      <div class="pm-search"><i class="fa fa-search"></i>
        <input class="pm-in" name="q" id="pmQ" autocomplete="off" placeholder="Search name, Urdu name, SKU, barcode, OEM # or vehicle…  ( / )">
      </div>
      <select name="brand_id"><option value="">All brands</option><?= $brandOpts ?></select>
      <select name="category_id"><option value="">All categories</option><?= $catOpts ?></select>
      <select name="stock" id="pmStock">
        <option value="">Any stock</option><option value="in">In stock</option><option value="low">Low stock</option><option value="out">Out of stock</option>
      </select>
      <select name="status"><option value="">Any status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
      <select name="sort">
        <option value="newest">Newest first</option><option value="name">Name A–Z</option>
        <option value="stock_asc">Stock: low → high</option><option value="stock_desc">Stock: high → low</option><option value="price_desc">Sale price: high → low</option>
      </select>
      <button type="button" class="pm-link" id="pmReset">Reset</button>
    </form>

    <div class="table-responsive">
      <table class="pm-table">
        <thead><tr>
          <th>Product</th><th>Brand / Category</th><th class="pm-hide-md">Fits</th>
          <th class="num">Cost</th><th class="num">Sale</th><th>Stock</th><th class="pm-hide-md">Rack</th><th>Active</th><th></th>
        </tr></thead>
        <tbody id="pmRows"></tbody>
      </table>
    </div>

    <div class="pm-foot">
      <div><span id="pmRange">—</span> &nbsp;·&nbsp; Rows
        <select id="pmPer"><option>20</option><option>50</option><option>100</option></select>
      </div>
      <div class="pm-pages" id="pmPages"></div>
    </div>
  </div>
 </div>

 <!-- ================= Drawer: Add / Edit ================= -->
 <div class="pm-overlay" id="pmOverlay"></div>
 <aside class="pm-drawer" id="pmDrawer" aria-hidden="true">
  <form id="pmForm" enctype="multipart/form-data" onsubmit="return false" style="display:contents">
   <input type="hidden" name="action" value="save">
   <input type="hidden" name="product_id" value="0">
   <input type="hidden" name="remove_image" value="">
   <div class="pm-dh">
     <div><h3 id="pmTitle">Add Product</h3><p id="pmSubtitle">Fields marked * are required</p></div>
     <button type="button" class="pm-iconbtn" data-close><i class="fa fa-times"></i></button>
   </div>

   <div class="pm-db">
    <div class="pm-sec">
      <h4><i class="fa fa-tag"></i> Basic information</h4>
      <div class="pm-grid">
        <div class="pm-f full"><label>Product name <span class="req">*</span></label>
          <input class="pm-in" name="product_name" maxlength="255" placeholder="e.g. Meter Cable CD-70"></div>
        <div class="pm-f full"><label>Urdu name</label>
          <input class="pm-in pm-rtl" name="product_name_ur" maxlength="255" dir="rtl" placeholder="میٹر کیبل"></div>
        <div class="pm-f"><label>SKU / Part #</label><input class="pm-in" name="sku" maxlength="50" placeholder="e.g. MC-CD70-01"></div>
        <div class="pm-f"><label>Barcode</label><input class="pm-in" name="barcode" maxlength="64" placeholder="Scan or type"></div>
        <div class="pm-f"><label>Brand</label><select name="brand_id"><option value="0">— Select —</option><?= $brandOpts ?></select></div>
        <div class="pm-f"><label>Category <button type="button" class="pm-link" id="pmNewCat" style="font-size:11px">+ New</button></label>
          <select name="category_id" id="pmCat"><option value="0">— Select —</option><?= $catOpts ?></select></div>
      </div>
    </div>

    <div class="pm-sec">
      <h4><i class="fa fa-money"></i> Pricing</h4>
      <div class="pm-grid g3">
        <div class="pm-f"><label>Purchase (cost)</label><div class="pm-addon"><span>Rs</span><input class="pm-in" name="purchase_price" inputmode="decimal" placeholder="0.00"></div></div>
        <div class="pm-f"><label>Retail sale price</label><div class="pm-addon"><span>Rs</span><input class="pm-in" name="sale_price" inputmode="decimal" placeholder="0.00"></div></div>
        <div class="pm-f"><label>Wholesale price</label><div class="pm-addon"><span>Rs</span><input class="pm-in" name="wholesale_price" inputmode="decimal" placeholder="0.00"></div></div>
        <div class="pm-f"><label>Min. sale price</label><div class="pm-addon"><span>Rs</span><input class="pm-in" name="min_sale_price" inputmode="decimal" placeholder="0.00"></div>
          <span class="hint">Floor price at the counter</span></div>
        <div class="pm-f"><label>Tax</label><div class="pm-addon r"><input class="pm-in" name="tax_percent" inputmode="decimal" placeholder="0"><span>%</span></div></div>
        <div class="pm-f"><label>Default discount</label><div class="pm-addon r"><input class="pm-in" name="discount_percent" inputmode="decimal" placeholder="0"><span>%</span></div></div>
      </div>
      <div class="pm-calc">
        <div><small>Margin (retail)</small><b id="pmMargin">—</b></div>
        <div><small>Profit / unit</small><b id="pmProfit">—</b></div>
        <div><small>Markup</small><b id="pmMarkup">—</b></div>
      </div>
    </div>

    <div class="pm-sec">
      <h4><i class="fa fa-archive"></i> Inventory</h4>
      <div class="pm-grid g3">
        <div class="pm-f"><label>Unit</label><select name="unit">
          <?php foreach ($units as $k => $v) echo '<option value="' . $k . '">' . $v . '</option>'; ?></select></div>
        <div class="pm-f"><label>Reorder level</label><input class="pm-in" name="reorder_level" inputmode="numeric" placeholder="0">
          <span class="hint">Alert when stock falls to this</span></div>
        <div class="pm-f"><label>Rack / Shelf</label><input class="pm-in" name="rack_location" maxlength="50" placeholder="e.g. R3-S2"></div>
        <div class="pm-f"><label>Batch number</label><input class="pm-in" name="batch" maxlength="20" placeholder="e.g. B-2026-11"></div>
        <div class="pm-f"><label>Expiry date</label><input class="pm-in" type="date" name="exp_date">
          <span class="hint">Leave blank if it doesn't expire</span></div>
      </div>
      <div class="pm-calc" id="pmStockBox" style="display:none">
        <div><small>Current stock</small><b id="pmStockNow">—</b></div>
        <div><small>Stock value (cost)</small><b id="pmStockVal">—</b></div>
      </div>
    </div>

    <div class="pm-sec">
      <h4><i class="fa fa-motorcycle"></i> Compatibility &amp; supplier</h4>
      <div class="pm-grid">
        <div class="pm-f full"><label>Fits vehicles / models</label>
          <input class="pm-in" name="vehicle_model" maxlength="255" placeholder="e.g. CD-70, CG-125, Yamaha YBR"><span class="hint">Comma separated, searchable</span></div>
        <div class="pm-f"><label>OEM / Genuine part #</label><input class="pm-in" name="oem_number" maxlength="100"></div>
        <div class="pm-f"><label>Default supplier</label><select name="supplier_id"><option value="0">— Select vendor —</option><?= $vendorOpts ?></select></div>
      </div>
    </div>

    <div class="pm-sec">
      <h4><i class="fa fa-image"></i> Image &amp; notes</h4>
      <div class="pm-img">
        <div class="pv" id="pmPv"><i class="fa fa-camera"></i></div>
        <div>
          <input type="file" name="image" id="pmImg" accept="image/jpeg,image/png,image/webp" style="display:none">
          <button type="button" class="pm-btn" onclick="$('#pmImg').click()"><i class="fa fa-upload"></i> Upload</button>
          <button type="button" class="pm-link" id="pmImgRm">Remove</button>
          <div class="pm-muted" style="font-size:11px;margin-top:6px">JPG, PNG or WEBP · max 2 MB</div>
        </div>
      </div>
      <div class="pm-f" style="margin-top:12px"><label>Description / notes</label><textarea name="description" rows="3" placeholder="Specs, size, colour, notes for staff…"></textarea></div>
    </div>

    <div class="pm-sec">
      <h4 class="pm-adv collapsed" id="pmAdvT"><i class="fa fa-sliders"></i> Advanced <i class="fa fa-chevron-down"></i></h4>
      <div class="pm-grid g3" id="pmAdv" style="display:none">
        <div class="pm-f"><label>Warranty (days)</label><input class="pm-in" name="warranty_days" inputmode="numeric" placeholder="0"></div>
        <div class="pm-f"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      </div>
    </div>
   </div>

   <div class="pm-df">
     <button type="button" class="pm-btn" data-close>Cancel</button>
     <button type="button" class="pm-btn" id="pmSaveNew">Save &amp; add another</button>
     <button type="button" class="pm-btn pri" id="pmSave"><i class="fa fa-check"></i> Save product</button>
   </div>
  </form>
 </aside>
 <div class="pm-toast" id="pmToast"></div>
</div>

<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var API = 'ajax_call/product_action', state = { page: 1, per: 20 }, timer, xhr;
  var $rows = $('#pmRows'), $form = $('#pmForm'), lastRows = [];

  function esc(s) { return s == null ? '' : String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function money(n) { n = parseFloat(n) || 0; return 'Rs ' + n.toLocaleString('en-PK', { maximumFractionDigits: 2 }); }
  function short(n) { n = parseFloat(n) || 0; return n >= 1e7 ? 'Rs ' + (n / 1e7).toFixed(2) + ' Cr' : n >= 1e5 ? 'Rs ' + (n / 1e5).toFixed(2) + ' Lac' : money(n); }
  function toast(msg, bad) { $('#pmToast').text(msg).toggleClass('bad', !!bad).addClass('show'); clearTimeout(toast.t); toast.t = setTimeout(function () { $('#pmToast').removeClass('show'); }, 2600); }
  function fail(x) { var j = x.responseJSON || {}; if (x.status === 401) { location.href = 'login'; return; } toast(j.msg || 'Something went wrong', true); return j; }

  /* ---------- stats ---------- */
  function loadStats() {
    $.post(API, { action: 'stats' }).done(function (r) {
      var s = r.stats;
      $('#stTotal').text((+s.total).toLocaleString());
      $('#stActive').text((+s.active).toLocaleString() + ' active · ' + (s.total - s.active) + ' inactive');
      $('#stValue').text(short(s.stock_value));
      $('#stLow').text((+s.low_stock).toLocaleString());
      $('#stOut').text((+s.out_of_stock).toLocaleString());
    });
  }

  /* ---------- list ---------- */
  function stockBadge(r) {
    var q = +r.stock, lvl = +r.reorder_level;
    if (q <= 0) return '<span class="pm-badge b-bad">Out</span>';
    if (lvl > 0 && q <= lvl) return '<span class="pm-badge b-warn">Low</span>';
    return '<span class="pm-badge b-ok">In stock</span>';
  }
  function batchExp(r) {
    var out = [];
    if (r.batch) out.push('Batch ' + esc(r.batch));
    if (r.exp_date) {
      var d = Math.floor((new Date(r.exp_date + 'T00:00:00') - new Date(new Date().toDateString())) / 864e5), c = '';
      if (!isNaN(d)) c = d < 0 ? '#dc2626' : (d <= 30 ? '#d97706' : '');
      out.push('<span' + (c ? ' style="color:' + c + ';font-weight:600"' : '') + '>' + (d < 0 ? 'Expired ' : 'Exp ') + esc(r.exp_date) + '</span>');
    }
    return out.length ? '<div class="pm-sku">' + out.join(' · ') + '</div>' : '';
  }
  function row(r) {
    var cost = +r.purchase_price, sale = +r.sale_price, m = sale > 0 ? ((sale - cost) / sale * 100) : null;
    var fits = (r.vehicle_model || '').split(',').filter(Boolean).slice(0, 2).map(function (v) { return '<span class="pm-tag">' + esc(v.trim()) + '</span>'; }).join(' ');
    return '<tr data-id="' + r.product_id + '">' +
      '<td><div class="pm-prod"><div class="pm-thumb">' + (r.image ? '<img src="' + esc(r.image) + '" alt="">' : '<i class="fa fa-cog"></i>') + '</div><div>' +
        '<div class="pm-name" data-edit>' + esc(r.product_name) + '</div>' +
        (r.product_name_ur ? '<div class="pm-ur">' + esc(r.product_name_ur) + '</div>' : '') +
        '<div class="pm-sku">' + (r.sku ? esc(r.sku) : '#' + r.product_id) + (r.barcode ? ' · ' + esc(r.barcode) : '') + '</div>' + batchExp(r) + '</div></div></td>' +
      '<td>' + (r.brand_name ? '<div>' + esc(r.brand_name) + '</div>' : '<span class="pm-muted">No brand</span>') +
        (r.category_name ? '<span class="pm-tag">' + esc(r.category_name) + '</span>' : '') + '</td>' +
      '<td class="pm-hide-md">' + (fits || '<span class="pm-muted">—</span>') + '</td>' +
      '<td class="num">' + money(cost) + '</td>' +
      '<td class="num">' + (sale > 0 ? money(sale) + '<div class="pm-margin" style="color:' + (m < 0 ? '#dc2626' : '#16a34a') + '">' + m.toFixed(1) + '% margin</div>' : '<span class="pm-muted">Not set</span>') + '</td>' +
      '<td><div class="pm-qty">' + (+r.stock).toLocaleString() + ' <small>' + esc(r.unit) + '</small></div>' + stockBadge(r) + '</td>' +
      '<td class="pm-hide-md">' + (r.rack_location ? '<span class="pm-tag"><i class="fa fa-map-marker"></i> ' + esc(r.rack_location) + '</span>' : '<span class="pm-muted">—</span>') + '</td>' +
      '<td><button class="pm-switch' + (r.status === 'active' ? ' on' : '') + '" data-toggle-status title="Toggle active"></button></td>' +
      '<td><button class="pm-iconbtn" data-edit title="Edit"><i class="fa fa-pencil"></i></button></td></tr>';
  }
  function skeleton() {
    var h = ''; for (var i = 0; i < 6; i++) { h += '<tr class="pm-skel">'; for (var j = 0; j < 9; j++) h += '<td><div style="width:' + (40 + (i * 7 + j * 13) % 50) + '%"></div></td>'; h += '</tr>'; }
    $rows.html(h);
  }
  function load(page) {
    if (page) state.page = page;
    if (xhr) xhr.abort();
    skeleton();
    var data = $('#pmFilters').serialize() + '&action=list&page=' + state.page + '&per_page=' + state.per;
    xhr = $.post(API, data).done(function (r) {
      lastRows = r.rows;
      $rows.html(r.rows.length ? r.rows.map(row).join('') :
        '<tr><td colspan="9"><div class="pm-empty"><i class="fa fa-search"></i><b>No products found</b><br>Try a different search or clear the filters.</div></td></tr>');
      var from = r.total ? (r.page - 1) * r.per_page + 1 : 0, to = Math.min(r.page * r.per_page, r.total);
      $('#pmRange').text('Showing ' + from.toLocaleString() + '–' + to.toLocaleString() + ' of ' + r.total.toLocaleString());
      pages(r.page, Math.max(1, Math.ceil(r.total / r.per_page)));
    }).fail(function (x) { if (x.statusText !== 'abort') fail(x); });
  }
  function pages(cur, last) {
    var h = '<button data-p="' + (cur - 1) + '"' + (cur <= 1 ? ' disabled' : '') + '><i class="fa fa-angle-left"></i></button>';
    var s = Math.max(1, cur - 2), e = Math.min(last, s + 4); s = Math.max(1, e - 4);
    if (s > 1) h += '<button data-p="1">1</button>' + (s > 2 ? '<button disabled>…</button>' : '');
    for (var i = s; i <= e; i++) h += '<button data-p="' + i + '"' + (i === cur ? ' class="on"' : '') + '>' + i + '</button>';
    if (e < last) h += (e < last - 1 ? '<button disabled>…</button>' : '') + '<button data-p="' + last + '">' + last + '</button>';
    h += '<button data-p="' + (cur + 1) + '"' + (cur >= last ? ' disabled' : '') + '><i class="fa fa-angle-right"></i></button>';
    $('#pmPages').html(h);
  }

  $('#pmPages').on('click', 'button[data-p]', function () { load(+$(this).data('p')); });
  $('#pmPer').on('change', function () { state.per = +this.value; load(1); });
  $('#pmFilters').on('change', 'select', function () { syncCards(); load(1); });
  $('#pmQ').on('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(1); }, 300); });
  $('#pmReset').on('click', function () { $('#pmFilters')[0].reset(); syncCards(); load(1); });
  $('.pm-stat.click').on('click', function () {
    var v = $(this).data('stock'); $('#pmStock').val($('#pmStock').val() === v ? '' : v); syncCards(); load(1);
  });
  function syncCards() { var v = $('#pmStock').val(); $('.pm-stat.click').each(function () { $(this).toggleClass('on', $(this).data('stock') === v); }); }

  $rows.on('click', '[data-toggle-status]', function () {
    var $b = $(this), id = $b.closest('tr').data('id');
    $b.toggleClass('on');
    $.post(API, { action: 'toggle_status', product_id: id }).done(function (r) { $b.toggleClass('on', r.status === 'active'); loadStats(); toast('Product ' + (r.status === 'active' ? 'activated' : 'deactivated')); })
      .fail(function (x) { $b.toggleClass('on'); fail(x); });
  });
  $rows.on('click', '[data-edit]', function () { openDrawer($(this).closest('tr').data('id')); });

  /* ---------- drawer ---------- */
  function openDrawer(id) {
    $form[0].reset(); $form.find('[name=product_id]').val(0); $form.find('[name=remove_image]').val('');
    $form.find('.pm-f').removeClass('err'); setPreview(null); $('#pmStockBox').hide();
    $('#pmTitle').text(id ? 'Edit Product' : 'Add Product'); $('#pmSubtitle').text(id ? 'Loading…' : 'Fields marked * are required');
    $('#pmSaveNew').toggle(!id);
    $('#pm').addClass('pm-open'); $('#pmDrawer').attr('aria-hidden', 'false');
    if (!id) { calc(); setTimeout(function () { $form.find('[name=product_name]').focus(); }, 250); return; }
    $.post(API, { action: 'get', product_id: id }).done(function (r) {
      var p = r.product;
      $.each(p, function (k, v) { var $f = $form.find('[name="' + k + '"]').not('[type=file]'); if ($f.length) $f.val(v == null ? '' : v); });
      ['purchase_price','sale_price','wholesale_price','min_sale_price','tax_percent','discount_percent','reorder_level','warranty_days'].forEach(function (k) {
        var $f = $form.find('[name=' + k + ']'); if (+$f.val() === 0) $f.val('');
      });
      setPreview(p.image);
      $('#pmSubtitle').text('#' + p.product_id + (p.sku ? ' · ' + p.sku : '') + ' · added ' + (p.date_time || '').slice(0, 10));
      $('#pmStockNow').text((+p.stock).toLocaleString() + ' ' + p.unit); $('#pmStockVal').text(money(Math.max(0, p.stock) * p.purchase_price)); $('#pmStockBox').show();
      if (+p.warranty_days || p.status !== 'active') toggleAdv(true);
      calc();
    }).fail(fail);
  }
  function closeDrawer() { $('#pm').removeClass('pm-open'); $('#pmDrawer').attr('aria-hidden', 'true'); }
  function toggleAdv(open) { var o = open == null ? !$('#pmAdv').is(':visible') : open; $('#pmAdv').toggle(o); $('#pmAdvT').toggleClass('collapsed', !o); }
  function setPreview(src) { $('#pmPv').html(src ? '<img src="' + esc(src) + '" alt="">' : '<i class="fa fa-camera"></i>'); }
  function calc() {
    var c = parseFloat($form.find('[name=purchase_price]').val()) || 0, s = parseFloat($form.find('[name=sale_price]').val()) || 0;
    if (!s) { $('#pmMargin,#pmProfit,#pmMarkup').text('—').css('color', ''); return; }
    var p = s - c, col = p < 0 ? '#dc2626' : '#16a34a';
    $('#pmMargin').text((p / s * 100).toFixed(1) + '%').css('color', col);
    $('#pmProfit').text(money(p)).css('color', col);
    $('#pmMarkup').text(c ? (p / c * 100).toFixed(1) + '%' : '—');
  }

  $('#pmAdd').on('click', function () { openDrawer(0); });
  $('#pm').on('click', '[data-close], #pmOverlay', closeDrawer);
  $('#pmAdvT').on('click', function () { toggleAdv(); });
  $form.on('input', '[name=purchase_price],[name=sale_price]', calc);
  $form.on('input', '[name=product_name]', function () { $(this).closest('.pm-f').removeClass('err'); });
  $('#pmImg').on('change', function () {
    var f = this.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { toast('Image must be under 2 MB', true); this.value = ''; return; }
    $form.find('[name=remove_image]').val(''); var rd = new FileReader(); rd.onload = function (e) { setPreview(e.target.result); }; rd.readAsDataURL(f);
  });
  $('#pmImgRm').on('click', function () { $('#pmImg').val(''); $form.find('[name=remove_image]').val('1'); setPreview(null); });

  $('#pmNewCat').on('click', function () {
    var n = prompt('New category name'); if (!n || !$.trim(n)) return;
    $.post(API, { action: 'add_category', category_name: $.trim(n) }).done(function (r) {
      var o = '<option value="' + r.id + '">' + esc(r.name) + '</option>';
      $('#pmCat').append(o).val(r.id); $('#pmFilters [name=category_id]').append(o); toast('Category added');
    }).fail(fail);
  });

  function save(again) {
    if (!$.trim($form.find('[name=product_name]').val())) {
      $form.find('[name=product_name]').focus().closest('.pm-f').addClass('err'); toast('Product name is required', true); return;
    }
    var $b = $('#pmSave,#pmSaveNew').prop('disabled', true);
    $.ajax({ url: API, type: 'POST', data: new FormData($form[0]), processData: false, contentType: false })
      .done(function (r) {
        toast(r.msg || 'Saved'); load(); loadStats();
        if (again) openDrawer(0); else closeDrawer();
      })
      .fail(function (x) { var j = fail(x); if (j && j.field) $form.find('[name=' + j.field + ']').focus().closest('.pm-f').addClass('err'); })
      .always(function () { $b.prop('disabled', false); });
  }
  $('#pmSave').on('click', function () { save(false); });
  $('#pmSaveNew').on('click', function () { save(true); });

  /* ---------- export ---------- */
  $('#pmExport').on('click', function () {
    var $b = $(this).prop('disabled', true);
    $.post(API, $('#pmFilters').serialize() + '&action=list&export=1&page=1&per_page=5000').done(function (r) {
      var cols = ['product_id','sku','barcode','product_name','product_name_ur','brand_name','category_name','vehicle_model','purchase_price','sale_price','wholesale_price','stock','unit','reorder_level','rack_location','batch','exp_date','status'];
      var csv = cols.join(',') + '\n' + r.rows.map(function (o) { return cols.map(function (c) { return '"' + String(o[c] == null ? '' : o[c]).replace(/"/g, '""') + '"'; }).join(','); }).join('\n');
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
      a.download = 'products_' + new Date().toISOString().slice(0, 10) + '.csv'; a.click();
      toast(r.rows.length.toLocaleString() + ' products exported');
    }).fail(fail).always(function () { $b.prop('disabled', false); });
  });

  /* ---------- shortcuts ---------- */
  $(document).on('keydown', function (e) {
    var typing = /input|select|textarea/i.test(e.target.tagName);
    if (e.key === 'Escape' && $('#pm').hasClass('pm-open')) closeDrawer();
    else if (e.key === '/' && !typing) { e.preventDefault(); $('#pmQ').focus(); }
    else if ((e.key === 'n' || e.key === 'N') && !typing && !$('#pm').hasClass('pm-open')) { e.preventDefault(); openDrawer(0); }
    else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && $('#pm').hasClass('pm-open')) save(false);
  });

  loadStats(); load(1);
})(jQuery);
</script>
