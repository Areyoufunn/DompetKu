<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Planner Responsif</title>
    <link rel="stylesheet" href="style.css">
    <script src="lucide.js"></script> 
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
</head>
<body>

    <!-- Notification & Modal -->
    <div id="toast" class="toast"><i data-lucide="check-circle" width="18"></i> <span id="toastMsg">OK</span></div>
    <div class="modal-overlay" id="confirmModal">
        <div class="card" style="width:300px; text-align:center;">
            <i data-lucide="alert-triangle" color="#ef4444" width="48" style="margin:0 auto 1rem;"></i>
            <h3>Hapus Data?</h3>
            <p style="color:#64748b; font-size:0.9rem;">Data yang dihapus tidak bisa dikembalikan.</p>
            <div class="modal-actions">
                <button onclick="closeConfirmModal()" class="btn-cancel">Batal</button>
                <button id="btnConfirmYes" class="btn-primary" style="background:#ef4444; width:auto;">Hapus</button>
            </div>
        </div>
    </div>

    <!-- AUTH SECTION -->
    <div id="authSection" class="auth-container">
        <div class="auth-card">
            <div style="display:flex; justify-content:center; align-items:center; gap:0.5rem; margin-bottom:0.5rem; color:var(--primary);">
                <i data-lucide="wallet" width="32"></i>
                <h2 style="margin:0;">DompetKu</h2>
            </div>
            <p id="authSubtitle" style="color:var(--text-muted); margin-bottom:2rem;">Masuk untuk mengelola keuanganmu.</p>
            <p class="error-msg" id="authError" style="color:red; display:none; margin-bottom:1rem; font-size:0.9rem;"></p>
            
            <form id="authForm">
                <div class="form-group"><input type="text" id="username" placeholder="Username" class="input-control" required></div>
                <div class="form-group"><input type="password" id="password" placeholder="Password" class="input-control" required></div>
                <button type="submit" class="btn-primary" id="btnAuth">Masuk</button>
            </form>
            
            <button onclick="toggleAuth()" class="btn-secondary" id="toggleAuthMode">Belum punya akun? Daftar</button>
        </div>
    </div>

    <!-- APP SECTION -->
    <div id="appSection" style="display: none;">
        <header>
            <div class="header-user-info">
                <div style="display:flex; align-items:center; gap:0.8rem;">
                    <div style="background:rgba(255,255,255,0.2); padding:0.6rem; border-radius:50%;"><i data-lucide="user" width="20"></i></div>
                    <div><span style="font-size:0.8rem; opacity:0.8; display:block;">Halo,</span><b id="displayUsername" style="font-size:1.1rem;">User</b></div>
                </div>
                <button onclick="logout()" style="background:rgba(255,255,255,0.2); border:none; color:white; padding:0.5rem 1rem; border-radius:2rem; cursor:pointer; font-weight:600;">Keluar</button>
            </div>
            <div class="balance-section">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <div>
                        <p style="margin:0; opacity:0.8; font-size:0.9rem;">Total Saldo</p>
                        <h1 class="balance-amount" id="walletBalance">Rp 0</h1>
                    </div>
                    <i data-lucide="credit-card" width="32" style="opacity:0.5;"></i>
                </div>
            </div>
        </header>

        <div class="container">
            
            <!-- STATS GRID (Top) -->
            <div class="stats-grid">
                <div class="stat-box income">
                    <span class="stat-title">Pemasukan</span>
                    <span class="stat-value" id="totalIncome">Rp 0</span>
                </div>
                <div class="stat-box saving">
                    <span class="stat-title">Tabungan</span>
                    <span class="stat-value" id="totalSaving">Rp 0</span>
                </div>
                <div class="stat-box expense">
                    <span class="stat-title">Pengeluaran</span>
                    <span class="stat-value" id="totalExpense">Rp 0</span>
                </div>
            </div>

            <!-- INPUT CARD (Left on Desktop) -->
            <div class="card" id="inputCard">
                <div class="card-title"><i data-lucide="plus-circle" color="var(--primary)"></i> <span id="formTitle">Transaksi Baru</span></div>
                <form id="transactionForm">
                    <input type="hidden" id="transId">
                    <div class="toggle-group">
                        <button type="button" onclick="setType('income')" id="btn-income" class="toggle-btn"><i data-lucide="arrow-up-circle"></i> Masuk</button>
                        <button type="button" onclick="setType('saving')" id="btn-saving" class="toggle-btn"><i data-lucide="piggy-bank"></i> Nabung</button>
                        <button type="button" onclick="setType('expense')" id="btn-expense" class="toggle-btn active expense"><i data-lucide="arrow-down-circle"></i> Keluar</button>
                    </div>
                    <div class="form-group"><input type="text" id="amountDisplay" placeholder="Rp 0" class="input-control" style="font-weight:bold; font-size:1.2rem; color:var(--primary);" oninput="formatInputUang(this)" required></div>
                    <div class="form-group">
                        <select id="category" class="input-control">
                            <option value="Makan">Makan</option><option value="Transport">Transport</option><option value="Belanja">Belanja</option><option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group"><input type="date" id="date" class="input-control"></div>
                    <div class="form-group"><input type="text" id="note" placeholder="Catatan..." class="input-control" required></div>
                    <div id="savingInfo" style="display:none; font-size:0.8rem; background:#eff6ff; color:#1d4ed8; padding:0.8rem; border-radius:0.5rem; margin-bottom:1rem; border:1px solid #dbeafe;">
                        <i data-lucide="info" width="12" style="display:inline;"></i> Otomatis potong ke Target Belanja.
                    </div>
                    <button type="submit" id="btnSubmit" class="btn-primary">Simpan</button>
                    <button type="button" id="btnCancelEdit" onclick="resetForm()" style="width:100%; margin-top:0.5rem; background:none; border:none; color:var(--text-muted); cursor:pointer; display:none;">Batal Edit</button>
                </form>
            </div>

            <!-- CONTENT AREA (Right on Desktop) -->
            <div id="contentArea">
                
                <!-- NAVIGATION -->
                <div class="view-switcher">
                    <button onclick="switchView('history')" id="view-history" class="view-btn active"><i data-lucide="list"></i> Riwayat</button>
                    <button onclick="switchView('chart')" id="view-chart" class="view-btn"><i data-lucide="pie-chart"></i> Grafik</button>
                    <button onclick="switchView('goals')" id="view-goals" class="view-btn"><i data-lucide="target"></i> Target</button>
                </div>

                <!-- VIEW: HISTORY -->
                <div id="historyView">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                        <div class="filter-bar">
                            <select id="filterMonth" class="filter-select" onchange="loadAllData()"></select>
                            <select id="filterYear" class="filter-select" onchange="loadAllData()"></select>
                        </div>
                        <a href="api.php?action=export" target="_blank" class="btn-export"><i data-lucide="download" width="16"></i> CSV</a>
                    </div>
                    <div class="card" style="padding:0; overflow:hidden;">
                        <div id="transactionList" style="padding:0 1rem;">
                            <p style="text-align:center; padding:2rem; color:gray;">Memuat...</p>
                        </div>
                    </div>
                </div>

                <!-- VIEW: CHART -->
                <div id="chartView" style="display:none;">
                    <div class="card">
                        <h4 style="margin-top:0; text-align:center;">Pengeluaran Bulan Ini</h4>
                        <div style="height:250px; display:flex; justify-content:center;">
                            <canvas id="expenseChart"></canvas>
                        </div>
                        <p id="chartEmpty" style="text-align:center; color:gray; display:none;">Belum ada data.</p>
                    </div>
                </div>

                <!-- VIEW: GOALS -->
                <div id="goalsView" style="display:none;">
                    <button onclick="openGoalModal()" class="btn-primary" style="margin-bottom:1rem; width:auto; display:inline-flex; align-items:center; gap:0.5rem;"><i data-lucide="plus" width="16"></i> Target Baru</button>
                    <div id="goalsList"></div>
                </div>

            </div> <!-- End Content Area -->
        </div> <!-- End Container -->
    </div>

    <!-- MODAL ADD GOAL -->
    <div class="modal-overlay" id="goalModal">
        <div class="card" style="width:300px;">
            <h3>Target Baru</h3>
            <form id="goalForm">
                <div class="form-group"><label style="font-size:0.8rem;">Nama Barang</label><input type="text" id="goalName" class="input-control" required></div>
                <div class="form-group"><label style="font-size:0.8rem;">Harga (Rp)</label><input type="text" id="goalTargetDisplay" class="input-control" oninput="formatInputUang(this)" required></div>
                <div class="form-group"><label style="font-size:0.8rem;">Potongan Tabungan (%)</label><input type="number" id="goalPercent" class="input-control" min="1" max="100" required></div>
                <div class="modal-actions">
                    <button type="button" onclick="closeGoalModal()" class="btn-cancel">Batal</button>
                    <button type="submit" class="btn-primary" style="width:auto;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentType = 'expense', transactions = [], expenseChart = null, isRegisterMode = false, deleteCallback = null;
        let csrfToken = '';

        // --- XSS Prevention ---
        function escapeHtml(str) {
            if (str == null) return '';
            const div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        }

        // --- CSRF-aware fetch wrapper ---
        async function apiFetch(url, options = {}) {
            if (options.method && options.method !== 'GET') {
                options.headers = options.headers || {};
                options.headers['X-CSRF-Token'] = csrfToken;
            }
            const res = await fetch(url, options);
            const data = await res.json();
            if (data.status === 'error') {
                showToast(data.message || 'Terjadi kesalahan', 'error');
                if (data.message === 'Unauthorized') logout();
                return null;
            }
            return data;
        }

        document.addEventListener('DOMContentLoaded', () => {
             if (typeof lucide !== 'undefined') lucide.createIcons();
             checkSession();
             const today = new Date();
             document.getElementById('date').valueAsDate = today;
             setupFilterDates(today);
        });

        function showToast(msg, type='success') {
            const t = document.getElementById('toast');
            document.getElementById('toastMsg').innerText = msg;
            t.style.background = type === 'error' ? '#ef4444' : '#10b981';
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3000);
        }

        function confirmDelete(cb) { deleteCallback = cb; document.getElementById('confirmModal').classList.add('active'); }
        function closeConfirmModal() { document.getElementById('confirmModal').classList.remove('active'); deleteCallback = null; }
        document.getElementById('btnConfirmYes').onclick = () => { if(deleteCallback) deleteCallback(); closeConfirmModal(); };

        async function checkSession() {
            try {
                const res = await fetch('api.php?action=check_session');
                const data = await res.json();
                if(data.status === 'logged_in') {
                    csrfToken = data.csrf_token || '';
                    showApp(data.user);
                } else showAuth();
            } catch(e) { showAuth(); }
        }

        function showApp(u) {
            document.getElementById('authSection').style.display='none';
            document.getElementById('appSection').style.display='block';
            document.getElementById('displayUsername').innerText = u;
            loadAllData();
        }
        function showAuth() { document.getElementById('authSection').style.display='block'; document.getElementById('appSection').style.display='none'; csrfToken = ''; }
        async function logout() { await fetch('api.php?action=logout'); showAuth(); }

        function toggleAuth() {
            isRegisterMode = !isRegisterMode;
            document.getElementById('authSubtitle').innerText = isRegisterMode ? "Buat akun baru." : "Masuk kembali.";
            document.getElementById('btnAuth').innerText = isRegisterMode ? "Daftar" : "Masuk";
            document.getElementById('toggleAuthMode').innerText = isRegisterMode ? "Sudah punya akun? Masuk" : "Belum punya akun? Daftar";
            document.getElementById('authForm').reset();
            document.getElementById('authError').style.display = 'none';
        }

        document.getElementById('authForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const u = document.getElementById('username').value, p = document.getElementById('password').value;
            const action = isRegisterMode ? 'register' : 'login';
            try {
                const res = await fetch(`api.php?action=${action}`, { method:'POST', body:JSON.stringify({username:u, password:p}) });
                const d = await res.json();
                if(d.status === 'success') {
                    if(isRegisterMode) { showToast("Berhasil daftar, silakan login"); toggleAuth(); }
                    else { csrfToken = d.csrf_token || ''; showApp(d.user); }
                } else { 
                    const err = document.getElementById('authError');
                    err.innerText = d.message;
                    err.style.display = 'block';
                }
            } catch(e) { showToast('Gagal terhubung ke server', 'error'); }
        });

        function loadAllData() {
            const m = document.getElementById('filterMonth').value || (new Date().getMonth()+1);
            const y = document.getElementById('filterYear').value || new Date().getFullYear();
            fetchTrans(m, y); fetchGoals(); fetchChart(m, y); fetchBalance();
        }

        // Saldo Kumulatif (semua bulan)
        async function fetchBalance() {
            try {
                const res = await fetch('api.php?action=balance');
                const data = await res.json();
                if (data.balance !== undefined) {
                    document.getElementById('walletBalance').innerText = fmtRp(data.balance);
                }
            } catch(e) { showToast('Gagal memuat saldo', 'error'); }
        }

        async function fetchTrans(m, y) {
            try {
                const res = await fetch(`api.php?month=${m}&year=${y}`);
                transactions = await res.json();
                if(transactions.status === 'error') return logout();
                renderTrans();
            } catch(e) { showToast('Gagal memuat transaksi', 'error'); }
        }

        function renderTrans() {
            let inc=0, exp=0, sav=0;
            const list = document.getElementById('transactionList');
            list.innerHTML = '';
            
            if(transactions.length === 0) list.innerHTML = '<div style="text-align:center; padding:3rem; color:#cbd5e1;"><i data-lucide="file-x" width="48" style="margin:auto;"></i><p>Belum ada data</p></div>';
            
            let html = '';
            transactions.forEach(t => {
                const amt = parseFloat(t.amount);
                if(t.type==='income') inc+=amt; else if(t.type==='expense') exp+=amt; else sav+=amt;
                
                const safeType = escapeHtml(t.type);
                const icon = t.type==='saving'?'piggy-bank':(t.type==='expense'?'arrow-down-circle':'arrow-up-circle');
                const dateStr = new Date(t.date).toLocaleDateString('id-ID', {day:'numeric', month:'short'});
                
                html += `
                <div class="trans-item">
                    <div style="display:flex; align-items:center; gap:1rem;">
                        <div class="icon-box icon-${safeType}"><i data-lucide="${icon}"></i></div>
                        <div>
                            <p style="margin:0; font-weight:600; color:#334155;">${escapeHtml(t.note)}</p>
                            <small style="color:#94a3b8;">${escapeHtml(t.category)} • ${escapeHtml(dateStr)}</small>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <b class="text-${safeType}">${t.type==='expense'?'-':'+'} ${fmtRp(amt)}</b>
                        <br>
                        <button onclick="editTrans(${parseInt(t.id)})" style="border:none; background:none; color:#3b82f6; cursor:pointer; font-size:0.7rem;">Edit</button>
                        <button onclick="delData(${parseInt(t.id)}, 'trans')" style="border:none; background:none; color:#cbd5e1; cursor:pointer; font-size:0.7rem;">Hapus</button>
                    </div>
                </div>`;
            });
            if (html) list.innerHTML = html;
            document.getElementById('totalIncome').innerText = fmtRp(inc);
            document.getElementById('totalExpense').innerText = fmtRp(exp);
            document.getElementById('totalSaving').innerText = fmtRp(sav);
            // Saldo per-bulan tetap dihitung tapi saldo utama di header diambil via fetchBalance()
            if(typeof lucide!=='undefined') lucide.createIcons();
        }

        async function fetchGoals() {
            try {
                const res = await fetch('api.php?action=goals');
                const goals = await res.json();
                const list = document.getElementById('goalsList');
                list.innerHTML = '';
                if(!goals.length) list.innerHTML = '<p style="text-align:center; color:gray;">Belum ada target.</p>';
                let html = '';
                goals.forEach(g => {
                    const pct = Math.min(100, Math.round((g.current_amount/g.target_amount)*100));
                    html += `
                    <div class="card" style="padding:1rem; margin-bottom:1rem;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                            <b>${escapeHtml(g.name)}</b> <span style="background:#e0e7ff; color:#4f46e5; padding:2px 8px; border-radius:4px; font-size:0.75rem; font-weight:bold;">${parseInt(g.percentage)}% DARI TABUNGAN</span>
                        </div>
                        <div style="background:#f1f5f9; height:8px; border-radius:10px; overflow:hidden; margin-bottom:0.5rem;"><div style="width:${pct}%; height:100%; background:#4f46e5;"></div></div>
                        <div style="display:flex; justify-content:space-between; font-size:0.8rem; color:#64748b;">
                            <span>${fmtRp(g.current_amount)}</span><span>Target: ${fmtRp(g.target_amount)}</span>
                        </div>
                        <button onclick="delData(${parseInt(g.id)}, 'goal')" style="width:100%; margin-top:0.5rem; border:none; background:none; color:#ef4444; cursor:pointer; font-size:0.8rem;">Hapus Target</button>
                    </div>`;
                });
                if (html) list.innerHTML += html;
            } catch(e) { showToast('Gagal memuat target', 'error'); }
        }

        async function fetchChart(m, y) {
            try {
                const res = await fetch(`api.php?action=chart_data&month=${m}&year=${y}`);
                const data = await res.json();
                const ctx = document.getElementById('expenseChart').getContext('2d');
                if(expenseChart) expenseChart.destroy();
                if(data.length === 0) { document.getElementById('chartEmpty').style.display='block'; return; }
                document.getElementById('chartEmpty').style.display='none';
                expenseChart = new Chart(ctx, { type:'doughnut', data:{ labels:data.map(d=>escapeHtml(d.category)), datasets:[{ data:data.map(d=>d.total), backgroundColor:['#ef4444','#f59e0b','#10b981','#3b82f6','#8b5cf6'] }] }, options:{responsive:true, maintainAspectRatio:false} });
            } catch(e) { showToast('Gagal memuat grafik', 'error'); }
        }

        function setType(t) {
            currentType = t;
            ['income','saving','expense'].forEach(x => document.getElementById(`btn-${x}`).className = `toggle-btn ${x===t?'active '+x:''}`);
            document.getElementById('savingInfo').style.display = t==='saving'?'block':'none';
            const cat = document.getElementById('category');
            if(t==='saving') cat.innerHTML='<option value="Tabungan">Tabungan</option>';
            else if(t==='income') cat.innerHTML='<option value="Gaji">Gaji</option><option value="Bonus">Bonus</option>';
            else cat.innerHTML='<option value="Makan">Makan</option><option value="Transport">Transport</option><option value="Belanja">Belanja</option><option value="Tagihan">Tagihan</option><option value="Lainnya">Lainnya</option>';
        }

        function switchView(v) {
            ['history','chart','goals'].forEach(x => {
                document.getElementById(`view-${x}`).className = `view-btn ${x===v?'active':''}`;
                document.getElementById(`${x}View`).style.display = x===v?'block':'none';
            });
        }

        document.getElementById('transactionForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const amt = document.getElementById('amountDisplay').value.replace(/\./g, '');
            if (!amt || parseInt(amt) <= 0) { showToast('Jumlah harus lebih dari 0', 'error'); return; }
            const data = { id:document.getElementById('transId').value, type:currentType, amount:amt, category:document.getElementById('category').value, note:document.getElementById('note').value, date:document.getElementById('date').value };
            const result = await apiFetch('api.php', { method:'POST', body:JSON.stringify(data) });
            if (result) { showToast("Tersimpan"); resetForm(); loadAllData(); }
        });

        document.getElementById('goalForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const amt = document.getElementById('goalTargetDisplay').value.replace(/\./g, '');
            if (!amt || parseInt(amt) <= 0) { showToast('Harga target harus lebih dari 0', 'error'); return; }
            const pct = parseInt(document.getElementById('goalPercent').value);
            if (!pct || pct < 1 || pct > 100) { showToast('Persentase harus antara 1-100', 'error'); return; }
            const result = await apiFetch('api.php?action=add_goal', { method:'POST', body:JSON.stringify({name:document.getElementById('goalName').value, target_amount:amt, percentage:pct}) });
            if (result) { showToast("Target dibuat"); closeGoalModal(); document.getElementById('goalForm').reset(); loadAllData(); }
        });

        function editTrans(id) {
            const t = transactions.find(x => x.id == id);
            if(!t) return;
            document.getElementById('transId').value = t.id;
            setType(t.type);
            document.getElementById('amountDisplay').value = fmtNum(t.amount);
            document.getElementById('category').value = t.category;
            document.getElementById('note').value = t.note;
            document.getElementById('date').value = t.date;
            document.getElementById('formTitle').innerText = "Edit Transaksi";
            document.getElementById('btnSubmit').innerText = "Update";
            document.getElementById('btnCancelEdit').style.display = 'block';
            if(window.innerWidth > 1024) window.scrollTo({top:0, behavior:'smooth'}); else document.getElementById('inputCard').scrollIntoView({behavior:'smooth'});
        }

        function resetForm() {
            document.getElementById('transactionForm').reset();
            document.getElementById('transId').value = "";
            document.getElementById('formTitle').innerText = "Transaksi Baru";
            document.getElementById('btnSubmit').innerText = "Simpan";
            document.getElementById('btnCancelEdit').style.display = 'none';
            document.getElementById('date').valueAsDate = new Date();
            setType('expense');
        }

        function delData(id, type) { 
            confirmDelete(async () => { 
                const act = type==='goal'?'delete_goal':'delete_trans'; 
                const result = await apiFetch(`api.php?id=${id}&action=${act}`, {method:'DELETE'}); 
                if (result) { showToast("Terhapus"); loadAllData(); }
            }); 
        }
        function openGoalModal() { document.getElementById('goalModal').classList.add('active'); }
        function closeGoalModal() { document.getElementById('goalModal').classList.remove('active'); }
        function fmtRp(n) { return new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', minimumFractionDigits:0}).format(n); }
        function fmtNum(n) { return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
        function formatInputUang(el) { el.value = fmtNum(el.value.replace(/\D/g, '')); }
        function setupFilterDates(today) {
            const mSel = document.getElementById('filterMonth');
            const months = ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Ags","Sep","Okt","Nov","Des"];
            months.forEach((m,i)=>{ const o=document.createElement('option'); o.value=i+1; o.text=m; if(i===today.getMonth()) o.selected=true; mSel.appendChild(o); });
            const ySel = document.getElementById('filterYear');
            for(let i=today.getFullYear(); i>=today.getFullYear()-5; i--) { const o=document.createElement('option'); o.value=i; o.text=i; ySel.appendChild(o); }
        }
    </script>
</body>
</html>