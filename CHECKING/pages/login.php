<?php
// ============================================
// LOGIN.PHP - Halaman Login
// ============================================

require_once __DIR__ . '/../core/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'timeout') {
    $error = 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['auth_share_id'] = $password; // Capture for profile display
                $now = date('Y-m-d H:i:s');
                $conn->query("UPDATE users SET last_login_at = '$now' WHERE id = " . $user['id']);
                $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $conn->query("INSERT INTO activity_logs (user_id, log_name, description, ip_address, method, url, created_at, updated_at) 
                              VALUES ({$user['id']}, 'auth', 'Login ke sistem', '$ip', 'POST', 'login.php', '$now', '$now')");
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Password salah. Silakan coba lagi.';
            }
        } else {
            $error = 'Username tidak ditemukan.';
        }
        $stmt->close();
    } else {
        $error = 'Username dan Password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Audit - Aqua Mekarsari</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; overflow: hidden; }
        .bg-industrial {
            background-image: linear-gradient(rgba(15, 23, 42, 0.85), rgba(0, 75, 147, 0.75)), url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(16px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .premium-input {
            border: 2px solid #f1f5f9;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #f8fafc;
        }
        .premium-input:focus {
            border-color: #004b93;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(0, 75, 147, 0.08);
            outline: none;
        }
        .premium-btn {
            background: linear-gradient(135deg, #004b93 0%, #00a3e0 100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background-size: 200% auto;
        }
        .premium-btn:hover {
            box-shadow: 0 10px 25px -5px rgba(0, 163, 224, 0.4);
            transform: translateY(-2px);
            background-position: right center;
        }
    </style>
</head>
<body class="bg-industrial min-h-screen flex items-center justify-center p-6 relative">

    <!-- Ambient background light -->
    <div class="absolute w-[600px] h-[600px] bg-[#00a3e0]/20 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="glass-card w-full max-w-md rounded-[2.5rem] overflow-hidden relative z-10 animate-in fade-in zoom-in-95 duration-500">
        <div class="p-10 lg:p-12">
            <!-- Logo & Brand -->
            <div class="flex flex-col items-center mb-10 text-center">
                <img src="https://i.pinimg.com/originals/9a/50/f6/9a50f6311898fcdab626309993f61542.png" alt="AQUA Logo" class="h-14 mb-5 drop-shadow-sm">
                <h1 class="text-2xl font-black text-slate-900 uppercase tracking-tight">Audit System</h1>
                <p class="text-slate-400 text-[10px] font-black uppercase tracking-[0.2em] mt-1">PT. Tirta Investama Mekarsari</p>
                <div class="w-12 h-1 bg-gradient-to-r from-[#004b93] to-[#00a3e0] rounded-full mt-5"></div>
            </div>

            <?php if ($error): ?>
                <div class="mb-8 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-red-500 mt-0.5"></i>
                    <p class="text-[11px] text-red-600 font-bold leading-relaxed"><?= htmlspecialchars($error) ?></p>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-6">
                <!-- Username -->
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">USERNAME</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="user" class="w-5 h-5 text-slate-400 group-focus-within:text-[#004b93] transition-colors"></i>
                        </div>
                        <input type="text" name="username" required autofocus 
                            class="premium-input w-full py-4 pl-12 pr-4 rounded-[1rem] text-[13px] font-bold text-slate-800"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Share ID</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="lock" class="w-5 h-5 text-slate-400 group-focus-within:text-[#004b93] transition-colors"></i>
                        </div>
                        <input type="password" name="password" required 
                            class="premium-input w-full py-4 pl-12 pr-4 rounded-[1rem] text-[13px] font-bold text-slate-800">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full bg-[#004b93] hover:bg-blue-700 text-white font-black py-4 rounded-[1rem] shadow-xl shadow-[#004b93]/20 mt-8 flex items-center justify-center gap-3 text-xs uppercase tracking-[0.2em] transition-all">
                    Masuk
                </button>
            </form>

            <div class="mt-10 text-center pt-6 border-t border-slate-100">
                <p class="text-[9px] text-slate-400 font-black uppercase tracking-[0.2em]">
                    &copy; 2026 PT. Tirta Investama Mekarsari
                </p>
                <p class="text-[8px] text-slate-300 font-bold tracking-widest mt-1">INTERNAL USE ONLY</p>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
