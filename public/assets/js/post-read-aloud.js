(() => {
    'use strict';
    const init = () => {
        const root = document.querySelector('[data-read-aloud]');
        if (!root || root.dataset.ready) return;
        root.dataset.ready = '1';
        root.hidden = false;
        const play = root.querySelector('[data-read-play]');
        const stop = root.querySelector('[data-read-stop]');
        const rate = root.querySelector('[data-read-rate]');
        const voice = root.querySelector('[data-read-voice]');
        const progress = root.querySelector('[data-read-progress]');
        const status = root.querySelector('[data-read-status]');
        const label = play.querySelector('span');
        const synth = window.speechSynthesis;
        if (!synth || !window.SpeechSynthesisUtterance) {
            play.disabled = true; rate.disabled = true; voice.disabled = true;
            status.textContent = 'Tarayıcınız sesli okumayı desteklemiyor.';
            return;
        }
        const article = root.closest('article');
        const body = article?.querySelector('.editorjs-content');
        const nodes = [...(body?.querySelectorAll('h2,h3,h4,p,li,blockquote,td,th') || [])]
            .filter(n => !n.querySelector('h2,h3,h4,p,li,blockquote,td,th') && !n.closest('[hidden], [aria-hidden="true"]'));
        const title = article?.querySelector('h1');
        if (title) nodes.unshift(title);
        const parts = [];
        for (const node of nodes) {
            const text = node.innerText.trim();
            if (!text) continue;
            const sentences = typeof Intl.Segmenter === 'function'
                ? Array.from(new Intl.Segmenter('tr', {granularity:'sentence'}).segment(text), x => x.segment)
                : text.match(/[^.!?]+[.!?]*|[.!?]+/g) || [text];
            for (const sentence of sentences) {
                let chunk = '';
                for (const word of sentence.trim().split(/\s+/)) {
                    if (chunk && (chunk.length + word.length > 180)) {
                        parts.push({text:chunk,node}); chunk = '';
                    }
                    chunk += (chunk ? ' ' : '') + word;
                }
                if (chunk) parts.push({text:chunk,node});
            }
        }
        if (!parts.length) { root.hidden = true; return; }
        let voices = [], index = 0, state = 'idle', generation = 0, active = null, previousOutline = '', previousOffset = '';
        const loadVoices = () => {
            const selected = voice.value;
            voices = synth.getVoices().filter(v => /^tr(?:[-_]|$)/i.test(v.lang));
            voice.replaceChildren(new Option('Varsayılan ses', ''));
            voices.forEach(v => voice.add(new Option(v.name, v.voiceURI)));
            if (voices.some(v => v.voiceURI === selected)) voice.value = selected;
        };
        loadVoices();
        synth.addEventListener('voiceschanged', loadVoices);
        function clearHighlight() {
            if (active) { active.style.outline = previousOutline; active.style.outlineOffset = previousOffset; active = null; }
        }
        function highlight(node) {
            clearHighlight(); active = node; previousOutline = node.style.outline; previousOffset = node.style.outlineOffset;
            node.style.outline = '2px solid #60a5fa'; node.style.outlineOffset = '3px';
        }
        function reset(message = '') {
            generation++; state = 'idle'; synth.cancel(); clearHighlight(); index = 0;
            label.textContent = 'Sesli dinle'; play.setAttribute('aria-label', label.textContent);
            stop.hidden = true; progress.hidden = true; progress.value = 0; status.textContent = message;
        }
        function speak() {
            if (index >= parts.length) { reset('Okuma tamamlandı.'); return; }
            const token = ++generation;
            const part = parts[index];
            const utterance = new SpeechSynthesisUtterance(part.text);
            utterance.lang = 'tr-TR';
            const selected = voices.find(v => v.voiceURI === voice.value) || voices.find(v => v.default) || voices[0];
            if (selected) utterance.voice = selected;
            utterance.rate = Number(rate.value) || 1;
            highlight(part.node);
            progress.max = parts.length; progress.value = index; progress.hidden = false;
            status.textContent = 'Okunuyor… ' + Math.round(index / parts.length * 100) + '%';
            utterance.onend = () => { if (token === generation && state === 'playing') { index++; speak(); } };
            utterance.onerror = () => { if (token === generation) reset('Sesli okuma başlatılamadı. Türkçe ses ayarlarını kontrol edin.'); };
            synth.speak(utterance);
        }
        play.addEventListener('click', () => {
            if (state === 'playing') {
                generation++; synth.cancel(); state = 'paused'; label.textContent = 'Devam et'; status.textContent = 'Duraklatıldı.';
            } else {
                state = 'playing'; label.textContent = 'Duraklat'; stop.hidden = false; speak();
            }
            play.setAttribute('aria-label', label.textContent);
        });
        stop.addEventListener('click', () => reset());
        [rate, voice].forEach(control => control.addEventListener('change', () => {
            if (state === 'playing') { generation++; synth.cancel(); speak(); }
        }));
        window.addEventListener('pagehide', () => reset());
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true}); else init();
})();
