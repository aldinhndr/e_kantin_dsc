/**
 * =================================================================================
 * MODULE: VIEW / UI RENDERER (FINAL FULL VERSION - 4 ROLES)
 * Deskripsi: Mengatur tampilan Dashboard User, Admin, Kantin, dan Driver
 * =================================================================================
 */

// --- 1. VARIABEL GLOBAL UI ---
window.selectedMenuId = null;
window.currentQty = 1;

// --- 2. INIT & ROUTER ---
document.addEventListener('DOMContentLoaded', async function() {
    const path = window.location.pathname;
    
    // Auto Sync Data Session (Saldo Terbaru)
    await syncUserSession(); 

    // Router Sederhana
    if (path.includes('profile.html')) {
        renderProfileData();
    } else if (path.includes('dashboard.html') || path.includes('index.html')) {
        if(document.getElementById('dashboard-content')) {
            renderDashboardPage();
        }
    }
});

/**
 * =================================================================================
 * CORE LOGIC: SESSION SYNC
 * =================================================================================
 */
async function syncUserSession() {
    const localUser = JSON.parse(sessionStorage.getItem('currentUser'));
    if (!localUser || !localUser.id_user) return null;

    try {
        const resp = await fetch(`${APP_CONFIG.API_BASE_URL}/UserController.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_user_info', id_user: localUser.id_user })
        });
        
        const result = await resp.json();
        
        if (result.status === 'success') {
            const updatedUser = { ...localUser, ...result.data };
            sessionStorage.setItem('currentUser', JSON.stringify(updatedUser));
            updateHeaderUI(updatedUser);
            return updatedUser;
        }
    } catch (e) { console.warn("Sync failed, using cache."); }
    
    updateHeaderUI(localUser);
    return localUser;
}

function updateHeaderUI(user) {
    const saldoFmt = formatRupiah(user.saldo || 0);
    const realName = user.nama || 'Pelanggan';

    if (document.getElementById('user-name-display')) document.getElementById('user-name-display').innerText = `Hai, ${realName}`;
    if (document.getElementById('header-name')) document.getElementById('header-name').innerText = realName;
    if (document.getElementById('user-saldo-display')) document.getElementById('user-saldo-display').innerText = saldoFmt;
    if (document.getElementById('header-avatar') && user.foto) document.getElementById('header-avatar').src = user.foto;
}

/**
 * =================================================================================
 * PAGE: DASHBOARD (ROUTING BASED ON ROLE)
 * =================================================================================
 */
function renderDashboardPage(filterCategory = 'all', keyword = '') {
    const container = document.getElementById('dashboard-content');
    if (!container) return; 

    const user = JSON.parse(sessionStorage.getItem('currentUser'));
    if (!user) return;

    const role = (user.role || '').toLowerCase().trim();

    // 1. DASHBOARD ADMIN
    if (role === 'admin') {
        renderAdminDashboard(container);
    } 
    // 2. DASHBOARD KANTIN (PENJUAL)
    else if (role === 'kantin' || role === 'seller') {
        renderKantinDashboard(container);
    } 
    // 3. DASHBOARD DRIVER (PENGANTAR)
    else if (role === 'driver') {
        renderDriverDashboard(container);
    } 
    // 4. DASHBOARD USER (MAHASISWA/DOSEN)
    else {
        renderConsumerMenu(container, filterCategory, keyword);
    }
}

// ============================================================================
// A. DASHBOARD KANTIN (PENJUAL) - DENGAN TOMBOL KELOLA MENU
// ============================================================================
async function renderKantinDashboard(container) {
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-info"></div><p class="mt-2 text-muted">Memuat Pesanan...</p></div>';
    
    try {
        const resp = await fetch(`${APP_CONFIG.API_BASE_URL}/OrderController.php`, {
            method: 'POST', body: JSON.stringify({ action: 'get_kantin_orders' })
        });
        const res = await resp.json();
        
        // --- PERUBAHAN DI SINI (HEADER + TOMBOL) ---
        let html = `<div class="alert alert-info shadow-sm border-0 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div><b>👋 Halo, Ibu Kantin!</b><br>Kelola dapur Anda.</div>
                            <button onclick="renderDashboardPage()" class="btn btn-sm btn-light text-info fw-bold"><i class="fas fa-sync"></i></button>
                        </div>
                        <a href="manage_menu.html" class="btn btn-light text-primary w-100 fw-bold shadow-sm">
                            <i class="fas fa-utensils me-2"></i> Input / Kelola Menu Makanan
                        </a>
                    </div>`;
        
        // --- LIST PESANAN ---
        if (res.data && res.data.length > 0) {
            res.data.forEach(o => {
                html += `
                <div class="card mb-3 shadow-sm border-0 border-start border-4 border-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <h6 class="fw-bold text-dark">Order #${o.id_pesanan}</h6>
                            <span class="badge bg-warning text-dark">Perlu Dimasak</span>
                        </div>
                        <p class="mb-1 fs-5 fw-bold text-dark">${o.nama_makanan} <span class="text-muted fs-6">(x${o.qty})</span></p>
                        <p class="mb-3 text-muted small"><i class="fas fa-user me-1"></i> ${o.pemesan} &nbsp;|&nbsp; <i class="fas fa-map-marker-alt me-1"></i> ${o.lokasi_antar}</p>
                        <button onclick="updateOrderStatus(${o.id_pesanan}, 'DIPROSES')" class="btn btn-info text-white w-100 fw-bold">
                            <i class="fas fa-fire me-2"></i> Mulai Masak
                        </button>
                    </div>
                </div>`;
            });
        } else {
            html += `<div class="text-center py-5 text-muted opacity-75">
                        <i class="fas fa-utensils fa-3x mb-3"></i>
                        <p>Belum ada pesanan masuk.</p>
                     </div>`;
        }
        container.innerHTML = html;
    } catch(e) { 
        container.innerHTML = `<div class="alert alert-danger">Gagal memuat data: ${e.message}</div>`; 
    }
}

// ============================================================================
// B. DASHBOARD DRIVER (PENGANTAR)
// ============================================================================
async function renderDriverDashboard(container) {
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div><p>Mencari Orderan...</p></div>';
    
    try {
        const resp = await fetch(`${APP_CONFIG.API_BASE_URL}/OrderController.php`, {
            method: 'POST', body: JSON.stringify({ action: 'get_driver_orders' })
        });
        const res = await resp.json();
        
        let html = `<div class="alert alert-warning d-flex justify-content-between align-items-center">
                        <div><b>👋 Halo, Driver!</b><br>Ambil pesanan yang sudah matang.</div>
                        <button onclick="renderDashboardPage()" class="btn btn-sm btn-light"><i class="fas fa-sync"></i> Refresh</button>
                    </div>`;
        
        if (res.data && res.data.length > 0) {
            res.data.forEach(o => {
                // Logic Tombol Berdasarkan Status
                let btnAction = '';
                let statusBadge = '';

                if (o.status === 'DIPROSES') {
                    statusBadge = '<span class="badge bg-info text-dark">Siap Antar</span>';
                    btnAction = `<button onclick="updateOrderStatus(${o.id_pesanan}, 'DIANTAR')" class="btn btn-primary w-100"><i class="fas fa-motorcycle"></i> Ambil & Antar</button>`;
                } else if (o.status === 'DIANTAR') {
                    statusBadge = '<span class="badge bg-warning text-dark">Sedang Diantar</span>';
                    btnAction = `<button onclick="updateOrderStatus(${o.id_pesanan}, 'SELESAI')" class="btn btn-success w-100"><i class="fas fa-check-circle"></i> Selesai (Sampai)</button>`;
                }

                html += `
                <div class="card mb-3 shadow-sm border-0 border-start border-4 border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h5 class="fw-bold text-dark">#${o.id_pesanan}</h5>
                            ${statusBadge}
                        </div>
                        <p class="mb-1 fw-bold">${o.nama_makanan}</p>
                        <p class="mb-2 small">Ambil di: <b>${o.kantin}</b><br>Antar ke: <b>${o.lokasi_antar}</b> (${o.pemesan})</p>
                        ${btnAction}
                    </div>
                </div>`;
            });
        } else {
            html += `<div class="text-center py-5 text-muted">Belum ada orderan siap antar.</div>`;
        }
        container.innerHTML = html;
    } catch(e) { container.innerHTML = 'Error load data'; }
}

// ============================================================================
// C. DASHBOARD ADMIN (TOP UP) - DENGAN TOMBOL KELOLA MENU
// ============================================================================
async function renderAdminDashboard(container) {
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Cek Antrian Top Up...</p></div>';
    try {
        const resp = await fetch(`${APP_CONFIG.API_BASE_URL}/TopUpController.php?action=list_pending`);
        const result = await resp.json();
        const list = result.data || [];

        // --- PERUBAHAN DI SINI (HEADER + TOMBOL KECIL) ---
        let html = `<div class="alert alert-dark mb-3 shadow-sm border-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <b><i class="fas fa-user-shield me-2"></i>Panel Admin</b>
                            
                            <a href="manage_menu.html" class="btn btn-sm btn-light fw-bold text-dark text-decoration-none shadow-sm" style="font-size:11px">
                                <i class="fas fa-edit me-1"></i> Kelola Menu
                            </a>
                        </div>
                    </div>`;
        
        if (list.length === 0) {
            html += `<div class="text-center py-5 bg-white rounded shadow-sm border border-light">
                        <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                        <p class="text-muted m-0">Semua beres! Tidak ada antrian pending.</p>
                     </div>`;
        } else {
            list.forEach(t => {
                let buktiBtn = '';
                if(t.bukti_foto) {
                    buktiBtn = `<a href="${t.bukti_foto}" target="_blank" class="btn btn-outline-info btn-sm me-2"><i class="fas fa-image"></i> Cek Bukti</a>`;
                } else {
                    buktiBtn = `<span class="text-danger small me-2"><i class="fas fa-times-circle"></i> Tanpa Bukti</span>`;
                }

                html += `
                <div class="card mb-2 shadow-sm border-0 rounded-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="d-block text-dark">${t.user_name}</strong>
                                <small class="text-muted">${t.email}</small><br>
                                <span class="badge bg-light text-dark border mt-1">${t.metode || 'Transfer'}</span>
                            </div>
                            <span class="text-success fw-bold fs-5">${formatRupiah(t.nominal)}</span>
                        </div>
                        <hr class="my-2 opacity-25">
                        <div class="d-flex justify-content-between align-items-center">
                             <div class="d-flex align-items-center">
                                ${buktiBtn}
                             </div>
                             <button onclick="approveTopUp(${t.id_topup})" class="btn btn-primary btn-sm px-4 rounded-pill fw-bold">Approve</button>
                        </div>
                    </div>
                </div>`;
            });
        }
        container.innerHTML = html;
    } catch (e) { 
        container.innerHTML = '<div class="alert alert-danger">Gagal memuat data admin.</div>'; 
    }
}

// ============================================================================
// D. DASHBOARD CONSUMER (MENU MAKANAN)
// ============================================================================
async function renderConsumerMenu(container, filterCategory = 'all', keyword = '') {
    container.innerHTML = `<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted small">Memuat Menu...</p></div>`;

    try {
        const response = await fetch(`${APP_CONFIG.API_BASE_URL}/MenuController.php`);
        const result = await response.json();

        if (result.status === 'success') {
            let menus = result.data;
            if (filterCategory !== 'all') menus = menus.filter(m => m.kategori && m.kategori.toLowerCase() === filterCategory.toLowerCase());
            if (keyword) menus = menus.filter(m => m.nama.toLowerCase().includes(keyword.toLowerCase()));

            if (menus.length === 0) {
                container.innerHTML = `<div class="text-center py-5"><img src="assets/img/empty-box.png" style="width:60px;opacity:0.5" onerror="this.style.display='none'"><p class="text-muted mt-2">Menu tidak ditemukan</p></div>`;
                return;
            }

            let html = '<div class="row g-3">';
            menus.forEach(menu => {
                const isHabis = parseInt(menu.stok) <= 0;
                const clickAction = isHabis ? '' : `openOrderModal(${menu.id_jadwal}, '${menu.nama}', ${menu.harga}, '${menu.img}', '${menu.kantin}', ${menu.stok})`;
                const opacityStyle = isHabis ? 'opacity: 0.6; filter: grayscale(100%);' : '';
                const badgeHabis = isHabis ? '<span class="position-absolute top-0 start-0 bg-danger text-white px-2 py-1 m-2 rounded small fw-bold">Habis</span>' : '';

                html += `
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="food-card h-100" style="cursor: pointer; ${opacityStyle}" onclick="${clickAction}">
                        <div class="position-relative">
                            ${badgeHabis}
                            <img src="${menu.img}" class="w-100" style="height: 120px; object-fit: cover; border-top-left-radius: 15px; border-top-right-radius: 15px;" onerror="this.src='assets/img/menu-default.jpg'">
                        </div>
                        <div class="p-3">
                            <small class="text-muted d-block text-truncate" style="font-size: 11px;"><i class="fas fa-store me-1"></i>${menu.kantin}</small>
                            <h6 class="fw-bold text-dark text-truncate mb-1" style="font-size: 14px;">${menu.nama}</h6>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-primary fw-bold">${formatRupiah(menu.harga)}</span>
                                <small class="text-secondary" style="font-size: 11px;">Stok: ${menu.stok}</small>
                            </div>
                        </div>
                    </div>
                </div>`;
            });
            html += '</div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = `<div class="alert alert-warning text-center">${result.message}</div>`;
        }
    } catch (error) {
        container.innerHTML = `<div class="alert alert-danger text-center small">Gagal terhubung ke server.</div>`;
    }
}

// ============================================================================
// E. PROFILE PAGE & HELPERS
// ============================================================================
function renderProfileData() {
    const user = JSON.parse(sessionStorage.getItem('currentUser'));
    if (!user) return;
    
    // Auto-update elemen HTML Profile
    const elMap = {
        'p-name': user.nama,
        'p-email': user.email,
        'p-pin': user.pin || "******",
        'p-role-badge': user.role,
        'p-saldo': formatRupiah(user.saldo)
    };

    for (const [id, val] of Object.entries(elMap)) {
        if(document.getElementById(id)) document.getElementById(id).innerText = val;
    }
    if (document.getElementById('p-avatar') && user.foto) document.getElementById('p-avatar').src = user.foto;
}

// Filter Menu Helper
function filterMenu(cat, el) {
    document.querySelectorAll('.category-pill').forEach(e => e.classList.remove('active', 'bg-primary', 'text-white'));
    if(el) el.classList.add('active', 'bg-primary', 'text-white');
    const keyword = document.querySelector('input[type="text"]') ? document.querySelector('input[type="text"]').value : '';
    renderConsumerMenu(document.getElementById('dashboard-content'), cat, keyword);
}

// Modal Order Helper
function openOrderModal(id, nama, harga, img, kantin, stok) {
    window.selectedMenuId = id; 
    window.currentQty = 1;
    
    if(document.getElementById('modal-img')) document.getElementById('modal-img').src = img;
    if(document.getElementById('modal-title')) document.getElementById('modal-title').innerText = nama;
    if(document.getElementById('modal-price')) document.getElementById('modal-price').innerText = formatRupiah(harga);
    if(document.getElementById('modal-kantin')) document.getElementById('modal-kantin').innerText = kantin;
    if(document.getElementById('modal-qty')) document.getElementById('modal-qty').innerText = "1";
    
    if(document.getElementById('modal-total-btn')) {
        document.getElementById('modal-total-btn').innerText = "Tambah - " + formatRupiah(harga);
        document.getElementById('modal-total-btn').dataset.price = harga;
    }
    new bootstrap.Modal(document.getElementById('orderModal')).show();
}

function updateQty(n) {
    if (window.currentQty + n >= 1) {
        window.currentQty += n;
        document.getElementById('modal-qty').innerText = window.currentQty;
        let price = document.getElementById('modal-total-btn').dataset.price;
        document.getElementById('modal-total-btn').innerText = "Tambah - " + formatRupiah(price * window.currentQty);
    }
}