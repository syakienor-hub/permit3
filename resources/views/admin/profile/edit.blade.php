<x-app-layout>
    <x-slot name="title">Pengaturan Profil</x-slot>

    @php
        $roleLabel = match ($user->role) {
            'staff' => 'Staff HSE',
            'manager' => 'Manager HSE',
            default => ucfirst($user->role),
        };
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Pengaturan Profil</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola username dan password akun Anda.</p>
            </div>
            <a href="/admin/dashboard" class="inline-flex items-center gap-2 text-gray-500 hover:text-inka-navy transition-colors font-medium text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Kembali ke Dashboard
            </a>
        </div>

        {{-- Account Summary --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 shrink-0 rounded-full bg-inka-navy text-white flex items-center justify-center text-xl font-bold">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-lg font-semibold text-gray-900 truncate">{{ $user->name }}</p>
                    <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                    <span class="inline-flex items-center gap-1 mt-1 rounded-full bg-inka-navy/5 text-inka-navy px-2.5 py-0.5 text-[11px] font-semibold">
                        {{ $roleLabel }}
                        @if($user->site)
                            &middot; {{ $user->site }}
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Username --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <form method="POST" action="{{ route('admin.profile.username') }}">
                @csrf
                @method('PATCH')
                <div class="p-6 md:p-8 space-y-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Username</h2>
                        <p class="text-sm text-gray-500 mt-1">Username dipakai untuk login. Ganti dengan hati-hati.</p>
                    </div>

                    @if(session('status') === 'username-updated')
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="text-sm font-medium">Username berhasil diperbarui.</p>
                        </div>
                    @endif

                    @error('username')
                        <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <p class="text-sm font-medium">{{ $message }}</p>
                        </div>
                    @enderror

                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Username <span class="text-red-500">*</span></label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required autofocus autocomplete="username"
                            class="block w-full border border-gray-200 rounded-xl focus:ring-inka-navy focus:border-inka-navy sm:text-sm px-4 py-3 bg-gray-50 focus:bg-white transition-colors">
                        <p class="text-xs text-gray-400 mt-1.5">Boleh huruf, angka, titik, garis bawah, dan tanda hubung.</p>
                    </div>
                </div>
                <div class="px-6 md:px-8 py-5 bg-gray-50 border-t border-gray-100 flex items-center justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-inka-navy text-white text-sm font-semibold rounded-xl hover:opacity-90 transition-opacity">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan Username
                    </button>
                </div>
            </form>
        </div>

        {{-- Password --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <form method="POST" action="{{ route('admin.profile.password') }}">
                @csrf
                @method('PUT')
                <div class="p-6 md:p-8 space-y-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Ubah Password</h2>
                        <p class="text-sm text-gray-500 mt-1">Minimal 8 karakter. Masukkan password saat ini untuk konfirmasi.</p>
                    </div>

                    @if(session('status') === 'password-updated')
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="text-sm font-medium">Password berhasil diperbarui.</p>
                        </div>
                    @endif

                    @if($errors->updatePassword->any())
                        <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl flex items-start gap-3">
                            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div class="text-sm font-medium">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach($errors->updatePassword->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-5">
                        <div>
                            <label for="current_password" class="block text-sm font-semibold text-gray-700 mb-2">Password Saat Ini <span class="text-red-500">*</span></label>
                            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                                class="block w-full border border-gray-200 rounded-xl focus:ring-inka-navy focus:border-inka-navy sm:text-sm px-4 py-3 bg-gray-50 focus:bg-white transition-colors">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Password Baru <span class="text-red-500">*</span></label>
                                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                                    class="block w-full border border-gray-200 rounded-xl focus:ring-inka-navy focus:border-inka-navy sm:text-sm px-4 py-3 bg-gray-50 focus:bg-white transition-colors">
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-sm font-semibold text-gray-700 mb-2">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                                    class="block w-full border border-gray-200 rounded-xl focus:ring-inka-navy focus:border-inka-navy sm:text-sm px-4 py-3 bg-gray-50 focus:bg-white transition-colors">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-6 md:px-8 py-5 bg-gray-50 border-t border-gray-100 flex items-center justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-inka-navy text-white text-sm font-semibold rounded-xl hover:opacity-90 transition-opacity">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan Password
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
