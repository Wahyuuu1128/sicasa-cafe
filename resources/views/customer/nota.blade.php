<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sicasa Cafe - Nota Pesanan #{{ $order->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Space+Grotesk:wght@600;700&display=swap');
        body { background-color: #F7F7F2; font-family: sans-serif; }
        .receipt-font { font-family: 'Space Mono', monospace; }
        .font-heading { font-family: 'Space Grotesk', sans-serif; }
        /* Efek gerigi khas struk kasir */
        .receipt-edge { 
            background: radial-gradient(circle, transparent, transparent 4px, white 4px, white);
            background-size: 16px 16px;
            background-position: -8px -8px;
            height: 8px; width: 100%;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4">

    <!-- Notifikasi Sukses -->
    <div class="mb-5 flex flex-col items-center text-center">
        <div class="w-16 h-16 bg-[#A8FF00] rounded-full flex items-center justify-center mb-3 shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#182B87" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <h2 class="text-[#182B87] font-heading font-bold text-2xl">Pembayaran Berhasil!</h2>
        <p class="text-gray-500 text-sm mt-1">Terima kasih! Pesanan kamu sudah masuk antrean dapur.</p>
    </div>

    <!-- AREA NOTA (Yang akan dijadikan gambar) -->
    <div id="receipt-area" class="w-full max-w-sm bg-white shadow-xl pt-8 pb-4 px-6 relative mb-6 rounded-t-xl">
        
        <div class="text-center border-b-2 border-dashed border-gray-300 pb-5 mb-5">
            <h1 class="font-bold text-2xl text-gray-900 tracking-tight">SICASA CAFE</h1>
            <p class="text-gray-500 text-xs mt-1">Jl. Belibis Ujung No. 5, Padang Utara</p>
            <p class="text-gray-500 text-xs">IG: @sicasa.pdg</p>
        </div>

        <div class="receipt-font text-xs text-gray-600 mb-5 space-y-1.5">
            <div class="flex justify-between"><span>No. Order:</span> <span class="font-bold text-gray-900">#{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span></div>
            <div class="flex justify-between"><span>Waktu:</span> <span class="font-bold text-gray-900">{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
            <div class="flex justify-between"><span>Meja:</span> <span class="font-bold text-gray-900">{{ $order->table ? str_replace('Meja ', '', $order->table->nomor_meja) : '-' }}</span></div>
            <div class="flex justify-between"><span>Nama:</span> <span class="font-bold text-gray-900">{{ $order->nama_pemesan }}</span></div>
            <div class="flex justify-between"><span>Metode:</span> <span class="font-bold text-gray-900 uppercase">{{ $order->payment }}</span></div>
            <div class="flex justify-between"><span>Status:</span> <span class="font-bold text-green-700 bg-green-50 px-2 py-0.5 rounded">LUNAS</span></div>
        </div>

        <!-- Rincian Item -->
        <div class="receipt-font text-sm border-y-2 border-dashed border-gray-300 py-4 mb-4 space-y-2.5">
            @foreach($order->orderDetails as $detail)
                <div class="flex justify-between items-start">
                    <div class="pr-2">
                        <p class="font-bold text-gray-900">{{ $detail->menu->nama_menu ?? 'Menu' }}</p>
                        <p class="text-xs text-gray-500">{{ $detail->jumlah }} x Rp{{ number_format($detail->harga, 0, ',', '.') }}</p>
                    </div>
                    <span class="font-bold text-gray-900 text-right whitespace-nowrap">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        <div class="flex justify-between items-center text-lg font-bold text-gray-900 mb-5">
            <span>TOTAL TAGIHAN</span>
            <span class="text-[#182B87]">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</span>
        </div>

        <div class="text-center text-xs text-gray-500 receipt-font pt-2">
            *** LUNAS & DIVERIFIKASI ***<br>
            Silakan tunggu di meja Anda. Selamat menikmati!
        </div>
        
        <!-- Efek Gerigi Kertas Bawah -->
        <div class="absolute bottom-[-4px] left-0 right-0 receipt-edge"></div>
    </div>

    <!-- Feedback Toast -->
    <div id="toast" class="hidden mb-4 bg-gray-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-lg flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#A8FF00" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
        <span id="toast-msg">Struk berhasil diunduh!</span>
    </div>

    <!-- Tombol Aksi -->
    <div class="w-full max-w-sm flex flex-col sm:flex-row gap-3">
        <button id="btn-download" onclick="downloadReceipt()" class="flex-1 bg-[#182B87] hover:bg-blue-900 active:scale-95 text-white font-heading font-bold py-3.5 px-4 rounded-xl shadow-md flex justify-center items-center gap-2 transition-all">
            <svg id="icon-download" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            <span id="btn-download-text">Download Struk (Gambar)</span>
        </button>
        <a href="{{ route('customer.landing') }}" onclick="try{localStorage.removeItem('sicasa_cart');}catch(e){}" class="bg-white border border-gray-200 text-gray-700 font-heading font-bold py-3.5 px-5 rounded-xl flex items-center justify-center hover:bg-gray-50 active:scale-95 transition-all shadow-sm">
            Kembali ke Awal
        </a>
    </div>

    <script>
        // Bersihkan keranjang saat pesanan selesai / nota dibuka
        try {
            localStorage.removeItem('sicasa_cart');
        } catch(e) {}

        function showToast(message) {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toast-msg');
            toastMsg.innerText = message;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }

        function downloadReceipt() {
            const btn = document.getElementById('btn-download');
            const btnText = document.getElementById('btn-download-text');
            const receiptArea = document.getElementById('receipt-area');
            
            // Set Loading state
            btn.disabled = true;
            btnText.innerText = 'Menyiapkan Gambar...';

            html2canvas(receiptArea, { 
                scale: 3, // Skala tinggi agar jernih dan tajam
                backgroundColor: "#ffffff",
                useCORS: true
            }).then(canvas => {
                try {
                    const link = document.createElement('a');
                    link.download = 'Struk-Sicasa-Order-{{ $order->id }}.png';
                    link.href = canvas.toDataURL("image/png");
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    showToast('Struk berhasil disimpan ke galeri/unduhan!');
                } catch(e) {
                    console.error("Gagal download via link", e);
                    // Fallback window open
                    const img = canvas.toDataURL("image/png");
                    const w = window.open("");
                    w.document.write('<img src="' + img + '"/>');
                } finally {
                    btn.disabled = false;
                    btnText.innerText = 'Download Struk (Gambar)';
                }
            }).catch(err => {
                console.error("Gagal memproses struk", err);
                alert("Gagal mengunduh struk. Silakan screenshot layar ini.");
                btn.disabled = false;
                btnText.innerText = 'Download Struk (Gambar)';
            });
        }
    </script>

</body>
</html>