{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- BUBBLE CHATBOT                                               --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div id="chatbot-bubble" class="chatbot-hidden">
    <div id="chatbot-container">

        {{-- Header --}}
        <div id="chatbot-drag-handle"
             class="chatbot-header relative flex cursor-move select-none items-center gap-3 px-4 py-3 pr-24">
            <div class="chatbot-header-content flex items-center gap-3 w-full">
                <div class="chatbot-header-logo">
                    <img src="{{ asset('image/logo.png') }}" alt="SADAYA UMPEG">
                    <span class="chatbot-online-dot"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold" style="color: var(--cb-text);">Asisten AI Bapelit</p>
                    <p class="truncate text-[11px] flex items-center gap-1" style="color: var(--cb-text-muted);">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Online — siap membantu
                    </p>
                </div>
            </div>

            <div class="absolute right-2 top-2 flex items-center gap-1 chatbot-header-content">
                <button type="button"
                        id="chatbot-fullscreen-btn"
                        onclick="toggleChatbotFullscreen()"
                        title="Perbesar"
                        aria-label="Perbesar"
                        class="chatbot-header-btn">
                    <svg id="chatbot-icon-expand" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                    </svg>
                    <svg id="chatbot-icon-minimize" class="hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 9V5m0 4H5m4 0l-5-5m11 5V5m0 4h4m-4 0l5-5M9 15v4m0-4H5m4 0l-5 5m11-5v4m0-4h4m-4 0l5 5"/>
                    </svg>
                </button>

                <button type="button"
                        onclick="closeChatbot()"
                        title="Tutup chat"
                        aria-label="Tutup chat"
                        class="chatbot-header-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Messages --}}
        <div id="chatbot-messages"
             class="chatbot-bg flex-1 space-y-2.5 overflow-y-auto p-3"></div>

        {{-- Input --}}
        <form id="chatbot-form" class="chatbot-input-wrapper">
            <div class="chatbot-input-box relative">
                <textarea id="chatbot-input"
                          rows="1"
                          placeholder="Tanya apa saja..."
                          maxlength="1000"></textarea>
            </div>
            <button type="submit" id="chatbot-send" aria-label="Kirim pesan">
                <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>

            {{-- Progress Bar Cooldown --}}
            <div id="chatbot-cooldown-container" class="chatbot-cooldown-container">
                <div id="chatbot-cooldown-bar" class="chatbot-cooldown-bar"></div>
            </div>
            <span id="chatbot-cooldown-text" class="chatbot-cooldown-text"></span>
        </form>

        <div id="chatbot-resize-handle" title="Tarik untuk ubah ukuran"></div>
    </div>
</div>