<!-- EDIT ADMIN MODAL COMPONENT -->
<div id="editModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 hidden flex items-center justify-center p-6">
    <div class="bg-white w-full max-w-2xl rounded-[3rem] shadow-2xl overflow-hidden border border-slate-100 animate-in fade-in zoom-in duration-300">
        <div class="bg-slate-50 p-8 border-b border-slate-100 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-blue-50 text-[#004b93] rounded-2xl flex items-center justify-center">
                    <i data-lucide="user-cog" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-[14px] font-black uppercase tracking-widest text-slate-900">Ubah Data Admin</h3>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Otorisasi Level: Administrator</p>
                </div>
            </div>
            <button onclick="closeEditModal()" class="w-10 h-10 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="admin.php" method="POST" class="p-10 space-y-6">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit-id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Nama Lengkap</label>
                    <input type="text" name="name" id="edit-name" class="premium-input uppercase" required>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Username</label>
                    <input type="text" name="username" id="edit-username" class="premium-input uppercase" required>
                </div>
            </div>
            
            <div class="space-y-1.5">
                <label class="text-[10px] font-black uppercase text-slate-400 ml-2">Email</label>
                <input type="email" name="email" id="edit-email" class="premium-input" required>
            </div>

            <div class="p-5 bg-blue-50/50 rounded-2xl border border-blue-100/50">
                <label class="text-[10px] font-black uppercase text-[#004b93] ml-2 block mb-3">Ganti SHARE ID</label>
                <input type="password" name="password" class="premium-input bg-white" placeholder="Kosongkan jika tidak ingin merubah">
                <p class="text-[8px] font-bold text-blue-400 uppercase mt-2 ml-2 italic">*Kosongkan jika tidak ingin melakukan reset SHARE ID</p>
            </div>

            <div class="pt-4 flex gap-4">
                <button type="button" onclick="closeEditModal()" class="flex-1 bg-slate-100 text-slate-500 font-black py-4 uppercase text-[12px] tracking-widest hover:bg-slate-200 transition-all rounded-2xl">
                    Batalkan
                </button>
                <button type="submit" class="flex-[2] bg-[#004b93] text-white font-black py-4 uppercase text-[12px] tracking-[0.2em] hover:bg-blue-700 transition-all rounded-2xl shadow-xl shadow-blue-900/10">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
