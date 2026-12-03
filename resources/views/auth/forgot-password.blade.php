<!DOCTYPE html>
<html lang="id">
@section('title', 'Lupa Password — SIGAP')
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white font-sans text-slate-700 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">

    {{-- Panel kiri --}}
    <aside class="relative hidden overflow-hidden bg-ink p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute inset-0 opacity-[.08]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 26px 26px"></div>
        <div class="absolute -right-20 -top-24 h-96 w-96 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-16 h-80 w-80 rounded-full bg-orange-400/20 blur-3xl"></div>

        <a href="{{ route('home') }}" class="relative">@include('partials.logo', ['dark' => true])</a>

        <div class="relative">
            <h2 class="text-4xl font-extrabold leading-tight tracking-tight">Lupa kata sandi?<br><span class="text-orange-300">Atur ulang dalam sekejap.</span></h2>
            <p class="mt-4 max-w-md text-slate-300">Masukkan email akun warga Anda dan buat kata sandi baru untuk kembali melapor dan memantau progres.</p>

            <div class="mt-10 space-y-3">
                @foreach ([['mail', 'Gunakan email yang terdaftar di SIGAP'], ['lock', 'Kata sandi baru minimal 8 karakter'], ['shield-check', 'Akun Admin & Petugas direset oleh pengelola sistem']] as [$i, $t])
                    <div class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 ring-1 ring-white/10">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500/20 text-brand-300"><i data-lucide="{{ $i }}" class="h-[18px] w-[18px]"></i></span>
                        <span class="text-sm font-semibold">{{ $t }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="relative text-xs text-slate-500">&copy; {{ date('Y') }} SIGAP — Sistem Gadget Aduan Publik</p>
    </aside>

    {{-- Form --}}
    <main class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="lg:hidden">@include('partials.logo')</a>

            <a href="{{ route('login') }}" class="mt-8 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-brand-700 lg:mt-0">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke halaman masuk
            </a>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-ink">Atur ulang kata sandi</h1>
            <p class="mt-2 text-slate-500">Khusus akun warga. Isi email terdaftar dan kata sandi baru Anda.</p>

            {{-- Pesan informasi (mis. akun Admin/Petugas) --}}
            @if (session('info'))
                <div class="mt-6 flex items-start gap-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800 ring-1 ring-amber-200" role="alert">
                    <i data-lucide="info" class="mt-0.5 h-[18px] w-[18px] shrink-0"></i>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('password.request') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com" class="input @error('email') !border-rose-400 @enderror">
                    @error('email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="password" class="label">Kata sandi baru</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="input pr-11 @error('password') !border-rose-400 @enderror">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600" aria-label="Tampilkan kata sandi">
                            <i x-show="!show" data-lucide="eye" class="h-[18px] w-[18px]"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="h-[18px] w-[18px]"></i>
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="password_confirmation" class="label">Konfirmasi kata sandi baru</label>
                    <div class="relative">
                        <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="input pr-11">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3.5 text-slate-400 hover:text-slate-600" aria-label="Tampilkan konfirmasi kata sandi">
                            <i x-show="!show" data-lucide="eye" class="h-[18px] w-[18px]"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="h-[18px] w-[18px]"></i>
                        </button>
                    </div>
                </div>

                {{-- Captcha matematika --}}
                <div x-data="{
                        question: @js($captchaQuestion),
                        loading: false,
                        async refresh() {
                            if (this.loading) return;
                            this.loading = true;
                            try {
                                const res = await fetch(@js(route('captcha.refresh', 'forgot')), {
                                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    credentials: 'same-origin',
                                });
                                if (! res.ok) throw new Error();
                                this.question = (await res.json()).question;
                                this.$refs.answer.value = '';
                                this.$refs.answer.focus();
                            } catch (e) {
                                window.location.reload();
                            } finally {
                                this.loading = false;
                            }
                        }
                    }">
                    <label for="captcha" class="label">Verifikasi: berapa hasilnya?</label>
                    <div class="flex items-stretch gap-3">
                        <div class="flex min-w-[9rem] select-none items-center justify-between gap-3 rounded-xl bg-slate-100 px-4 font-mono text-lg font-bold text-ink ring-1 ring-slate-200">
                            <span x-text="question" aria-live="polite">{{ $captchaQuestion }}</span>
                            <a href="{{ route('password.request') }}" @click.prevent="refresh()" class="text-slate-400 transition hover:text-brand-600" title="Ganti soal" aria-label="Ganti soal captcha">
                                <span class="block" :class="loading && 'animate-spin'"><i data-lucide="refresh-cw" class="h-4 w-4"></i></span>
                            </a>
                        </div>
                        <input id="captcha" name="captcha" x-ref="answer" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" required autocomplete="off" placeholder="Jawaban" class="input flex-1 @error('captcha') !border-rose-400 @enderror">
                    </div>
                    @error('captcha') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-primary w-full py-3 text-base">Simpan kata sandi baru</button>
            </form>

            <p class="mt-8 text-center text-sm text-slate-500">Sudah ingat? <a href="{{ route('login') }}" class="font-bold text-brand-700 hover:underline">Masuk sekarang</a></p>
        </div>
    </main>
</div>
@include('partials.scripts')
</body>
</html>
