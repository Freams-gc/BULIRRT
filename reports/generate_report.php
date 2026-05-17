<?php
require_once '../config.php';
requireRole(['admin', 'dean']);

$page_title = 'Analytics & Reports';
$page_scripts = [];

// ── Graphical Analytics Data Fetching ────────────────────────────────────────

$conn = getDB();

// 1. Claims Status Distribution
$res = $conn->query("SELECT status, COUNT(*) as count FROM claims GROUP BY status");
$claims_status_raw = [];
if ($res) { while ($row = $res->fetch_assoc()) { $claims_status_raw[] = $row; } }
$claims_status_data = [
    'pending' => 0, 
    'under_review' => 0, 
    'verified' => 0, 
    'claim_verification_required' => 0,
    'approved' => 0, 
    'rejected' => 0, 
    'escalated' => 0
];
foreach($claims_status_raw as $row) {
    if (isset($claims_status_data[$row['status']])) {
        $claims_status_data[$row['status']] = (int)$row['count'];
    }
}

// 2. Lost Items by Category
$res = $conn->query("SELECT category, COUNT(*) as count FROM lost_items GROUP BY category ORDER BY count DESC");
$cat_raw = [];
if ($res) { while ($row = $res->fetch_assoc()) { $cat_raw[] = $row; } }
$cat_labels = [];
$cat_counts = [];
foreach($cat_raw as $row) {
    $cat_labels[] = $row['category'];
    $cat_counts[] = (int)$row['count'];
}

// 3. Items Reported Over Time (Last 30 Days)
$thirty_days_ago = date('Y-m-d', strtotime('-30 days'));
$dates = [];
$lost_trend = [];
$found_trend = [];

// Initialize array with last 30 dates
for($i = 30; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dates[$d] = true;
    $lost_trend[$d] = 0;
    $found_trend[$d] = 0;
}

$res = $conn->query("SELECT DATE(reported_date) as d, COUNT(*) as c FROM lost_items WHERE reported_date >= '$thirty_days_ago' GROUP BY DATE(reported_date)");
if ($res) { while($r = $res->fetch_assoc()) { if(isset($lost_trend[$r['d']])) $lost_trend[$r['d']] = (int)$r['c']; } }

$res = $conn->query("SELECT DATE(reported_date) as d, COUNT(*) as c FROM found_items WHERE reported_date >= '$thirty_days_ago' GROUP BY DATE(reported_date)");
if ($res) { while($r = $res->fetch_assoc()) { if(isset($found_trend[$r['d']])) $found_trend[$r['d']] = (int)$r['c']; } }

$trend_labels = array_keys($dates);
$trend_lost_data = array_values($lost_trend);
$trend_found_data = array_values($found_trend);


// ── Tabular Data Reporting Logic ─────────────────────────────────────────────

$reportTypes = [
    'lost_items' => 'Lost Items',
    'found_items' => 'Found Items',
    'claims' => 'Claims',
    'users' => 'Users',
    'audit_logs' => 'Audit Logs',
];

$selectedType = $_POST['report_type'] ?? 'lost_items';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$action = $_POST['action'] ?? 'view';

$filters = [];
$params = [];
$types = '';
$query = '';

if ($startDate) {
    $filters[] = "DATE(reported_date) >= ?";
    $params[] = $startDate;
    $types .= 's';
}
if ($endDate) {
    $filters[] = "DATE(reported_date) <= ?";
    $params[] = $endDate;
    $types .= 's';
}

switch ($selectedType) {
    case 'found_items':
        $query = "SELECT f.found_id AS ID, u.name AS UserName, f.title AS Title, f.category AS Category, f.date_found AS Date, f.location_found AS Location, f.status AS Status, f.reported_date AS ReportedOn FROM found_items f JOIN users u ON f.user_id = u.user_id";
        break;
    case 'claims':
        $query = "SELECT c.claim_id AS ID, u.name AS Claimant, l.title AS LostItem, f.title AS FoundItem, c.status AS Status, c.submitted_date AS SubmittedOn FROM claims c LEFT JOIN users u ON c.claimant_id = u.user_id LEFT JOIN lost_items l ON c.lost_id = l.lost_id LEFT JOIN found_items f ON c.found_id = f.found_id";
        break;
    case 'users':
        $query = "SELECT user_id AS ID, name AS Name, email AS Email, role AS Role, status AS Status, registration_date AS RegisteredOn FROM users";
        break;
    case 'audit_logs':
        $query = "SELECT log_id AS ID, user_id AS UserID, action AS Action, entity_type AS EntityType, entity_id AS EntityID, old_value AS OldValue, new_value AS NewValue, timestamp AS Timestamp FROM audit_logs";
        break;
    default:
        $query = "SELECT l.lost_id AS ID, u.name AS UserName, l.title AS Title, l.category AS Category, l.date_lost AS Date, l.location_lost AS Location, l.status AS Status, l.reported_date AS ReportedOn FROM lost_items l JOIN users u ON l.user_id = u.user_id";
        break;
}

if (in_array($selectedType, ['lost_items', 'found_items', 'audit_logs']) && (!empty($startDate) || !empty($endDate))) {
    if ($selectedType === 'audit_logs') {
        $filters = []; $params = []; $types = '';
        if ($startDate) { $filters[] = "DATE(timestamp) >= ?"; $params[] = $startDate; $types .= 's'; }
        if ($endDate) { $filters[] = "DATE(timestamp) <= ?"; $params[] = $endDate; $types .= 's'; }
    }
    if(!empty($filters)) {
        $query .= ' WHERE ' . implode(' AND ', $filters);
    }
}

$query .= ' ORDER BY 1 DESC';

$reportData = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        if (!empty($params)) { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
    }

    if ($action === 'download') {
        $filename = $reportTypes[$selectedType] . '_report_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        if (!empty($reportData)) {
            fputcsv($output, array_keys($reportData[0]));
            foreach ($reportData as $row) { fputcsv($output, $row); }
        }
        fclose($output);
        exit();
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
@media print {
    .sidebar, .navbar, .btn-group, form, .vault-header:not(:first-of-type), .vault-header h2, .badge, .no-print {
        display: none !important;
    }
    .col-md-3, .col-lg-2 { display: none !important; }
    .col-md-9, .col-lg-10 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
    .container-fluid { padding: 0 !important; }
    .p-4 { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    .table { width: 100% !important; border-collapse: collapse !important; }
    .table th, .table td { border: 1px solid #dee2e6 !important; font-size: 10pt !important; }
    body { background: white !important; color: black !important; }
    .vault-title { color: black !important; border-bottom: 2px solid black !important; padding-bottom: 10px; margin-bottom: 20px; }
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>
        <div class="col-md-9 col-lg-10">
            <div class="p-4" style="max-width: 1300px; margin: 0 auto; background: var(--bg-color); min-height: calc(100vh - 60px);">
                
                <div class="vault-header mb-4 no-print">
                    <h1 class="vault-title"><i class="fas fa-chart-pie me-2 text-primary"></i>Analytics & Reports</h1>
                </div>

                <div id="report-content">
                    <!-- Graphs Section -->
                    <div class="row g-4 mb-5" id="analytics-graphs">
                    <!-- Trends Line Chart -->
                    <div class="col-lg-8">
                        <div class="card h-100">
                            <div class="card-header border-bottom-0 pb-0 bg-transparent">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-chart-line me-2 text-info"></i>Items Reported (Last 30 Days)</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="trendChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Claims Status Doughnut -->
                    <div class="col-lg-4">
                        <div class="card h-100">
                            <div class="card-header border-bottom-0 pb-0 bg-transparent">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-tasks me-2 text-warning"></i>Claims Resolution Status</h6>
                            </div>
                            <div class="card-body d-flex justify-content-center">
                                <canvas id="statusChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Category Bar Chart -->
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header border-bottom-0 pb-0 bg-transparent">
                                <h6 class="mb-0 fw-bold"><i class="fas fa-tags me-2 text-success"></i>Lost Items by Category</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="categoryChart" height="80"></canvas>
                            </div>
                        </div>
                    </div>
                </div> <!-- End analytics-graphs row -->
            </div> <!-- End report-content -->

                <!-- Report Generation Section -->
                <div class="vault-header mt-5 mb-4 border-top pt-4 no-print">
                    <h2 class="vault-title fs-4"><i class="fas fa-file-export me-2 text-secondary"></i>Generate Tabular Reports</h2>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <form method="post" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-bold small text-muted">Data Source</label>
                                <select name="report_type" class="form-select">
                                    <?php foreach ($reportTypes as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $selectedType === $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small text-muted">Start Date (Optional)</label>
                                <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small text-muted">End Date (Optional)</label>
                                <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>" class="form-control">
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" name="action" value="view" class="btn btn-primary w-50">
                                    <i class="fas fa-table me-1"></i>View
                                </button>
                                <div class="btn-group w-50">
                                    <button type="submit" name="action" value="download" class="btn btn-success">
                                        <i class="fas fa-file-csv me-1"></i>CSV
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="exportToPDF()">
                                        <i class="fas fa-file-pdf me-1"></i>PDF
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabular Data Display -->
                <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'view'): ?>
                    <div class="card" id="tabular-report">
                        <div class="card-header bg-transparent border-bottom">
                            <h6 class="mb-0 fw-bold">Report Results <span class="badge bg-secondary ms-2"><?php echo count($reportData); ?> rows</span></h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($reportData)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover table-borderless align-middle mb-0 text-sm">
                                        <thead class="table-light">
                                            <tr>
                                                <?php foreach (array_keys($reportData[0]) as $field): ?>
                                                    <th class="py-3 px-4 text-uppercase text-secondary" style="font-size: 0.75rem; letter-spacing: 0.5px;"><?php echo htmlspecialchars($field); ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reportData as $row): ?>
                                                <tr class="border-bottom">
                                                    <?php foreach ($row as $value): ?>
                                                        <td class="py-3 px-4"><?php echo htmlspecialchars($value); ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="p-5 text-center text-muted">
                                    <i class="fas fa-search-minus fa-3x mb-3 opacity-25"></i>
                                    <p class="mb-0">No data found for the applied filters.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<!-- html2pdf library (only for this page) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<!-- Chart.js Initialization -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    console.log("Initializing BULIIRT Analytics...");
    
    if (typeof Chart === 'undefined') {
        console.error("Chart.js library is not loaded. Ensure header.php includes it.");
        return;
    }

    // Detect theme for colors
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#cbd5e1' : '#64748b';
    const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';

    Chart.defaults.font.family = "'Inter', -apple-system, sans-serif";
    Chart.defaults.color = textColor;
    
    // 1. Trend Line Chart
    try {
        const trendEl = document.getElementById('trendChart');
        if (trendEl) {
            new Chart(trendEl.getContext('2d'), {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($trend_labels); ?>,
                    datasets: [
                        {
                            label: 'Lost Items',
                            data: <?php echo json_encode($trend_lost_data); ?>,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Found Items',
                            data: <?php echo json_encode($trend_found_data); ?>,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', labels: { color: textColor } } },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            ticks: { color: textColor, precision: 0 },
                            grid: { color: gridColor }
                        },
                        x: { 
                            ticks: { color: textColor },
                            grid: { display: false } 
                        }
                    }
                }
            });
            console.log("Trend Chart Initialized");
        }
    } catch (e) { console.error("Trend Chart Error:", e); }

    // 2. Status Doughnut Chart
    try {
        const statusEl = document.getElementById('statusChart');
        if (statusEl) {
            const statusData = <?php echo json_encode(array_values($claims_status_data)); ?>;
            const statusLabels = <?php echo json_encode(array_keys($claims_status_data)); ?>;
            
            new Chart(statusEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels.map(l => l.charAt(0).toUpperCase() + l.slice(1).replace(/_/g, ' ')),
                    datasets: [{
                        data: statusData,
                        backgroundColor: ['#f59e0b', '#3b82f6', '#0ea5e9', '#6366f1', '#10b981', '#ef4444', '#8b5cf6'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, color: textColor } }
                    },
                    cutout: '70%'
                }
            });
            console.log("Status Chart Initialized");
        }
    } catch (e) { console.error("Status Chart Error:", e); }

    // 3. Category Bar Chart
    try {
        const catEl = document.getElementById('categoryChart');
        if (catEl) {
            new Chart(catEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($cat_labels); ?>,
                    datasets: [{
                        label: 'Lost Items',
                        data: <?php echo json_encode($cat_counts); ?>,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            grid: { color: gridColor, borderDash: [2, 4] }, 
                            ticks: { color: textColor, precision: 0 } 
                        },
                        x: { 
                            grid: { display: false },
                            ticks: { color: textColor }
                        }
                    }
                }
            });
            console.log("Category Chart Initialized");
        }
    } catch (e) { console.error("Category Chart Error:", e); }
});
</script>

<!-- html2pdf library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function exportToPDF() {
    // Get the container to capture
    const mainContent = document.querySelector('.col-md-9') || document.querySelector('.col-lg-10');
    if (!mainContent) return;

    // Elements to hide during PDF generation
    const noPrintElements = mainContent.querySelectorAll('.no-print, form, .btn, .vault-header');
    
    // Store original display values
    const originalDisplays = [];
    noPrintElements.forEach(el => {
        originalDisplays.push(el.style.display);
        el.style.display = 'none';
    });

    // Create a temporary header for the PDF
    const pdfHeader = document.createElement('div');
    pdfHeader.innerHTML = '<h2 style="color: black; border-bottom: 2px solid black; padding-bottom: 10px; margin-bottom: 20px;">BULIIRT System Report - <?php echo date("Y-m-d H:i"); ?></h2>';
    mainContent.insertBefore(pdfHeader, mainContent.firstChild);

    // Apply specific styles for PDF generation to ensure full width
    const originalWidth = mainContent.style.width;
    const originalMaxWidth = mainContent.style.maxWidth;
    mainContent.style.width = '100%';
    mainContent.style.maxWidth = '100%';

    const opt = {
        margin:       [0.5, 0.5, 0.5, 0.5],
        filename:     'BULIIRT_Report_<?php echo date("Y-m-d_His"); ?>.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true, windowWidth: document.body.scrollWidth },
        jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' },
        pagebreak:    { mode: ['css', 'legacy'] }
    };

    // Generate PDF
    html2pdf().set(opt).from(mainContent).toPdf().get('pdf').then(function(pdf) {
        // Restore elements after PDF is generated
        mainContent.removeChild(pdfHeader);
        mainContent.style.width = originalWidth;
        mainContent.style.maxWidth = originalMaxWidth;
        noPrintElements.forEach((el, index) => {
            el.style.display = originalDisplays[index];
        });
    }).save().catch(function(err) {
        console.error("PDF generation error: ", err);
        // Restore elements on error as well
        if (mainContent.contains(pdfHeader)) {
            mainContent.removeChild(pdfHeader);
        }
        mainContent.style.width = originalWidth;
        mainContent.style.maxWidth = originalMaxWidth;
        noPrintElements.forEach((el, index) => {
            el.style.display = originalDisplays[index];
        });
    });
}
</script>

<?php include '../includes/footer.php'; ?>