{{--
    Partial: resources/views/admin/officers/_reset-password.blade.php
    Tombol + modal "Reset sandi" untuk satu petugas.

    Dipanggil dari resources/views/admin/officers/index.blade.php:
        @include('admin.officers._reset-password', ['officer' => $o])
--}}
@php($bag = $errors->getBag('resetPassword' . $officer->id))

<div x-data="{ open: @js($bag->any()), show: false }" class="inline-block">
    <button type="button" @click="open = true" class="btn-outline !px-3 !py-2 text-slate-700" title="Reset kata sandi">
        <i data-lucide="key-round" class="h-4 w-4"></i> <span class="hidden sm:inline">Reset sandi</span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity
             @keydown.escape.window="open = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-ink/60 px-4"
             role="dialog" aria-modal="true" aria-labelledby="reset-title-{{ $officer->id }}">
            <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white p-6 text-left shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 id="reset-title-{{ $officer->id }}" class="text-lg font-extrabold text-ink">Reset kata sandi petugas</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $officer->name }} &middot; {{ $officer->email }}</p>
                    </div>
                    <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Tutup">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.officers.password', $officer) }}" class="mt-6 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="password-{{ $officer->id }}" class="label">Kata sandi baru</label>
                        <div class="relative">
                            <input id="password-{{ $officer->id }}" name="password" :type="show ? 'text' : 'password'" required minlength="8"
                                   autocomplete="new-password" placeholder="Minimal 8 karakter"
                                   class="input pr-11 @if ($bag->has('password')) !border-rose-400 @endif">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600" aria-label="Tampilkan kata sandi">
                                <i x-show="!show" data-lucide="eye" class="h-[18px] w-[18px]"></i>
                                <i x-show="show" x-cloak data-lucide="eye-off" class="h-[18px] w-[18px]"></i>
                            </button>
                        </div>
                        @if ($bag->has('password'))
                            <p class="mt-1.5 text-sm text-rose-600">{{ $bag->first('password') }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="password-confirmation-{{ $officer->id }}" class="label">Konfirmasi kata sandi baru</label>
                        <input id="password-confirmation-{{ $officer->id }}" name="password_confirmation" :type="show ? 'text' : 'password'" required minlength="8"
                               autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="input">
                    </div>

                    <p class="flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-800 ring-1 ring-amber-200">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        Kata sandi lama langsung tidak berlaku dan petugas akan keluar dari sesi "Ingat saya" di perangkat lain.
                    </p>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="open = false" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button type="submit" class="btn-primary px-4 py-2.5 text-sm">Simpan kata sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
