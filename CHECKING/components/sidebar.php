<?php
// ============================================
// _SIDEBAR.PHP - Aqua Premium Royale (Slim)
// ============================================

require_once __DIR__ . '/../core/auth.php';
cek_login();
$user = get_user();
if (!$user) { header('Location: login.php'); exit; }

$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aqua Royale - Mekarsari</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../css/style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // INACTIVITY MONITOR (30 Minutes)
            let inactivityTime = function () {
                let time;
                window.onload = resetTimer;
                document.onmousemove = resetTimer;
                document.onmousedown = resetTimer;
                document.ontouchstart = resetTimer;
                document.onclick = resetTimer;
                document.onkeypress = resetTimer;

                function logout() {
                    window.location.href = 'logout.php?reason=timeout';
                }

                function resetTimer() {
                    clearTimeout(time);
                    time = setTimeout(logout, 1800000); // 1800000 ms = 30 mins
                }
            };
            inactivityTime();
        });
    </script>
</head>
<body class="antialiased">
    <div id="appLayout">
        
        <!-- SIDEBAR ROYALE (SLIM) -->
        <aside id="sidebar" class="no-print">
            <div class="mb-14">
                <img src="https://i.pinimg.com/originals/9a/50/f6/9a50f6311898fcdab626309993f61542.png" alt="AQUA" class="w-14 h-14 object-contain">
            </div>

            <nav class="flex flex-col gap-6">
                <a href="dashboard.php" class="sidebar-icon-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" title="Dashboard Utama">
                    <i data-lucide="layout-grid" class="w-5 h-5 mb-1"></i>
                    <span class="sidebar-text">Dashboard</span>
                </a>
                
                <a href="profile.php" class="sidebar-icon-link <?= $activePage === 'profile' ? 'active' : '' ?>" title="Pengaturan Profil">
                    <i data-lucide="user" class="w-5 h-5 mb-1"></i>
                    <span class="sidebar-text">Profil</span>
                </a>

                <a href="admin.php" class="sidebar-icon-link <?= $activePage === 'admin' ? 'active' : '' ?>" title="Data Audit & Admin">
                    <i data-lucide="shield-check" class="w-5 h-5 mb-1"></i>
                    <span class="sidebar-text">Admin</span>
                </a>
            </nav>

            <div class="mt-auto">
                <button onclick="openLogoutModal()" class="sidebar-icon-link hover:text-red-500 hover:bg-red-50" title="Keluar Sistem">
                    <i data-lucide="power" class="w-5 h-5 mb-1"></i>
                    <span class="sidebar-text">Keluar</span>
                </button>
            </div>
        </aside>

        <!-- LOGOUT MODAL -->
        <div id="logoutModal" class="fixed inset-0 z-[150] hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm transition-all duration-300">
            <div class="bg-white p-10 rounded-[2.5rem] shadow-2xl max-w-sm w-full mx-4 border border-slate-100 transform scale-95 opacity-0 transition-all duration-300" id="logoutModalContent">
                <div class="text-center">
                    <div class="w-20 h-20 bg-red-50 text-red-500 rounded-3xl mx-auto flex items-center justify-center mb-6 shadow-sm">
                        <i data-lucide="log-out" class="w-10 h-10"></i>
                    </div>
                    <h3 class="text-[18px] font-black uppercase text-slate-900 tracking-widest mb-2">Konfirmasi Logout</h3>
                    <p class="text-[12px] font-bold text-slate-500 mb-8 leading-relaxed">Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem?</p>
                </div>
                <div class="flex gap-4">
                    <button onclick="closeLogoutModal()" class="flex-1 py-4 bg-slate-50 text-slate-600 rounded-2xl font-black text-[11px] uppercase tracking-[0.1em] hover:bg-slate-100 transition-all">Batal</button>
                    <a href="logout.php" class="flex-1 py-4 bg-red-500 text-white rounded-2xl font-black text-[11px] uppercase tracking-[0.1em] hover:bg-red-600 hover:shadow-lg hover:shadow-red-500/20 transition-all text-center inline-block">Keluar</a>
                </div>
            </div>
        </div>

        <script>
            function openLogoutModal() {
                const modal = document.getElementById('logoutModal');
                const content = document.getElementById('logoutModalContent');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => {
                    content.classList.remove('scale-95', 'opacity-0');
                    content.classList.add('scale-100', 'opacity-100');
                }, 10);
            }

            function closeLogoutModal() {
                const modal = document.getElementById('logoutModal');
                const content = document.getElementById('logoutModalContent');
                content.classList.remove('scale-100', 'opacity-100');
                content.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }, 300);
            }
        </script>

        <!-- MAIN VIEWPORT -->
        <main class="flex-1 overflow-y-auto bg-[#F1F5F9] flex justify-center items-start">
            <!-- Page Content Starts Here -->
