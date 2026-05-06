/**
 * =================================================================================
 * MODULE: AUTHENTICATION SYSTEM (SMART VERSION)
 * Deskripsi: Menghubungkan index.html ke AuthController.php dengan Pembersih JSON Otomatis
 * =================================================================================
 */

// --- 1. CONFIG & INIT ---
document.addEventListener('DOMContentLoaded', function() {
    checkSession();
});

// --- 2. CEK SESI (SATPAM) ---
function checkSession() {
    const rawUser = sessionStorage.getItem('currentUser');
    const path = window.location.pathname;

    if (rawUser) {
        // Jika sudah login, jangan masuk halaman login lagi
        if (path.includes('index.html') || path.endsWith('/')) {
            window.location.href = 'dashboard.html';
        }
    } else {
        // Jika belum login, tendang dari dashboard/profile
        if (path.includes('dashboard.html') || path.includes('profile.html')) {
            window.location.href = 'index.html';
        }
    }
    return rawUser ? JSON.parse(rawUser) : null;
}

// --- 3. HANDLE LOGIN ---
function handleLogin(email, password) {
    if (!email || !password) {
        Swal.fire('Peringatan', 'Email dan Password wajib diisi!', 'warning');
        return;
    }
    requestAuth('login', { email: email, password: password });
}

// --- 4. HANDLE REGISTER ---
function handleRegister() {
    const name = document.getElementById('reg-name').value;
    const email = document.getElementById('reg-email').value;
    const pass = document.getElementById('reg-pass').value;
    const passConfirm = document.getElementById('reg-pass-confirm').value;
    const pin = document.getElementById('reg-pin').value;
    
    // Ambil value dari hidden input (karena radio button tidak punya ID unik untuk value)
    const roleEl = document.getElementById('reg-role');
    const role = roleEl ? roleEl.value : 'mahasiswa'; 

    // Validasi
    if (!name || !email || !pass || !passConfirm || !pin) {
        Swal.fire('Data Belum Lengkap', 'Mohon isi semua form pendaftaran.', 'warning');
        return;
    }

    if (pass !== passConfirm) {
        Swal.fire('Password Tidak Sama', 'Password dan Konfirmasi Password harus sama.', 'error');
        return;
    }

    if (pin.length !== 6) {
        Swal.fire('PIN Invalid', 'PIN harus terdiri dari 6 digit angka.', 'warning');
        return;
    }

    requestAuth('register', {
        nama: name,
        email: email,
        password: pass,
        pin: pin,
        role: role
    });
}

// --- 5. CORE API FUNCTION (SMART PARSING) ---
async function requestAuth(actionType, payload) {
    payload.action = actionType;

    Swal.fire({
        title: actionType === 'login' ? 'Sedang Masuk...' : 'Mendaftarkan...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        const response = await fetch(`${APP_CONFIG.API_BASE_URL}/AuthController.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        // [LANGKAH KUNCI] Ambil text mentah dulu, jangan langsung .json()
        const rawText = await response.text();
        
        // Debugging di Console (Tekan F12 di browser untuk lihat)
        console.log("SERVER RESPONSE:", rawText);

        let result;
        try {
            // Coba parse normal
            result = JSON.parse(rawText);
        } catch (e) {
            // Jika gagal (biasanya karena ada spasi/warning PHP), cari kurung kurawal JSON
            const jsonMatch = rawText.match(/\{[\s\S]*\}/);
            if (jsonMatch) {
                result = JSON.parse(jsonMatch[0]);
            } else {
                throw new Error("Respon server bukan JSON: " + rawText.substring(0, 50));
            }
        }

        // Proses Hasil
        if (result.status === 'success') {
            
            if (actionType === 'login') {
                sessionStorage.setItem('currentUser', JSON.stringify(result.data));
                Swal.fire({
                    icon: 'success', title: 'Berhasil!',
                    text: `Halo, ${result.data.nama}`, timer: 1500, showConfirmButton: false
                }).then(() => { window.location.href = 'dashboard.html'; });

            } else {
                Swal.fire('Registrasi Berhasil', 'Silakan login dengan akun baru Anda.', 'success');
                
                // Reset Form
                document.getElementById('reg-name').value = '';
                document.getElementById('reg-email').value = '';
                document.getElementById('reg-pass').value = '';
                document.getElementById('reg-pass-confirm').value = '';
                document.getElementById('reg-pin').value = '';
                
                // Pindah ke Tab Login & Isi Email
                document.getElementById('login-email').value = payload.email;
                if(typeof togglePanel === 'function') togglePanel(false); 
            }
        
        } else {
            Swal.fire('Gagal', result.message, 'error');
        }

    } catch (error) {
        console.error("Auth Error:", error);
        Swal.fire('Error Koneksi', 'Gagal terhubung ke server. Cek console untuk detail.', 'error');
    }
}

// --- 6. LOGOUT ---
function logout() {
    Swal.fire({
        title: 'Keluar?', text: "Sesi Anda akan berakhir.", icon: 'warning',
        showCancelButton: true, confirmButtonText: 'Ya, Keluar'
    }).then((res) => {
        if (res.isConfirmed) {
            sessionStorage.clear();
            window.location.href = 'index.html';
        }
    });
}