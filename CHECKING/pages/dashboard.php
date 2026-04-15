<?php
// ============================================
// DASHBOARD.PHP - Aqua Premium Royale
// ============================================

require_once __DIR__ . '/../core/auth.php';
cek_login();
$user = get_user();
if (!$user) { header('Location: login.php'); exit; }

$templates = json_decode(file_get_contents(__DIR__ . '/../config/inspection_items.json'), true);

$monthList = [
    'Jan' => 'Jan', 
    'Feb' => 'Feb', 
    'Mar' => 'Mart', 
    'Apr' => 'Apr', 
    'Mei' => 'Mei', 
    'Jun' => 'Jun', 
    'Jul' => 'Jul', 
    'Ags' => 'Agust', 
    'Sep' => 'Sept', 
    'Okt' => 'Okt', 
    'Nov' => 'Nov', 
    'Des' => 'Des'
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
if ($result && $result->num_rows > 0) {
    $inspection = $result->fetch_assoc();
    $details = $conn->query("SELECT * FROM inspection_details WHERE inspection_id = " . $inspection['id']);
    while ($row = $details->fetch_assoc()) {
        $savedDetails[$row['item_name']] = [
            'bulan' => json_decode($row['bulan'], true) ?? [],
            'keterangan' => $row['keterangan']
        ];
    }
}

$activePage = 'dashboard';
include __DIR__ . '/../components/sidebar.php';
?>

<?php
// Auto-add 'plant' column if not exists
$checkPlant = $conn->query("SHOW COLUMNS FROM users LIKE 'plant'");
if ($checkPlant && $checkPlant->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN `plant` varchar(255) DEFAULT NULL AFTER `departemen`");
    // Refresh user data
    $user = get_user();
}

// Indonesian day & month names
$hariList = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$bulanListIndo = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$hariIni = $hariList[date('l')] . ', ' . date('d') . ' ' . $bulanListIndo[(int)date('m')] . ' ' . date('Y');
$jamIni = date('H.i.s');
$userInitial = strtoupper(substr($user['name'] ?? 'U', 0, 1));
$userRole = ucfirst($user['peran'] ?? $user['role'] ?? 'User');
?>

<!-- WRAPPER TO ENSURE VERTICAL STACKING -->
<div class="flex flex-col items-center w-full pb-10">

    <!-- WELCOME DASHBOARD CARD (REPRODUCTION FROM VERSION 3 SCREENSHOT) -->
    <div class="welcome-card-v3 no-print">
        <div class="welcome-flex-container">
            <!-- Left: Main Information (Greetings) -->
            <div class="welcome-left-content">
                <div class="welcome-title-row-v3">
                    <i data-lucide="gauge" class="welcome-gauge-icon"></i>
                    <span class="welcome-dashboard-label">Dashboard</span>
                </div>
                <h2 class="welcome-greeting-v3">Selamat datang, <?= htmlspecialchars($user['name'] ?? 'USER') ?>!</h2>
                <div class="welcome-meta-row-v3">
                    <span class="welcome-dept-plant">
                        Departemen: <?= htmlspecialchars($user['departemen'] ?? '-') ?> | Plant: <?= htmlspecialchars($user['plant'] ?? '-') ?>
                    </span>
                    <span class="welcome-badge-v3"><?= $userRole ?></span>
                </div>
                <div class="welcome-time-row-v3">
                    <i data-lucide="clock" class="welcome-clock-icon"></i>
                    <span id="realtime-clock"><?= $hariIni ?> • <?= $jamIni ?></span>
                </div>
            </div>

            <!-- Right: Profile Info (Text Avatar) -->
            <div class="welcome-right-profile">
                <!-- Text-based Initial Avatar -->
                <div class="welcome-avatar-ring">
                    <span class="welcome-avatar-initial"><?= $userInitial ?></span>
                </div>
                <span class="welcome-handle-v3">@<?= strtolower($user['username'] ?? $user['name'] ?? 'user') ?></span>
            </div>
        </div>
    </div>

    <div class="royale-card px-8 py-10">
    
    <?php 
        $pageTitle = $template['title'];
        include __DIR__ . '/../components/page_header.php'; 
    ?>

    <!-- Audit Meta Card (Document Style) -->
    <div class="flex flex-col md:flex-row justify-between items-end gap-6 mb-10 px-2 bg-slate-50/50 p-6 rounded-[2rem] border border-slate-100">
        <div class="space-y-2">
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-black text-slate-400 uppercase w-24">Area</span>
                <span class="text-[12px] font-black text-slate-900 uppercase">: <?= $areaName ?></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-black text-slate-400 uppercase w-24">Pengguna</span>
                <span class="text-[12px] font-black text-slate-900 uppercase">: -</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-black text-slate-400 uppercase w-24">PIC</span>
                <span class="text-[12px] font-black text-[#004b93] uppercase">: CHECKER</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-black text-slate-400 uppercase w-24">Tahun</span>
                <span class="text-[12px] font-black text-slate-900 uppercase">: <?= $tahun ?></span>
            </div>
        </div>

        <!-- Sync Status -->
        <div class="no-print">
            <div id="saveStatus" class="flex items-center gap-3 px-4 py-2 bg-white border border-slate-200 rounded-xl shadow-sm opacity-0 transition-opacity">
                <div class="save-spinner"></div>
                <span class="text-[9px] font-black uppercase text-slate-400">Syncing to Cloud</span>
            </div>
        </div>
    </div>

    <!-- FILTER SECTION (No Print) -->
    <div class="no-print mb-6 px-2">
        <div class="flex items-center gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-2 text-slate-400">
                <i data-lucide="filter" class="w-4 h-4"></i>
                <span class="text-[10px] font-black uppercase tracking-widest">Filter:</span>
            </div>
            <div class="flex items-center gap-3 px-4 py-2 bg-white rounded-xl border border-slate-200">
                <i data-lucide="map" class="w-4 h-4 text-blue-600"></i>
                <select id="areaFilter" onchange="applyFilters()" class="bg-transparent text-[11px] font-black text-slate-800 uppercase focus:ring-0 border-none p-0 cursor-pointer">
                    <?php foreach ($templates as $key => $t): ?>
                        <option value="<?= $key ?>" <?= $areaKey === $key ? 'selected' : '' ?>><?= $t['area_name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center gap-3 px-4 py-2 bg-white rounded-xl border border-slate-200">
                <i data-lucide="calendar" class="w-4 h-4 text-blue-600"></i>
                <select id="yearFilter" onchange="applyFilters()" class="bg-transparent text-[11px] font-black text-slate-800 uppercase focus:ring-0 border-none p-0 cursor-pointer">
                    <?php for($i=2030; $i>=2023; $i--): ?>
                        <option value="<?= $i ?>" <?= $tahun == $i ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="ml-auto">
                <button onclick="openQRModal()" class="flex items-center gap-2 bg-slate-900 hover:bg-[#004b93] text-white px-5 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all shadow-md">
                    <i data-lucide="qr-code" class="w-4 h-4"></i>
                    Cetak QR Code Area
                </button>
            </div>
        </div>
    </div>

    <!-- MASTER CONTENT AREA -->
    <div class="flex border border-slate-100 bg-white mx-2 overflow-hidden shadow-sm rounded-xl">
        <!-- LEFT: RACK IMAGE -->
        <div class="w-48 bg-slate-50 border-r border-slate-100 flex items-center justify-center p-2 relative group flex-shrink-0">
            <div class="absolute inset-0 bg-blue-600/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
            <?php if ($areaKey === 'chemical'): ?>
                <img src="https://images.unsplash.com/photo-1581091226833-2a5120783571?q=80&w=2000&auto=format&fit=crop" class="w-full h-full object-cover grayscale brightness-90 shadow-sm">
            <?php else: ?>
                <img src="https://images.unsplash.com/photo-1553413077-190dd305871c?q=80&w=2000&auto=format&fit=crop" class="w-full h-full object-cover grayscale brightness-90 shadow-sm">
            <?php endif; ?>
        </div>

        <!-- RIGHT: INSPECTION TABLE -->
        <div class="flex-1 overflow-x-auto">
            <table class="premium-table w-full border-collapse">
                <thead>
                    <tr class="industrial-table-header">
                        <th rowspan="2" class="w-96 text-center text-slate-900 font-black">BAGIAN RAK</th>
                        <th rowspan="2" class="w-32 text-center text-slate-900">KONDISI</th>
                        <th colspan="12" class="text-center bg-slate-100 border-b border-slate-100">BULAN</th>
                        <th rowspan="2" class="min-w-[200px] text-center text-slate-900">KETERANGAN</th>
                    </tr>
                    <tr class="bg-slate-50">
                        <?php foreach ($monthList as $key => $label): ?>
                            <th class="w-10 text-[9px] text-center p-1 border-t-0 font-black"><?= strtoupper($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $item): ?>
                        <tr class="inspection-row group" data-item="<?= htmlspecialchars($item['name']) ?>">
                            <td class="px-6 font-bold text-slate-900 py-3 leading-tight">
                                <span class="text-slate-900 mr-2"><?= $idx + 1 ?>.</span>
                                <?= htmlspecialchars($item['name']) ?>
                            </td>
                            <td class="text-center text-[10px] font-bold text-slate-500 px-4 leading-tight">
                                <?= htmlspecialchars($item['kondisi'] ?? $item['jumlah'] ?? '') ?>
                            </td>
                            <?php foreach ($monthList as $key => $label): ?>
                                <td class="p-0 text-center align-middle w-10">
                                    <div class="flex justify-center p-2">
                                        <input type="checkbox" 
                                            data-bulan="<?= $key ?>"
                                            class="industrial-cb save-on-change scale-90"
                                            <?= isset($savedDetails[$item['name']]['bulan'][$key]) && $savedDetails[$item['name']]['bulan'][$key] ? 'checked' : '' ?>>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                             <td class="p-3 bg-slate-50/10">
                                <textarea 
                                    class="w-full border-b border-transparent hover:border-slate-300 bg-transparent text-[11px] font-bold text-slate-800 focus:border-blue-600 focus:ring-0 px-2 py-1 transition-all save-on-blur resize-none overflow-hidden" 
                                    rows="1"
                                    oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"
                                    ><?= htmlspecialchars($savedDetails[$item['name']]['keterangan'] ?? '') ?></textarea>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- PETUGAS ROW -->
                    <tr class="bg-slate-50 h-12 border-t border-slate-100">
                        <td colspan="2" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Petugas</td>
                        <?php foreach ($monthList as $m): ?>
                            <td class="border-y-0"></td>
                        <?php endforeach; ?>
                        <td class="border-y-0"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- FOOTER SECTION (Instructions & Signatures) -->
    <div class="mt-8 flex flex-col md:flex-row justify-between items-start gap-12 px-2 pb-10">
        <!-- Instruksi Kerja -->
        <div class="w-full md:w-[40%] bg-slate-50 border border-slate-100 p-8 rounded-2xl relative overflow-hidden">
            <h5 class="text-slate-900 font-black text-[12px] uppercase tracking-widest mb-6 border-b-2 border-slate-200 pb-2"> Instruksi Pemeriksaan :</h5>
            <ol class="text-[11px] text-slate-600 space-y-4 font-bold tracking-wide leading-relaxed">
                <li class="flex gap-4"><span>1.</span> Semua bagian rak harus diperiksa visual & fungsional.</li>
                <li class="flex gap-4"><span>2.</span> Beri tanda [ ✓ ] jika hasil SESUAI standar SHE / Kualitas.</li>
                <li class="flex gap-4"><span>3.</span> Beri tanda [ ✗ ] jika ditemukan penyimpangan atau defect.</li>
            </ol>
        </div>

        <!-- Tanda Tangan -->
        <div class="flex-1 px-2">
            <!-- Tanggal (Di atas Tanda Tangan) -->
            <div class="text-[11px] font-black uppercase text-slate-900 tracking-[0.2em] text-right mb-8">
                Mekarsari, <?= date('d / m / Y') ?>
            </div>

            <div class="flex justify-between items-end">
                <!-- PEMERIKSA -->
                <div class="flex flex-col justify-between h-48 w-64 text-center">
                    <div class="text-[11px] font-black uppercase text-slate-900 tracking-[0.2em] leading-relaxed">
                        Pemeriksa
                    </div>
                    <div class="space-y-2">
                        <div class="border-t-2 border-slate-200 w-full mb-2"></div>
                        <p class="text-[11px] font-black text-slate-900 uppercase tracking-[0.2em]">RIzki Sarif Bastama</p>
                    </div>
                </div>
                
                <!-- MENGETAHUI -->
                <div class="flex flex-col justify-between h-48 w-64 text-center">
                    <div class="text-[11px] font-black uppercase text-slate-900 tracking-[0.2em] leading-relaxed">
                        Mengetahui,
                    </div>
                    <div class="space-y-2">
                        <div class="border-t-2 border-slate-200 w-full mb-2"></div>
                        <p class="text-[11px] font-black text-slate-900 uppercase tracking-[0.2em]">Supervisor</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- QR CODE MODAL -->
    <div id="qrModal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm transition-all duration-300">
        <div class="bg-white p-8 md:p-10 rounded-[2.5rem] shadow-2xl max-w-sm w-full mx-4 border border-slate-100 transform scale-95 opacity-0 transition-all duration-300" id="qrModalContent">
            <div class="text-center">
                <div class="w-16 h-16 bg-blue-50 text-[#004b93] rounded-2xl mx-auto flex items-center justify-center mb-6 shadow-sm border border-blue-100">
                    <i data-lucide="scan-line" class="w-8 h-8"></i>
                </div>
                <h3 class="text-[16px] font-black uppercase text-slate-900 tracking-widest mb-1">QR Code Area</h3>
                <p class="text-[10px] font-bold text-[#00a3e0] mb-8 tracking-[0.2em] uppercase"><?= htmlspecialchars($areaName) ?></p>
                
                <div class="bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl p-6 flex flex-col items-center justify-center mb-8">
                    <div class="w-40 h-40 border border-slate-200 rounded-lg p-2 bg-white shadow-sm flex items-center justify-center">
                        <img id="qrImageElement" src="" alt="QR Code" class="w-full h-full object-contain hidden">
                        <i data-lucide="loader-2" class="w-6 h-6 text-slate-300 animate-spin" id="qrLoader"></i>
                    </div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-4">Pindai untuk melihat Form</p>
                </div>
            </div>
            <div class="flex gap-4 mt-6 flex-col">
                <button onclick="printQRCode()" class="w-full py-4 bg-[#004b93] text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-blue-800 shadow-lg shadow-[#004b93]/20 transition-all flex justify-center items-center gap-2">
                    <i data-lucide="printer" class="w-4 h-4"></i> Cetak QR Code
                </button>
                <button onclick="closeQRModal()" class="w-full py-3 bg-slate-50 text-slate-600 rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-slate-100 transition-all">Tutup</button>
            </div>
        </div>
    </div>

<script>
    function applyFilters() {
        const area = document.getElementById('areaFilter').value;
        const year = document.getElementById('yearFilter').value;
        window.location.href = `dashboard.php?area=${area}&tahun=${year}`;
    }

    const saveIndicators = {
        show: () => document.getElementById('saveStatus').style.opacity = '1',
        success: () => {
            const el = document.getElementById('saveStatus');
            setTimeout(() => {
                el.style.opacity = '0';
            }, 1500);
        }
    };

    async function autoSave(itemName, bulan, checked, keterangan = null) {
        saveIndicators.show();
        
        const payload = {
            area_name: '<?= $areaName ?>',
            tahun: <?= $tahun ?>,
            item_name: itemName,
            bulan: bulan || '',
            status: checked,
            keterangan: keterangan
        };

        try {
            const res = await fetch('../core/save_ajax.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload) 
            });
            const data = await res.json();
            if (data.success) saveIndicators.success();
        } catch(e) { console.error(e); }
    }

    document.querySelectorAll('.save-on-change').forEach(cb => {
        cb.addEventListener('change', e => {
            const row = e.target.closest('tr');
            autoSave(row.dataset.item, e.target.dataset.bulan, e.target.checked);
        });
    });

    document.querySelectorAll('.save-on-blur').forEach(input => {
        input.addEventListener('blur', e => {
            const row = e.target.closest('tr');
            autoSave(row.dataset.item, null, null, e.target.value);
        });
    });

    function openQRModal() {
        const modal = document.getElementById('qrModal');
        const content = document.getElementById('qrModalContent');
        const qrImage = document.getElementById('qrImageElement');
        const loader = document.getElementById('qrLoader');
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);

        const baseUrl = window.location.protocol + "//" + window.location.host;
        let currentPath = window.location.pathname;
        let rootPath = currentPath.replace('/pages/dashboard.php', '');
        let targetUrl = baseUrl + rootPath + '/index.php?area=<?= $areaKey ?>';
        
        let qrApiUrl = `https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=${encodeURIComponent(targetUrl)}&color=004b93&margin=20`;
        
        qrImage.src = qrApiUrl;
        qrImage.onload = function() {
            loader.classList.add('hidden');
            qrImage.classList.remove('hidden');
        };
    }

    function closeQRModal() {
        const modal = document.getElementById('qrModal');
        const content = document.getElementById('qrModalContent');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
    }

    function printQRCode() {
        const qrSrc = document.getElementById('qrImageElement').src;
        if (!qrSrc) return;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
                <head>
                    <title>Print QR Code - <?= htmlspecialchars($areaName) ?></title>
                    <style>
                        body { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100vh; font-family: sans-serif; text-align: center; }
                        img { width: 300px; height: 300px; border: 4px solid #004b93; border-radius: 10px; padding: 10px; }
                        h2 { color: #004b93; margin-top: 20px; text-transform: uppercase; font-size: 16px; letter-spacing: 2px; }
                        p { font-size: 12px; color: #666; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <img src="${qrSrc}" />
                    <h2><?= htmlspecialchars($areaName) ?> - AREA AUDIT</h2>
                    <p>SCAN QR CODE INI UNTUK MELIHAT STATUS INSPEKSI</p>
                    <script>
                        setTimeout(() => {
                            window.print();
                            window.close();
                        }, 500);
                    <\/script>
                </body>
            </html>
        `);
    }

    function updateClock() {
        const now = new Date();
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        const dayName = days[now.getDay()];
        const day = String(now.getDate()).padStart(2, '0');
        const monthName = months[now.getMonth()];
        const year = now.getFullYear();
        
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        
        const timeString = `${dayName}, ${day} ${monthName} ${year} • ${hours}.${minutes}.${seconds}`;
        const clockElement = document.getElementById('realtime-clock');
        if (clockElement) clockElement.innerText = timeString;
    }

    setInterval(updateClock, 1000);
    updateClock(); // Initial call

    lucide.createIcons();
</script>

<?php 
// Close layout tags
?>
</div> <!-- CLOSE VERTICAL WRAPPER -->
        </main>
    </div>
</body>
</html>
