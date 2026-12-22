<?php
require_once'php_classes/dashboardClass.php';
class crm {

    function db() {
        // DB credentials live in git-ignored files so local and live never conflict:
        //   config/database.local.php      -> used if present (local machine)
        //   config/database.production.php -> used otherwise (live server)
        $localCfg = __DIR__ . '/config/database.local.php';
        $prodCfg  = __DIR__ . '/config/database.production.php';
        if (is_file($localCfg)) {
            $cfg = require $localCfg;
        } elseif (is_file($prodCfg)) {
            $cfg = require $prodCfg;
        } else {
            die("Database config missing. Copy config/database.example.php to config/database.local.php or config/database.production.php.");
        }
        // Create connection
        $conn = new mysqli($cfg['host'], $cfg['username'], $cfg['password'], $cfg['database']);
        // Check connection
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        // Set charset to UTF-8 for proper Urdu/Arabic text support
        $conn->set_charset(isset($cfg['charset']) ? $cfg['charset'] : "utf8");
        return $conn;
        //$conn->close();
    }

    /** Business details from config/business.php (name, address, logo, payment...). */
    function biz($key = null) {
        static $b = null;
        if ($b === null) { $b = require __DIR__ . '/config/business.php'; }
        return $key === null ? $b : (isset($b[$key]) ? $b[$key] : '');
    }

    /* ---------- invoice sharing (WhatsApp links) ---------- */

    /** Per-server secret for share links. Created once in config/share_secret.php (git-ignored). */
    function share_secret() {
        static $s = null;
        if ($s !== null) return $s;
        $f = __DIR__ . '/config/share_secret.php';
        if (is_file($f)) { $s = require $f; if (is_string($s) && strlen($s) >= 32) return $s; }
        $s = bin2hex(random_bytes(32));
        if (!@file_put_contents($f, "<?php\n// Secret for invoice share links. Changing it breaks links already sent.\nreturn '" . $s . "';\n", LOCK_EX)) {
            // config/ not writable: fall back to a key derived from the DB settings (still private to this server)
            $cfgFile = is_file(__DIR__ . '/config/database.local.php') ? '/config/database.local.php' : '/config/database.production.php';
            $s = hash('sha256', 'share|' . serialize(@include __DIR__ . $cfgFile) . '|' . __DIR__);
        }
        return $s;
    }

    /** Unguessable token that lets someone without a login open one invoice. */
    function invoice_token($invId) {
        return substr(hash_hmac('sha256', 'inv:' . (int) $invId, $this->share_secret()), 0, 20);
    }

    function invoice_token_ok($invId, $token) {
        return is_string($token) && $token !== '' && hash_equals($this->invoice_token($invId), $token);
    }

    /** Absolute URL of the app folder, e.g. https://example.com/auto_pos/ */
    function base_url() {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $docRoot = str_replace('\\', '/', (string) realpath(isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : ''));
        $appDir  = str_replace('\\', '/', (string) realpath(__DIR__));
        $path = ($docRoot !== '' && stripos($appDir, $docRoot) === 0) ? substr($appDir, strlen($docRoot)) : '';
        return ($https ? 'https' : 'http') . '://' . $host . '/' . trim($path, '/') . ($path !== '' && trim($path, '/') !== '' ? '/' : '');
    }

    /** Public link to the A4 invoice that works without logging in. */
    function invoice_share_url($invId) {
        return $this->base_url() . 'print_inv_a4?invId=' . (int) $invId . '&t=' . $this->invoice_token($invId);
    }

    /** Find a Pakistani mobile number in free text and return it as 923XXXXXXXXX, or '' if none. */
    function wa_phone($text) {
        $digits = preg_replace('/\D+/', '', (string) $text);
        if (preg_match('/^03\d{9}$/', $digits)) return '92' . substr($digits, 1);
        if (preg_match('/^923\d{9}$/', $digits)) return $digits;
        if (preg_match('/^3\d{9}$/', $digits)) return '92' . $digits;
        if (preg_match('/(?:\+?92|0)?[\s\-]*3\d{2}[\s\-]*\d{7}/', (string) $text, $m)) return $this->wa_phone($m[0]);
        return '';
    }

    var $css_files;
    var $js_files;
	function sessionStart()
	{
		session_start();
		ob_start();
		ob_clean();
		if(!isset($_SESSION['session_crmuserName'])){
			header('Location:login');
		}else{
			$userSessionName=$_SESSION['session_crmuserName'];
			$userSessionFullname=$_SESSION['fullname'];
			$userSessionId=$_SESSION['sessionId'];
			$user_branch=$_SESSION['branch_id'];
			//mysql_query("UPDATE user SET online='yes' WHERE id=".$userSessionId."");
			}
	}
    function add_css($root="", $fileName="", $media="") {
        $ver = @filemtime(__DIR__ . '/' . $fileName); // bust browser cache when the file changes
        echo $this->css_files = '<link href="' . $root . $fileName . ($ver ? '?v=' . $ver : '') . '" rel="stylesheet" media="' . $media . '" />';
        echo "\n";
    }

    function load_css($root="") {
        $this->add_css($root, "bootstrap/css/bootstrap.min.css", "all");
        $this->add_css($root, "bootstrap/css/font-awesome.min.css", "all");
        $this->add_css($root, "bootstrap/css/ionicons.min.css", "all");
        $this->add_css($root, "dist/css/AdminLTE.min.css", "all");
        $this->add_css($root, "dist/css/skins/_all-skins.min.css", "all");
        $this->add_css($root, "plugins/iCheck/flat/blue.css", "all");
        $this->add_css($root, "plugins/morris/morris.css", "all");
        $this->add_css($root, "plugins/jvectormap/jquery-jvectormap-1.2.2.css", "all");
        $this->add_css($root, "plugins/datepicker/datepicker3.css", "all");
        $this->add_css($root, "plugins/daterangepicker/daterangepicker-bs3.css", "all");
        $this->add_css($root, "plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.min.css", "all");
    		$this->add_css($root, "plugins/select2/select2.min.css", "all");
    		$this->add_css($root, "plugins/timepicker/bootstrap-timepicker.min.css", "all");
    		$this->add_css($root, "plugins/datatables/dataTables.bootstrap.css", "all");
    		$this->add_css($root, "bootstrap/css/myStyle.css", "all");
        $this->add_css($root, "bootstrap/css/media-query.css", "all");
        $this->add_css($root, "bootstrap/css/theme.css", "all");
        $this->add_css($root, "bootstrap/css/sidebar.css", "all");
    }

    function add_js($root="", $fileName="") {
        echo $this->js_files = '<script type="text/javascript" src="' . $root . $fileName . '"></script>';
        //echo "\n";
    }

    function load_js($root) {
        echo ' <script src="' . $root . 'plugins/jQuery/jQuery-2.1.4.min.js"></script>
    <script src="' . $root . 'bootstrap/js/jquery-ui.min.js"></script>
    <script src="' . $root . 'bootstrap/js/bootstrap.min.js"></script>
    <script src="' . $root . 'plugins/datatables/jquery.dataTables.min.js"></script>
    <script src="' . $root . 'plugins/datatables/dataTables.bootstrap.min.js"></script>
    <script src="' . $root . 'bootstrap/js/raphael-min.js"></script>
    <script src="' . $root . 'plugins/morris/morris.min.js"></script>
    <script src="' . $root . 'plugins/sparkline/jquery.sparkline.min.js"></script>
    <script src="' . $root . 'plugins/jvectormap/jquery-jvectormap-1.2.2.min.js"></script>
    <script src="' . $root . 'plugins/jvectormap/jquery-jvectormap-world-mill-en.js"></script>
    <script src="' . $root . 'plugins/knob/jquery.knob.js"></script>
	   <script src="'.$root.'plugins/select2/select2.full.min.js"></script>
    <script src="' . $root . 'bootstrap/js/moment.min.js"></script>
    <script src="' . $root . 'plugins/daterangepicker/daterangepicker.js"></script>
    <script src="' . $root . 'plugins/datepicker/bootstrap-datepicker.js"></script>
    <script src="' . $root . 'plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.all.min.js"></script>
    <script src="' . $root . 'plugins/slimScroll/jquery.slimscroll.min.js"></script>
    <script src="' . $root . 'plugins/fastclick/fastclick.min.js"></script>
    <script src="' . $root . 'dist/js/app.min.js"></script>
    <script src="' . $root . 'dist/js/pages/dashboard.js"></script>
    <script src="' . $root . 'dist/js/demo.js"></script>
	<script src="' . $root . 'js/inc.func.js?v=' . @filemtime(__DIR__ . '/js/inc.func.js') . '"></script>
	<script src="'.$root.'plugins/timepicker/bootstrap-timepicker.min.js"></script>
	<script src="'.$root.'plugins/input-mask/jquery.inputmask.js"></script>
    <script src="'.$root.'plugins/input-mask/jquery.inputmask.date.extensions.js"></script>
	<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
    <script>
      $.widget.bridge("uibutton", $.ui.button);
    </script>
  </body>
</html>
	';
    }

    function foot($root="") {
        echo '<script src="'.$root.'plugins/jQuery/jQuery-2.1.4.min.js"></script>';
        echo '<script >
        $(function() 
			{ $(".date" ).datepicker({
                format:"dd-mm-yyyy" 
        	});
        });
		 $(function () {
        //Timepicker
        $(".timepicker").timepicker({
          showInputs: false
        });
      });				
		</script>';
		echo '
		<script>
		function update_desk_alert(id, desk_alert)
		{
			$(".alert-rec-app").load("'.$root.'accounts/ajax_call/update_desk_alert?id="+id+"&desk_alert="+desk_alert);
		
		}	
		</script>
		';
		echo '<div class="get_desk_notification"></div>';
        echo '<footer class="main-footer">
        <div class="pull-right hidden-xs">
          <span class="text-muted">v2.0</span>
        </div>
        &copy; '.date("Y").' Designed and Developed by Muhammad Azeem Khalid (03244659501)
      </footer>
    </div><!-- ./wrapper -->';
    }

    function get_footer($root="") {
        $this->foot($root);
        $this->load_js($root);
    }

    function head($root="") {
        echo '<!DOCTYPE html>
				<html><head>
    				<meta charset="utf-8">
					<meta http-equiv="X-UA-Compatible" content="IE=edge">
					<link rel="icon" href="' . $root . $this->biz('favicon') . '" />
					<title>' . htmlspecialchars($this->biz('name')) . '</title>
					<!-- Tell the browser to be responsive to screen width -->
					<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
					<!-- Bootstrap 3.3.5 -->';
    }

    function main_nav($root="") {
        $fileName = basename($_SERVER['SCRIPT_FILENAME'], ".php");
        $cur_dir = explode('\\', getcwd());
        $dirName=$cur_dir[count($cur_dir)-1];
        echo '
			 

    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn"t work if you view the page via file:// -->
   <!--[if lt IE 9]> 
        <script src="bootstrap/js/html5shiv.min.js"></script>
        
        <script src="bootstrap/js/respond.min.js"></script>
        
    <![endif]-->
    
  </head>
  <body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
      <header class="main-header">
        <!-- Logo -->
        <a href="' . $root . 'index" class="logo">
          <!-- mini logo for sidebar mini 50x50 pixels -->
          <span class="logo-mini"><img src="' . $root . $this->biz('logo_sm') . '" alt="" class="brand-logo"></span>
          <!-- logo for regular state and mobile devices -->
          <span class="logo-lg"><img src="' . $root . $this->biz('logo_sm') . '" alt="" class="brand-logo"> ' . htmlspecialchars($this->biz('short')) . '</span>
        </a>
        <!-- Header Navbar: style can be found in header.less -->
        <nav class="navbar navbar-static-top" role="navigation">
          <!-- Sidebar toggle button-->
          <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Toggle navigation</span>
          </a>
          <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
              <!-- Messages: style can be found in dropdown.less-->
              <li class="dropdown messages-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" onclick="load_msg()">
                  <i class="fa fa-envelope-o"></i>
                  <span class="label label-success count-msg">0</span>
                </a>
                <ul class="dropdown-menu">
                  <li class="header">You have <span class="count-msg">0</span> messages</li>
                  <li class="load-msg"></li>
                  <li class="footer"><a href="#">See All Messages</a></li>
                </ul>
              </li>
              <!-- Notifications: style can be found in dropdown.less -->
              <li class="dropdown notifications-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" onclick="pending_noti()">
                  <i class="fa fa-bell-o"></i>
                  <span class="label label-warning uCountNoti">0</span>
                </a>	
                <ul class="dropdown-menu">
                  <li class="header">You have <span class="uCountNoti">0</span> notifications</li>
                  <li>
                    <!-- inner menu: contains the actual data -->
                    <ul class="menu" id="pending_noti">
                      
                    </ul>
                  </li>
                  <li class="footer"><a href="#">View all</a></li>
                </ul>
              </li>
              <!-- User Account: style can be found in dropdown.less -->
              <li class="dropdown user user-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                  <img src="'.$root.$this->biz('logo_sm').'" class="user-image" style="background:#fff" alt="User Image">
                  <span class="hidden-xs">'.$this->u_value("user", "name", "id=".$_SESSION['sessionId']."").'</span>
                </a>
                <ul class="dropdown-menu">
                  <!-- User image -->
                  <li class="user-header">
                    <img src="'.$root.$this->biz('logo_sm').'" class="img-circle" style="background:#fff" alt="User Image">
                    <p>
                      <small>Member since<br>
					  ('.$this->mem_sicne($this->u_value("user", "date_created", "id=".$_SESSION['sessionId']."")).')
					  </small>
                    </p>
                  </li>
                  <!-- Menu Body -->
                  <!--<li class="user-body">
                    <div class="col-xs-4 text-center">
                      <a href="#">Followers</a>
                    </div>
                    <div class="col-xs-4 text-center">
                      <a href="#">Sales</a>
                    </div>
                    <div class="col-xs-4 text-center">
                      <a href="#">Friends</a>
                    </div>
                  </li>-->
                  <!-- Menu Footer-->
                  <li class="user-footer">
                    <!--<div class="pull-left">
                      <a href="#" class="btn btn-default btn-flat">Profile</a>
                    </div>-->
                    <div class="pull-right">
                      <a  href="'.$root.'logout" class="btn btn-default btn-flat">Sign out</a>
                    </div>
                  </li>
                </ul>
              </li>
            </ul>
          </div>
        </nav>
      </header>
		';
        $this->sidebar($root, $fileName);
    }

    /**
     * Sidebar menu definition.
     * Each group: label, icon, items[ [title, url, icon, [extra page names that mark it active]] ].
     * A group with 'url' instead of 'items' renders as a single link.
     */
    function sidebar_menu() {
        return [
            'Main' => [
                ['label' => 'Dashboard', 'icon' => 'fa-tachometer', 'url' => 'index', 'pages' => ['index']],
            ],
            'Operations' => [
                ['label' => 'Sale Management', 'icon' => 'fa-shopping-cart', 'color' => '#22c55e', 'items' => [
                    ['New Sale Invoice', 'sale_invoice', 'fa-plus-circle'],
                    ['Sale Invoices', 'invList', 'fa-file-text-o', ['edit_si']],
                    ['Sale Returns', 'sale_returns', 'fa-undo', ['sale_return']],
                ]],
                ['label' => 'Purchase Management', 'icon' => 'fa-truck', 'color' => '#f59e0b', 'items' => [
                    ['New Purchase Invoice', 'purchase', 'fa-plus-circle'],
                    ['Purchase Invoices', 'purchaseList', 'fa-file-text-o', ['edit_pi']],
                    ['Purchase Returns', 'purchase_returns', 'fa-reply', ['purchase_return']],
                ]],
                ['label' => 'Inventory', 'icon' => 'fa-cubes', 'color' => '#38bdf8', 'items' => [
                    ['Products', 'products', 'fa-cube'],
                    ['Brands', 'brands', 'fa-tags'],
                    ['Opening Stock', 'opening_stock', 'fa-archive'],
                    ['Stock List', 'stockList', 'fa-list-alt'],
                ]],
            ],
            'Finance' => [
                ['label' => 'Accounts', 'icon' => 'fa-university', 'color' => '#a78bfa', 'items' => [
                    ['Clients', 'accounts/clients', 'fa-user'],
                    ['Vendors', 'accounts/vendors', 'fa-truck'],
                    ['Chart of Accounts', 'accounts/transacc', 'fa-sitemap'],
                    ['Transactions', 'accounts/transactions', 'fa-exchange', ['transaction_edit']],
                    ['Ledger', 'accounts/ledger', 'fa-book'],
                ]],
                ['label' => 'Vouchers', 'icon' => 'fa-ticket', 'color' => '#34d399', 'items' => [
                    ['Receipt Voucher', 'accounts/receipt_voucher', 'fa-arrow-down'],
                    ['Payment Voucher', 'accounts/payment_voucher', 'fa-arrow-up'],
                    ['Journal Voucher', 'accounts/journal_voucher', 'fa-book'],
                ]],
                ['label' => 'Reports', 'icon' => 'fa-bar-chart', 'color' => '#f472b6', 'items' => [
                    ['Sales Report', 'reports/sale_rep', 'fa-line-chart'],
                    ['Purchase Report', 'reports/purchase_rep', 'fa-area-chart'],
                    ['Profit & Loss', 'reports/profitLoss', 'fa-balance-scale'],
                    ['Income & Expense', 'reports/netincome', 'fa-pie-chart'],
                    ['Top Selling Items', 'reports/topProduct', 'fa-trophy'],
                    ['Area-wise Products', 'reports/area_pro_rep', 'fa-map-o'],
                ]],
            ],
            'Settings' => [
                ['label' => 'Locations', 'icon' => 'fa-map-marker', 'color' => '#2dd4bf', 'items' => [
                    ['Cities', 'cityList', 'fa-building-o'],
                    ['Areas', 'areas', 'fa-map-pin'],
                ]],
                ['label' => 'User Management', 'icon' => 'fa-users', 'color' => '#fb923c', 'items' => [
                    ['Create User', 'register', 'fa-user-plus'],
                    ['All Users', 'userlist', 'fa-list'],
                ]],
            ],
        ];
    }

    function sidebar($root = "", $fileName = "") {
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $name = isset($_SESSION['sessionId']) ? $this->u_value("user", "name", "id=" . (int) $_SESSION['sessionId']) : '';
        $name = $name ?: 'User';
        $initials = strtoupper(implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim($name)), 0, 2))));

        $menu = '';
        foreach ($this->sidebar_menu() as $section => $groups) {
            $menu .= '<li class="header">' . $h($section) . '</li>';
            foreach ($groups as $g) {
                $color = isset($g['color']) ? $g['color'] : '#60a5fa';
                if (isset($g['url'])) {
                    $active = in_array($fileName, $g['pages'], true) ? ' active' : '';
                    $menu .= '<li class="sb-link' . $active . '"><a href="' . $root . $g['url'] . '">'
                           . '<i class="fa ' . $g['icon'] . '"></i> <span>' . $h($g['label']) . '</span></a></li>';
                    continue;
                }
                $items = ''; $groupActive = false;
                foreach ($g['items'] as $it) {
                    $pages = array_merge([basename($it[1])], isset($it[3]) ? $it[3] : []);
                    $on = in_array($fileName, $pages, true);
                    $groupActive = $groupActive || $on;
                    $items .= '<li' . ($on ? ' class="active"' : '') . '><a href="' . $root . $it[1] . '">'
                            . '<i class="fa ' . $it[2] . '"></i> ' . $h($it[0]) . '</a></li>';
                }
                $menu .= '<li class="treeview' . ($groupActive ? ' active' : '') . '" style="--sb-accent:' . $color . '">'
                       . '<a href="#"><i class="fa ' . $g['icon'] . ' sb-gi"></i> <span>' . $h($g['label']) . '</span>'
                       . '<i class="fa fa-angle-left pull-right"></i></a>'
                       . '<ul class="treeview-menu">' . $items . '</ul></li>';
            }
        }

        echo '
      <aside class="main-sidebar sb">
        <section class="sidebar">
          <div class="sb-user">
            <div class="sb-avatar">' . $h($initials) . '<span class="sb-dot"></span></div>
            <div class="sb-uinfo">
              <div class="sb-uname">' . $h($name) . '</div>
              <div class="sb-urole">Online</div>
            </div>
          </div>
          <div class="sb-search">
            <i class="fa fa-search"></i>
            <input type="text" id="sbFilter" placeholder="Find a page…" autocomplete="off">
          </div>
          <ul class="sidebar-menu">' . $menu . '
            <li class="sb-none" style="display:none">No matching pages</li>
          </ul>
          <div class="sb-foot">
            <a href="' . $root . 'logout"><i class="fa fa-sign-out"></i> <span>Sign out</span></a>
          </div>
        </section>
      </aside>
      <script>
      (function () {
        var input = document.getElementById("sbFilter");
        if (!input) return;
        input.addEventListener("input", function () {
          var q = this.value.trim().toLowerCase(), any = false;
          document.querySelectorAll(".sb .sidebar-menu > li").forEach(function (li) {
            if (li.classList.contains("header") || li.classList.contains("sb-none")) { li.style.display = q ? "none" : ""; return; }
            var subs = li.querySelectorAll(".treeview-menu > li"), hit = false;
            var groupHit = li.querySelector("a > span").textContent.toLowerCase().indexOf(q) > -1;
            subs.forEach(function (s) { var m = !q || groupHit || s.textContent.toLowerCase().indexOf(q) > -1; s.style.display = m ? "" : "none"; hit = hit || m; });
            var show = !q || groupHit || hit;
            li.style.display = show ? "" : "none";
            var ul = li.querySelector(".treeview-menu");
            if (ul) ul.style.display = q && show ? "block" : "";
            any = any || show;
          });
          document.querySelector(".sb .sb-none").style.display = q && !any ? "" : "none";
        });
        input.addEventListener("keydown", function (e) {
          if (e.key !== "Enter") return;
          var link = Array.prototype.find.call(document.querySelectorAll(".sb .sidebar-menu a[href]:not([href=\'#\'])"),
            function (a) { return a.offsetParent !== null; });
          if (link) location.href = link.href;
        });
      })();
      </script>';
    }

    /** Page titles/subtitles for pages that need more than the sidebar label. */
    function page_meta() {
        return [
            'index'            => ['Dashboard', 'Overview of sales, purchases and stock'],
            'sale_invoice'     => ['New Sale Invoice', 'Create an invoice for a customer'],
            'invList'          => ['Sale Invoices', 'Search, view and print sale invoices'],
            'edit_si'          => ['Edit Sale Invoice', 'Update items, rates and payment on an invoice'],
            'sale_return'      => ['Sale Return', 'Take back items from an invoice: they go back into stock and the customer is credited'],
            'sale_returns'     => ['Sale Returns', 'Every item customers brought back, with the credit and cash refunded'],
            'purchase'         => ['New Purchase Invoice', 'Record stock bought from a vendor'],
            'purchase_return'  => ['Purchase Return', 'Send items back to the vendor: they leave stock and the vendor balance goes down'],
            'purchase_returns' => ['Purchase Returns', 'Every item sent back to vendors, with the amount adjusted and cash received back'],
            'purchaseList'     => ['Purchase Invoices', 'Search, view and print purchase invoices'],
            'edit_pi'          => ['Edit Purchase Invoice', 'Update items, rates and payment on a purchase'],
            'brands'           => ['Brands', 'Manage the brands your products belong to'],
            'opening_stock'    => ['Opening Stock', 'Set starting quantities and rates for products'],
            'stockList'        => ['Stock List', 'Quantity and value of stock in hand'],
            'transacc'         => ['Chart of Accounts', 'Customers, vendors, cash and expense accounts'],
            'clients'          => ['Clients', 'Customers you sell to — add, search and edit client accounts'],
            'vendors'          => ['Vendors', 'Suppliers you buy from — add, search and edit vendor accounts'],
            'transactions'     => ['Transactions', 'Record receipts, payments and expenses'],
            'transaction_edit' => ['Edit Transaction', 'Correct a recorded transaction'],
            'receipt_voucher'  => ['Receipt Voucher', 'Money received: from a customer or other account into cash / bank'],
            'payment_voucher'  => ['Payment Voucher', 'Money paid: from cash / bank to a vendor, expense or other account'],
            'journal_voucher'  => ['Journal Voucher', 'Adjustment between two accounts: credit one, debit the other'],
            'ledger'           => ['Ledger', 'Account statement with running balance'],
            'sale_rep'         => ['Sales Report', 'Sales by date range and customer'],
            'purchase_rep'     => ['Purchase Report', 'Purchases by date range and vendor'],
            'profitLoss'       => ['Profit & Loss', 'Gross profit on sales for a period'],
            'netincome'        => ['Income & Expense', 'Net income after expenses for a period'],
            'topProduct'       => ['Top Selling Items', 'Best-selling products by quantity and value'],
            'area_pro_rep'     => ['Area-wise Products', 'Product sales broken down by area'],
            'cityList'         => ['Cities', 'Cities used for customer addresses'],
            'areas'            => ['Areas', 'Areas within cities for customer grouping'],
            'register'         => ['Create User', 'Add a new staff login'],
            'userlist'         => ['All Users', 'Staff accounts with access to the system'],
        ];
    }

    /**
     * Standard page header: breadcrumb + title + subtitle + optional action buttons (HTML).
     * Title and breadcrumb group come from page_meta() / sidebar_menu() for the current script.
     */
    function page_header($title = null, $subtitle = null, $actions = '') {
        $page = basename($_SERVER['SCRIPT_FILENAME'], '.php');
        $root = (basename(dirname($_SERVER['SCRIPT_FILENAME'])) === basename(__DIR__)) ? '' : '../';
        $meta = $this->page_meta();
        $group = '';
        foreach ($this->sidebar_menu() as $groups) {
            foreach ($groups as $g) {
                if (empty($g['items'])) continue;
                foreach ($g['items'] as $it) {
                    $pages = array_merge([basename($it[1])], isset($it[3]) ? $it[3] : []);
                    if (in_array($page, $pages, true)) { $group = $g['label']; if ($title === null && !isset($meta[$page])) $title = $it[0]; }
                }
            }
        }
        if ($title === null)    $title = isset($meta[$page]) ? $meta[$page][0] : ucfirst($page);
        if ($subtitle === null) $subtitle = isset($meta[$page]) ? $meta[$page][1] : '';
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        echo '<div class="ph"><div>'
           . '<div class="ph-crumb"><a href="' . $root . 'index"><i class="fa fa-home"></i> Home</a>'
           . ($group ? '<span class="sep">/</span>' . $h($group) : '')
           . '<span class="sep">/</span>' . $h($title) . '</div>'
           . '<h1>' . $h($title) . '</h1>'
           . ($subtitle ? '<p>' . $h($subtitle) . '</p>' : '')
           . '</div>' . ($actions ? '<div class="ph-actions">' . $actions . '</div>' : '') . '</div>';
        echo '<script>document.title = ' . json_encode($title . ' · AutoPOS') . ';</script>';
    }

    /**
     * Row "Actions" dropdown for list tables (styles: .act-menu in bootstrap/css/theme.css,
     * positioning so it is not clipped by scrolling tables: js/inc.func.js).
     * Each item: ['label', 'icon' (fa-*), 'href' | 'onclick', 'target', 'color', 'danger' => true, 'divider' => true (line above)].
     * Values are trusted HTML attribute strings built by the caller; labels are escaped here.
     */
    function action_menu(array $items, $label = 'Actions') {
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $li = '';
        foreach ($items as $it) {
            if (!$it) continue;
            if (!empty($it['divider']) && $li !== '') $li .= '<li role="separator" class="divider"></li>';
            $attr = isset($it['href']) ? ' href="' . $h($it['href']) . '"' : ' href="javascript:void(0)"';
            if (isset($it['onclick'])) $attr .= ' onclick="' . $h($it['onclick']) . '"';
            if (isset($it['target']))  $attr .= ' target="' . $h($it['target']) . '"';
            $style = isset($it['color']) ? ' style="color:' . $h($it['color']) . '"' : '';
            $li .= '<li' . (!empty($it['danger']) ? ' class="act-danger"' : '') . '><a' . $attr . '>'
                 . '<i class="fa fa-fw ' . $h($it['icon']) . '"' . $style . '></i> ' . $h($it['label']) . '</a></li>';
        }
        return '<div class="dropdown act-menu">'
             . '<button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'
             . $h($label) . ' <span class="caret"></span></button>'
             . '<ul class="dropdown-menu dropdown-menu-right">' . $li . '</ul></div>';
    }

    /** A single labelled row action button (used where a list has only one action, e.g. Edit). */
    function action_btn($label, $icon, array $attrs) {
        $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
        $a = '';
        foreach ($attrs as $k => $v) $a .= ' ' . $k . '="' . $h($v) . '"';
        if (!isset($attrs['href'])) $a .= ' href="javascript:void(0)"';
        return '<a class="btn btn-default btn-sm act-btn"' . $a . '><i class="fa ' . $h($icon) . '"></i> ' . $h($label) . '</a>';
    }

    function get_header($root="") {
		$this->sessionStart();
		//ob_start("ob_gzhandler");
        $this->head($root);
        $this->load_css($root);
        $this->main_nav($root);
    }
	function show_bal_format($bal)
	{
		return number_format(abs($bal), 2);
	}
	/** Quantity for display: up to 3 decimals, no trailing zeros (10.000 -> "10", 2.500 -> "2.5", 1234.5 -> "1,234.5"). */
	function qty_fmt($q, $sep = ',')
	{
		$s = number_format(round((float) $q, 3), 3, '.', $sep);
		return rtrim(rtrim($s, '0'), '.');
	}
	/** Quantity from user input: decimal, max 3 places (accepts "1,250.5"). */
	function qty_in($q)
	{
		return round((float) str_replace(',', '', (string) $q), 3);
	}
	/** Money / rate from user input: decimal, 2 places (accepts "1,250.50"). */
	function money_in($v)
	{
		return round((float) str_replace(',', '', (string) $v), 2);
	}
	function dr_balance($bal)
	{
		return "Dr. ". number_format(abs($bal), 2);
	}
	function cr_balance($bal)
	{
		return "Cr. ". number_format(abs($bal), 2);
	}
	function show_bal($bal)
	{
		if ($bal>0)
		{
			return "Dr. ". number_format(abs($bal), 2);
			//return "Dr. ".abs($bal);
		}
		elseif($bal<0)
		{
			return "Cr. ". number_format(abs($bal), 2);
			//return "Cr. ".abs($bal);
		}
		elseif($bal==0)
		{
			return "Nil";
		}
	}
//***************************Previous func file*************************************************************

    function current_dt() {
        if(date_default_timezone_set("Asia/karachi")==true)
		{
			date_default_timezone_set("Asia/karachi");
		}
		else
		{
			date_default_timezone_set("Asia/Dubai");
		}
        $date_time = date("d-m-Y G:i:s");
        return $date_time;
    }

    function today() {
        if(date_default_timezone_set("Asia/karachi")==true)
		{
			date_default_timezone_set("Asia/karachi");
		}
		else
		{
			date_default_timezone_set("Asia/Dubai");
		}
        $date_time = date("d-m-Y");
        return $date_time;
    }

    function insertData($TtableName, $colum, $value) {
        $db =$this->db();
        $columns = implode(",", $colum);
        $values = "'" . implode("','", $value) . "'";
        $sql = ("INSERT INTO $TtableName ($columns) VALUES($values)");
        $result = $db->query($sql);
        return $result;
    }

    function insertData_multi($sTable, $columns, $values) {
        $db = $this->db();
       	$sql = "INSERT INTO $sTable ($columns) VALUES($values)";
        $result = $db->query($sql);
		if($result==true)
		{
        	return $result;
		}
		elseif ($db->error) 
		{
			return $db->errno;
		}
    }

// user this funciton when both of colmuns and values same
    function insert_array($sTable, $data, $add_col="", $add_val="") {
        $columns = "";
        $values = "";
        foreach ($data as $col =>$val) {
            $columns .= $col . ",";			
            	$values .= "'" .$val. "'" . ",";
        }
        $columns = rtrim($columns . $add_col, ",");
        $values = rtrim($values . $add_val, ",");
        $result = $this->insertData_multi("$sTable", $columns, $values);
        return $result;
    }

    function selectData($sTable, $sWhere) {
        $db = $this->db();
        $sql = "SELECT $sTable.* FROM $sTable WHERE $sWhere";
        $result = $db->query($sql);
        return $result;
    }

    function selectMultiData($data, $sTable, $sWhere) {
		$db=$this->db();
        $sql = " SELECT $data FROM $sTable WHERE $sWhere ";
        $result = $db->query($sql);
        return $result;
    }

    function update($sTable, $value, $sWhere) {
		$db=$this->db();
       $sql = "UPDATE $sTable SET $value WHERE $sWhere ";
        $result = $db->query($sql);
		if($result==true)
		{
        	return $result;
		}
		else
		{
			return $db->errno;
		}
    }

    function update_array($sTable, $values, $sWhere) {
        $query = "";
        foreach ($values as $values => $columns) {
            $query .= $values . "='" . $columns . "',";
        }
        $query = rtrim($query, ",");
        $result = $this->update("$sTable", $query, "$sWhere");
        return $result;
    }

    function delete($sTable, $sWhere) {
		$db=$this->db();
        $sql = "Delete FROM $sTable WHERE $sWhere";
        $dlt_query = $db->query($sql);
        return $dlt_query;
    }

    function u_total($sTable, $col, $sWhere) {
		$total=0;
		$db=$this->db();
        $sql = "SELECT sum($col) AS val FROM $sTable WHERE $sWhere";
        $result = $db->query($sql);
        $row = $result->fetch_assoc();
        $total = $row['val'];
        return $total;
    }

    function u_value($sTable, $col, $sWhere) {
		$db=$this->db();
        $sql = "SELECT $col AS val FROM $sTable WHERE $sWhere";
        $result = $db->query($sql);
        $row = $result->fetch_assoc();
		if($row){
        $data = $row['val'];
        return $data;
		}
    }

    function count_val($sTable, $col, $sWhere) {
		$db=$this->db();
        $sql = "SELECT count($col) AS val FROM $sTable WHERE $sWhere";
        $result =$db->query($sql);
        $row = $result->fetch_assoc();
		if($row['val']){
        	$total_val = $row['val'];
        	return $total_val;
		}
	}

    function login($userName, $password) {
        $result = $this->selectData("user", "email='" . $userName . "' AND status='active' ");
        $row = $result->fetch_assoc();
        if ($userName == $row['email'] && md5($password) == $row['password']) {
            $_SESSION['session_crmuserName'] = $userName;
            $_SESSION['sessionId'] = $row['id'];
            $_SESSION['fullname'] = $row['name'];
            $_SESSION['branch_id'] = $row['branch_id'];
			$_SESSION['login_his_id']=
            $this->update("user", "online='yes', online_date='" . $this->current_dt() . "'", "id=" . $row['id'] . "");
            //mysql_query("INSERT INTO login_history (lat, longi, user_id, date_time, branch_id, ip_address) VALUES('$lat', '$long', '".$row['id']."',
            //'".$this->current_dt()."', '".$row['branch_id']."', '".$_SERVER['REMOTE_ADDR']."' )");
            header("location:index");
        } else {
            header("location:login?error=error");
        }
    }
	function password_app($userSessionId)
	{
		$query=$this->selectData("user", "id=".$userSessionId."");
		$row=$query->fetch_assoc();
		return $row['password'];
	}
    function get_cc() {
        $c_c_array = array("PAK 92" => "92", "UAE 971" => "971", "SAU 966" => "966", " Kuwait 965" => "965");
        foreach ($c_c_array as $c_codes => $c_codes_value) {
            echo '<option value="' . $c_codes_value . '">' . $c_codes . '</option>';
        }
    }
	// Branch users accesss
	function user_access($access, $userSessionId) {
        $query = $this->selectData("action", "user_id=" . $userSessionId . "");
        while ($row = $query->fetch_assoc()) {
            $action[] = $row['action'];
        }
        if (in_array($access, $action)) {
            return true;
        } else {
            return false;
        }
    }
	function branches($userSessionId,$branch_id)
	{
			$list="";
			if($this->user_access('adminstrator', $userSessionId)){
			$query=$this->selectData("branches", "status='active'");
			}
			else
			{
				$query=$this->selectData("branches", "branch_id=".$branch_id."");
			}
			while($row=$query->fetch_assoc())
			{
				$list.= '
						<option value="'.$row['branch_id'].'" '.(($row['branch_id']==$branch_id)? 'selected' :"").'>'.$row['branch_name'].'</option>
					';
			}
			return $list;
		}
    function get($val) {
        $get = mysqli_real_escape_string($_POST[$val][0]);
        return $get;
    }

    function post($val) {
        $post = mysqli_real_escape_string($_POST[$val][0]);
        return $post;
    }

    function show_rec() {
        echo'
                <option value="10">10</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="200">200</option>
                <option value="300">300</option>
                <option value="400">400</option>
                ';
    }
	// fetch other vendors list 
	function vendors($vendor="")
	{
		$list="";
		$result=$this->selectData("trans_acc","trans_acc_type='Vendor' AND branch_id=".$_SESSION['branch_id']."");
		while($row=$result->fetch_assoc())
		{
			$list.='<option value="'.$row['trans_acc_id'].'" '.(($row['trans_acc_id']==$vendor)?'selected="selected"':"").'>'.$row['trans_acc_name'].'</option>';
		}
		return $list;
	}
	function pagination($total_rec, $cur_page, $per_page)
	{
		$no_ofPage=ceil($total_rec/$per_page);
		if ($cur_page >= 5) 
			{
		   		$start_loop = $cur_page -3;
			  	$end_loop = $cur_page + 2;
				if($no_ofPage-1==$cur_page)
				   {
					   $end_loop=$no_ofPage;
				   }
				   if($cur_page==$no_ofPage)
				   {
					   $end_loop=$no_ofPage;
				   }
			}
		else 
		{
			$start_loop = 1;
			if ($no_ofPage > 5)
				$end_loop=5;
			else
				$end_loop =$no_ofPage;
		}
		$ul="";
		$ul.='<ul class="pagination pull-right">';
		if($cur_page==1) 
		{
			$ul.='<li p="1"  class="active"><a>First</a></li>';
		}
		else
		{
			$ul.='<li p="1"><a>First</a></li>';
		}
		for ($i = $start_loop; $i <= $end_loop; $i++) {
			if ($cur_page == $i)
				$ul .= "<li class='active' p='$i'><a>{$i}</a></li><li>";
			else
				$ul .= "<li p='$i'><a>{$i}</a></li>";
			}
		if($cur_page==$no_ofPage && $cur_page!=1)
		{
			$ul.='<li p="'.$no_ofPage.'" class="active"><a>Last</a></li>';
		}
		else
		{
			$ul.='<li p="'.$no_ofPage.'"><a>Last</a></li>'; 
		}
		$ul.="</ul>";
			return $ul;
	}
	function nothing_found($id, $colspan)
	{
		if(empty($id)){
		echo'
			<tr>
				<td colspan="'.$colspan.'" align="center">No Record Found</td>
			</tr>
		';
		}
		else
		{
			echo"";
		}
	}
	// form of payment to FOP (pt=Payment type)
	function fop($pt="")
	{
		$values="";
		$fop=array("cash"=>"Cash","online"=>"Online","cheque"=>"Cheque","pay_order"=>"Pay Order","demand_draft"=>"Demand Draft",
		"card"=>"Credit/Debit Card");
		foreach($fop as $key=>$val)
		{
			$values.='<option value="'.$key.'">'.$val.'</option>';
		}
		return $values;
	}
	// fop return 
	function fop_return($pt)
	{
		$values="";
		$fop=array("cash"=>"Cash","online"=>"Online","cheque"=>"Cheque","pay_order"=>"Pay Order","demand_draft"=>"Demand Draft",
		"card"=>"Credit/Debit Card");
		foreach($fop as $key=>$val)
		{
			if($pt==$key){return $val;}
		}
	}
	// data decode
	function encodeData($val)
	{
		$value=base64_encode($val);
		return $value;
	}
	// data encode
	function decodeData($val)
	{
		$value=base64_decode($val);
		return $value;
	}
	function serial($number)
	{
		if($number<10){$no="00".$number;}
		else{$no=$number;}
		return $no;
	}
	function rvc()
	{
	$a = rand(65,90);
	$b = rand(65,90);
	$c = rand(0,99);
	$c = str_pad($c, 2, '0', STR_PAD_LEFT);
	$d = rand(65,90);
	$key = chr($a).chr($b).$c.chr($d);
	return $key;
	}
	function uniqueId()
	{
		return $this->rvc();
	}
	// user Lead Taken over
	function ltu($leadId)
	{
		$ltu=$this->u_value("lead", "userId", "id=".$leadId." ORDER BY id DESC");
		return $ltu;
	}
	//amount format
	function amount_format($amount)
	{
		if($amount>0){return number_format($amount); }
		else{return "0.00";}
	}
	function go_back()
	{
		return '<a onClick="history.go(-1)" class="btn btn-default"><i class="fa fa-arrow-left"></i> Back</a><br><br>';
	}
	function message_api($mobile, $message)
		{
			if(substr($mobile,0,2)==92)
			{
			$type = "xml"; 
			$id =""; 
			$pass =""; 
			$mask ="";
			$lang = "English"; 
		 	//text Message Code
			$to =$mobile;
			$message =$message;
 			$message = urlencode($message);   
 			// Prepare data for POST request 
			 $data = "id=".$id."&pass=".$pass."&msg=".$message."&to=".$to."&lang=".$lang."&mask=".$mask."&type=".$type;   
			 // Send the POST request with cURL 
			 $ch = curl_init('http://www.sms4connect.com/api/sendsms.php/sendsms/url'); 
			 curl_setopt($ch, CURLOPT_POST, true); 
			 curl_setopt($ch, CURLOPT_POSTFIELDS, $data); 
			 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
			 $result = curl_exec($ch); //This is the result from SMS4CONNECT cu
			 $xml=simplexml_load_string($result) or die("Error: Cannot create object");
			 $columns=array("code, mobile, message, date, userId, branch");
			 $values=array($xml->code, $to, $message, $this->current_dt(), $_SESSION['sessionId'], $_SESSION['branch_id'] );
			 $this->insertData("sms_status", $columns, $values);
			}
		}
	function mem_sicne($date)
	{
		if(date_default_timezone_set("Asia/karachi")==true)
		{
			date_default_timezone_set("Asia/karachi");
		}
		else
		{
			date_default_timezone_set("Asia/Dubai");
		}
		$currDAte=date("d-m-Y h:i:s");
		$datetime1 = new DateTime($date);
		$datetime2 = new DateTime($currDAte);
		$interval = $datetime1->diff($datetime2);
		return $interval->format('%y years %m months %d days');

	}
	function emptyWord($word)
	{
		if(!empty($word))
		{
			return $word;
		}
		else
		{
			return "N/A";
		}
	}
	function gender($value="")
	{
		$array=array('Male'=>'male', 'Female'=>'female');
		$list='';
		foreach($array as $key=>$val)
		{
			$list.='<option '.(($value==$val)?'selected':"").' value="'.$val.'">'.$key.'</option>';
		}
		return $list;
	}
	function martial_status($value="")
	{
		$array=array('Single'=>'single', 'Married'=>'married');
		$list='';
		foreach($array as $key=>$val)
		{
			$list.='<option '.(($value==$val)?'selected':"").' value="'.$val.'">'.$key.'</option>';
		}
		return $list;
	}
	function countryList($cid="")
	{
		$country="";
		$result=$this->selectData("countries", "1");
		while($row=$result->fetch_assoc())
		{
			$country.='<option '.(($row['country_code']==$cid)?'selected':''.(($row['country_code']==92)?'selected':"").'').' value="'.$row['country_code'].'">
		 '.$row['country_name'].'</option>';
		}
		return $country;
	}
	function cities($cid="")
	{
		$province="";
		$result=$this->selectData("cities", "1 GROUP BY city_name");
		while($row=$result->fetch_assoc())
		{
			$province.='<option '.(($row['city_id']==$cid)?'selected':"").'  value="'.$row['city_id'].'">
		 '.$row['city_name'].'</option>';
		}
		return $province;
	}
	function areas($area_id="")
	{
		$province="";
		$result=$this->selectData("areas", "1 GROUP BY area_name");
		while($row=$result->fetch_assoc())
		{
			$province.='<option '.(($row['area_id']==$area_id)?'selected':"").'  value="'.$row['area_name'].'">
		 '.$row['area_name'].'</option>';
		}
		return $province;
	}
	function institute($uni="")
	{
		$list="";
		$result=$this->selectData("institute", '1');
		while($row=$result->fetch_assoc())
		{
			$list.='<option value="'.$row['ins_id'].'" '.(($uni==$row['ins_id'])?'selected':"").'>'.$row['ins_name'].'</option>';
		}
		return $list;
	}
	//Qualifications
	function qualification($qid="")
	{
		$list="";
		$array=array('Non-Matriculation','Matriculation/O-Level','Intermediate/A-Level','Bachelors','Masters','MPhil/MS','PHD/Doctorate','Certification','Diploma','Short Course');
		foreach($array as $qualif)
		{
			$list.='<option value="'.$qualif.'" '.(($qid==$qualif)?'selected':"").'>'.$qualif.'</option>';
		}
		return $list;
	}
	function loader($path="")
	{
		echo'
			<div class="modal loader" id="loader" role="dialog">
				<div class="modal-dialog" style="margin-top:30%; width:15%;">
				  <!-- Modal content-->
				  <div class="">
					<div class="">
					  <div class="overlay">
                  		<i class="fa fa-refresh fa-spin fa-5x"></i>
                	</div>
					</div>
					<!--modal-body-->
				  </div>
				  <!--model-content-->
				</div>
			</div>
			<!-- loader-->
			';
	}
	function user_auth($auth, $userId, $root)
	{
		if($this->user_access("".$auth."", $userId)){}
		else {return header("location:".$root."index"); }
	}
	function brands($brand_id="")
	{
		$list="";
		$result=$this->selectData("brands", "1");
		while($row=$result->fetch_assoc())
		{
			$list.='<option value="'.$row['brand_id'].'" '.(($row['brand_id']==$brand_id)?'selected':"").'>
			'.$row['brand_name'].'</option>';
		}
		return $list;
	}
	public function dr_cr($type="")
	{
		$list="";
		$array=array("dr", "cr");
		foreach($array as $arr)
		{
			$list.='<option value="'.$arr.'"'.($type===$arr ? ' selected' : '').'>'.strtoupper($arr).'</option>';
		}
		return $list;
	}
	function trans_acc_type($type="")
	{
		$list="";
		$array=array("Client","Vendor","Bank","Expense", "Cash", "Staff");
		foreach($array as $val)
		{
			$list.='<option value="'.$val.'">'.$val.'</option>';
		}
		return $list;
	}
	public function all_clients($client_id="")
	{
		$list="";
		$result=$this->selectData("trans_acc", "status='active' AND trans_acc_type='Client'");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($client_id==$row['trans_acc_id'])?'selected':'').' value="'.$row['trans_acc_id'].'">
			'.$row['trans_acc_name'].'</option>';
		}
		return $list;
	}
	public function all_vendors($vendor_id="")
	{
		$list="";
		$result=$this->selectData("trans_acc", "status='active' AND trans_acc_type='Vendor'");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($vendor_id==$row['trans_acc_id'])?'selected':'').' value="'.$row['trans_acc_id'].'">
			'.$row['trans_acc_name'].'</option>';
		}
		return $list;
	}
	public function all_products($pId="")
	{
		$list="";
		$result=$this->selectData("products", "1");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($pId==$row['product_id'])?'selected':'').' value="'.$row['product_id'].'">'.$row['product_name'].'</option>';
		}
		return $list;
	}
	// banks and cash accounts
	public function cashBank_acc($accId="")
	{
		$list="";
		$result=$this->selectData("trans_acc", "status='active' AND trans_acc_type='Cash' OR trans_acc_type='Bank'");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($accId==$row['trans_acc_id'])?'selected':'').' value="'.$row['trans_acc_id'].'">
			'.$row['trans_acc_name'].'</option>';
		}
		return $list;
	}
	public function trans_code()
	{
		$code=0;
		$code=$this->u_value("trans","trans_code", "1 ORDER BY trans_id DESC LIMIT 1 ");
		$codeVal=$code+1;
		return $codeVal;
	}
	public function ob($dt_frm, $dt_to, $transacc)
	{
		date_default_timezone_set("Asia/Karachi");
		$ob=0;
		if($this->u_value("trans_acc", "dr_cr", "trans_acc_id=".$transacc."")=='dr')
		{
			$ob=$this->u_value("trans_acc", "amount", "trans_acc_id=".$transacc."");
		}
		if($this->u_value("trans_acc", "dr_cr", "trans_acc_id=".$transacc."")=='cr')
		{
			$ob='-'.$this->u_value("trans_acc", "amount", "trans_acc_id=".$transacc."");
		}
		$old_date =$dt_frm;
		$new_date = date("d-m-Y", strtotime($old_date) );
		$prev_date = date("d-m-Y", strtotime('-1 days', strtotime($new_date)) );
		$date1=$this->u_value("trans", "trans_date", "trans_acc_id='$transacc' AND status='approved' ORDER BY trans_date ASC LIMIT 1");
		$cr=$this->u_total("trans", "amount", "STR_TO_DATE(trans_date, '%d-%m-%Y') BETWEEN  
		STR_TO_DATE('".$date1."', '%d-%m-%Y') AND STR_TO_DATE('".$prev_date."', '%d-%m-%Y') AND 
		trans_acc_id='$transacc' AND dr_cr='cr' AND status='approved'");
		$dr=$this->u_total("trans", "amount", "STR_TO_DATE(trans_date, '%d-%m-%Y') BETWEEN  
		STR_TO_DATE('".$date1."', '%d-%m-%Y') AND STR_TO_DATE('".$prev_date."', '%d-%m-%Y') AND 
		trans_acc_id='$transacc' AND dr_cr='dr' AND status='approved'");
		$bal=$ob+($dr)-($cr);
		return $bal;
		//return $this->show_bal_format($ob);
	}
	public function vt($vt="")
	{
		$list="";
		$array=array("RV","PV","CD","JV");
		foreach($array as $val)
		{
			$list.='<option '.(($vt==$val)?'selected':"").' value="'.$val.'">'.$val.'</option>';
		}
		return $list;
	}
	// transaction accounts list
	// $types: optional list of trans_acc_type values to limit the list to (e.g. ['Client']).
	public function trans_acc($trans_id="", $types=array())
		{
			$list="";
			if(!empty($trans_id) && $trans_id!=0)
			{
				$where="trans_acc_id!=".(int)$trans_id."";
			}
			else
			{
				$where="1";
			}
			$types = array_values(array_intersect((array)$types, array("Client","Vendor","Bank","Expense","Cash","Staff")));
			if(!empty($types))
			{
				$where.=" AND trans_acc_type IN ('".implode("','", $types)."')";
			}
			$result=$this->selectData("trans_acc","{$where}");
			while ($row=$result->fetch_assoc()) 
			{
				$list.='<option  value="'.$row['trans_acc_id'].'">'.$row['trans_acc_name'].'</option>';
			}
			return $list;
		}
		public function trans_acc_e($trans_id="")
		{
			$list="";
			$result=$this->selectData("trans_acc","1");
			while ($row=$result->fetch_assoc()) 
			{
				$list.='<option '.(($trans_id==$row['trans_acc_id'])?'selected':"").' value="'.$row['trans_acc_id'].'">'.$row['trans_acc_name'].'</option>';
			}
			return $list;
		}
	// calcualte the total gross profit gp=gross profit	
	/**
	 * True once migrations/2026_12_12_sale_returns.sql has been run on this database
	 * (sale_return table + stock_details.sr_id). Code that reads returns checks this first,
	 * so a server that has the new files but not the migration keeps working.
	 */
	public function has_sale_returns()
	{
		static $ok = null;
		if ($ok === null) {
			$db = $this->db();
			$ok = (bool) $db->query("SHOW TABLES LIKE 'sale_return'")->num_rows
			   && (bool) $db->query("SHOW COLUMNS FROM stock_details LIKE 'sr_id'")->num_rows;
		}
		return $ok;
	}
	/**
	 * True once migrations/2026_12_15_purchase_returns.sql has been run on this database
	 * (purchase_return table + stock_details.pr_id).
	 */
	public function has_purchase_returns()
	{
		static $ok = null;
		if ($ok === null) {
			$db = $this->db();
			$ok = (bool) $db->query("SHOW TABLES LIKE 'purchase_return'")->num_rows
			   && (bool) $db->query("SHOW COLUMNS FROM stock_details LIKE 'pr_id'")->num_rows;
		}
		return $ok;
	}
	/** LEFT JOIN "ret" (ret.s_id, ret.ret_value, ret.ret_cost) of sale returns per invoice, for sale_invoice si. */
	public function sale_returns_join()
	{
		if (!$this->has_sale_returns()) return " LEFT JOIN (SELECT 0 s_id, 0 ret_value, 0 ret_cost) ret ON 1 = 0 ";
		return " LEFT JOIN (SELECT r.s_id, SUM(r.net_total) ret_value,
		                  (SELECT COALESCE(SUM(x.p_rate * x.qty), 0) FROM stock_details x JOIN sale_return y ON y.sr_id = x.sr_id
		                   WHERE y.s_id = r.s_id AND x.type = 'r') ret_cost
		           FROM sale_return r GROUP BY r.s_id) ret ON ret.s_id = si.s_id ";
	}
	public function gp($df, $dt)
	{
		$db = $this->db();
		$df = $db->real_escape_string($df);
		$dt = $db->real_escape_string($dt);
		
		// OPTIMIZED: Single query with JOIN instead of N+1 queries
		$query = "SELECT 
			si.s_id,
			si.net_total,
			si.bonus,
			COALESCE(SUM(sd.p_rate * sd.qty), 0) as total_purchase,
			COALESCE(SUM(sd.p_rate * sd.bonus_qty), 0) as total_bonus,
			COALESCE(MAX(ret.ret_value), 0) as ret_value,
			COALESCE(MAX(ret.ret_cost), 0) as ret_cost
		FROM sale_invoice si
		LEFT JOIN stock_details sd ON si.s_id = sd.si_id AND sd.type = 's'
		{$this->sale_returns_join()}
		WHERE STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')
		GROUP BY si.s_id, si.net_total, si.bonus";
		
		$result = $db->query($query);
		
		if(!$result) {
			return 0;
		}
		
		$net_sale = 0; $stp = 0; $sts = 0; $tpl = 0;
		while($row = $result->fetch_assoc())
		{
			// Sale returns on this invoice reduce both the sale value and its cost.
			$tp = $row['total_purchase'] - $row['ret_cost'];
			$tb = $row['total_bonus'];
			$net_sale = ($row['net_total']) - ($row['bonus']) - $row['ret_value'];
			$stp += $tp;
			$sts += $net_sale;
			$tpl += $net_sale - $tp;
		}
		return $tpl;
	}
	//calculate expense texp=total expense
	public function texp($df, $dt)
	{
		$db = $this->db();
		$df = $db->real_escape_string($df);
		$dt = $db->real_escape_string($dt);
		
		// OPTIMIZED: Single query with JOIN and GROUP BY instead of N+1 queries
		$query = "SELECT 
			COALESCE(SUM(t.amount), 0) as total_expense
		FROM trans_acc ta
		LEFT JOIN trans t ON ta.trans_acc_id = t.trans_acc_id 
			AND STR_TO_DATE(t.trans_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')
			AND t.status = 'approved'
		WHERE ta.trans_acc_type = 'Expense' AND ta.status = 'active'";
		
		$result = $db->query($query);
		
		if(!$result) {
			return 0;
		}
		
		$row = $result->fetch_assoc();
		return $row['total_expense'];
	}
	//=================================CMS=============================================
	function main_menu($menu_id="")
		{
			$list="";
			$query=$this->selectData("menu", "1");
			while($row=$query->fetch_assoc())
			{
				$list.='<option '.(($row['menu_id']==$menu_id)?'selected':"").' value="'.$row['menu_id'].'">'.$row['menu_name'].'</option>';
			}
			return $list;
		}
	function cat_name($cat_id)
	{
		$list="";
		$result=$this->selectData("menu_cat", "1");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($cat_id==$row['cat_id'])?'selected':"").' value="'.$row['cat_id'].'">'.$row['cat_name'].'</option>';
		}
		return $list;
	}
	function sub_cat($sub_cat_id)
	{
		$list="";
		$result=$this->selectData("sub_cat", "1");
		while($row=$result->fetch_assoc())
		{
			$list.='<option '.(($row['sub_cat_id']==$sub_cat_id)?'selected':"").' value="'.$row['sub_cat_id'].'">'.$row['sub_cat_name'].'</option>';
		}
		return $list;
	}
}

class validation extends crm {

    function empty_field() {
        echo '<div class="alert alert-danger alert-dismissable col-md-4 col-md-offset-3 empty-field" style="margin-top:10px; display:none;
		background-color: #f2dede !important;">
            <a class="close" onclick="$(\'.empty-field\').hide()">×</a>
            <strong>Error!</strong> Please Fill your Fields Properly.
        </div>';
    }
	function loader($path="")
	{
		echo'
			<div class="modal loader" id="loader" role="dialog">
				<div class="modal-dialog" style="margin-top:30%; width:11%;">
				  <!-- Modal content-->
				  <div class="">
					<div class="">
					  <img src="'.$path.'images/l_ajax_loader.gif" />
					</div>
					<!--modal-body-->
				  </div>
				  <!--model-content-->
				</div>
			</div>
			<!-- loader-->
			';
	}
}
$cm=new crm();
$dashboard=new dashBoard();
?>
