{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- SCRIPT CHATBOT                                               --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@once
<script>
(function () {
    'use strict';
    if (window.__CHATBOT_INIT__) return;
    window.__CHATBOT_INIT__ = true;

    document.addEventListener('DOMContentLoaded', initChatbot);
    if (document.readyState !== 'loading') initChatbot();

    function initChatbot() {
        if (window.__CHATBOT_BOUND__) return;
        window.__CHATBOT_BOUND__ = true;

        const toggle       = document.getElementById('chatbot-toggle');
        const bubble       = document.getElementById('chatbot-bubble');
        const container    = document.getElementById('chatbot-container');
        const handle       = document.getElementById('chatbot-drag-handle');
        const resizeHandle = document.getElementById('chatbot-resize-handle');
        const form         = document.getElementById('chatbot-form');
        const input        = document.getElementById('chatbot-input');
        const sendBtn      = document.getElementById('chatbot-send');
        const messages     = document.getElementById('chatbot-messages');
        const fsBtn        = document.getElementById('chatbot-fullscreen-btn');
        const iconExpand   = document.getElementById('chatbot-icon-expand');
        const iconMinimize = document.getElementById('chatbot-icon-minimize');

        const cooldownContainer = document.getElementById('chatbot-cooldown-container');
        const cooldownBar       = document.getElementById('chatbot-cooldown-bar');
        const cooldownText      = document.getElementById('chatbot-cooldown-text');

        const teaser      = document.getElementById('chatbot-teaser');
        const teaserInner = document.getElementById('chatbot-teaser-inner');
        const teaserText  = document.getElementById('chatbot-teaser-text');
        const teaserClose = document.getElementById('chatbot-teaser-close');

        if (!toggle || !bubble) return;

        const chatUrl     = '{{ route('chatbot.chat') }}';
        const menusUrl    = '{{ route('chatbot.menus') }}';
        const templateUrl = '{{ route('chatbot.template') }}';
        const csrfToken   = document.querySelector('meta[name="csrf-token"]')?.content;
        const LOGO_URL    = '{{ asset('image/logo.png') }}';

        const MIN_W = 320;
        const MIN_H = 400;
        const MAX_W = () => Math.min(900, window.innerWidth - 32);
        const MAX_H = () => window.innerHeight - 32;

        let menusLoaded  = false;
        let isFullscreen = false;

        // State cooldown
        let cooldownUntil = 0;
        let cooldownTimer = null;
        let isProcessing  = false;
        // Kalau true, send tetap disabled sampai halaman di-refresh (semua API dead)
        let isPermanentlyDead = false;

        const CHAT_STORAGE_KEY = 'pojok_bapelit_chatbot_history';
        const CHAT_HISTORY_TTL = 24 * 60 * 60 * 1000;
        const isMobile   = () => window.matchMedia('(max-width: 640px)').matches;

        const BOT_AVATAR_HTML = `<img src="${LOGO_URL}" alt="">`;

        function nowTime() {
            const d = new Date();
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        }

        function saveChatHistory() {
            const history = [...messages.querySelectorAll('[data-chat-message]')].map((element) => ({
                text: element.dataset.chatText || '',
                isUser: element.dataset.chatUser === '1',
                time: element.dataset.chatTime || nowTime(),
            }));

            localStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify({ savedAt: Date.now(), history }));
        }

        function restoreChatHistory() {
            try {
                const saved = JSON.parse(localStorage.getItem(CHAT_STORAGE_KEY) || 'null');
                if (!saved || Date.now() - saved.savedAt > CHAT_HISTORY_TTL || !Array.isArray(saved.history)) {
                    localStorage.removeItem(CHAT_STORAGE_KEY);
                    return;
                }

                saved.history.forEach((message) => addMessage(message.text, message.isUser, message.time, false, true));
                messages.scrollTop = messages.scrollHeight;
            } catch (error) {
                localStorage.removeItem(CHAT_STORAGE_KEY);
                console.warn('[Chatbot] Riwayat tidak dapat dipulihkan:', error);
            }
        }

        function clearInlineStyles() {
            bubble.removeAttribute('style');
            container.removeAttribute('style');
        }

        // ═══════════════════════════════════════════════════════
        // TEASER "TANYA AI YU!" + ANIMASI TOMBOL
        // ═══════════════════════════════════════════════════════
        let teaserDismissed = false;
        let teaserTimer = null;

        const TEASER_COLORS = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#06b6d4'];
        if (teaserText) {
            const fullText = teaserText.textContent.trim();
            teaserText.textContent = '';
            teaserText.setAttribute('aria-label', fullText);
            let colorIdx = 0;
            Array.from(fullText).forEach((ch, i) => {
                const s = document.createElement('span');
                s.textContent = ch === ' ' ? '\u00A0' : ch;
                s.style.animationDelay = (i * 0.08) + 's';
                if (ch !== ' ') {
                    s.style.color = TEASER_COLORS[colorIdx % TEASER_COLORS.length];
                    colorIdx++;
                }
                s.setAttribute('aria-hidden', 'true');
                teaserText.appendChild(s);
            });
        }

        function showTeaser(delay = 1200) {
            clearTimeout(teaserTimer);
            if (!teaser || teaserDismissed) return;
            teaserTimer = setTimeout(() => {
                if (bubble.classList.contains('chatbot-hidden')) {
                    teaser.classList.add('is-visible');
                }
            }, delay);
        }

        function hideTeaser() {
            clearTimeout(teaserTimer);
            if (teaser) teaser.classList.remove('is-visible');
        }

        function popToggleIn() {
            toggle.classList.remove('chatbot-toggle-hidden', 'chatbot-toggle-pop');
            void toggle.offsetWidth;
            toggle.classList.add('chatbot-toggle-pop');
        }

        toggle.addEventListener('animationend', (e) => {
            if (e.animationName === 'chatbot-toggle-pop') {
                toggle.classList.remove('chatbot-toggle-pop');
            }
        });

        bubble.addEventListener('animationend', (e) => {
            if (e.target === bubble && e.animationName === 'chatbot-open') {
                bubble.classList.remove('chatbot-opening');
            }
        });

        if (teaserInner) {
            teaserInner.addEventListener('click', () => window.openChatbot());
        }
        if (teaserClose) {
            teaserClose.addEventListener('click', (e) => {
                e.stopPropagation();
                teaserDismissed = true;
                hideTeaser();
            });
        }

        // ═══════════════════════════════════════════════════════
        // BUKA / TUTUP / FULLSCREEN
        // ═══════════════════════════════════════════════════════
        window.openChatbot = function () {
            bubble.classList.remove('chatbot-hidden', 'chatbot-closing', 'chatbot-opening');
            void bubble.offsetWidth;
            bubble.classList.add('chatbot-opening');

            toggle.classList.remove('chatbot-toggle-pop');
            toggle.classList.add('chatbot-toggle-hidden');
            hideTeaser();

            setTimeout(() => input && input.focus(), 150);
            if (!menusLoaded) {
                loadMenus();
                menusLoaded = true;
            }
            if (isMobile()) document.body.style.overflow = 'hidden';
        };

        window.closeChatbot = function () {
            bubble.classList.remove('chatbot-opening');
            bubble.classList.add('chatbot-closing');
            bubble.classList.remove('chatbot-fullscreen');
            clearInlineStyles();
            isFullscreen = false;
            iconExpand.classList.remove('hidden');
            iconMinimize.classList.add('hidden');
            fsBtn.title = 'Perbesar';
            document.body.style.overflow = '';

            setTimeout(popToggleIn, 180);
            showTeaser(1400);

            setTimeout(() => {
                bubble.classList.remove('chatbot-closing');
                bubble.classList.add('chatbot-hidden');
            }, 220);
        };

        window.toggleChatbotFullscreen = function () {
            isFullscreen = !isFullscreen;

            bubble.classList.toggle('chatbot-fullscreen', isFullscreen);
            iconExpand.classList.toggle('hidden', isFullscreen);
            iconMinimize.classList.toggle('hidden', !isFullscreen);
            fsBtn.title = isFullscreen ? 'Kecilkan' : 'Perbesar';

            clearInlineStyles();
            setTimeout(() => { messages.scrollTop = messages.scrollHeight; }, 100);
        };

        toggle.addEventListener('click', window.openChatbot);

        popToggleIn();
        showTeaser(1600);

        // ═══════════════════════════════════════════════════════
        // DRAG
        // ═══════════════════════════════════════════════════════
        let isDragging = false;
        let dragStartX = 0, dragStartY = 0, dragStartLeft = 0, dragStartTop = 0;

        handle.addEventListener('mousedown', startDrag);
        handle.addEventListener('touchstart', startDrag, { passive: true });

        function startDrag(e) {
            if (isMobile() || isFullscreen) return;
            if (e.target.closest('button')) return;

            isDragging = true;
            const rect = bubble.getBoundingClientRect();
            Object.assign(bubble.style, {
                position: 'fixed',
                top: rect.top + 'px',
                left: rect.left + 'px',
                bottom: 'auto',
                right: 'auto',
                zIndex: '2147483646',
                width: rect.width + 'px',
                maxWidth: 'none',
            });

            const p = e.touches ? e.touches[0] : e;
            dragStartX = p.clientX;
            dragStartY = p.clientY;
            dragStartLeft = rect.left;
            dragStartTop = rect.top;

            document.addEventListener('mousemove', onDrag);
            document.addEventListener('mouseup', stopDrag);
            document.addEventListener('touchmove', onDrag, { passive: false });
            document.addEventListener('touchend', stopDrag);
            document.body.style.userSelect = 'none';
        }

        function onDrag(e) {
            if (!isDragging) return;
            e.preventDefault();
            const p = e.touches ? e.touches[0] : e;
            const newLeft = Math.max(8, Math.min(dragStartLeft + p.clientX - dragStartX, window.innerWidth - bubble.offsetWidth - 8));
            const newTop  = Math.max(8, Math.min(dragStartTop + p.clientY - dragStartY, window.innerHeight - bubble.offsetHeight - 8));
            bubble.style.left = newLeft + 'px';
            bubble.style.top = newTop + 'px';
        }

        function stopDrag() {
            isDragging = false;
            document.removeEventListener('mousemove', onDrag);
            document.removeEventListener('mouseup', stopDrag);
            document.removeEventListener('touchmove', onDrag);
            document.removeEventListener('touchend', stopDrag);
            document.body.style.userSelect = '';
        }

        // ═══════════════════════════════════════════════════════
        // RESIZE
        // ═══════════════════════════════════════════════════════
        let isResizing = false;
        let resizeStartX = 0, resizeStartY = 0, resizeStartW = 0, resizeStartH = 0;

        resizeHandle.addEventListener('mousedown', startResize);
        resizeHandle.addEventListener('touchstart', startResize, { passive: true });

        function startResize(e) {
            if (isMobile() || isFullscreen) return;
            e.preventDefault();
            e.stopPropagation();

            isResizing = true;
            const rect = bubble.getBoundingClientRect();

            Object.assign(bubble.style, {
                position: 'fixed',
                top: rect.top + 'px',
                left: rect.left + 'px',
                bottom: 'auto',
                right: 'auto',
                zIndex: '2147483646',
                width: rect.width + 'px',
                maxWidth: 'none',
            });
            container.style.height = rect.height + 'px';

            const p = e.touches ? e.touches[0] : e;
            resizeStartX = p.clientX;
            resizeStartY = p.clientY;
            resizeStartW = rect.width;
            resizeStartH = rect.height;

            document.addEventListener('mousemove', onResize);
            document.addEventListener('mouseup', stopResize);
            document.addEventListener('touchmove', onResize, { passive: false });
            document.addEventListener('touchend', stopResize);
            document.body.style.userSelect = 'none';
        }

        function onResize(e) {
            if (!isResizing) return;
            e.preventDefault();
            const p = e.touches ? e.touches[0] : e;
            const newW = Math.max(MIN_W, Math.min(resizeStartW + p.clientX - resizeStartX, MAX_W()));
            const newH = Math.max(MIN_H, Math.min(resizeStartH + p.clientY - resizeStartY, MAX_H()));
            bubble.style.width = newW + 'px';
            container.style.height = newH + 'px';
        }

        function stopResize() {
            isResizing = false;
            document.removeEventListener('mousemove', onResize);
            document.removeEventListener('mouseup', stopResize);
            document.removeEventListener('touchmove', onResize);
            document.removeEventListener('touchend', stopResize);
            document.body.style.userSelect = '';
        }

        // ═══════════════════════════════════════════════════════
        // COUNTDOWN VISUAL
        // mode: 'cooldown' (merah) | 'warning' (kuning) | 'dead' (abu, statis)
        // ═══════════════════════════════════════════════════════
        function startVisualCooldown(seconds, mode = 'cooldown') {
            // Bersihkan state sebelumnya
            if (cooldownTimer) clearInterval(cooldownTimer);
            cooldownContainer.classList.remove('is-dead', 'is-warning');

            if (mode === 'dead') {
                // API habis permanen — bar abu statis, tidak countdown
                cooldownUntil = 0;
                cooldownContainer.classList.add('active', 'is-dead');
                cooldownText.classList.add('active');
                cooldownBar.style.transition = 'none';
                cooldownBar.style.width = '100%';
                cooldownText.textContent = 'API habis';
                return;
            }

            cooldownUntil = Date.now() + (seconds * 1000);
            cooldownContainer.classList.add('active');
            cooldownText.classList.add('active');

            if (mode === 'warning') {
                cooldownContainer.classList.add('is-warning');
            }

            // Set full width di awal
            cooldownBar.style.transition = 'none';
            cooldownBar.style.width = '100%';
            cooldownText.textContent = `${seconds} detik`;

            // Delay dikit biar transisi width jalan
            setTimeout(() => {
                cooldownBar.style.transition = `width ${seconds}s linear`;
                cooldownBar.style.width = '0%';
            }, 50);

            cooldownTimer = setInterval(() => {
                const sisa = Math.ceil((cooldownUntil - Date.now()) / 1000);

                if (sisa > 0) {
                    cooldownText.textContent = `${sisa} detik`;
                } else {
                    clearInterval(cooldownTimer);
                    cooldownContainer.classList.remove('active', 'is-dead', 'is-warning');
                    cooldownText.classList.remove('active');
                    cooldownUntil = 0;
                    if (!isPermanentlyDead) {
                        input.placeholder = 'Tanya apa saja...';
                    }
                }
            }, 1000);
        }

        // ═══════════════════════════════════════════════════════
        // INPUT
        // ═══════════════════════════════════════════════════════
        input.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (!input.disabled) form.requestSubmit();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !bubble.classList.contains('chatbot-hidden')) {
                if (isFullscreen) {
                    window.toggleChatbotFullscreen();
                } else {
                    window.closeChatbot();
                }
            }
        });

        // ═══════════════════════════════════════════════════════
        // COPY KE CLIPBOARD
        // ═══════════════════════════════════════════════════════
        async function copyToClipboard(text, btnEl) {
            const originalHTML = btnEl.innerHTML;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                btnEl.classList.add('is-copied');
                btnEl.innerHTML = `
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>`;
                setTimeout(() => {
                    btnEl.classList.remove('is-copied');
                    btnEl.innerHTML = originalHTML;
                }, 1500);
            } catch (err) {
                console.warn('[Chatbot] Gagal copy:', err);
                btnEl.innerHTML = `
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>`;
                setTimeout(() => { btnEl.innerHTML = originalHTML; }, 1500);
            }
        }

        // ═══════════════════════════════════════════════════════
        // TYPEWRITER
        // ═══════════════════════════════════════════════════════
        function typeWriter(element, text, speed = 15, callback) {
            let i = 0;
            element.textContent = '';

            const cursor = document.createElement('span');
            cursor.className = 'chatbot-typewriter-cursor';
            element.appendChild(cursor);

            function type() {
                if (i < text.length) {
                    cursor.insertAdjacentText('beforebegin', text.charAt(i));
                    i++;
                    messages.scrollTop = messages.scrollHeight;
                    setTimeout(type, speed);
                } else {
                    cursor.remove();
                    if (callback) callback();
                }
            }
            type();
        }

        // ═══════════════════════════════════════════════════════
        // RENDER BUBBLE PESAN
        // ═══════════════════════════════════════════════════════
        function addMessage(text, isUser, time = nowTime(), persist = true, isInstant = false, callback = null) {
            const row = document.createElement('div');
            row.className = isUser ? 'chatbot-row-user' : 'chatbot-row-bot';
            row.dataset.chatMessage = '1';
            row.dataset.chatText = text;
            row.dataset.chatUser = isUser ? '1' : '0';
            row.dataset.chatTime = time;

            if (!isUser) {
                const avatar = document.createElement('div');
                avatar.className = 'chatbot-bot-avatar';
                avatar.innerHTML = BOT_AVATAR_HTML;
                row.appendChild(avatar);
            }

            const b = document.createElement('div');
            b.className = isUser ? 'chatbot-bubble-user' : 'chatbot-bubble-bot';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'chatbot-copy-btn';
            copyBtn.title = 'Copy teks';
            copyBtn.setAttribute('aria-label', 'Copy teks');
            copyBtn.innerHTML = `
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                </svg>`;
            copyBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                copyToClipboard(text, copyBtn);
            });
            b.appendChild(copyBtn);

            const textEl = document.createElement('div');
            textEl.className = 'chatbot-text';

            if (!isUser && !isInstant) {
                b.appendChild(textEl);
                typeWriter(textEl, text, 15, callback);
            } else {
                textEl.textContent = text;
                b.appendChild(textEl);
                if (callback) callback();
            }

            const meta = document.createElement('div');
            meta.className = 'chatbot-meta';
            meta.innerHTML = `<span>${time}</span>`;
            if (isUser) {
                meta.innerHTML += `<svg class="chatbot-check" viewBox="0 0 16 15" fill="currentColor"><path d="M15.01 3.316l-.478-.372a.365.365 0 00-.51.063L8.666 9.879a.32.32 0 01-.484.033l-.358-.325a.319.319 0 00-.484.032l-.378.483a.418.418 0 00.036.541l1.32 1.266c.143.14.361.125.484-.033l6.272-8.048a.366.366 0 00-.063-.51zm-4.1 0l-.478-.372a.365.365 0 00-.51.063L4.566 9.879a.32.32 0 01-.484.033l-.423.433a.364.364 0 00.006.514l3.258 3.185c.143.14.361.125.484-.033l6.272-8.048a.365.365 0 00-.063-.51z"/></svg>`;
            }
            b.appendChild(meta);

            row.appendChild(b);
            messages.appendChild(row);
            messages.scrollTop = messages.scrollHeight;
            if (persist) saveChatHistory();
        }

        restoreChatHistory();

        function addTyping() {
            const row = document.createElement('div');
            row.className = 'chatbot-row-bot';
            row.id = 'chatbot-typing';

            const avatar = document.createElement('div');
            avatar.className = 'chatbot-bot-avatar';
            avatar.innerHTML = BOT_AVATAR_HTML;
            row.appendChild(avatar);

            const b = document.createElement('div');
            b.className = 'chatbot-bubble-bot';
            b.innerHTML = `
                <div class="flex items-center gap-1 py-1">
                    <span class="h-2 w-2 animate-bounce rounded-full bg-indigo-400" style="animation-delay:0ms"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-indigo-400" style="animation-delay:150ms"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-indigo-400" style="animation-delay:300ms"></span>
                </div>`;
            row.appendChild(b);
            messages.appendChild(row);
            messages.scrollTop = messages.scrollHeight;
        }

        function removeTyping() {
            document.getElementById('chatbot-typing')?.remove();
        }

        // ═══════════════════════════════════════════════════════
        // MENU CEPAT
        // ═══════════════════════════════════════════════════════
        async function loadMenus() {
            try {
                const res = await fetch(menusUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.menus && data.menus.length) renderQuickMenu(data.menus);
            } catch (err) {
                console.error('[Chatbot] Gagal load menu:', err);
            }
        }

        function renderQuickMenu(menus) {
            if (document.getElementById('chatbot-quick-menu')) return;

            const row = document.createElement('div');
            row.className = 'chatbot-row-bot';
            row.id = 'chatbot-quick-menu';

            const avatar = document.createElement('div');
            avatar.className = 'chatbot-bot-avatar';
            avatar.innerHTML = BOT_AVATAR_HTML;
            row.appendChild(avatar);

            const wrapper = document.createElement('div');
            wrapper.className = 'chatbot-bubble-bot chatbot-quick-wrapper';

            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'chatbot-quick-toggle';
            toggleBtn.innerHTML = `
                <svg class="chatbot-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
                <span>✨ Permintaan Populer</span>
            `;

            const menuBox = document.createElement('div');
            menuBox.className = 'chatbot-quick-list';
            menuBox.style.display = 'flex';
            menuBox.style.flexDirection = 'column';
            menuBox.style.gap = '0.375rem';

            menus.forEach(m => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'chatbot-quick-btn';
                btn.textContent = m.label;
                btn.dataset.id = m.id;
                btn.addEventListener('click', () => handleQuickMenu(m.id, btn));
                menuBox.appendChild(btn);
            });

            toggleBtn.addEventListener('click', () => {
                const isOpen = menuBox.classList.toggle('is-open');
                toggleBtn.classList.toggle('is-open', isOpen);
                setTimeout(() => { messages.scrollTop = messages.scrollHeight; }, 320);
            });

            wrapper.appendChild(toggleBtn);
            wrapper.appendChild(menuBox);
            row.appendChild(wrapper);
            messages.appendChild(row);
            messages.scrollTop = messages.scrollHeight;
        }

        function showMenusAgain(delay = 300) {
            setTimeout(() => {
                if (!document.getElementById('chatbot-quick-menu') && !isPermanentlyDead) {
                    loadMenus();
                }
            }, delay);
        }

        async function handleQuickMenu(id, btnEl) {
            document.querySelectorAll('.chatbot-quick-btn').forEach(b => b.disabled = true);
            addMessage(btnEl.textContent.trim(), true);

            document.getElementById('chatbot-quick-menu')?.remove();
            addTyping();

            try {
                const res = await fetch(templateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ id }),
                });
                const data = await res.json();
                removeTyping();

                // Handle cooldown / dead dari template juga
                if (data.source === 'cooldown' || data.source === 'rate_limited') {
                    let sisaDetik = parseInt(data.retry_after, 10);
                    if (!sisaDetik || isNaN(sisaDetik)) {
                        const match = (data.reply || '').match(/(\d+)\s*detik/i);
                        sisaDetik = match ? parseInt(match[1], 10) : 15;
                    }
                    startVisualCooldown(sisaDetik, 'cooldown');
                } else if (data.source === 'all_keys_dead') {
                    isPermanentlyDead = true;
                    startVisualCooldown(0, 'dead');
                    sendBtn.disabled = true;
                }

                addMessage(res.ok ? (data.reply || 'Maaf, saya tidak mengerti.') : ('⚠️ ' + (data.error || 'Gagal memuat jawaban')), false);
            } catch (err) {
                removeTyping();
                addMessage('⚠️ Koneksi gagal. Coba lagi.', false);
                console.error('[Chatbot]', err);
            } finally {
                showMenusAgain(300);
            }
        }

        // ═══════════════════════════════════════════════════════
        // KIRIM PESAN MANUAL
        // ═══════════════════════════════════════════════════════
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const message = input.value.trim();

            if (!message || isProcessing) return;
            if (isPermanentlyDead) {
                addMessage('AI sedang tidak tersedia. Hubungi admin ya 🙏', false);
                return;
            }

            if (Date.now() < cooldownUntil) {
                const sisa = Math.ceil((cooldownUntil - Date.now()) / 1000);
                addMessage(`Sabar ya, AI-nya masih istirahat. Tunggu ${sisa} detik lagi sebelum kirim.`, false);
                return;
            }

            document.getElementById('chatbot-quick-menu')?.remove();

            addMessage(message, true);
            input.value = '';
            input.style.height = 'auto';

            isProcessing = true;
            sendBtn.disabled = true;
            input.disabled = true;
            addTyping();

            const restoreInput = (placeholder = 'Tanya apa saja...') => {
                isProcessing = false;
                input.disabled = false;
                input.placeholder = placeholder;
                if (!isPermanentlyDead) {
                    sendBtn.disabled = false;
                }
                input.focus();
            };

            try {
                const res = await fetch(chatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ message }),
                });
                const data = await res.json();
                removeTyping();

                const source = data.source || '';

                // ── 1. Semua API key dead ──
                if (source === 'all_keys_dead') {
                    isPermanentlyDead = true;
                    startVisualCooldown(0, 'dead');
                    addMessage(data.reply || 'Semua API key AI sudah habis. Hubungi admin ya 🙏', false, nowTime(), true, false, () => {
                        isProcessing = false;
                        input.disabled = false;
                        input.placeholder = 'AI sedang tidak tersedia...';
                        sendBtn.disabled = true;
                    });
                    return;
                }

                // ── 2. Cooldown sementara (semua key istirahat) ──
                if (source === 'cooldown' || source === 'rate_limited' || res.status === 429) {
                    let sisaDetik = parseInt(data.retry_after, 10);
                    if (!sisaDetik || isNaN(sisaDetik)) {
                        const match = (data.reply || '').match(/(\d+)\s*detik/i);
                        sisaDetik = match ? parseInt(match[1], 10) : 15;
                    }

                    startVisualCooldown(sisaDetik, 'cooldown');

                    addMessage(data.reply || 'AI lagi antre. Coba lagi bentar ya 🙏', false, nowTime(), true, false, () => {
                        restoreInput('Bisa ngetik, tapi tunggu cooldown buat kirim...');
                    });
                    return;
                }

                // ── 3. Exhausted / error sementara ──
                if (source === 'exhausted' || source === 'groq_unavailable') {
                    startVisualCooldown(0, 'warning');
                    addMessage(data.reply || 'AI lagi sibuk. Coba lagi sebentar ya 🙏', false, nowTime(), true, false, () => {
                        restoreInput('Coba lagi sebentar...');
                    });
                    return;
                }

                // ── 4. Sukses / error biasa ──
                const reply = res.ok
                    ? (data.reply || 'Maaf, saya tidak mengerti.')
                    : ('⚠️ ' + (data.error || 'Gagal menghubungi AI'));

                addMessage(reply, false, nowTime(), true, false, () => {
                    restoreInput('Tanya apa saja...');
                });

            } catch (err) {
                removeTyping();
                addMessage('⚠️ Koneksi gagal. Coba lagi.', false, nowTime(), true, false, () => {
                    restoreInput('Tanya apa saja...');
                });
                console.error('[Chatbot]', err);
            } finally {
                showMenusAgain(400);
            }
        });
    }
})();
</script>
@endonce