<?php
// ============================================
// INDEX.PHP - Public Viewer & Analytics
// ============================================

require_once __DIR__ . '/core/config.php';

$templates = json_decode(file_get_contents(__DIR__ . '/config/inspection_items.json'), true);

$monthList = [
    'Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mart', 'Apr' => 'Apr', 
    'Mei' => 'Mei', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Ags' => 'Agust', 
    'Sep' => 'Sept', 'Okt' => 'Okt', 'Nov' => 'Nov', 'Des' => 'Des'
];

$areaKey = $_GET['area'] ?? 'sparepart';
$tahun = $_GET['tahun'] ?? date('Y');
if (!array_key_exists($areaKey, $templates)) $areaKey = 'sparepart';

$template = $templates[$areaKey];
$items = $template['items'];
$areaName = $template['area_name'];

$savedDetails = [];
$areaNameEsc = $conn->real_escape_string($areaName);
$result = $conn->query("SELECT id FROM inspections WHERE area = '$areaNameEsc' AND tahun = $tahun LIMIT 1");

$chartData = array_fill_keys(array_keys($monthList), 0);
$totalItems = count($items);

if ($result && $result->num_rows > 0) {
    $inspection = $result->fetch_assoc();
    $details = $conn->query("SELECT * FROM inspection_details WHERE inspection_id = " . $inspection['id']);
    while ($row = $details->fetch_assoc()) {
        $bulanData = json_decode($row['bulan'], true) ?? [];
        $savedDetails[$row['item_name']] = [
            'bulan' => $bulanData,
            'keterangan' => $row['keterangan']
        ];
        
        // Calculate chart compliance
        foreach ($bulanData as $mKey => $isChecked) {
            if ($isChecked) {
                $chartData[$mKey]++;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Audit Racking - Public View</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Custom Checkbox styles for read-only view */
        input[type="checkbox"] {
            appearance: none;
            background-color: #fff;
            margin: 0;
            font: inherit;
            color: currentColor;
            width: 1.15em;
            height: 1.15em;
            border: 2px solid #cbd5e1;
            border-radius: 0.15em;
            display: grid;
            place-content: center;
        }
        input[type="checkbox"]::before {
            content: "";
            width: 0.65em;
            height: 0.65em;
            transform: scale(0);
            transition: 120ms transform ease-in-out;
            box-shadow: inset 1em 1em #004b93;
            transform-origin: bottom left;
            clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
        }
        input[type="checkbox"]:checked::before {
            transform: scale(1);
        }
        input[type="checkbox"]:disabled {
            background-color: #e2e8f0;
            border-color: #cbd5e1;
            opacity: 0.8;
        }
        input[type="checkbox"]:disabled:checked::before {
            box-shadow: inset 1em 1em #64748b;
        }
    </style>
</head>
<body class="bg-[#F1F5F9] font-['Plus_Jakarta_Sans'] text-slate-800 antialiased selection:bg-[#004b93] selection:text-white pb-20">

    <!-- TOP NAVBAR -->
    <nav class="bg-white border-b border-slate-200 px-6 md:px-12 py-4 flex justify-between items-center sticky top-0 z-50 shadow-sm">
        <div class="flex items-center gap-6">
            <img src="https://i.pinimg.com/originals/9a/50/f6/9a50f6311898fcdab626309993f61542.png" alt="AQUA Logo" class="h-10">
            <div class="hidden md:block w-px h-10 bg-slate-200"></div>
            <div class="hidden md:flex flex-col">
                <h1 class="text-sm font-black text-slate-900 uppercase tracking-widest">Sistem Audit</h1>
                <p class="text-[10px] font-bold text-[#004b93] uppercase tracking-widest">Public Viewer Mode</p>
            </div>
        </div>
        <div>
            <a href="pages/login.php" class="flex items-center gap-2 px-6 py-2.5 bg-blue-50 text-[#004b93] rounded-xl hover:bg-[#004b93] hover:text-white transition-all font-black text-[11px] uppercase tracking-widest shadow-sm border border-blue-100">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
                Login Admin
            </a>
        </div>
    </nav>

    <main class="max-w-[1400px] mx-auto mt-10 px-4 md:px-8">
        
        <!-- HEADER & FILTER -->
        <div class="bg-white rounded-[2rem] p-8 md:p-10 mb-8 border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h2 class="text-3xl font-black text-slate-900 uppercase tracking-tight mb-2"><?= htmlspecialchars($template['title']) ?></h2>
                <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-8 mt-4 md:mt-2">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-black text-slate-400 uppercase w-12">Area:</span>
                        <span class="text-[12px] font-black text-[#004b93] uppercase tracking-widest"><?= htmlspecialchars($areaName) ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-black text-slate-400 uppercase w-12">Tahun:</span>
                        <span class="text-[12px] font-black text-[#00a3e0] uppercase tracking-widest"><?= htmlspecialchars($tahun) ?></span>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-3 px-4 py-3 bg-slate-50 rounded-xl border border-slate-200">
                    <i data-lucide="map" class="w-4 h-4 text-slate-500"></i>
                    <select id="areaFilter" onchange="applyFilters()" class="bg-transparent text-[11px] font-black text-slate-800 uppercase focus:outline-none border-none p-0 cursor-pointer w-28">
                        <?php foreach ($templates as $key => $t): ?>
                            <option value="<?= $key ?>" <?= $areaKey === $key ? 'selected' : '' ?>><?= htmlspecialchars($t['area_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-center gap-3 px-4 py-3 bg-slate-50 rounded-xl border border-slate-200">
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-500"></i>
                    <select id="yearFilter" onchange="applyFilters()" class="bg-transparent text-[11px] font-black text-slate-800 uppercase focus:outline-none border-none p-0 cursor-pointer w-16">
                        <?php for($i=2030; $i>=2023; $i--): ?>
                            <option value="<?= $i ?>" <?= $tahun == $i ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- MASTER CONTENT AREA (READ ONLY) -->
        <div class="flex flex-col xl:flex-row border border-slate-200 bg-white overflow-hidden shadow-sm rounded-[2rem] mb-10 w-full relative">
            <!-- LEFT: RACK IMAGE -->
            <div class="xl:w-72 bg-slate-50 flex items-center justify-center p-4 relative flex-shrink-0">
                <?php if ($areaKey === 'chemical'): ?>
                    <img src="https://images.unsplash.com/photo-1581091226833-2a5120783571?q=80&w=2000&auto=format&fit=crop" class="w-full h-48 xl:h-full object-cover rounded-[1.5rem] grayscale brightness-90 shadow-sm border border-slate-200">
                <?php else: ?>
                    <img src="https://images.unsplash.com/photo-1553413077-190dd305871c?q=80&w=2000&auto=format&fit=crop" class="w-full h-48 xl:h-full object-cover rounded-[1.5rem] grayscale brightness-90 shadow-sm border border-slate-200">
                <?php endif; ?>
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/40 to-transparent rounded-[1.5rem] m-4 pointer-events-none"></div>
                <p class="absolute bottom-6 left-8 text-white font-black uppercase tracking-widest text-[10px] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-400"></span> Live View
                </p>
                <div class="absolute top-6 left-8 px-3 py-1 bg-white/20 backdrop-blur-md rounded border border-white/30 text-white font-black text-[9px] uppercase tracking-widest">Read Only</div>
            </div>

            <!-- RIGHT: INSPECTION TABLE -->
            <div class="flex-1 overflow-x-auto p-4 border-l border-slate-100">
                <table class="w-full border-collapse min-w-[1000px]">
                    <thead>
                        <tr>
                            <th rowspan="2" class="w-8 flex-shrink-0 text-center text-slate-400 font-bold border-r border-slate-100 pb-2">#</th>
                            <th rowspan="2" class="min-w-[200px] text-center text-[11px] uppercase tracking-[0.2em] text-slate-900 font-black border-r border-slate-100 pb-2">KOMPONEN INSPEKSI</th>
                            <th rowspan="2" class="w-24 text-center text-[10px] uppercase tracking-widest text-slate-500 font-bold border-r border-slate-100 leading-tight pb-2">SYARAT<br>KONDISI</th>
                            <th colspan="12" class="text-center bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-[0.2em] text-slate-800 font-black py-3 border-r border-slate-100 rounded-t-xl">STATUS BULANAN</th>
                            <th rowspan="2" class="min-w-[150px] text-center text-[11px] uppercase tracking-[0.2em] text-slate-900 font-black pb-2">CATATAN</th>
                        </tr>
                        <tr class="bg-slate-50">
                            <?php foreach ($monthList as $key => $label): ?>
                                <th class="w-8 text-[9px] text-center p-2 font-black text-slate-400 uppercase tracking-widest border-r border-slate-100 last:border-r-0"><?= strtoupper($label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $item): ?>
                            <tr class="hover:bg-slate-50 transition-colors border-b border-slate-100 last:border-b-0">
                                <td class="text-center font-bold text-slate-400 text-xs py-4 border-r border-slate-100">
                                    <?= $idx + 1 ?>
                                </td>
                                <td class="px-5 font-bold text-slate-900 py-4 leading-snug border-r border-slate-100 text-[13px]">
                                    <?= htmlspecialchars($item['name']) ?>
                                </td>
                                <td class="text-center text-[10px] font-bold text-slate-500 px-3 leading-snug border-r border-slate-100">
                                    <?= htmlspecialchars($item['kondisi'] ?? $item['jumlah'] ?? '') ?>
                                </td>
                                <?php foreach ($monthList as $key => $label): ?>
                                    <td class="p-0 text-center align-middle border-r border-slate-100 w-10">
                                        <div class="flex justify-center p-2">
                                            <input type="checkbox" disabled
                                                <?= isset($savedDetails[$item['name']]['bulan'][$key]) && $savedDetails[$item['name']]['bulan'][$key] ? 'checked' : '' ?>>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                                <td class="p-3">
                                    <div class="text-[11px] font-bold text-slate-600 w-full px-3 py-2 bg-slate-50/50 rounded-lg italic break-words min-h-[32px] flex items-center border border-slate-100/50">
                                        <?= htmlspecialchars($savedDetails[$item['name']]['keterangan'] ?? '-') ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ANALYTICS CHART SECTION -->
        <div class="bg-white rounded-[2rem] p-8 md:p-10 border border-slate-200 shadow-sm mb-10 w-full xl:w-3/4 mx-auto">
            <div class="flex items-center gap-4 mb-10 pb-6 border-b border-slate-100">
                <div class="w-12 h-12 bg-blue-50 rounded-2xl flex items-center justify-center text-[#004b93]">
                    <i data-lucide="bar-chart-2" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-[16px] font-black uppercase text-slate-900 tracking-widest">Tingkat Kepatuhan Bulanan</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mt-1">Total Komponen Standar Inspeksi (<?= $totalItems ?> ITEM)</p>
                </div>
            </div>
            
            <div class="relative h-[350px] w-full">
                <canvas id="complianceChart"></canvas>
            </div>
        </div>

    </main>

    <!-- FOOTER -->
    <footer class="text-center py-6 pb-12">
        <p class="text-[10px] text-slate-400 font-black uppercase tracking-[0.2em]">
            &copy; 2026 PT. Tirta Investama Mekarsari
        </p>
        <p class="text-[9px] text-slate-300 font-bold tracking-widest mt-2">AUDIT SYSTEM VIEWER</p>
    </footer>

    <script>
        lucide.createIcons();
        
        function applyFilters() {
            const area = document.getElementById('areaFilter').value;
            const year = document.getElementById('yearFilter').value;
            window.location.href = `index.php?area=` + area + `&tahun=` + year;
        }

        // Setup Chart
        const ctx = document.getElementById('complianceChart').getContext('2d');
        const rawData = <?= json_encode(array_values($chartData)) ?>;
        const totalItems = <?= $totalItems ?>;
        const labels = <?= json_encode(array_values($monthList)) ?>;
        
        // Convert to percentage
        const percentages = rawData.map(val => totalItems > 0 ? ((val / totalItems) * 100).toFixed(1) : 0);

        // Gradient for Bars
        let gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, '#004b93'); // Aqua Navy
        gradient.addColorStop(1, '#71c5e8'); // Aqua Light Cyan

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Tingkat Kepatuhan',
                    data: percentages,
                    backgroundColor: gradient,
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.6,
                    hoverBackgroundColor: '#00a3e0'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleFont: { family: 'Plus Jakarta Sans', size: 13, weight: 'bold' },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 13, weight: '600' },
                        padding: 14,
                        cornerRadius: 12,
                        yAlign: 'bottom',
                        callbacks: {
                            label: function(context) {
                                let cValue = rawData[context.dataIndex];
                                return context.parsed.y + '% Sesuai (' + cValue + ' dari ' + totalItems + ' Item)';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { 
                            color: '#f1f5f9',
                            drawBorder: false 
                        },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                            color: '#94a3b8',
                            callback: function(value) { return value + '%' },
                            padding: 12
                        },
                        border: { display: false }
                    },
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                            color: '#64748b',
                            padding: 12
                        },
                        border: { display: false }
                    }
                },
                animation: {
                    y: {
                        duration: 1500,
                        easing: 'easeOutQuart'
                    }
                }
            }
        });
    </script>
</body>
</html>
