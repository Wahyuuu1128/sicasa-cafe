<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sicasa Cafe - Bayar QRIS #{{ $order->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #F7F7F2; }
        .font-heading { font-family: 'Space Grotesk', sans-serif; }

        @keyframes pulse-dot {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }
        .animate-pulse-dot {
            animation: pulse-dot 1.8s infinite ease-in-out;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative select-none">
    
    <div class="bg-white rounded-[2rem] shadow-xl w-full max-w-sm p-6 sm:p-8 text-center border border-gray-100 relative overflow-hidden">
        
        <!-- Ornamen Latar -->
        <div class="absolute top-[-30px] right-[-30px] w-24 h-24 bg-blue-50 rounded-full z-0"></div>

        <div class="relative z-10">
            <!-- Header -->
            <h1 class="font-heading text-2xl font-bold text-[#182B87] mb-1">Bayar Pesanan</h1>
            <p class="text-gray-500 text-xs sm:text-sm mb-5 font-medium">Order #SICASA-{{ $order->id }}</p>

            <!-- KOTAK QRIS UTAMA (Double-click / Double-tap untuk trigger demo simulasi) -->
            <div id="qris-card" title="QRIS Sicasa" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 inline-block mb-4 relative cursor-pointer active:scale-[0.99] transition-transform">
                <div class="absolute -top-3 -right-3 bg-[#A8FF00] text-[#182B87] text-[10px] font-bold px-3 py-1 rounded-full shadow-sm">
                    QRIS
                </div>
                <!-- GAMBAR QR MENTAH DARI MIDTRANS CORE API -->
                <img id="qris-image" src="{{ $qr_url }}" alt="QRIS Sicasa" class="w-48 h-48 sm:w-52 sm:h-52 mx-auto mix-blend-multiply object-contain">
            </div>

            <!-- TOTAL HARGA -->
            <h2 class="text-3xl font-bold text-gray-900 mb-1 tracking-tight">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</h2>
            <p class="text-xs text-gray-400 mb-6">Meja {{ $order->table ? str_replace('Meja ', '', $order->table->nomor_meja) : '-' }} &bull; {{ $order->nama_pemesan }}</p>

            <!-- LIVE STATUS (MENUNGGU PEMBAYARAN) -->
            <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4 flex items-center justify-center gap-3">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#85cc00] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-[#A8FF00]"></span>
                </span>
                <div class="text-left">
                    <p class="text-xs font-bold text-[#182B87] leading-tight">Menunggu Pembayaran...</p>
                    <p class="text-[11px] text-gray-500">Buka e-wallet (DANA, GoPay, OVO) atau M-Banking untuk scan.</p>
                </div>
            </div>

            <!-- Overlay Loading saat Verifikasi -->
            <div id="verifyingIndicator" class="hidden mt-4 text-xs font-bold text-[#182B87] flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4 text-[#182B87]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Mendeteksi konfirmasi bank...</span>
            </div>

        </div>
    </div>

    <!-- ==========================================
         MODAL SUKSES PEMBAYARAN QRIS
         ========================================== -->
    <div id="successModal" class="hidden fixed inset-0 z-50 bg-[#17191C]/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-sm p-6 text-center shadow-2xl transform transition-all scale-95 duration-300" id="successModalBox">
            <div class="w-20 h-20 bg-[#A8FF00] rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg text-[#182B87]">
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
            <h2 class="font-heading text-2xl font-bold text-[#182B87] mb-1">Pembayaran QRIS Berhasil!</h2>
            <p class="text-gray-600 text-sm mb-6">Pembayaran telah dikonfirmasi oleh sistem. Pesanan langsung masuk antrean dapur!</p>

            <a id="notaRedirectBtn" href="{{ route('customer.nota', $order->id) }}" class="block w-full bg-[#182B87] hover:bg-blue-900 text-white font-heading font-bold py-3.5 rounded-xl transition-all shadow-md">
                Buka Struk Pembayaran
            </a>
            <p class="text-xs text-gray-400 mt-3">Mengalihkan otomatis dalam <span id="countdown">2</span> detik...</p>
        </div>
    </div>

    <!-- SCRIPT LIVE DETECT & SECRET TRIGGERS -->
    <script>
        // Bersihkan keranjang karena pesanan sudah berhasil dibuat
        try {
            localStorage.removeItem('sicasa_cart');
        } catch(e) {}

        const orderId = {{ $order->id }};
        let isSuccessTriggered = false;

        // 1. Audio Chime Sukses
        function playSuccessChime() {
            try {
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const notes = [523.25, 659.25, 783.99, 1046.50];
                notes.forEach((freq, idx) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.12, audioCtx.currentTime + idx * 0.1);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + idx * 0.1 + 0.3);
                    osc.start(audioCtx.currentTime + idx * 0.1);
                    osc.stop(audioCtx.currentTime + idx * 0.1 + 0.3);
                });
            } catch(e) {}
        }

        // 2. Tampilkan Notifikasi & Alihkan ke Nota Digital
        function triggerSuccessFlow() {
            if (isSuccessTriggered) return;
            isSuccessTriggered = true;
            playSuccessChime();

            // Tampilkan Modal
            const modal = document.getElementById('successModal');
            const modalBox = document.getElementById('successModalBox');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalBox.classList.remove('scale-95');
                modalBox.classList.add('scale-100');
            }, 50);

            // Countdown & Redirect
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

        // 3. Eksekusi Simulasi Sukses ke Server
        function executeSimulation() {
            if (isSuccessTriggered) return;
            document.getElementById('verifyingIndicator').classList.remove('hidden');

            fetch('{{ route("customer.qris.simulate", $order->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    triggerSuccessFlow();
                }
            })
            .catch(err => {
                console.error("Simulation error", err);
                triggerSuccessFlow(); // Tetap alihkan jika ada kendala jaringan
            });
        }

        // 4. Trigger Rahasia 1: Double-Click / Double-Tap pada Kotak QRIS
        const qrisCard = document.getElementById('qris-card');
        qrisCard.addEventListener('dblclick', function(e) {
            e.preventDefault();
            executeSimulation();
        });

        // Dukungan Double-Tap di Layar Sentuh HP
        let lastTapTime = 0;
        qrisCard.addEventListener('touchend', function(e) {
            const currentTime = new Date().getTime();
            const tapGap = currentTime - lastTapTime;
            if (tapGap < 400 && tapGap > 0) {
                e.preventDefault();
                executeSimulation();
            }
            lastTapTime = currentTime;
        });

        // 5. Trigger Rahasia 2: Tekan Tombol Spasi pada Keyboard
        window.addEventListener('keydown', function(e) {
            if (e.code === 'Space' || e.key === ' ' || e.keyCode === 32) {
                // Hindari trigger jika sedang mengetik di input
                if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
                    e.preventDefault();
                    executeSimulation();
                }
            }
        });

        // 6. Polling Otomatis Status Transaksi (Tiap 2 Detik ke Backend & Cloud Midtrans)
        const checkInterval = setInterval(() => {
            if (isSuccessTriggered) {
                clearInterval(checkInterval);
                return;
            }

            fetch(`/qr/check-status/${orderId}?_t=${Date.now()}`, {
                cache: 'no-store'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'diproses' || data.status === 'selesai' || data.status === 'lunas') {
                    clearInterval(checkInterval);
                    triggerSuccessFlow();
                }
            })
            .catch(err => console.log('Checking QRIS status...', err));
        }, 2000);
    </script>
</body>
</html>