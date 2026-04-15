<?php
// ============================================
// PROFILE.PHP - Aqua Premium Royale
// ============================================

require_once __DIR__ . '/../core/auth.php';
cek_login();
$user = get_user();
if (!$user) { header('Location: login.php'); exit; }

$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
    $share_id = $conn->real_escape_string(trim($_POST['share_id'] ?? ''));
    $jabatan = $conn->real_escape_string(trim($_POST['jabatan'] ?? ''));
    $departemen = $conn->real_escape_string(trim($_POST['departemen'] ?? ''));
    $plant = $conn->real_escape_string(trim($_POST['plant'] ?? ''));
    $no_telepon = $conn->real_escape_string(trim($_POST['no_telepon'] ?? ''));
    $alamat = $conn->real_escape_string(trim($_POST['alamat'] ?? ''));
    $peran = $conn->real_escape_string(trim($_POST['peran'] ?? ''));
    $now = date('Y-m-d H:i:s');

    if ($name && $email) {
        $conn->query("UPDATE users SET email = '$email', share_id = '$share_id', jabatan = '$jabatan', departemen = '$departemen', plant = '$plant', no_telepon = '$no_telepon', alamat = '$alamat', peran = '$peran', updated_at = '$now' WHERE id = " . (int)$user['id']);
        log_activity($user['id'], 'profile', 'Mengupdate profil', 'POST', 'profile.php');
        $successMsg = 'Sinkronisasi profil admin berhasil!';
        $user = get_user();
    }
}

$activePage = 'profile';
include __DIR__ . '/../components/sidebar.php';
?>

<div class="royale-card max-w-[1000px]">
    
    <?php 
        $pageTitle = 'PENGATURAN PROFIL ADMIN';
        include __DIR__ . '/../components/page_header.php'; 
    ?>

    <!-- Profile Banner (Synchronized Clean Style) -->
    <div class="bg-white p-8 rounded-[2rem] border-2 border-slate-100 flex items-center gap-8 mb-12 shadow-sm relative overflow-hidden group hover:border-blue-600 transition-all">
        <div class="absolute -right-10 -top-10 w-40 h-40 bg-blue-50 rounded-full blur-3xl opacity-0 group-hover:opacity-100 transition-opacity"></div>
        <div class="w-24 h-24 bg-slate-50 border-2 border-slate-100 rounded-3xl flex items-center justify-center text-[#004b93] font-black text-4xl shadow-inner relative z-10">
            <?= substr($user['name'], 0, 1) ?>
        </div>
        <div class="relative z-10 text-left">
            <h3 class="text-2xl font-black text-slate-900 uppercase tracking-tight leading-none"><?= htmlspecialchars($user['name']) ?></h3>
            <div class="flex items-center gap-4 mt-4">
                <span class="px-3 py-1 bg-blue-50 text-[#004b93] text-[10px] font-black uppercase rounded-lg tracking-widest border border-blue-100">
                    <?= htmlspecialchars($user['peran'] ?? 'Administrator') ?>
                </span>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em]"><?= htmlspecialchars($user['email']) ?></span>
            </div>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="mb-10 p-5 bg-emerald-50 border-2 border-emerald-100 text-emerald-700 font-black text-xs uppercase tracking-[0.2em] text-center rounded-2xl shadow-sm">
            <?= $successMsg ?>
        </div>
    <?php endif; ?>

    <form action="profile.php" method="POST" class="space-y-10 px-2">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
            <div class="space-y-2 opacity-80 cursor-not-allowed">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Nama Lengkap (Username)</label>
                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" class="premium-input uppercase bg-slate-50" readonly>
            </div>
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="premium-input" required>
            </div>
            <div class="space-y-2 opacity-80 cursor-not-allowed">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Share ID (Password)</label>
                <input type="text" name="share_id" value="<?= htmlspecialchars($_SESSION['auth_share_id'] ?? $user['share_id'] ?? '') ?>" class="premium-input bg-slate-50" readonly>
            </div>
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Jabatan</label>
                <input type="text" name="jabatan" value="<?= htmlspecialchars($user['jabatan'] ?? '') ?>" class="premium-input">
            </div>
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Departemen</label>
                <input type="text" name="departemen" value="<?= htmlspecialchars($user['departemen'] ?? '') ?>" class="premium-input">
            </div>
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Plant</label>
                <input type="text" name="plant" value="<?= htmlspecialchars($user['plant'] ?? '') ?>" class="premium-input" placeholder="Contoh: 90AE">
            </div>
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Peran</label>
                <input type="text" name="peran" value="<?= htmlspecialchars($user['peran'] ?? '') ?>" class="premium-input">
            </div>
        </div>

        <div class="pt-10 border-t border-slate-100 flex justify-end">
            <button type="submit" class="bg-[#004b93] text-white font-black px-14 py-4 uppercase text-[12px] tracking-[0.2em] hover:bg-blue-700 transition-all rounded-2xl shadow-xl shadow-blue-900/10">
                Update Data Admin
            </button>
        </div>
    </form>

</div>

<?php 
// Close layout tags
?>
        </main>
    </div>
</body>
</html>
