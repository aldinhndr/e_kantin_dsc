/**
 * ====================================================================
 * MODULE: ORDER PROCESSING LOGIC (SMART VERSION)
 * Menangani transaksi ke API PHP dengan fitur Anti-Corrupt JSON
 * ====================================================================
 */

/**
 * Helper: Smart JSON Parser (Mencegah Error di Hosting Gratisan)
 */
async function parseResponse(response) {
    const rawText = await response.text();
    try {
        return JSON.parse(rawText);
    } catch (e) {
        // Jika gagal parse, cari pola JSON { ... } di dalam teks sampah
        const jsonMatch = rawText.match(/\{[\s\S]*\}/);
        if (jsonMatch) {
            return JSON.parse(jsonMatch[0]);
        } else {
            throw new Error("Respon server bukan JSON: " + rawText.substring(0, 50));
        }
    }
}

/**
 * [CORE FUNCTION] Konfirmasi Pesanan
 */
async function confirmOrder() {
    // 1. Ambil Data Session & Input
    const user = JSON.parse(sessionStorage.getItem('currentUser'));
    if (!user) return Swal.fire('Sesi Habis', 'Silakan login kembali.', 'error');

    const menuId = window.selectedMenuId; 
    const qty = window.currentQty;
    
    const locationInput = document.getElementById('order-location').value;
    const payWallet = document.getElementById('payWallet').checked;
    const paymentMethod = payWallet ? 'E-WALLET' : 'TUNAI';
    const pinInput = document.getElementById('order-pin').value;

    // --- VALIDASI CLIENT SIDE ---
    if (!locationInput || locationInput.trim() === "") {
        return Swal.fire('Lokasi Kosong', 'Harap isi lokasi pengantaran.', 'warning');
    }

    if (paymentMethod === 'E-WALLET') {
        if (!pinInput) return Swal.fire('PIN Kosong', 'Masukkan PIN transaksi Anda.', 'warning');
        if (pinInput.length !== 6) return Swal.fire('PIN Invalid', 'PIN harus 6 digit angka.', 'warning');
    }

    // Validasi Saldo (Opsional)
    const btnTotal = document.getElementById('modal-total-btn');
    const hargaSatuan = parseInt(btnTotal.dataset.price || 0);
    const totalHarga = hargaSatuan * qty;

    if (paymentMethod === 'E-WALLET' && parseFloat(user.saldo) < totalHarga) {
        return Swal.fire('Saldo Kurang', 'Silakan Top Up terlebih dahulu.', 'error');
    }

    // --- EKSEKUSI ---
    const modalEl = document.getElementById('orderModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if(modal) modal.hide();

    showLoading('Memproses Pesanan...');

    try {
        const response = await fetch(`${APP_CONFIG.API_BASE_URL}/OrderController.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'create_order',
                id_user: user.id_user || user.id,
                id_jadwal: menuId,
                qty: qty,
                lokasi: locationInput,
                metode_pembayaran: paymentMethod,
                pin: pinInput
            })
        });

        // GUNAKAN SMART PARSER
        const result = await parseResponse(response);

        if (result.status === 'success') {
            // Update Saldo Lokal
            if (result.new_saldo !== undefined) {
                user.saldo = result.new_saldo;
                sessionStorage.setItem('currentUser', JSON.stringify(user));
            }

            Swal.fire({
                icon: 'success', title: 'Pesanan Berhasil!',
                text: 'Pesanan diteruskan ke kantin.', timer: 2000, showConfirmButton: false
            }).then(() => {
                if(typeof renderDashboardPage === 'function') renderDashboardPage();
            });

        } else {
            Swal.fire('Gagal', result.message, 'error').then(() => {
                if(modal) modal.show();
            });
        }

    } catch (error) {
        console.error("Order Error:", error);
        Swal.fire('Server Error', 'Gagal menghubungi server backend.', 'error');
    }
}

/**
 * Fungsi Update Status Order (Seller & Driver)
 */
async function updateOrderStatus(orderId, newStatus) {
    showLoading('Updating Status...');

    try {
        const response = await fetch(`${APP_CONFIG.API_BASE_URL}/OrderController.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_status',
                id_order: orderId,
                status: newStatus
            })
        });

        // GUNAKAN SMART PARSER
        const result = await parseResponse(response);

        if (result.status === 'success') {
            Swal.fire({
                icon: 'success', title: 'Status Diperbarui', 
                text: `Status kini: ${newStatus}`, timer: 1500, showConfirmButton: false
            }).then(() => {
                // Panggil render dashboard sesuai role yang sedang login
                const container = document.getElementById('dashboard-content');
                const user = JSON.parse(sessionStorage.getItem('currentUser'));
                
                if (user.role === 'kantin' && typeof renderKantinDashboard === 'function') {
                    renderKantinDashboard(container);
                } else if (user.role === 'driver' && typeof renderDriverDashboard === 'function') {
                    renderDriverDashboard(container);
                } else if (typeof renderOrders === 'function') {
                    renderOrders();
                } else {
                    location.reload();
                }
            });
        } else {
            Swal.fire('Gagal', result.message, 'error');
        }

    } catch (error) {
        console.error(error);
        Swal.fire('Error', 'Gagal update status.', 'error');
    }
}

/**
 * [ADMIN LOGIC] Approve Top Up
 */
function approveTopUp(topupId) {
    Swal.fire({
        title: 'Verifikasi Transfer', text: "Pastikan dana sudah masuk.", icon: 'question',
        showCancelButton: true, confirmButtonText: 'Ya, Approve', confirmButtonColor: '#198754'
    }).then(async (choice) => {
        if (choice.isConfirmed) {
            showLoading('Memproses Saldo...');

            try {
                const response = await fetch(`${APP_CONFIG.API_BASE_URL}/TopUpController.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'approve',
                        id_topup: topupId
                    })
                });

                // GUNAKAN SMART PARSER
                const result = await parseResponse(response);

                if (result.status === 'success') {
                    Swal.fire('Berhasil', 'Top Up disetujui.', 'success').then(() => {
                        if(typeof renderAdminDashboard === 'function') {
                            renderAdminDashboard(document.getElementById('dashboard-content'));
                        }
                    });
                } else {
                    Swal.fire('Gagal', result.message, 'error');
                }

            } catch (error) {
                console.error(error);
                Swal.fire('Error', 'Terjadi kesalahan koneksi.', 'error');
            }
        }
    });
}