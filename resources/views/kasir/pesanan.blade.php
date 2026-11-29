@extends('layouts.kasir')
@section('title', 'Pesanan Masuk')

@section('content')
<div class="p-6">
    <!-- HEADER & TOMBOL BUKA SCANNER -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#182B87] tracking-tight">Pesanan Masuk (Dine-in)</h1>
            <p class="text-gray-500 text-sm">Dashboard real-time. Klik kartu untuk detail, atau scan barcode / QR tunai.</p>
        </div>
        <div class="flex items-center gap-3 w-full md:w-auto">
            <!-- Tombol Scanner Utama -->
            <button onclick="openScannerModal()" class="flex-1 md:flex-none bg-[#182B87] hover:bg-blue-900 active:scale-95 text-white px-5 py-2.5 rounded-xl flex justify-center items-center gap-2 text-sm font-bold shadow-md transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3"></path><path d="M20 7V4h-3"></path><path d="M4 17v3h3"></path><path d="M20 17v3h-3"></path><line x1="12" y1="9" x2="12" y2="15"></line></svg>
                <span>Scan / Input Pembayaran</span>
            </button>
            <!-- Indikator Auto-Refresh -->
            <div id="live-indicator" class="flex items-center gap-2 bg-[#F0F1EA] px-4 py-2.5 rounded-xl border border-gray-200">
                <span class="relative flex h-3 w-3">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#A8FF00] opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-3 w-3 bg-[#85cc00]"></span>
                </span>
                <span class="text-xs font-bold text-gray-600 uppercase tracking-wider hidden sm:block">Live Update</span>
            </div>
        </div>
    </div>

    <!-- WRAPPER UNTUK AUTO-REFRESH AJAX -->
    <div id="pos-board" data-active-ids="{{ $pesananBaru->pluck('id')->merge($diproses->pluck('id'))->filter()->join(',') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- ==========================================
             KOLOM 1: MENUNGGU VERIFIKASI 
             ========================================== -->
        <div class="bg-[#FFF8E7] rounded-2xl p-5 border border-amber-200/60 shadow-sm">
            <h3 class="font-bold text-amber-900 mb-4 flex items-center justify-between text-sm uppercase tracking-wide">
                <span class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Menunggu Verifikasi
                </span>
                <span id="badge-pesanan-baru" data-count="{{ $pesananBaru->count() }}" class="bg-amber-200 text-amber-900 text-xs px-2.5 py-0.5 rounded-full font-bold">
                    {{ $pesananBaru->count() }}
                </span>
            </h3>

            @if($pesananBaru->isEmpty())
                <div class="text-center py-12 text-amber-600/40 flex flex-col items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mb-3"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    <p class="text-sm font-medium">Belum ada pesanan masuk</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($pesananBaru as $order)
                        <!-- COMPACT CARD -->
                        <div onclick="openModal('modal-baru-{{ $order->id }}')" class="bg-white p-4 rounded-xl border border-amber-100 shadow-sm hover:shadow-md hover:border-amber-300 cursor-pointer transition-all flex flex-col justify-between h-full group">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">Baru</span>
                                    <h4 class="font-bold text-gray-900 mt-1.5 leading-tight">Meja {{ str_replace('Meja ', '', $order->table->nomor_meja ?? '-') }}</h4>
                                </div>
                                <span class="text-gray-400 group-hover:text-amber-500 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                </span>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 truncate mb-1">{{ $order->nama_pemesan }}</p>
                                <div class="flex justify-between items-end">
                                    <p class="font-bold text-amber-600 text-sm">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</p>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase">{{ $order->payment }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL POP-UP DETAIL PESANAN BARU -->
                        <div id="modal-baru-{{ $order->id }}" onclick="closeModal('modal-baru-{{ $order->id }}')" class="hidden fixed inset-0 z-[100] bg-black/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
                            <div class="bg-white rounded-2xl w-full max-w-md my-auto shadow-2xl relative flex flex-col max-h-[90vh] overflow-hidden" onclick="event.stopPropagation()">
                                <!-- Header Modal -->
                                <div class="p-5 pb-3 border-b border-gray-100 flex justify-between items-start flex-shrink-0 bg-white">
                                    <div>
                                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Order #{{ $order->id }}</p>
                                        <h2 class="text-2xl font-bold text-[#182B87]">Meja {{ str_replace('Meja ', '', $order->table->nomor_meja ?? '-') }}</h2>
                                        <p class="text-sm text-gray-600 mt-1">Pemesan: <span class="font-bold text-gray-900">{{ $order->nama_pemesan }}</span></p>
                                    </div>
                                    <button type="button" onclick="closeModal('modal-baru-{{ $order->id }}')" class="bg-gray-100 hover:bg-gray-200 text-gray-600 p-2 rounded-full transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    </button>
                                </div>

                                <!-- Body Modal (Scrollable jika menu banyak) -->
                                <div class="p-5 overflow-y-auto flex-1 space-y-4">
                                    <div class="bg-[#F0F1EA] p-4 rounded-xl">
                                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 border-b border-gray-200 pb-2">Rincian Menu</p>
                                        <ul class="space-y-2 pr-1">
                                            @foreach($order->orderDetails as $detail)
                                                <li class="flex justify-between items-start text-sm">
                                                    <span class="font-medium text-gray-800"><span class="font-bold text-[#182B87] mr-1">{{ $detail->jumlah }}x</span> {{ $detail->menu->nama_menu ?? 'Menu' }}</span>
                                                    <span class="text-gray-600 text-xs mt-0.5">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    <div class="flex justify-between items-center bg-gray-50 p-3 rounded-xl border border-gray-200">
                                        <span class="text-xs font-bold text-gray-500 uppercase">Total Tagihan</span>
                                        <span class="text-lg font-bold text-[#182B87]">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <!-- Footer Modal (Sticky di Bawah) -->
                                <div class="p-5 pt-3 border-t border-gray-100 bg-gray-50/70 flex-shrink-0">
                                    @if(strtolower($order->payment) == 'tunai' || strtolower($order->payment) == 'cash')
                                        <button type="button" onclick="closeModal('modal-baru-{{ $order->id }}'); openScannerModal();" class="w-full bg-[#182B87] hover:bg-blue-900 active:scale-95 text-white font-bold py-3.5 rounded-xl transition-all flex justify-center items-center gap-2 shadow-md">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3"></path><path d="M20 7V4h-3"></path><path d="M4 17v3h3"></path><path d="M20 17v3h-3"></path><line x1="12" y1="9" x2="12" y2="15"></line></svg>
                                            Scan / Input Barcode Tunai
                                        </button>
                                    @else
                                        <form action="{{ route('kasir.verify', $order->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-bold py-3.5 rounded-xl transition-all flex justify-center items-center gap-2 shadow-md">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                                Verifikasi Pembayaran QRIS
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ==========================================
             KOLOM 2: PESANAN DIPROSES / LUNAS 
             ========================================== -->
        <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm">
            <h3 class="font-bold text-[#182B87] mb-4 flex items-center justify-between text-sm uppercase tracking-wide">
                <span class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z"></path><line x1="6" y1="17" x2="18" y2="17"></line></svg>
                    Diproses / Lunas
                </span>
                <span class="bg-blue-100 text-[#182B87] text-xs px-2.5 py-0.5 rounded-full font-bold">
                    {{ $diproses->count() }}
                </span>
            </h3>

            @if($diproses->isEmpty())
                <div class="text-center py-12 text-gray-300 flex flex-col items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mb-3"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
                    <p class="text-sm font-medium">Belum ada pesanan diproses</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($diproses as $order)
                        <!-- COMPACT CARD -->
                        <div onclick="openModal('modal-proses-{{ $order->id }}')" class="bg-gray-50 p-4 rounded-xl border border-gray-200 shadow-sm hover:shadow-md hover:border-[#182B87]/30 cursor-pointer transition-all flex flex-col justify-between h-full group">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="bg-[#A8FF00]/20 text-[#182B87] text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">Dimasak</span>
                                    <h4 class="font-bold text-gray-900 mt-1.5 leading-tight">Meja {{ str_replace('Meja ', '', $order->table->nomor_meja ?? '-') }}</h4>
                                </div>
                                <span class="text-gray-400 group-hover:text-[#182B87] transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                </span>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 truncate mb-1">{{ $order->nama_pemesan }}</p>
                                <p class="font-bold text-[#182B87] text-sm">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <!-- MODAL POP-UP DETAIL PESANAN DIPROSES -->
                        <div id="modal-proses-{{ $order->id }}" onclick="closeModal('modal-proses-{{ $order->id }}')" class="hidden fixed inset-0 z-[100] bg-black/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
                            <div class="bg-white rounded-2xl w-full max-w-md my-auto shadow-2xl relative flex flex-col max-h-[90vh] overflow-hidden" onclick="event.stopPropagation()">
                                <!-- Header Modal -->
                                <div class="p-5 pb-3 border-b border-gray-100 flex justify-between items-start flex-shrink-0 bg-white">
                                    <div>
                                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Order #{{ $order->id }}</p>
                                        <h2 class="text-2xl font-bold text-[#182B87]">Meja {{ str_replace('Meja ', '', $order->table->nomor_meja ?? '-') }}</h2>
                                        <p class="text-sm text-gray-600 mt-1">Pemesan: <span class="font-bold text-gray-900">{{ $order->nama_pemesan }}</span></p>
                                    </div>
                                    <button type="button" onclick="closeModal('modal-proses-{{ $order->id }}')" class="bg-gray-100 hover:bg-gray-200 text-gray-600 p-2 rounded-full transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    </button>
                                </div>

                                <!-- Body Modal (Scrollable jika menu banyak) -->
                                <div class="p-5 overflow-y-auto flex-1 space-y-4">
                                    <div class="bg-[#F0F1EA] p-4 rounded-xl">
                                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 border-b border-gray-200 pb-2">Rincian Menu</p>
                                        <ul class="space-y-2 pr-1">
                                            @foreach($order->orderDetails as $detail)
                                                <li class="flex justify-between items-start text-sm">
                                                    <span class="font-medium text-gray-800"><span class="font-bold text-[#182B87] mr-1">{{ $detail->jumlah }}x</span> {{ $detail->menu->nama_menu ?? 'Menu' }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>

                                <!-- Footer Modal (Sticky di Bawah) -->
                                <div class="p-5 pt-3 border-t border-gray-100 bg-gray-50/70 flex-shrink-0">
                                    <div class="flex gap-3">
                                        <!-- Tombol Cetak Struk -->
                                        <a href="{{ route('kasir.print', $order->id) }}" target="_blank" class="w-1/3 bg-[#17191C] hover:bg-gray-800 text-white flex justify-center items-center py-3.5 rounded-xl text-sm font-bold transition-all active:scale-95 shadow-sm" title="Cetak Struk">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                        </a>
                                        
                                        <!-- Tombol Selesai -->
                                        <form action="{{ route('kasir.complete', $order->id) }}" method="POST" class="w-2/3">
                                            @csrf
                                            <button type="submit" onclick="return confirm('Tandai pesanan ini selesai dan meja tersedia kembali?')" class="w-full bg-[#A8FF00] hover:bg-[#95e600] text-[#182B87] flex justify-center items-center gap-2 py-3.5 rounded-xl text-sm font-bold transition-all active:scale-95 shadow-sm">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                                Tandai Selesai
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        
    </div>
</div>

<!-- ==========================================
     MODAL GLOBAL SCANNER (Tersembunyi)
     ========================================== -->
<div id="scannerModal" onclick="closeScannerModal()" class="hidden fixed inset-0 z-[110] bg-black/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl w-full max-w-md my-auto shadow-2xl relative max-h-[90vh] flex flex-col overflow-hidden" onclick="event.stopPropagation()">
        
        <!-- Header Scanner -->
        <div class="bg-[#182B87] text-white px-6 py-4 flex justify-between items-center flex-shrink-0">
            <h3 class="font-bold tracking-wider text-sm flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#A8FF00" stroke-width="2"><path d="M4 7V4h3"></path><path d="M20 7V4h-3"></path><path d="M4 17v3h3"></path><path d="M20 17v3h-3"></path><line x1="12" y1="9" x2="12" y2="15"></line></svg>
                SCANNER PEMBAYARAN TUNAI
            </h3>
            <button type="button" onclick="closeScannerModal()" class="text-white/70 hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="p-6 bg-gray-50 overflow-y-auto flex-1">
            <!-- Tampilan Kamera -->
            <div id="reader" class="w-full rounded-xl overflow-hidden border-2 border-dashed border-gray-300 mb-4 bg-white"></div>
            
            <!-- Input Manual Fisik (Dengan Tombol Khusus Tablet) -->
            <form id="manualForm" onsubmit="handleManualSubmit(event)" class="space-y-3">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Atau Input Kode Manual</label>
                <div class="relative">
                    <input type="text" id="manual_code" placeholder="Cth: SICASA-44 atau 44" class="w-full bg-white border-2 border-gray-300 text-gray-900 text-base rounded-xl focus:ring-[#182B87] focus:border-[#182B87] block p-3.5 text-center uppercase font-bold tracking-wider" required autocomplete="off">
                </div>
                <!-- Tombol Submit Touchscreen / Tablet -->
                <button type="submit" id="btn-submit-manual" class="w-full bg-[#182B87] hover:bg-blue-900 active:scale-95 text-white font-bold py-3.5 px-4 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 text-sm sm:text-base">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>Verifikasi Pembayaran</span>
                </button>
            </form>
            
            <!-- Kotak Peringatan / Sukses -->
            <div id="scanResult" class="hidden mt-4 p-4 rounded-xl text-center font-bold text-sm text-white shadow-md"></div>
        </div>
    </div>
</div>

<!-- TOAST NOTIFIKASI PESANAN BARU -->
<div id="order-toast" class="fixed top-5 right-5 z-[9999] pointer-events-none transition-all duration-300 transform -translate-y-10 opacity-0 bg-[#182B87] text-white p-4 rounded-2xl shadow-2xl border-2 border-[#A8FF00] flex items-center gap-3 max-w-sm">
    <div class="w-10 h-10 rounded-xl bg-[#A8FF00] text-[#182B87] flex items-center justify-center font-bold text-lg flex-shrink-0 animate-bounce">
        🔔
    </div>
    <div>
        <h4 id="toast-title" class="font-bold text-sm text-white">Pesanan Baru Masuk!</h4>
        <p id="toast-message" class="text-xs text-gray-200">Silakan cek pesanan di daftar masuk.</p>
    </div>
</div>

<!-- LIBRARY HTML5 QRCODE -->
<script src="https://unpkg.com/html5-qrcode"></script>

<!-- SCRIPT UNTUK MODAL, SCANNER & AUTO REFRESH (AJAX) -->
<script>
    let isModalOpen = false;
    let html5QrcodeScanner = null;
    let isProcessing = false;
    let knownOrderIds = new Set([{{ $pesananBaru->pluck('id')->merge($diproses->pluck('id'))->filter()->join(',') }}]);
    let audioCtx = null;

    // INISIALISASI / UNLOCK AUDIO CONTEXT AGAR TIDAK DIBLOKIR BROWSER
    function getAudioContext() {
        if (!audioCtx) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (AudioContextClass) {
                audioCtx = new AudioContextClass();
            }
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        return audioCtx;
    }

    // Listener interaksi user untuk mengaktifkan izin audio browser otomatis
    ['click', 'touchstart', 'keydown'].forEach(evt => {
        document.addEventListener(evt, () => {
            getAudioContext();
        }, { passive: true });
    });

    // SUARA NOTIFIKASI PESANAN BARU (LONCENG DING-DONG HARMONIK KASIR)
    function playNewOrderChime() {
        try {
            const ctx = getAudioContext();
            if (!ctx) return;
            const now = ctx.currentTime;

            // Nada 1: Ding (E5 - 659.25 Hz)
            playTone(ctx, 659.25, now, 0.45, 0.3);

            // Nada 2: Dong (G5 - 783.99 Hz)
            playTone(ctx, 783.99, now + 0.16, 0.55, 0.35);

            // Nada 3: Bright Ping (C6 - 1046.5 Hz)
            playTone(ctx, 1046.50, now + 0.34, 0.75, 0.4);

            // Toast Notifikasi Visual
            showOrderToast('🔔 Pesanan Baru Masuk!', 'Ada pesanan baru pelanggan yang perlu diverifikasi/diproses.');
        } catch(e) {
            console.warn('Gagal memutar audio notifikasi:', e);
        }
    }

    function playTone(ctx, freq, startTime, duration, maxGain = 0.3) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, startTime);

        gain.gain.setValueAtTime(0.001, startTime);
        gain.gain.exponentialRampToValueAtTime(maxGain, startTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(startTime);
        osc.stop(startTime + duration);
    }

    // SUARA BEEP SAAT SCAN QR/BARCODE BERHASIL
    function playBeep() {
        try {
            const ctx = getAudioContext();
            if (!ctx) return;
            playTone(ctx, 920, ctx.currentTime, 0.18, 0.3);
        } catch(e) {}
    }

    // TEST SUARA DARI TOMBOL HEADER
    function testSound() {
        playNewOrderChime();
    }

    // TOAST NOTIFIKASI VISUAL
    function showOrderToast(title, message) {
        const toast = document.getElementById('order-toast');
        if (!toast) return;
        document.getElementById('toast-title').innerText = title;
        document.getElementById('toast-message').innerText = message;
        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.remove('-translate-y-10', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
        }, 10);

        setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('-translate-y-10', 'opacity-0');
            setTimeout(() => toast.classList.add('hidden'), 350);
        }, 4000);
    }

    // FUNGSI MODAL PESANAN (DENGAN LOCK SCROLL BACKGROUND)
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            const main = document.querySelector('main');
            if (main) main.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            isModalOpen = true;
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            const main = document.querySelector('main');
            if (main) main.style.overflow = '';
            document.body.style.overflow = '';
            isModalOpen = false;
        }
    }

    // FUNGSI MODAL SCANNER GLOBAL
    function openScannerModal() {
        document.querySelectorAll('[id^="modal-baru-"]').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('[id^="modal-proses-"]').forEach(el => el.classList.add('hidden'));
        
        const scModal = document.getElementById('scannerModal');
        if (scModal) {
            scModal.classList.remove('hidden');
            const main = document.querySelector('main');
            if (main) main.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            isModalOpen = true;
        }

        if(!html5QrcodeScanner) {
            const formats = [
                Html5QrcodeSupportedFormats.QR_CODE,
                Html5QrcodeSupportedFormats.CODE_128,
                Html5QrcodeSupportedFormats.CODE_39,
                Html5QrcodeSupportedFormats.EAN_13,
                Html5QrcodeSupportedFormats.UPC_A
            ];

            html5QrcodeScanner = new Html5QrcodeScanner("reader", { 
                fps: 15, 
                qrbox: {width: 250, height: 250},
                supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA],
                formatsToSupport: formats,
                experimentalFeatures: {
                    useBarCodeDetectorIfSupported: true
                }
            }, false);
        }
        
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
        document.getElementById('scanResult').classList.add('hidden');
        document.getElementById('manual_code').value = '';
        setTimeout(() => document.getElementById('manual_code').focus(), 500);
    }

    function closeScannerModal() {
        const scModal = document.getElementById('scannerModal');
        if (scModal) {
            scModal.classList.add('hidden');
            const main = document.querySelector('main');
            if (main) main.style.overflow = '';
            document.body.style.overflow = '';
            isModalOpen = false;
            isProcessing = false;
        }
        
        if(html5QrcodeScanner) {
            html5QrcodeScanner.clear().catch(error => {
                console.error("Gagal mematikan kamera.", error);
            });
        }
    }

    // PROSES SCAN (KAMERA)
    function onScanSuccess(decodedText) {
        if(isProcessing) return;
        playBeep();
        if(html5QrcodeScanner) {
            html5QrcodeScanner.pause(true);
        }
        processPaymentAjax(decodedText);
    }
    function onScanFailure(error) { /* Mengabaikan frame tanpa kode */ }

    // PROSES SCAN (MANUAL / ALAT SCANNER FISIK / TOMBOL VERIFIKASI)
    function handleManualSubmit(e) {
        if(e) e.preventDefault();
        if(isProcessing) return;
        let code = document.getElementById('manual_code').value.trim();
        if(code) {
            playBeep();
            if(html5QrcodeScanner && html5QrcodeScanner.getState() === Html5QrcodeScannerState.SCANNING) {
                html5QrcodeScanner.pause(true);
            }
            processPaymentAjax(code);
        }
    }

    // KIRIM DATA KE BACKEND
    function processPaymentAjax(qrCodeValue) {
        isProcessing = true;
        let scanResultBox = document.getElementById('scanResult');
        let btnSubmit = document.getElementById('btn-submit-manual');
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span>Memverifikasi...</span>';
        }
        
        fetch('{{ route("kasir.scanner.process") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ qr_code: qrCodeValue })
        })
        .then(response => response.json())
        .then(data => {
            scanResultBox.classList.remove('hidden');
            if(data.success) {
                scanResultBox.className = "mt-4 p-4 rounded-xl text-center font-bold text-sm text-[#182B87] bg-[#A8FF00] shadow-md";
                scanResultBox.innerText = data.message;
                
                // Tutup scanner dan reload agar data berpindah
                setTimeout(() => {
                    closeScannerModal();
                    window.location.reload();
                }, 1200);
            } else {
                scanResultBox.className = "mt-4 p-4 rounded-xl text-center font-bold text-sm text-white bg-red-600 shadow-md";
                scanResultBox.innerText = data.message;
                
                setTimeout(() => {
                    scanResultBox.classList.add('hidden');
                    document.getElementById('manual_code').value = '';
                    isProcessing = false;
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg><span>Verifikasi Pembayaran</span>';
                    }
                    if(html5QrcodeScanner && html5QrcodeScanner.getState() === Html5QrcodeScannerState.PAUSED) {
                        html5QrcodeScanner.resume();
                    }
                }, 2000);
            }
        })
        .catch(error => {
            scanResultBox.classList.remove('hidden');
            scanResultBox.className = "mt-4 p-4 rounded-xl text-center font-bold text-sm text-white bg-red-600 shadow-md";
            scanResultBox.innerText = "Error! Gagal menghubungi server.";
            isProcessing = false;
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg><span>Verifikasi Pembayaran</span>';
            }
        });
    }

    // AUTO-REFRESH HALAMAN REAL-TIME (Tiap 3 Detik dengan Anti-Cache)
    setInterval(() => {
        if (!isModalOpen) {
            const url = new URL(window.location.href);
            url.searchParams.set('_t', Date.now()); // Anti-cache browser

            fetch(url.toString(), {
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    'Pragma': 'no-cache',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                let parser = new DOMParser();
                let doc = parser.parseFromString(html, 'text/html');
                
                const newBoard = doc.getElementById('pos-board');
                if (newBoard) {
                    const newActiveIdsStr = newBoard.getAttribute('data-active-ids') || '';
                    const currentIds = newActiveIdsStr ? newActiveIdsStr.split(',').map(id => parseInt(id.trim())).filter(id => !isNaN(id)) : [];
                    
                    const hasNewOrder = currentIds.some(id => !knownOrderIds.has(id));
                    if (hasNewOrder) {
                        playNewOrderChime();
                    }
                    knownOrderIds = new Set(currentIds);
                    
                    document.getElementById('pos-board').innerHTML = newBoard.innerHTML;
                    document.getElementById('pos-board').setAttribute('data-active-ids', newActiveIdsStr);
                }
            })
            .catch(err => console.error('Gagal fetch data terbaru', err));
        }
    }, 3000);
    
</script>

<style>
    /* Kustomisasi tombol bawaan HTML5 QR Code agar lebih rapi */
    #reader { border: none !important; }
    #reader button {
        background-color: #182B87; color: white; border: none; padding: 10px 18px; border-radius: 10px;
        font-size: 13px; font-weight: bold; cursor: pointer; margin-bottom: 12px; transition: all 0.2s;
    }
    #reader button:hover { background-color: #0d1a5c; }
    #reader__dashboard_section_csr span { color: #6b7280; font-size: 12px; }
</style>
@endsection
