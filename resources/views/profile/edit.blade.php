@extends('layouts.owner')
@section('title', 'Pengaturan Akun - Sicasa Analytics')
@section('content')
    <div class="mb-6">
        <h2 class="font-heading text-2xl md:text-3xl font-bold text-ink mb-1">Pengaturan Akun</h2>
        <p class="text-sm text-text-secondary">Kelola informasi profil, email, dan kata sandi akun Anda.</p>
    </div>

    @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
        <div class="mb-6 bg-green-50 border border-green-200 p-4 rounded-xl flex items-center gap-3 shadow-sm w-full">
            <svg class="text-green-600 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            <p class="text-sm font-semibold text-green-800">
                {{ session('status') === 'password-updated' ? 'Kata sandi berhasil diperbarui!' : 'Informasi profil berhasil diperbarui!' }}
            </p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
        
        <!-- Informasi Profil -->
        <div class="bg-surface rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="font-heading text-lg font-bold text-ink mb-4">Informasi Profil</h3>
            <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')
                <div>
                    <label class="block text-xs font-bold text-text-secondary uppercase tracking-wider mb-1">Nama Pengguna</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm outline-none focus:border-brand-blue focus:ring-1 focus:ring-brand-blue transition-all">
                    @error('name')
                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-text-secondary uppercase tracking-wider mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm outline-none focus:border-brand-blue focus:ring-1 focus:ring-brand-blue transition-all">
                    @error('email')
                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div class="pt-2 flex items-center gap-4">
                    <button type="submit" class="bg-brand-blue text-white font-semibold text-sm px-6 py-2 rounded-lg shadow-sm hover:bg-blue-800 transition-colors">Simpan Profil</button>
                </div>
            </form>
        </div>

        <!-- Ubah Kata Sandi -->
        <div class="bg-surface rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="font-heading text-lg font-bold text-ink mb-4">Ubah Kata Sandi</h3>
            
            @if ($errors->updatePassword->any())
                <div class="mb-4 bg-red-50 border border-red-200 p-3 rounded-xl text-xs text-red-600 space-y-1">
                    @foreach ($errors->updatePassword->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="post" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('put')
                <div>
                    <label class="block text-xs font-bold text-text-secondary uppercase tracking-wider mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required class="w-full px-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm outline-none focus:border-brand-blue focus:ring-1 focus:ring-brand-blue transition-all" placeholder="Masukkan kata sandi lama">
                    @error('current_password', 'updatePassword')
                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-text-secondary uppercase tracking-wider mb-1">Kata Sandi Baru</label>
                    <input type="password" name="password" required class="w-full px-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm outline-none focus:border-brand-blue focus:ring-1 focus:ring-brand-blue transition-all" placeholder="Minimal 8 karakter">
                    @error('password', 'updatePassword')
                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-text-secondary uppercase tracking-wider mb-1">Konfirmasi Sandi Baru</label>
                    <input type="password" name="password_confirmation" required class="w-full px-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm outline-none focus:border-brand-blue focus:ring-1 focus:ring-brand-blue transition-all" placeholder="Ulangi kata sandi baru">
                    @error('password_confirmation', 'updatePassword')
                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div class="pt-2 flex items-center gap-4">
                    <button type="submit" class="bg-brand-lime text-ink font-bold text-sm px-6 py-2 rounded-lg shadow-sm hover:bg-[#bbf011] transition-colors">Update Sandi</button>
                </div>
            </form>
        </div>

        <!-- Sesi & Logout -->
        <div class="col-span-1 lg:col-span-2 bg-surface rounded-xl border border-gray-200 p-6 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h3 class="font-heading text-lg font-bold text-ink">Keluar dari Sesi</h3>
                <p class="text-xs text-text-secondary mt-0.5">Akhiri sesi login Anda di perangkat ini dengan aman.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 font-semibold text-sm px-6 py-2.5 rounded-lg transition-colors flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Keluar / Logout
                </button>
            </form>
        </div>

    </div>
@endsection