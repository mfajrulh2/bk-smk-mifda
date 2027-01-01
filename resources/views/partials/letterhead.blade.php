@php
    $foundationName = $school->foundation_name ?: 'YAYASAN MIFTAHUL HUDA GROBOGAN';
    $institutionSubtitle = $school->institution_subtitle ?: 'SEKOLAH MENENGAH KEJURUAN BERBASIS PONDOK PESANTREN';
    $schoolName = $school->school_name ?: 'SMK MIFTAHUL HUDA NGROTO';
    $hasLogo = !empty($school->logo_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo_path);
@endphp

<div class="letterhead" style="position: relative; display: flex; align-items: center; justify-content: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; min-height: 82px;">
    @if($hasLogo)
        <img src="{{ url('/media/' . ltrim($school->logo_path, '/')) }}" alt="Logo Sekolah"
             style="position: absolute; left: 4px; top: 50%; transform: translateY(-50%); width: 74px; height: 74px; object-fit: contain;">
    @endif

    <div style="text-align: center; {{ $hasLogo ? 'padding: 0 84px;' : '' }} width: 100%; line-height: 1.25;">
        @if($foundationName)
            <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px;">
                {{ $foundationName }}
            </div>
        @endif
        @if($institutionSubtitle)
            <div style="font-size: 10.5pt; font-weight: bold; text-transform: uppercase; margin-top: 2px;">
                {{ $institutionSubtitle }}
            </div>
        @endif
        <div style="font-size: 15pt; font-weight: bold; text-transform: uppercase; margin-top: 2px; letter-spacing: 0.4px;">
            {{ $schoolName }}
        </div>
        <div style="font-size: 9pt; margin-top: 4px; font-weight: normal;">
            @if($school->school_address)
                {{ $school->school_address }}
            @endif
            @if($school->school_phone)
                &bull; Telp: {{ $school->school_phone }}
            @endif
        </div>
        @if($school->school_website || $school->school_email)
            <div style="font-size: 9pt; margin-top: 1px; font-weight: normal;">
                @if($school->school_website)
                    Laman: {{ $school->school_website }}
                @endif
                @if($school->school_website && $school->school_email)
                    &bull;
                @endif
                @if($school->school_email)
                    Pos-el: {{ $school->school_email }}
                @endif
            </div>
        @endif
    </div>
</div>
