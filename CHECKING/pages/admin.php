<?php
// ============================================
// ADMIN.PHP - Aqua Premium Royale
// ============================================

require_once __DIR__ . '/../core/auth.php';
cek_login();
$user = get_user();
if (!$user) { header('Location: login.php'); exit; }

$successMsg = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirmation = $_POST['password_confirmation'] ?? '';

        if (!$name) $errors['name'] = 'Nama wajib diisi';
        if (!$username) $errors['username'] = 'Username wajib diisi';
        if (!$email) $errors['email'] = 'Email wajib diisi';
        if (!$password) $errors['password'] = 'Password wajib diisi';
        if ($password !== $password_confirmation) $errors['password'] = 'Konfirmasi password tidak cocok';

        if (empty($errors)) {
            $nameEsc = $conn->real_escape_string(strtoupper($name));
            $usernameEsc = $conn->real_escape_string(strtoupper($username));
            $emailEsc = $conn->real_escape_string($email);
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $now = date('Y-m-d H:i:s');
            // Using share_id as requested before
            $conn->query("INSERT INTO users (name, username, email, password, share_id, created_at, updated_at) VALUES ('$nameEsc', '$usernameEsc', '$emailEsc', '$hashedPassword', '$password', '$now', '$now')");
            log_activity($user['id'], 'admin', "Menambahkan admin baru: $nameEsc", 'POST', 'admin.php');
            $successMsg = 'Otoritas admin baru berhasil didaftarkan!';
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $name = $conn->real_escape_string(strtoupper(trim($_POST['name'] ?? '')));
        $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $username = $conn->real_escape_string(strtoupper(trim($_POST['username'] ?? '')));
        $password = $_POST['password'] ?? '';

        $sql = "UPDATE users SET name = '$name', username = '$username', email = '$email', updated_at = NOW()";
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $sql .= ", password = '$hashed', share_id = '$password'";
        }
        $sql .= " WHERE id = $id";
        
        if ($conn->query($sql)) {
            log_activity($user['id'], 'admin', "Mengupdate data admin ID: $id ($name)", 'POST', 'admin.php');
            $successMsg = 'Data admin berhasil diperbarui!';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === (int)$user['id']) {
            $errors['delete'] = 'Anda tidak dapat menghapus akun Anda sendiri!';
        } else {
            // Check if user exists
            $check = $conn->query("SELECT name FROM users WHERE id = $id");
            if ($check->num_rows > 0) {
                $targetName = $check->fetch_assoc()['name'];
                // Set user_id to NULL in logs to preserve audit trail
                $conn->query("UPDATE activity_logs SET user_id = NULL WHERE user_id = $id");
                $conn->query("DELETE FROM users WHERE id = $id");
                log_activity($user['id'], 'admin', "Menghapus admin: $targetName", 'POST', 'admin.php');
                $successMsg = "Admin $targetName berhasil dihapus!";
            }
        }
    }
}

$activePage = 'admin';
include __DIR__ . '/../components/sidebar.php';

$admins = $conn->query("SELECT * FROM users ORDER BY last_login_at DESC");
$logs = $conn->query("SELECT al.*, u.name as user_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 50");
?>

<div class="royale-card">
    
    <?php 
        $pageTitle = 'MONITORING ADMIN';
        include __DIR__ . '/../components/page_header.php'; 
    ?>

    <!-- Stats Banner -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12 px-2">
        <div class="bg-white p-6 rounded-3xl border-2 border-slate-100 flex items-center gap-6 shadow-sm hover:border-[#004b93] transition-all">
            <div class="w-14 h-14 bg-slate-50 text-[#004b93] rounded-2xl flex items-center justify-center shadow-inner">
                <i data-lucide="users" class="w-7 h-7"></i>
            </div>
            <div>
                <h4 class="text-2xl font-black text-slate-900 leading-none"><?php $admins->data_seek(0); echo $admins->num_rows; ?></h4>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-2">Admin Aktif</p>
            </div>
        </div>
        <div class="bg-white p-6 rounded-3xl border-2 border-slate-100 flex items-center gap-6 shadow-sm hover:border-[#00a3e0] transition-all">
            <div class="w-14 h-14 bg-slate-50 text-[#00a3e0] rounded-2xl flex items-center justify-center shadow-inner">
                <i data-lucide="activity" class="w-7 h-7"></i>
            </div>
            <div>
                <h4 class="text-2xl font-black text-slate-900 leading-none"><?= $conn->query("SELECT COUNT(*) FROM activity_logs")->fetch_row()[0] ?></h4>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-2">Log Interaksi Total</p>
            </div>
        </div>
        <div class="bg-white p-6 rounded-3xl border-2 border-slate-100 flex items-center gap-6 shadow-sm hover:border-emerald-500 transition-all">
            <div class="w-14 h-14 bg-slate-50 text-emerald-500 rounded-2xl flex items-center justify-center shadow-inner">
                <i data-lucide="shield-check" class="w-7 h-7"></i>
            </div>
            <div>
                <h4 class="text-xl font-black text-slate-900 leading-none uppercase tracking-tight">Online & Secure</h4>
                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-2">Mainframe Synchronized</p>
            </div>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="mb-10 p-5 bg-emerald-50 border-2 border-emerald-100 text-emerald-700 font-black text-xs uppercase tracking-[0.2em] text-center rounded-2xl shadow-sm mx-2">
            <?= $successMsg ?>
        </div>
    <?php endif; ?>

    <!-- TAB NAVIGATION -->
    <div class="flex gap-2 mb-8 px-2 border-b border-slate-100 pb-4 overflow-x-auto scrollbar-hide">
        <button onclick="switchTab('list')" id="tab-btn-list" class="tab-btn active px-8 py-3 rounded-2xl text-[11px] font-black uppercase tracking-widest transition-all flex items-center gap-3">
            <i data-lucide="users" class="w-4 h-4"></i>
            Daftar Admin
        </button>
        <button onclick="switchTab('logs')" id="tab-btn-logs" class="tab-btn px-8 py-3 rounded-2xl text-[11px] font-black uppercase tracking-widest transition-all flex items-center gap-3">
            <i data-lucide="scroll-text" class="w-4 h-4"></i>
            Log Aktivitas
        </button>
        <button onclick="switchTab('register')" id="tab-btn-register" class="tab-btn px-8 py-3 rounded-2xl text-[11px] font-black uppercase tracking-widest transition-all flex items-center gap-3">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            Tambah Admin
        </button>
    </div>

    <!-- TAB CONTENT: LIST -->
    <div id="tab-list" class="tab-content">
        <div class="table-container-bordered !mt-0 flex flex-col min-h-[500px] shadow-sm">
            <div class="bg-slate-50 p-6 border-b border-slate-200 flex justify-center items-center relative">
                <h3 class="text-[12px] font-black uppercase tracking-[0.2em] text-[#004b93] text-center">Administrator Terverifikasi</h3>
                <span class="absolute right-6 text-[9px] font-bold text-slate-400 uppercase tracking-widest">Total: <?= $admins->num_rows ?> Staff</span>
            </div>
            <div class="flex-1 overflow-y-auto scroll-area">
                <table class="w-full premium-table">
                    <thead>
                        <tr class="divide-x divide-slate-100">
                            <th>NAMA LENGKAP</th>
                            <th>USERNAME</th>
                            <th>EMAIL</th>
                            <th>LOGIN TERAKHIR</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $admins->data_seek(0); while($u = $admins->fetch_assoc()): ?>
                            <tr class="divide-x divide-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-full bg-blue-50 text-[#004b93] flex items-center justify-center font-black text-xs">
                                            <?= substr($u['name'], 0, 1) ?>
                                        </div>
                                        <span class="font-black uppercase text-slate-900"><?= htmlspecialchars($u['name']) ?></span>
                                    </div>
                                </td>
                                <td class="text-center font-bold text-slate-500 uppercase"><?= htmlspecialchars($u['username']) ?></td>
                                <td class="text-center text-[10px] font-bold text-[#004b93] uppercase tracking-widest"><?= htmlspecialchars($u['email']) ?></td>
                                <td class="text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-[10px] font-black text-slate-900"><?= $u['last_login_at'] ? date('H:i', strtotime($u['last_login_at'])) : 'OFFLINE' ?></span>
                                        <span class="text-[8px] font-bold text-slate-400 uppercase"><?= $u['last_login_at'] ? date('d M Y', strtotime($u['last_login_at'])) : '-' ?></span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button onclick='openEditModal(<?= json_encode($u) ?>)' class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-600 hover:text-white transition-all shadow-sm" title="Edit Admin">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name']) ?>')" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all shadow-sm" title="Hapus Admin">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB CONTENT: LOGS -->
    <div id="tab-logs" class="tab-content hidden">
        <div class="border border-slate-100 rounded-[2.5rem] overflow-hidden flex flex-col shadow-sm bg-white min-h-[500px]">
            <div class="bg-slate-50 p-6 border-b border-slate-200">
                <h3 class="text-[12px] font-black uppercase tracking-[0.2em] text-[#004b93]">Mainframe System Logs</h3>
            </div>
            <div class="flex-1 overflow-y-auto p-8 space-y-6 scroll-area">
                <?php while($l = $logs->fetch_assoc()): ?>
                    <div class="p-5 border-b border-slate-50 flex justify-between items-center group hover:bg-blue-50/30 transition-all rounded-2xl">
                        <div class="flex items-center gap-6">
                            <div class="w-12 h-12 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 group-hover:text-[#004b93] group-hover:bg-white transition-all shadow-sm">
                                <i data-lucide="<?= (strpos($l['log_name'], 'login') !== false) ? 'log-in' : 'file-edit' ?>" class="w-5 h-5"></i>
                            </div>
                            <div class="flex flex-col">
                                <div class="flex items-center gap-3">
                                    <span class="text-[12px] font-black text-slate-900 uppercase leading-none"><?= htmlspecialchars($l['user_name'] ?? 'SYSTEM') ?></span>
                                    <span class="px-2 py-0.5 bg-slate-100 text-[8px] font-black text-[#004b93] uppercase rounded tracking-widest"><?= htmlspecialchars($l['log_name']) ?></span>
                                </div>
                                <span class="text-[11px] font-medium text-slate-500 mt-2"><?= htmlspecialchars($l['description']) ?></span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[11px] font-black text-slate-900 block"><?= date('H:i', strtotime($l['created_at'])) ?></span>
                            <span class="text-[9px] font-bold text-slate-300 uppercase"><?= date('d M Y', strtotime($l['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- TAB CONTENT: REGISTER -->
    <div id="tab-register" class="tab-content hidden">
        <div class="max-w-2xl mx-auto border border-slate-100 p-10 rounded-[3rem] bg-white shadow-xl">
            <div class="text-center mb-10">
                <div class="w-16 h-16 bg-blue-50 text-[#004b93] rounded-3xl flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="user-plus" class="w-8 h-8"></i>
                </div>
                <h3 class="text-[16px] font-black uppercase tracking-widest text-slate-900">Daftar Admin Baru</h3>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-2">Otorisasi Akses Mainframe</p>
            </div>
            
            <form action="admin.php" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="create">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Nama Lengkap</label>
                        <input type="text" name="name" class="premium-input uppercase" required placeholder="NAMA LENGKAP">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Username</label>
                        <input type="text" name="username" class="premium-input uppercase" required placeholder="USER ID">
                    </div>
                </div>
                
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Email</label>
                    <input type="email" name="email" class="premium-input" required placeholder="email@danone.com">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-2">SHARE ID</label>
                        <input type="password" name="password" class="premium-input" required placeholder="SHARE ID">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Konfirmasi SHARE ID</label>
                        <input type="password" name="password_confirmation" class="premium-input" required placeholder="ULANGI SHARE ID">
                    </div>
                </div>

                <button type="submit" class="w-full bg-[#004b93] text-white font-black py-5 mt-6 uppercase text-[12px] tracking-[0.2em] hover:bg-blue-700 transition-all rounded-2xl shadow-xl shadow-blue-900/10">
                Simpan
                </button>
            </form>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../components/admin_modal_edit.php'; ?>

<!-- DELETE FORM HIDDEN -->
<form id="deleteForm" action="admin.php" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete-id">
</form>

<?php if (isset($errors['delete'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            alert("<?= $errors['delete'] ?>");
        });
    </script>
<?php endif; ?>

<!-- TAB SCRIPT -->
<style>
    .tab-btn { background: #f8fafc; color: #94a3b8; border: 1px solid #f1f5f9; }
    .tab-btn.active { background: #004b93; color: white; border-color: #004b93; box-shadow: 0 10px 15px -3px rgba(0, 75, 147, 0.2); }
    .tab-btn:hover:not(.active) { background: #f1f5f9; color: #64748b; }
    
    .animate-in { animation: modalIn 0.3s ease-out forwards; }
    @keyframes modalIn {
        from { opacity: 0; transform: scale(0.95) translateY(10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
</style>

<script>
    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + tabId).classList.remove('hidden');
        document.getElementById('tab-btn-' + tabId).classList.add('active');
        localStorage.setItem('adminActiveTab', tabId);
    }

    function openEditModal(user) {
        document.getElementById('edit-id').value = user.id;
        document.getElementById('edit-name').value = user.name;
        document.getElementById('edit-username').value = user.username;
        document.getElementById('edit-email').value = user.email;
        
        document.getElementById('editModal').classList.remove('hidden');
        document.getElementById('editModal').classList.add('flex');
        lucide.createIcons();
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
        document.getElementById('editModal').classList.remove('flex');
    }

    function confirmDelete(id, name) {
        if (confirm(`Apakah Anda yakin ingin menghapus admin "${name}"?\n\nTindakan ini tidak dapat dibatalkan.`)) {
            document.getElementById('delete-id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedTab = localStorage.getItem('adminActiveTab') || 'list';
        switchTab(savedTab);
        lucide.createIcons();
    });
</script>

</div>

<?php 
// Close tags
?>
        </main>
    </div>
</body>
</html>
