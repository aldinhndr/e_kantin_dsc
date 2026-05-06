/**
 * FILE: public/assets/js/config.js
 * Konfigurasi Utama Aplikasi (Auto Protocol & Path Fix)
 */

const hostname = window.location.hostname;
const protocol = window.location.protocol; // Akan otomatis ambil 'http:' atau 'https:'
let finalBaseURL = "";

// 1. Jika dibuka di Localhost (XAMPP)
if (hostname === 'localhost' || hostname === '127.0.0.1') {
    finalBaseURL = "http://localhost/e-catering/src/controllers";
} 
// 2. Jika dibuka di Hosting (ByteHost/66ghz)
else {
    // --- PERBAIKAN UTAMA ---
    // Menggunakan backtick (`) untuk memasukkan variabel protocol
    // Menambahkan '/e-catering/' karena di error log Anda terlihat folder tersebut
    
    finalBaseURL = `${protocol}//ecateringalmuna.66ghz.com/e-catering/src/controllers`;
}

const APP_CONFIG = {
    APP_NAME: "Almuna Catering",
    API_BASE_URL: finalBaseURL, 
    CURRENCY_LOCALE: 'id-ID',
    CURRENCY_CODE: 'IDR'
};

// Helper: Format Rupiah
const formatRupiah = (num) => {
    return new Intl.NumberFormat(APP_CONFIG.CURRENCY_LOCALE, {
        style: 'currency',
        currency: APP_CONFIG.CURRENCY_CODE,
        maximumFractionDigits: 0
    }).format(num);
};

// Helper: Loading Spinner
const showLoading = (title = 'Memproses...') => {
    if(typeof Swal !== 'undefined') {
        Swal.fire({ 
            title: title, 
            allowOutsideClick: false, 
            didOpen: () => Swal.showLoading() 
        });
    }
};