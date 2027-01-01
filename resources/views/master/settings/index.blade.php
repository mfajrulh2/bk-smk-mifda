@extends('layouts.app')

@section('title', 'Pengaturan Sekolah & Kop Surat')
@section('page_title', 'Pengaturan Instansi, Kop Surat & Notifikasi')

@section('content')
@php
    $hasLogo = !empty($settings->logo_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings->logo_path);
    $currentLogoUrl = $hasLogo ? url('/media/' . ltrim($settings->logo_path, '/')) : '';
@endphp

<div class="py-6 max-w-4xl mx-auto space-y-6" x-data="{
    foundationName: {{ \Illuminate\Support\Js::from(old('foundation_name', $settings->foundation_name ?: 'YAYASAN MIFTAHUL HUDA GROBOGAN')) }},
    institutionSubtitle: {{ \Illuminate\Support\Js::from(old('institution_subtitle', $settings->institution_subtitle ?: 'SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN')) }},
    schoolName: {{ \Illuminate\Support\Js::from(old('school_name', $settings->school_name)) }},
    schoolAddress: {{ \Illuminate\Support\Js::from(old('school_address', $settings->school_address ?? '')) }},
    schoolPhone: {{ \Illuminate\Support\Js::from(old('school_phone', $settings->school_phone ?? '')) }},
    schoolWebsite: {{ \Illuminate\Support\Js::from(old('school_website', $settings->school_website ?? '')) }},
    schoolEmail: {{ \Illuminate\Support\Js::from(old('school_email', $settings->school_email ?? '')) }},
    logoPreview: {{ \Illuminate\Support\Js::from($currentLogoUrl) }},
    removeLogo: false,
    onLogoSelected(event) {
        const file = event.target.files[0];
        if (!file) return;
        this.removeLogo = false;
        const reader = new FileReader();
        reader.onload = (e) => { this.logoPreview = e.target.result; };
        reader.readAsDataURL(file);
    },
    onToggleRemoveLogo() {
        if (this.removeLogo) {
            this.logoPreview = '';
        } else {
            this.logoPreview = {{ \Illuminate\Support\Js::from($currentLogoUrl) }};
        }
    }
}">

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

        <div class="p-6 border-b border-slate-100 bg-slate-50/70">
            <h3 class="font-extrabold text-slate-800 text-base flex items-center gap-2">
                <i data-lucide="settings" class="w-5 h-5 text-emerald-600"></i>
                <span>Profil Sekolah, Kop Surat, Logo & WhatsApp Gateway</span>
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                Data dan logo ini otomatis digunakan pada kop surat resmi (Surat Panggilan Orang Tua, cetak rekapitulasi presensi), ekspor Excel, dan notifikasi WhatsApp.
            </p>
        </div>

        <form action="{{ route('master.settings.update') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- Live Preview Kop Surat -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="eye" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Pratinjau Kop Surat Resmi</span>
                    </span>
                    <span class="text-[11px] text-slate-400">Otomatis berubah saat Anda mengetik / memilih logo</span>
                </div>

                <div class="bg-white border border-slate-300 rounded-xl p-5 shadow-2xs overflow-x-auto">
                    <div class="min-w-[520px] relative flex items-center justify-center border-b-[3px] border-double border-black pb-3 min-h-[82px]"
                         style="font-family: 'Times New Roman', Times, serif; color: #000;">
                        <template x-if="logoPreview">
                            <img :src="logoPreview" alt="Preview Logo"
                                 class="w-[72px] h-[72px] object-contain absolute left-1 top-1/2 -translate-y-1/2">
                        </template>
                        <div class="text-center w-full leading-tight" :class="logoPreview ? 'px-20' : ''">
                            <div x-show="foundationName" x-text="foundationName"
                                 class="font-bold uppercase tracking-wide" style="font-size: 13pt;"></div>
                            <div x-show="institutionSubtitle" x-text="institutionSubtitle"
                                 class="font-bold uppercase mt-0.5" style="font-size: 10.5pt;"></div>
                            <div x-text="schoolName || 'NAMA SEKOLAH'"
                                 class="font-bold uppercase mt-0.5 tracking-wide" style="font-size: 15pt;"></div>
                            <div class="mt-1 font-normal" style="font-size: 9pt;">
                                <span x-text="schoolAddress"></span>
                                <span x-show="schoolAddress && schoolPhone"> &bull; </span>
                                <span x-show="schoolPhone" x-text="'Telp: ' + schoolPhone"></span>
                            </div>
                            <div x-show="schoolWebsite || schoolEmail" class="font-normal" style="font-size: 9pt;">
                                <span x-show="schoolWebsite" x-text="'Laman: ' + schoolWebsite"></span>
                                <span x-show="schoolWebsite && schoolEmail"> &bull; </span>
                                <span x-show="schoolEmail" x-text="'Pos-el: ' + schoolEmail"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian 1: Identitas Kop Surat & Logo -->
            <div class="space-y-4 pt-2">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-1 border-b border-slate-100">
                    1. Kop Surat, Nama Lembaga & Logo Sekolah
                </h4>

                <div>
                    <label for="foundation_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Baris 1 Kop — Nama Yayasan / Lembaga Induk</label>
                    <input type="text" name="foundation_name" id="foundation_name" x-model="foundationName"
                           placeholder="Contoh: YAYASAN MIFTAHUL HUDA GROBOGAN"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label for="institution_subtitle" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Baris 2 Kop — Keterangan / Status Lembaga</label>
                    <input type="text" name="institution_subtitle" id="institution_subtitle" x-model="institutionSubtitle"
                           placeholder="Contoh: SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="school_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Baris 3 Kop — Nama Resmi Sekolah <span class="text-rose-500">*</span></label>
                        <input type="text" name="school_name" id="school_name" required x-model="schoolName"
                               placeholder="Contoh: SMK MIFTAHUL HUDA NGROTO"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="school_code" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">NPSN / Kode Sekolah</label>
                        <input type="text" name="school_code" id="school_code" value="{{ old('school_code', $settings->school_code) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <!-- Upload Logo Sekolah -->
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="w-20 h-20 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Logo" class="w-full h-full object-contain p-1">
                            </template>
                            <template x-if="!logoPreview">
                                <span class="text-[10px] text-slate-400 text-center px-1">Belum ada logo</span>
                            </template>
                        </div>

                        <div class="flex-1 space-y-2">
                            <label for="school_logo" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Logo Sekolah (Kop Surat)</label>
                            <input type="file" name="school_logo" id="school_logo" accept="image/png,image/jpeg,image/webp"
                                   @change="onLogoSelected($event)"
                                   class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                            <p class="text-[11px] text-slate-400">Format: PNG (disarankan transparan), JPG, atau WEBP. Maksimal 2MB.</p>

                            @if($hasLogo)
                                <label class="inline-flex items-center gap-2 text-xs text-rose-600 font-semibold cursor-pointer pt-1">
                                    <input type="checkbox" name="remove_logo" value="1" x-model="removeLogo" @change="onToggleRemoveLogo()"
                                           class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    <span>Hapus logo saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="school_address" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Lengkap</label>
                        <input type="text" name="school_address" id="school_address" x-model="schoolAddress"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="city" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kota / Kab. (Tanda Tangan)</label>
                        <input type="text" name="city" id="city" value="{{ old('city', $settings->city ?: 'Grobogan') }}"
                               placeholder="Contoh: Grobogan"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="school_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor Telepon</label>
                        <input type="text" name="school_phone" id="school_phone" x-model="schoolPhone"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="school_email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email Resmi</label>
                        <input type="email" name="school_email" id="school_email" x-model="schoolEmail"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="school_website" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Website / Laman</label>
                        <input type="text" name="school_website" id="school_website" x-model="schoolWebsite"
                               placeholder="www.smkmifda.sch.id"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Bagian 2: Pejabat Penandatangan -->
            <div class="space-y-4 pt-4">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-1 border-b border-slate-100">
                    2. Pejabat Penandatangan Dokumen & Surat
                </h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="principal_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Kepala Sekolah & Gelar</label>
                        <input type="text" name="principal_name" id="principal_name" value="{{ old('principal_name', $settings->principal_name) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="principal_nip" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">NIP Kepala Sekolah</label>
                        <input type="text" name="principal_nip" id="principal_nip" value="{{ old('principal_nip', $settings->principal_nip) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="counseling_head_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Koordinator Bimbingan Konseling (BK)</label>
                        <input type="text" name="counseling_head_name" id="counseling_head_name" value="{{ old('counseling_head_name', $settings->counseling_head_name) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="counseling_head_nip" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">NIP Koordinator BK</label>
                        <input type="text" name="counseling_head_nip" id="counseling_head_nip" value="{{ old('counseling_head_nip', $settings->counseling_head_nip) }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Bagian 3: Tahun Pelajaran Aktif -->
            <div class="space-y-4 pt-4">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-1 border-b border-slate-100">
                    3. Periode Akademik Aktif
                </h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="active_academic_year" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tahun Ajaran Aktif</label>
                        <input type="text" name="active_academic_year" id="active_academic_year" required value="{{ old('active_academic_year', $settings->active_academic_year) }}"
                               placeholder="2026/2027"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="active_semester" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Semester Aktif</label>
                        <select name="active_semester" id="active_semester" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="Ganjil" {{ $settings->active_semester == 'Ganjil' ? 'selected' : '' }}>Semester Ganjil (1)</option>
                            <option value="Genap" {{ $settings->active_semester == 'Genap' ? 'selected' : '' }}>Semester Genap (2)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Bagian 4: WhatsApp Gateway Token -->
            <div class="space-y-4 pt-4">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-1 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="message-circle" class="w-4 h-4 text-emerald-600"></i>
                    <span>4. Integrasi WhatsApp Gateway (Opsional)</span>
                </h4>

                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-600 leading-relaxed space-y-2">
                    <p>
                        Aplikasi secara bawaan sudah menyediakan <strong>Tombol Direct Link WhatsApp Web / Mobile</strong> yang siap pakai tanpa perlu biaya gateway.
                    </p>
                    <p>
                        Jika sekolah memiliki token API gateway (seperti <em>Fonnte / Wablas</em>) untuk pengiriman pesan otomatis di latar belakang, masukkan token di bawah ini:
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="wa_gateway_token" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Token API WhatsApp Gateway</label>
                        <input type="text" name="wa_gateway_token" id="wa_gateway_token" value="{{ old('wa_gateway_token', $settings->wa_gateway_token) }}"
                               placeholder="Contoh: vQ123... (Fonnte API Token)"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="wa_gateway_endpoint" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">URL Endpoint API</label>
                        <input type="text" name="wa_gateway_endpoint" id="wa_gateway_endpoint" value="{{ old('wa_gateway_endpoint', $settings->wa_gateway_endpoint) }}"
                               placeholder="https://api.fonnte.com/send"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-lg shadow-emerald-700/30 transition-all flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>

        </form>

    </div>

</div>
@endsection
