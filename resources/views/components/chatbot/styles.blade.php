@once
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
<style>
    /* ═══════════════════════════════════════════════════════════ */
    /* PALET WARNA — Netral slate + aksen indigo                     */
    /* ═══════════════════════════════════════════════════════════ */
    #chatbot-bubble,
    #chatbot-toggle,
    #chatbot-teaser {
        --cb-accent:        #6366f1;
        --cb-accent-hover:  #4f46e5;
        --cb-accent-soft:   rgba(99, 102, 241, 0.1);
        --cb-accent-ring:   rgba(99, 102, 241, 0.25);
        --cb-text:          #0f172a;
        --cb-text-muted:    #64748b;
        --cb-bg-chat:       #f8fafc;
        --cb-surface:       #ffffff;
        --cb-surface-hover: #f1f5f9;
        --cb-border:        #e2e8f0;
    }
    .dark #chatbot-bubble,
    .dark #chatbot-toggle,
    .dark #chatbot-teaser {
        --cb-accent:        #818cf8;
        --cb-accent-hover:  #a5b4fc;
        --cb-accent-soft:   rgba(129, 140, 248, 0.12);
        --cb-accent-ring:   rgba(129, 140, 248, 0.3);
        --cb-text:          #f1f5f9;
        --cb-text-muted:    #94a3b8;
        --cb-bg-chat:       #0f172a;
        --cb-surface:       #1e293b;
        --cb-surface-hover: #334155;
        --cb-border:        #334155;
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* BUBBLE PESAN                                                  */
    /* ═══════════════════════════════════════════════════════════ */
    .chatbot-bg {
        background: var(--cb-bg-chat);
        position: relative;
    }
    .chatbot-bg::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(circle at 1px 1px, var(--cb-border) 1px, transparent 0);
        background-size: 22px 22px;
        pointer-events: none;
        mask-image: linear-gradient(180deg, transparent 0%, black 15%, black 85%, transparent 100%);
        -webkit-mask-image: linear-gradient(180deg, transparent 0%, black 15%, black 85%, transparent 100%);
        opacity: 0.4;
    }

    .chatbot-row-bot  { display: flex; justify-content: flex-start; align-items: flex-start; gap: 8px; }
    .chatbot-row-user { display: flex; justify-content: flex-end; }

    /* ── Avatar bot ── */
    .chatbot-bot-avatar {
        flex-shrink: 0;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--cb-surface);
        border: 1px solid var(--cb-border);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 2px;
        overflow: hidden;
        padding: 5px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }
    .chatbot-bot-avatar img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    /* ── Bubble ── */
    .chatbot-bubble-bot,
    .chatbot-bubble-user {
        position: relative;
        max-width: 82%;
        border-radius: 1rem;
        padding: 0.65rem 0.9rem 0.45rem;
        font-size: 0.875rem;
        line-height: 1.5;
        animation: chatbot-pop 260ms cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    @keyframes chatbot-pop {
        from { opacity: 0; transform: translateY(6px) scale(0.97); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .chatbot-bubble-bot {
        background: var(--cb-surface);
        color: var(--cb-text);
        border: 1px solid var(--cb-border);
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        border-bottom-left-radius: 0.25rem;
    }
    .chatbot-bubble-user {
        background: var(--cb-accent);
        color: #ffffff;
        border-bottom-right-radius: 0.25rem;
        box-shadow: 0 2px 8px -2px var(--cb-accent-ring);
    }

    .chatbot-text {
        white-space: pre-wrap;
        word-break: break-word;
        padding-right: 4.5rem;
    }
    .chatbot-meta {
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.25rem;
        font-size: 10px;
        font-weight: 500;
        color: var(--cb-text-muted);
        letter-spacing: 0.02em;
        opacity: 0.75;
    }
    .chatbot-bubble-user .chatbot-meta { color: rgba(255, 255, 255, 0.8); opacity: 1; }
    .chatbot-check {
        width: 13px;
        height: 12px;
        color: #ffffff;
    }

    /* ── Tombol copy ── */
    .chatbot-copy-btn {
        position: absolute;
        top: 0.375rem;
        right: 0.375rem;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        background: transparent;
        border: none;
        color: var(--cb-text-muted);
        cursor: pointer;
        opacity: 0;
        transition: all 0.18s ease;
        z-index: 2;
    }
    .chatbot-bubble-bot:hover .chatbot-copy-btn,
    .chatbot-bubble-user:hover .chatbot-copy-btn { opacity: 1; }
    .chatbot-bubble-bot .chatbot-copy-btn:hover {
        background: var(--cb-surface-hover);
        color: var(--cb-accent);
    }
    .chatbot-bubble-user .chatbot-copy-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .chatbot-copy-btn:active { transform: scale(0.9); }
    .chatbot-copy-btn svg { width: 14px; height: 14px; }
    .chatbot-copy-btn.is-copied {
        color: #10b981;
        background: rgba(16, 185, 129, 0.12);
        opacity: 1;
    }
    @media (max-width: 640px) {
        .chatbot-copy-btn { opacity: 0.5; }
    }

    /* ── Kursor Typewriter ── */
    .chatbot-typewriter-cursor {
        display: inline-block;
        width: 5px;
        height: 14px;
        background-color: var(--cb-accent);
        margin-left: 2px;
        vertical-align: middle;
        animation: chatbot-blink 0.8s infinite;
        border-radius: 1px;
    }
    @keyframes chatbot-blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0; }
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* MENU CEPAT                                                    */
    /* ═══════════════════════════════════════════════════════════ */
    .chatbot-quick-wrapper {
        max-width: 100% !important;
        padding: 0 !important;
        background: var(--cb-surface);
        border: 1px solid var(--cb-border);
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        border-bottom-left-radius: 0.25rem;
    }
    .chatbot-quick-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.8125rem;
        font-weight: 600;
        padding: 0.5rem 0.85rem;
        border-radius: 9999px;
        background: var(--cb-accent);
        color: #ffffff;
        border: none;
        cursor: pointer;
        box-shadow: 0 2px 8px -2px var(--cb-accent-ring);
        transition: all 0.2s ease;
        margin: 0.625rem 0.75rem;
    }
    .chatbot-quick-toggle:hover {
        background: var(--cb-accent-hover);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px -2px var(--cb-accent-ring);
    }
    .chatbot-quick-toggle:active { transform: scale(0.97); }
    .chatbot-quick-toggle .chatbot-chevron {
        width: 14px;
        height: 14px;
        transition: transform 0.25s ease;
    }
    .chatbot-quick-toggle.is-open .chatbot-chevron { transform: rotate(180deg); }

    .chatbot-quick-list {
        overflow: hidden;
        max-height: 0;
        opacity: 0;
        transition: max-height 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                    opacity 0.25s ease,
                    padding 0.3s ease;
        padding: 0 0.75rem;
    }
    .chatbot-quick-list.is-open {
        max-height: 600px;
        opacity: 1;
        padding: 0 0.75rem 0.75rem;
    }
    .chatbot-quick-btn {
        font-size: 0.75rem;
        padding: 0.45rem 0.75rem;
        border-radius: 0.5rem;
        background: var(--cb-surface-hover);
        color: var(--cb-text);
        border: 1px solid var(--cb-border);
        cursor: pointer;
        transition: all 0.18s ease;
        font-weight: 500;
        line-height: 1.2;
        text-align: left;
    }
    .chatbot-quick-btn:hover {
        background: var(--cb-accent-soft);
        color: var(--cb-accent);
        border-color: var(--cb-accent);
    }
    .chatbot-quick-btn:active { transform: scale(0.98); }
    .chatbot-quick-btn:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }

    /* ═══════════════════════════════════════════════════════════ */
    /* HEADER BUTTONS                                                */
    /* ═══════════════════════════════════════════════════════════ */
    .chatbot-header-btn {
        display: flex;
        height: 36px;
        width: 36px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        color: var(--cb-text-muted);
        transition: all 0.15s;
        cursor: pointer;
        background: var(--cb-surface-hover);
        border: 1px solid var(--cb-border);
        padding: 0;
    }
    .chatbot-header-btn:hover {
        background: var(--cb-accent-soft);
        color: var(--cb-accent);
        border-color: var(--cb-accent-ring);
    }
    .chatbot-header-btn:active { transform: scale(0.9); }
    .chatbot-header-btn svg { 
        width: 18px;
        height: 18px; 
        stroke-width: 2.5;
    }

    #chatbot-resize-handle {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 20px;
        height: 20px;
        cursor: nwse-resize;
        z-index: 10;
        color: var(--cb-text-muted);
        transition: color 0.15s;
        opacity: 0.5;
    }
    #chatbot-resize-handle:hover { color: var(--cb-accent); opacity: 1; }
    #chatbot-resize-handle::before {
        content: '';
        position: absolute;
        bottom: 2px;
        right: 2px;
        width: 10px;
        height: 10px;
        border-right: 2px solid currentColor;
        border-bottom: 2px solid currentColor;
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* TOMBOL FLOATING (TOGGLE)                                      */
    /* ═══════════════════════════════════════════════════════════ */
    #chatbot-toggle {
        position: fixed !important;
        bottom: 1.5rem !important;
        right: 1.5rem !important;
        z-index: 2147483647 !important;
        background: var(--cb-accent) !important;
        box-shadow: 0 8px 24px -4px var(--cb-accent-ring),
                    0 4px 12px -4px rgba(0, 0, 0, 0.15) !important;
        padding: 0 !important;
        overflow: visible;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }
    
    #chatbot-toggle::before,
    #chatbot-toggle::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 50%;
        background: var(--cb-accent);
        z-index: -1;
        opacity: 0.4;
        pointer-events: none;
        animation: chatbot-pulse 3s infinite cubic-bezier(0.4, 0, 0.2, 1);
    }
    #chatbot-toggle::after {
        animation-delay: 1.5s;
    }
    @keyframes chatbot-pulse {
        0% { transform: scale(1); opacity: 0.4; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    #chatbot-toggle:hover {
        background: var(--cb-accent-hover) !important;
        box-shadow: 0 12px 28px -4px var(--cb-accent-ring) !important;
        transform: scale(1.1) rotate(5deg);
    }
    
    #chatbot-toggle img {
        width: 62%;
        height: 62%;
        object-fit: contain;
        filter: brightness(0) invert(1);
        filter: drop-shadow(0 1px 2px rgba(0,0,0,0.15));
        transition: transform 0.3s ease;
        animation: chatbot-logo-wiggle 4.5s ease-in-out infinite;
        transform-origin: center;
    }
    #chatbot-toggle:hover img {
        animation: none;
        transform: scale(1.1);
    }
    @keyframes chatbot-logo-wiggle {
        0%, 78%, 100% { transform: rotate(0deg) scale(1); }
        82% { transform: rotate(-14deg) scale(1.1); }
        86% { transform: rotate(12deg) scale(1.1); }
        90% { transform: rotate(-8deg) scale(1.05); }
        94% { transform: rotate(4deg) scale(1.02); }
    }

    #chatbot-toggle.chatbot-toggle-hidden {
        opacity: 0 !important;
        transform: scale(0) rotate(-180deg) !important;
        pointer-events: none !important;
        visibility: hidden;
    }
    #chatbot-toggle.chatbot-toggle-pop {
        animation: chatbot-toggle-pop 650ms cubic-bezier(0.34, 1.56, 0.64, 1) both;
    }
    @keyframes chatbot-toggle-pop {
        0%   { opacity: 0; transform: scale(0) rotate(-180deg); }
        55%  { opacity: 1; transform: scale(1.2) rotate(12deg); }
        78%  { transform: scale(0.92) rotate(-5deg); }
        100% { opacity: 1; transform: scale(1) rotate(0deg); }
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* TEASER "TANYA AI YU!"                                         */
    /* ═══════════════════════════════════════════════════════════ */
    #chatbot-teaser {
        position: fixed;
        right: 1.5rem;
        bottom: 5.6rem;
        z-index: 2147483646;
        transform-origin: bottom right;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(14px) scale(0.5);
        transition: opacity 0.3s ease,
                    transform 0.55s cubic-bezier(0.34, 1.56, 0.64, 1),
                    visibility 0.55s;
    }
    #chatbot-teaser.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0) scale(1);
    }
    .chatbot-teaser-inner {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.15rem;
        padding: 0;
        background: none;
        border: none;
        box-shadow: none;
        cursor: pointer;
        white-space: nowrap;
        animation: chatbot-teaser-bob 2.6s ease-in-out infinite;
    }
    @keyframes chatbot-teaser-bob {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(-6px); }
    }

    .chatbot-teaser-mascot {
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        overflow: visible;
        filter: drop-shadow(0 3px 4px rgba(99, 102, 241, 0.35));
        transform-origin: 50% 100%;
        animation: chatbot-mascot-hop 2.6s ease-in-out infinite;
    }
    @keyframes chatbot-mascot-hop {
        0%, 60%, 100% { transform: translateY(0) scale(1, 1); }
        68%           { transform: translateY(1px) scale(1.06, 0.92); }
        78%           { transform: translateY(-7px) scale(0.95, 1.07); }
        88%           { transform: translateY(0) scale(1.05, 0.95); }
    }
    .cb-m-eyes {
        transform-box: fill-box;
        transform-origin: center;
        animation: chatbot-mascot-blink 3.6s infinite;
    }
    @keyframes chatbot-mascot-blink {
        0%, 90%, 100% { transform: scaleY(1); }
        94%           { transform: scaleY(0.1); }
    }
    .cb-m-hand {
        transform-box: fill-box;
        transform-origin: 50% 100%;
        animation: chatbot-mascot-wave 1.4s ease-in-out infinite;
    }
    @keyframes chatbot-mascot-wave {
        0%, 100% { transform: rotate(-18deg); }
        50%      { transform: rotate(28deg); }
    }
    .cb-m-antenna {
        transform-box: fill-box;
        transform-origin: center;
        animation: chatbot-mascot-antenna 1.2s ease-in-out infinite;
    }
    @keyframes chatbot-mascot-antenna {
        0%, 100% { transform: scale(1);   opacity: 1; }
        50%      { transform: scale(1.35); opacity: 0.6; }
    }

    .chatbot-teaser-text {
        font-family: 'Fredoka', 'Baloo 2', 'Nunito', ui-rounded, 'Segoe UI Rounded', system-ui, sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        line-height: 1;
        text-shadow:
             1.5px  0     0 #fff,
            -1.5px  0     0 #fff,
             0      1.5px 0 #fff,
             0     -1.5px 0 #fff,
             1px    1px   0 #fff,
            -1px    1px   0 #fff,
             1px   -1px   0 #fff,
            -1px   -1px   0 #fff,
             0      3px   6px rgba(99, 102, 241, 0.35);
    }
    .chatbot-teaser-text span {
        display: inline-block;
        animation: chatbot-wave 1.8s ease-in-out infinite;
    }
    @keyframes chatbot-wave {
        0%, 55%, 100% { transform: translateY(0); }
        25%           { transform: translateY(-5px); }
    }

    .chatbot-teaser-spark {
        position: absolute;
        top: -8px;
        right: -6px;
        font-size: 0.8rem;
        animation: chatbot-twinkle 1.8s ease-in-out infinite;
        pointer-events: none;
    }
    @keyframes chatbot-twinkle {
        0%, 100% { opacity: 0.2; transform: scale(0.5) rotate(0deg); }
        50%      { opacity: 1;   transform: scale(1.2) rotate(25deg); }
    }

    .chatbot-teaser-close {
        position: absolute;
        top: -10px;
        left: -6px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        line-height: 1;
        padding: 0;
        background: var(--cb-surface);
        color: var(--cb-text-muted);
        border: 1px solid var(--cb-border);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        cursor: pointer;
        opacity: 0;
        transform: scale(0.7);
        transition: all 0.18s ease;
    }
    #chatbot-teaser:hover .chatbot-teaser-close { opacity: 1; transform: scale(1); }
    .chatbot-teaser-close:hover { color: #ef4444; border-color: #ef4444; }
    @media (hover: none) {
        .chatbot-teaser-close { opacity: 0.85; transform: scale(1); }
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* BUBBLE CONTAINER                                              */
    /* ═══════════════════════════════════════════════════════════ */
    #chatbot-bubble {
        position: fixed;
        bottom: 6.5rem;
        right: 1.5rem;
        z-index: 2147483646;
        width: 25rem;
        max-width: calc(100vw - 2rem);
        transform-origin: bottom right;
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
        transition: opacity 360ms ease-out, transform 420ms cubic-bezier(0.16, 1, 0.3, 1), visibility 420ms;
        visibility: visible;
        will-change: opacity, transform;
    }
    #chatbot-bubble.chatbot-hidden {
        opacity: 0;
        transform: translate3d(18px, 18px, 0) scale(0.12);
        pointer-events: none;
        visibility: hidden;
    }
    #chatbot-bubble.chatbot-closing {
        opacity: 0;
        transform: translate3d(18px, 18px, 0) scale(0.12);
        pointer-events: none;
    }
    #chatbot-bubble.chatbot-opening {
        animation: chatbot-open 560ms cubic-bezier(0.34, 1.56, 0.64, 1) both;
    }
    @keyframes chatbot-open {
        0%   { opacity: 0; transform: translate3d(18px, 18px, 0) scale(0.12) rotate(4deg); }
        55%  { opacity: 1; transform: translate3d(0, -4px, 0) scale(1.04) rotate(-0.6deg); }
        78%  { transform: translate3d(0, 1px, 0) scale(0.99) rotate(0.2deg); }
        100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1) rotate(0deg); }
    }
    @media (prefers-reduced-motion: reduce) {
        #chatbot-bubble, .chatbot-bubble-bot, .chatbot-bubble-user { transition: none; animation: none; }
        #chatbot-bubble.chatbot-opening { animation: none; }
        .chatbot-quick-list { transition: none; }
        #chatbot-toggle::before, #chatbot-toggle::after { animation: none; display: none; }
        #chatbot-toggle img, #chatbot-toggle.chatbot-toggle-pop { animation: none; }
        #chatbot-teaser, .chatbot-teaser-inner, .chatbot-teaser-mascot, .cb-m-eyes,
        .cb-m-hand, .cb-m-antenna, .chatbot-teaser-text span, .chatbot-teaser-spark { animation: none; transition: none; }
    }

    #chatbot-container {
        display: flex;
        flex-direction: column;
        height: 600px;
        max-height: calc(100vh - 8rem);
        overflow: hidden;
        border-radius: 1rem;
        box-shadow:
            0 20px 40px -12px rgba(0, 0, 0, 0.15),
            0 8px 16px -8px rgba(0, 0, 0, 0.1);
        background: var(--cb-surface);
        border: 1px solid var(--cb-border);
    }

    #chatbot-bubble.chatbot-fullscreen {
        top: 1rem !important;
        left: 1rem !important;
        right: 1rem !important;
        bottom: 1rem !important;
        width: auto !important;
        max-width: none !important;
        height: auto !important;
    }
    #chatbot-bubble.chatbot-fullscreen #chatbot-container {
        height: 100% !important;
        max-height: none !important;
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* HEADER                                                        */
    /* ═══════════════════════════════════════════════════════════ */
    .chatbot-header {
        position: relative;
        background: var(--cb-surface);
        border-bottom: 1px solid var(--cb-border);
    }
    .chatbot-header-content {
        position: relative;
        z-index: 1;
    }
    .chatbot-header-logo {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 42px;
        width: 42px;
        border-radius: 10px;
        background: var(--cb-accent-soft);
        border: 1px solid var(--cb-accent-ring);
        flex-shrink: 0;
        overflow: hidden;
        padding: 5px;
    }
    .chatbot-header-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .chatbot-online-dot {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #10b981;
        border: 2px solid var(--cb-surface);
        box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.3);
        animation: chatbot-online-pulse 2s ease-in-out infinite;
    }
    @keyframes chatbot-online-pulse {
        0%, 100% { box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.3); }
        50%      { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0.1); }
    }

    /* ═══════════════════════════════════════════════════════════ */
    /* INPUT AREA & COOLDOWN BAR                                     */
    /* ═══════════════════════════════════════════════════════════ */
    .chatbot-input-wrapper {
        background: var(--cb-surface);
        border-top: 1px solid var(--cb-border);
        padding: 0.75rem;
        display: flex;
        align-items: flex-end;
        gap: 0.5rem;
        position: relative;
    }
    .chatbot-input-box {
        flex: 1;
        display: flex;
        align-items: flex-end;
        border-radius: 1rem;
        background: var(--cb-bg-chat);
        border: 1.5px solid var(--cb-border);
        padding: 0.5rem 0.75rem;
        transition: all 0.2s ease;
    }
    .chatbot-input-box:focus-within {
        background: var(--cb-surface);
        border-color: var(--cb-accent);
        box-shadow: 0 0 0 3px var(--cb-accent-soft);
    }
    #chatbot-input {
        flex: 1;
        resize: none;
        background: transparent;
        border: none;
        padding: 0.375rem 0;
        font-size: 0.875rem;
        color: var(--cb-text);
        outline: none;
        line-height: 1.4;
        max-height: 100px;
    }
    #chatbot-input::placeholder { color: var(--cb-text-muted); opacity: 0.7; }

    #chatbot-send {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 42px;
        width: 42px;
        flex-shrink: 0;
        border-radius: 12px;
        background: var(--cb-accent);
        color: #ffffff;
        border: none;
        cursor: pointer;
        box-shadow: 0 2px 8px -2px var(--cb-accent-ring);
        transition: all 0.18s ease;
    }
    #chatbot-send:hover {
        background: var(--cb-accent-hover);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px -2px var(--cb-accent-ring);
    }
    #chatbot-send:active { transform: translateY(0) scale(0.96); }
    #chatbot-send:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
    #chatbot-send svg { width: 18px; height: 18px; }

    #chatbot-typing .chatbot-bubble-bot { padding: 0.75rem 1rem; }

    /* ── UI Cooldown Baru ── */
    .chatbot-cooldown-container {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: transparent;
        overflow: hidden;
        border-bottom-left-radius: 1rem;
        border-bottom-right-radius: 1rem;
        display: none;
    }
    .chatbot-cooldown-container.active { display: block; }
    .chatbot-cooldown-bar {
        height: 100%;
        background: #ef4444;
        width: 100%;
        transition: width 1s linear;
    }
    /* State: semua API habis (dead) — bar penuh, warna abu */
    .chatbot-cooldown-container.is-dead .chatbot-cooldown-bar {
        background: #64748b;
        width: 100% !important;
        transition: none;
    }
    /* State: exhausted / groq error — warna kuning */
    .chatbot-cooldown-container.is-warning .chatbot-cooldown-bar {
        background: #f59e0b;
    }
    .chatbot-cooldown-text {
        position: absolute;
        right: 1rem;
        bottom: 0.5rem;
        font-size: 10px;
        font-weight: 600;
        color: #ef4444;
        display: none;
    }
    .chatbot-cooldown-text.active { display: block; }
    .chatbot-cooldown-container.is-dead ~ .chatbot-cooldown-text { color: #64748b; }
    .chatbot-cooldown-container.is-warning ~ .chatbot-cooldown-text { color: #f59e0b; }

    /* ═══════════════════════════════════════════════════════════ */
    /* RESPONSIF HP                                                  */
    /* ═══════════════════════════════════════════════════════════ */
    @media (max-width: 640px) {
        #chatbot-bubble {
            left: 0 !important;
            right: 0 !important;
            top: 0 !important;
            bottom: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 100vh !important;
            height: 100dvh !important;
            z-index: 2147483646 !important;
        }
        #chatbot-container {
            height: 100% !important;
            max-height: none !important;
            border-radius: 0 !important;
            border: none !important;
        }
        #chatbot-drag-handle { cursor: default !important; }
        #chatbot-resize-handle { display: none !important; }
        .chatbot-bubble-bot, .chatbot-bubble-user { max-width: 88%; font-size: 0.8125rem; }
        .chatbot-quick-btn { font-size: 0.7rem; padding: 0.4rem 0.65rem; }

        #chatbot-toggle {
            bottom: 1.25rem !important;
            right: 1.25rem !important;
            z-index: 2147483647 !important;
        }
        #chatbot-teaser {
            right: 1.25rem;
            bottom: 5.2rem;
        }
        .chatbot-teaser-text { font-size: 1rem; }
        .chatbot-teaser-mascot { width: 40px; height: 40px; }
    }
</style>
@endonce