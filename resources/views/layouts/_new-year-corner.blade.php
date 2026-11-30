{{-- Decorative, non-interactive scene; confined to the outer desktop gutter. --}}
<style>
    .ografi-ny-corner{display:none}
    @media(min-width:1500px){
        .ografi-ny-corner{display:block;position:fixed;right:54px;bottom:0;width:min(360px,calc((100vw - 1220px)/2 - 54px));height:auto;z-index:1;pointer-events:none;user-select:none}
        .ografi-ny-corner svg{display:block;width:100%;height:auto;overflow:visible}
        [data-theme="dark"] .ografi-ny-corner{opacity:.84}
    }
</style>
<div class="ografi-ny-corner" aria-hidden="true">
    <svg viewBox="0 0 360 296" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
            <linearGradient id="ny-corner-snow" x1="0" y1="0" x2="0" y2="1">
                <stop stop-color="#fff"/><stop offset=".66" stop-color="#e6effb"/><stop offset="1" stop-color="#cbdcf0" stop-opacity=".35"/>
            </linearGradient>
            <radialGradient id="ny-corner-fade">
                <stop offset=".52" stop-color="white"/><stop offset="1" stop-color="white" stop-opacity="0"/>
            </radialGradient>
            <mask id="ny-corner-ground-mask"><ellipse cx="180" cy="276" rx="180" ry="39" fill="url(#ny-corner-fade)"/></mask>
            <linearGradient id="ny-corner-fir" x1="0" y1="0" x2="1" y2="1">
                <stop stop-color="#557f68"/><stop offset=".45" stop-color="#28533f"/><stop offset="1" stop-color="#14382d"/>
            </linearGradient>
            <linearGradient id="ny-corner-red" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#e96c62"/><stop offset="1" stop-color="#a92c35"/></linearGradient>
            <linearGradient id="ny-corner-gold" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fff0ae"/><stop offset=".5" stop-color="#dca64f"/><stop offset="1" stop-color="#ad7830"/></linearGradient>
            <radialGradient id="ny-corner-glow"><stop stop-color="#fff4bc" stop-opacity=".85"/><stop offset="1" stop-color="#ffd06c" stop-opacity="0"/></radialGradient>
            <g id="ny-corner-bough">
                <path d="M0 0C-13 14-25 26-38 32L-31 33-44 40-33 40-42 46-25 44-28 51-13 47 0 53 13 47 28 51 25 44 42 46 33 40 44 40 31 33 38 32C25 26 13 14 0 0Z" fill="url(#ny-corner-fir)"/>
                <path d="M0 3Q-12 21-33 33Q-38 38-25 36Q-18 35-13 40Q-6 42 0 36Q8 42 15 38Q23 34 30 37Q39 38 33 32Q13 21 0 3Z" fill="url(#ny-corner-snow)"/>
                <path d="M-35 42l17-8m-11 13 18-9m46 4-17-8m11 13-18-9M-10 48l10-8 10 8" stroke="#779c7c" stroke-opacity=".55" stroke-width="1.2" fill="none" stroke-linecap="round"/>
            </g>
            <g id="ny-corner-present">
                <path d="M0 8 13 0 47 0 57 8 57 42 45 49 0 49Z" fill="currentColor"/>
                <path d="M45 8 57 1V42L45 49Z" fill="#172329" opacity=".19"/>
                <path d="M-2 8 12 0H47L59 8 46 16H-2Z" fill="#fff" opacity=".2"/>
                <path d="M-2 8H46V16H-2Z" fill="#fff" opacity=".16"/>
                <path d="M19 8H27V49H19ZM32 0H40L27 8H19Z" fill="url(#ny-corner-gold)"/>
                <path d="M22 8C0 5 4-10 13-7 19-5 23 0 23 8 24 0 29-9 37-7 47-3 37 7 23 8Z" fill="none" stroke="url(#ny-corner-gold)" stroke-width="4" stroke-linejoin="round"/>
                <circle cx="23" cy="8" r="3.5" fill="#f8d884"/>
            </g>
        </defs>
        <g mask="url(#ny-corner-ground-mask)">
            <path d="M0 271Q52 238 111 258T224 250T360 263V296H0Z" fill="url(#ny-corner-snow)"/>
            <path d="M0 283Q76 269 133 280T248 273T360 281V296H0Z" fill="#f9fcff"/>
            <ellipse cx="195" cy="273" rx="102" ry="9" fill="#a7bed6" opacity=".34"/>
        </g>
        <g transform="translate(200 15)">
            <rect x="-8" y="207" width="16" height="39" rx="4" fill="#78523d"/>
            <use href="#ny-corner-bough" transform="translate(0 143) scale(1.96 1.85)"/>
            <use href="#ny-corner-bough" transform="translate(0 116) scale(1.72 1.65)"/>
            <use href="#ny-corner-bough" transform="translate(0 89) scale(1.45 1.48)"/>
            <use href="#ny-corner-bough" transform="translate(0 62) scale(1.16 1.35)"/>
            <use href="#ny-corner-bough" transform="translate(0 38) scale(.87 1.16)"/>
            <use href="#ny-corner-bough" transform="translate(0 15) scale(.58 .99)"/>
            <path d="M-23 67Q0 82 26 72M-39 112Q0 134 44 115M-60 158Q0 184 65 162M-73 204Q-7 232 77 204" fill="none" stroke="#ddbd72" stroke-width="1.5" stroke-linecap="round" opacity=".82"/>
            @foreach ([[-23,67],[0,77],[24,73],[-39,112],[-15,123],[16,125],[43,115],[-60,158],[-30,172],[4,177],[36,172],[64,162],[-73,204],[-40,216],[-8,222],[28,220],[61,211]] as [$x,$y])
                <circle cx="{{ $x }}" cy="{{ $y }}" r="9" fill="url(#ny-corner-glow)"/>
                <circle cx="{{ $x }}" cy="{{ $y }}" r="2.4" fill="#fff1af"/>
            @endforeach
            <circle cy="8" r="22" fill="url(#ny-corner-glow)"/>
            <path d="M0-8 3.6 3 15 3 5.8 10 9.5 21 0 14.5-9.5 21-5.8 10-15 3-3.6 3Z" fill="url(#ny-corner-gold)" stroke="#f9e6a7" stroke-width="1"/>
        </g>
        <g transform="translate(103 226) scale(.84)" style="color:#e9d6ad"><use href="#ny-corner-present"/></g>
        <g transform="translate(155 222) scale(1.02)" style="color:#c13a40"><use href="#ny-corner-present"/></g>
        <g transform="translate(222 240) scale(.71)" style="color:#30745e"><use href="#ny-corner-present"/></g>
    </svg>
</div>
