<?php
require_once'../inc.func.php';
session_start();
$db=$cm->db();
$db->set_charset("utf8");

// Get date range from parameters
$df = isset($_GET['df']) && !empty($_GET['df']) ? $_GET['df'] : $cm->today();
$dt = isset($_GET['dt']) && !empty($_GET['dt']) ? $_GET['dt'] : $cm->today();

$whereArray = array();

if(!empty($df) && !empty($dt))
{
    $df_safe = $db->real_escape_string($df);
    $dt_safe = $db->real_escape_string($dt);
    $whereArray[]="STR_TO_DATE(sd.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df_safe', '%d-%m-%Y') AND STR_TO_DATE('$dt_safe', '%d-%m-%Y')";
}

$sWhere = implode(" AND ", $whereArray);

// Get top products
$query = "SELECT 
    SUM(sd.qty) AS total_qty,
    sd.product_id,
    COALESCE(p.product_name, 'Unknown Product') as product_name
FROM stock_details sd
LEFT JOIN products p ON sd.product_id = p.product_id
WHERE {$sWhere}
GROUP BY sd.product_id, p.product_name
ORDER BY total_qty DESC
LIMIT 50";

$result = $db->query($query);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Top Products Sale Report</title>
<link href="../bootstrap/css/printXo.css" type="text/css" rel="stylesheet">
<style type="text/css">
body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 20px;
    background: #fff;
}

.print-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
}

.header-section {
    text-align: center;
    border-bottom: 3px solid #333;
    padding-bottom: 20px;
    margin-bottom: 30px;
}

.logo {
    max-width: 150px;
    height: auto;
    margin-bottom: 10px;
}

.company-name {
    font-size: 28px;
    font-weight: bold;
    color: #333;
    margin: 10px 0;
    text-transform: uppercase;
}

.company-tagline {
    font-size: 14px;
    color: #666;
    font-style: italic;
}

.report-title {
    font-size: 24px;
    font-weight: bold;
    color: #444;
    margin: 20px 0 10px 0;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.date-range {
    text-align: center;
    font-size: 14px;
    color: #666;
    margin-bottom: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    font-size: 12px;
}

.info-item {
    color: #555;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    font-size: 13px;
}

thead th {
    background: #2c3e50;
    color: white;
    padding: 12px 8px;
    text-align: left;
    font-weight: bold;
    border: 1px solid #34495e;
}

tbody td {
    padding: 10px 8px;
    border: 1px solid #ddd;
}

tbody tr:nth-child(even) {
    background: #f9f9f9;
}

tbody tr:hover {
    background: #f0f0f0;
}

.text-center {
    text-align: center;
}

.text-right {
    text-align: right;
}

.footer-section {
    margin-top: 40px;
    padding-top: 20px;
    border-top: 2px solid #ddd;
    text-align: center;
    font-size: 11px;
    color: #777;
}

.total-row {
    background: #ecf0f1 !important;
    font-weight: bold;
    font-size: 14px;
}

.close-btn {
    position: fixed;
    top: 10px;
    right: 10px;
    padding: 10px 20px;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    z-index: 1000;
}

.close-btn:hover {
    background: #c0392b;
}

@media print {
    body {
        padding: 10px;
    }
    
    .print-container {
        padding: 10px;
    }
    
    @page {
        margin: 1cm;
    }
    
    tbody tr:hover {
        background: inherit;
    }
    
    .close-btn {
        display: none;
    }
}
</style>
<script type="text/javascript">
    function print_data() {
        window.print();
    }
    
    window.onload = function() {
        print_data();
    }
    
    // Close window after print dialog is closed (whether printed or cancelled)
    window.onafterprint = function() {
        window.close();
    };
    
    // For older browsers, also close when user navigates away or cancels
    var isPrinting = false;
    window.onbeforeprint = function() {
        isPrinting = true;
    };
    
    // Detect if print was cancelled (window still has focus after a short delay)
    setTimeout(function() {
        if (!isPrinting) {
            // If print dialog was cancelled immediately
            window.close();
        }
    }, 1000);
</script>
</head>
<body>
<!-- Close Button (hidden when printing) -->
<button class="close-btn" onclick="window.close()">✕ Close Window</button>

<div class="print-container">
    <!-- Header Section -->
    <div class="header-section">
        <?php $biz = $cm->biz(); if(file_exists('../'.$biz['logo_sm'])): ?>
        <img src="../<?php echo $biz['logo_sm']; ?>" alt="Company Logo" class="logo">
        <?php endif; ?>
        <div class="company-name"><?php echo htmlspecialchars($biz['name']); ?></div>
        <div class="company-tagline"><?php echo htmlspecialchars($biz['tagline']); ?></div>
    </div>

    <!-- Report Title -->
    <div class="report-title">Top Products Sale Report</div>
    
    <!-- Date Range -->
    <div class="date-range">
        <strong>Period:</strong> <?php echo $df; ?> to <?php echo $dt; ?>
    </div>

    <!-- Info Row -->
    <div class="info-row">
        <div class="info-item">
            <strong>Print Date:</strong> <?php echo $cm->current_dt(); ?>
        </div>
        <div class="info-item">
            <strong>Printed By:</strong> <?php echo isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Admin'; ?>
        </div>
    </div>

    <!-- Products Table -->
    <table>
        <thead>
            <tr>
                <th width="10%" class="text-center">Rank</th>
                <th width="60%">Product Name</th>
                <th width="30%" class="text-right">Total Quantity Sold</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $count = 1;
            $total_qty = 0;
            
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $total_qty += $row['total_qty'];
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $count++; ?></td>
                        <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                        <td class="text-right"><?php echo number_format($row['total_qty']); ?></td>
                    </tr>
                    <?php
                }
            } else {
                ?>
                <tr>
                    <td colspan="3" class="text-center">No data found for the selected period</td>
                </tr>
                <?php
            }
            ?>
            
            <?php if($total_qty > 0): ?>
            <tr class="total-row">
                <td colspan="2" class="text-right"><strong>TOTAL QUANTITY SOLD:</strong></td>
                <td class="text-right"><strong><?php echo number_format($total_qty); ?></strong></td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Footer Section -->
    <div class="footer-section">
        <p>This is a computer-generated report. Generated on <?php echo date('d-m-Y H:i:s'); ?></p>
        <p>© <?php echo date('Y'); ?> <?php echo htmlspecialchars($biz['name']); ?> - All Rights Reserved</p>
    </div>
</div>
</body>
</html>
