{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TOMBOL FLOATING — pakai LOGO BAPELIT                        --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<button id="chatbot-toggle"
        type="button"
        title="Tanya Asisten AI"
        class="flex h-14 w-14 items-center justify-center rounded-full text-white transition-transform duration-200 active:scale-95">
    <img src="{{ asset('image/logo.png') }}" alt="SADAYA UMPEG" class="h-8 w-8 object-contain">
</button>

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TEASER "TANYA AI YU!" — maskot lucu + tulisan (tanpa bg)    --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="chatbot-teaser">
    <div class="chatbot-teaser-inner" id="chatbot-teaser-inner">
        <svg class="chatbot-teaser-mascot" viewBox="0 0 64 64" aria-hidden="true">
            <defs>
                <linearGradient id="cbMascotGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#818cf8"/>
                    <stop offset="1" stop-color="#6366f1"/>
                </linearGradient>
            </defs>
            <line x1="32" y1="10" x2="32" y2="19" stroke="#6366f1" stroke-width="3" stroke-linecap="round"/>
            <circle class="cb-m-antenna" cx="32" cy="8" r="4" fill="#f472b6"/>
            <rect x="4" y="30" width="7" height="13" rx="3.5" fill="#a5b4fc"/>
            <rect x="9" y="18" width="46" height="38" rx="15" fill="url(#cbMascotGrad)"/>
            <rect x="14" y="24" width="36" height="26" rx="11" fill="#ffffff"/>
            <g class="cb-m-eyes">
                <ellipse cx="25" cy="35" rx="3.6" ry="4.6" fill="#1e1b4b"/>
                <ellipse cx="39" cy="35" rx="3.6" ry="4.6" fill="#1e1b4b"/>
                <circle cx="26.2" cy="33.2" r="1.3" fill="#ffffff"/>
                <circle cx="40.2" cy="33.2" r="1.3" fill="#ffffff"/>
            </g>
            <ellipse cx="19" cy="42" rx="3.2" ry="2.2" fill="#fda4af" opacity="0.85"/>
            <ellipse cx="45" cy="42" rx="3.2" ry="2.2" fill="#fda4af" opacity="0.85"/>
            <path d="M28 42 Q32 47 36 42" stroke="#1e1b4b" stroke-width="2.2" fill="none" stroke-linecap="round"/>
            <g class="cb-m-hand">
                <rect x="55" y="24" width="6" height="15" rx="3" fill="#a5b4fc"/>
                <circle cx="58" cy="23" r="4.5" fill="#fcd34d"/>
            </g>
        </svg>

        <span class="chatbot-teaser-text" id="chatbot-teaser-text">Tanya AI yu!</span>
        <span class="chatbot-teaser-spark" aria-hidden="true">✨</span>
    </div>
    <button type="button" class="chatbot-teaser-close" id="chatbot-teaser-close" aria-label="Sembunyikan">&times;</button>
</div>