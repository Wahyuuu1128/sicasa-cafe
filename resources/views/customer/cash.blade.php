<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sicasa Cafe - Bayar Tunai</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Library QR Code & Barcode -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #F7F7F2; }
        .font-heading { font-family: 'Space Grotesk', sans-serif; }
        
        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 0.4; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }
        .animate-pulse-ring {
            animation: pulse-ring 2s infinite ease-in-out;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative">
    
    <div class="bg-white rounded-[2rem] shadow-xl w-full max-w-sm p-6 sm:p-8 text-center border border-gray-100 relative overflow-hidden">
        
        <!-- Status Pill: Menunggu Kasir -->
        <div class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-800 px-3.5 py-1.5 rounded-full text-xs font-bold mb-4 shadow-sm">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
            <span>Menunggu Pembayaran Kasir</span>
        </div>

        <h1 class="font-heading text-2xl font-bold text-[#182B87] mb-1">Tunjukkan ke Kasir</h1>
        <p class="text-gray-500 text-xs sm:text-sm mb-5 font-medium">Bawa HP kamu ke meja kasir untuk di-scan atau dicek.</p>

        <!-- KOTAK KODE & QR/BARCODE -->
        <div class="bg-gray-50 p-5 rounded-2xl mb-6 border border-gray-200">
            <!-- QR CODE UTAMA (Scan Cepat Kamera Kasir) -->
            <div class="bg-white p-3 rounded-xl shadow-sm inline-block mb-3 border border-gray-100">
                <div id="qrcode-canvas" class="flex justify-center items-center"></div>
            </div>

            <!-- KODE PEMBAYARAN TEKS -->
            <div class="bg-white border border-gray-200 rounded-lg py-1.5 px-3 mb-3 inline-block">
                <span class="text-[10px] text-gray-400 font-bold block uppercase tracking-wider">Kode Pembayaran</span>
                <span class="font-mono font-bold text-base text-[#182B87] tracking-widest">SICASA-{{ $order->id }}</span>
            </div>

            <!-- BARCODE 1D ALTERNATIF -->
            <div class="flex justify-center items-center overflow-hidden">
                <svg id="barcode-kasir" class="w-full max-w-[220px] h-12"></svg>
            </div>
        </div>

        <!-- RINCIAN SINGKAT -->
        <div class="text-left bg-[#F7F7F2] p-4 sm:p-5 rounded-2xl mb-6 border border-gray-100">
            <div class="flex justify-between items-center text-sm mb-2">
                <span class="text-gray-500 font-medium">Meja:</span>
                <span class="font-bold text-gray-900">{{ $order->table ? str_replace('Meja ', '', $order->table->nomor_meja) : '-' }}</span>
            </div>
            <div class="flex justify-between items-center text-sm mb-3">
                <span class="text-gray-500 font-medium">Pemesan:</span>
                <span class="font-bold text-gray-900">{{ $order->nama_pemesan }}</span>
            </div>
            <div class="flex justify-between items-end border-t border-gray-200 pt-3">
                <span class="font-bold text-gray-500 text-xs uppercase tracking-wider">Total Pembayaran</span>
                <span class="text-xl sm:text-2xl font-bold text-[#182B87]">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</span>
            </div>
        </div>

        <a href="{{ route('customer.menu') }}" class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-heading font-bold text-sm sm:text-base py-3.5 rounded-xl transition-all flex justify-center items-center gap-2">
            Kembali ke Menu
        </a>

    </div>

    <!-- ==========================================
         MODAL / NOTIFIKASI BERHASIL BAYAR
         ========================================== -->
    <div id="successModal" class="hidden fixed inset-0 z-50 bg-[#17191C]/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl transform transition-all scale-95 duration-300" id="successModalBox">
            <div class="w-20 h-20 bg-[#A8FF00] rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg text-[#182B87]">
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
            <h2 class="font-heading text-2xl font-bold text-[#182B87] mb-1">Pembayaran Diterima!</h2>
            <p class="text-gray-600 text-sm mb-6">Kasir telah memverifikasi pembayaranmu. Pesanan langsung masuk antrean dapur!</p>

            <a id="notaRedirectBtn" href="{{ route('customer.nota', $order->id) }}" class="block w-full bg-[#182B87] hover:bg-blue-900 text-white font-heading font-bold py-3.5 rounded-xl transition-all shadow-md">
                Buka Struk Pembayaran
            </a>
            <p class="text-xs text-gray-400 mt-3">Mengalihkan otomatis dalam <span id="countdown">2</span> detik...</p>
        </div>
    </div>

    <!-- Script Render QR & Barcode serta Live Polling -->
    <script>
        // 1. Generate QR Code untuk Kamera Kasir (Format teks: SICASA-{{ $order->id }})
        new QRCode(document.getElementById("qrcode-canvas"), {
            text: "SICASA-{{ $order->id }}",
            width: 150,
            height: 150,
            colorDark : "#17191C",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });

        // 2. Generate 1D Barcode CODE128
        JsBarcode("#barcode-kasir", "SICASA-{{ $order->id }}", {
            format: "CODE128",
            lineColor: "#17191C",
            width: 2,
            height: 45,
            displayValue: false,
            background: "transparent"
        });
        
        // Hapus localStorage keranjang
        localStorage.removeItem('sicasa_cart');

        // 3. Suara Sukses Beep/Chime
        function playSuccessChime() {
            try {
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const notes = [523.25, 659.25, 783.99, 1046.50]; // Chord C major
                notes.forEach((freq, idx) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.1, audioCtx.currentTime + idx * 0.1);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + idx * 0.1 + 0.3);
                    osc.start(audioCtx.currentTime + idx * 0.1);
                    osc.stop(audioCtx.currentTime + idx * 0.1 + 0.3);
                });
            } catch(e) {
                console.log(e);
            }
        }

        // 4. Live Polling Status Pesanan ke Backend
        let orderChecked = false;
        const checkInterval = setInterval(() => {
            if (orderChecked) return;

            fetch(`/qr/check-status/{{ $order->id }}?_t=${Date.now()}`, {
                cache: 'no-store'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'diproses' || data.status === 'selesai' || data.status === 'lunas') {
                    orderChecked = true;
                    clearInterval(checkInterval);
                    playSuccessChime();

                    // Tampilkan Modal Notifikasi Sukses
                    const modal = document.getElementById('successModal');
                    const modalBox = document.getElementById('successModalBox');
                    modal.classList.remove('hidden');
                    setTimeout(() => {
                        modalBox.classList.remove('scale-95');
                        modalBox.classList.add('scale-100');
                    }, 50);

                    // Countdown & Auto Redirect ke Halaman Nota
                    let timeLeft = 2;
                    const countdownEl = document.getElementById('countdown');
                    const timer = setInterval(() => {
                        timeLeft--;
                        if (countdownEl) countdownEl.innerText = timeLeft;
                        if (timeLeft <= 0) {
                            clearInterval(timer);
                            window.location.href = "{{ route('customer.nota', $order->id) }}";
                        }
                    }, 1000);
                }
            })
            .catch(err => console.log('Checking order status...', err));
        }, 2000); // Cek tiap 2 detik
    </script>
</body>
</html>