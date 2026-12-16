const RATE_STORAGE_KEY = 'mindlink-tts-rate';
const RATES = [1, 1.25, 1.5, 0.75];
const SKIP_SELECTOR = 'script, style, noscript, svg, template, iframe, canvas, [hidden], [aria-hidden="true"], [data-tts-ignore]';
const BLOCK_TAGS = new Set([
    'ADDRESS', 'ARTICLE', 'ASIDE', 'BLOCKQUOTE', 'DD', 'DIV', 'DL', 'DT',
    'FIGCAPTION', 'FIGURE', 'FOOTER', 'FORM', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6',
    'HEADER', 'HR', 'LI', 'MAIN', 'NAV', 'OL', 'P', 'PRE', 'SECTION', 'TABLE',
    'TD', 'TH', 'TR', 'UL', 'LABEL', 'LEGEND', 'OPTION',
]);

function getStoredRate() {
    try {
        const parsed = parseFloat(window.localStorage.getItem(RATE_STORAGE_KEY));
        return RATES.includes(parsed) ? parsed : 1;
    } catch {
        return 1;
    }
}

function saveRate(rate) {
    try {
        window.localStorage.setItem(RATE_STORAGE_KEY, String(rate));
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
}

function formatRate(rate) {
    return `${rate}x`;
}

function splitIntoChunks(text, maxLength = 200) {
    const cleaned = text.replace(/\s+/g, ' ').trim();
    if (!cleaned) {
        return [];
    }

    const sentences = cleaned.match(/[^.!?]+(?:[.!?]+(?:\s|$)|$)/g) || [cleaned];
    const chunks = [];
    let buffer = '';

    const pushBuffer = () => {
        const trimmed = buffer.trim();
        if (trimmed) {
            chunks.push(trimmed);
        }
        buffer = '';
    };

    for (const rawSentence of sentences) {
        const sentence = rawSentence.trim();
        if (!sentence) {
            continue;
        }

        if (sentence.length > maxLength) {
            pushBuffer();
            const words = sentence.split(' ');
            let part = '';
            for (const word of words) {
                if (part && (part.length + word.length + 1) > maxLength) {
                    chunks.push(part);
                    part = word;
                } else {
                    part = part ? `${part} ${word}` : word;
                }
            }
            if (part) {
                chunks.push(part);
            }
            continue;
        }

        if (buffer && (buffer.length + sentence.length + 1) > maxLength) {
            pushBuffer();
        }
        buffer = buffer ? `${buffer} ${sentence}` : sentence;
    }

    pushBuffer();
    return chunks;
}

function extractReadableText() {
    const root = document.querySelector('main') || document.querySelector('article') || document.body;
    if (!root) {
        return '';
    }

    const visibilityCache = new WeakMap();
    const isElementHidden = (el) => {
        let current = el;
        while (current && current !== root.parentElement) {
            if (visibilityCache.has(current)) {
                if (visibilityCache.get(current)) {
                    return true;
                }
                current = current.parentElement;
                continue;
            }

            let hidden = false;
            if (current.matches && current.matches(SKIP_SELECTOR)) {
                hidden = true;
            } else {
                const style = window.getComputedStyle(current);
                if (style.display === 'none' || style.visibility === 'hidden') {
                    hidden = true;
                }
            }

            visibilityCache.set(current, hidden);
            if (hidden) {
                return true;
            }
            current = current.parentElement;
        }
        return false;
    };

    const getBlockContainer = (el) => {
        let current = el;
        while (current && current !== root) {
            if (BLOCK_TAGS.has(current.tagName)) {
                return current;
            }
            current = current.parentElement;
        }
        return root;
    };

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const segments = [];
    let currentBlock = null;
    let currentText = '';

    const flushSegment = () => {
        const normalized = currentText.replace(/\s+/g, ' ').trim();
        if (normalized) {
            segments.push(normalized);
        }
        currentText = '';
    };

    let node;
    while ((node = walker.nextNode())) {
        const parent = node.parentElement;
        if (!parent || isElementHidden(parent)) {
            continue;
        }

        const value = node.nodeValue ? node.nodeValue.replace(/\s+/g, ' ') : '';
        if (!value.trim()) {
            continue;
        }

        const block = getBlockContainer(parent);
        if (block !== currentBlock) {
            flushSegment();
            currentBlock = block;
        }

        currentText += currentText && !currentText.endsWith(' ') && !value.startsWith(' ')
            ? ` ${value}`
            : value;
    }

    flushSegment();

    return segments
        .map((segment) => (/[.!?:;]$/.test(segment) ? segment : `${segment}.`))
        .join(' ');
}

function getSelectedText() {
    const selection = window.getSelection ? window.getSelection() : null;
    return selection ? selection.toString().trim() : '';
}

export function initTTS() {
    const supported = typeof window !== 'undefined'
        && 'speechSynthesis' in window
        && typeof window.SpeechSynthesisUtterance !== 'undefined';

    let state = 'idle'; // 'idle' | 'speaking' | 'paused'
    let rate = getStoredRate();
    let chunks = [];
    let chunkIndex = 0;
    let sessionId = 0;
    let pendingSelection = '';
    let preferredVoice = null;

    const pickVoice = () => {
        if (!supported) {
            return;
        }
        const voices = window.speechSynthesis.getVoices();
        if (!voices || !voices.length) {
            return;
        }

        const docLang = (document.documentElement.lang || 'en').toLowerCase();
        const baseLang = docLang.split('-')[0];

        preferredVoice =
            voices.find((v) => v.lang.toLowerCase() === docLang && v.localService)
            || voices.find((v) => v.lang.toLowerCase().startsWith(baseLang) && v.default)
            || voices.find((v) => v.lang.toLowerCase().startsWith(baseLang) && v.localService)
            || voices.find((v) => v.lang.toLowerCase().startsWith(baseLang))
            || voices[0];
    };

    const syncUI = () => {
        document.querySelectorAll('[data-tts-root]').forEach((root) => {
            root.dataset.ttsState = state;

            const playBtn = root.querySelector('[data-tts-play]');
            const stopBtn = root.querySelector('[data-tts-stop]');
            const rateBtn = root.querySelector('[data-tts-rate]');
            const playLabel = root.querySelector('[data-tts-play-label]');

            if (playBtn) {
                playBtn.disabled = !supported;
                if (!supported) {
                    playBtn.setAttribute('title', 'Text-to-speech is not supported in this browser');
                    playBtn.setAttribute('aria-label', 'Text-to-speech not supported');
                } else if (state === 'speaking') {
                    playBtn.setAttribute('title', 'Pause reading');
                    playBtn.setAttribute('aria-label', 'Pause reading');
                    playBtn.setAttribute('aria-pressed', 'true');
                } else if (state === 'paused') {
                    playBtn.setAttribute('title', 'Resume reading');
                    playBtn.setAttribute('aria-label', 'Resume reading');
                    playBtn.setAttribute('aria-pressed', 'true');
                } else {
                    playBtn.setAttribute('title', 'Read highlighted text or page aloud');
                    playBtn.setAttribute('aria-label', 'Read aloud');
                    playBtn.setAttribute('aria-pressed', 'false');
                }
            }

            if (playLabel) {
                playLabel.textContent = state === 'speaking' ? 'Pause' : (state === 'paused' ? 'Resume' : 'Read');
            }

            if (stopBtn) {
                stopBtn.hidden = state === 'idle';
            }

            if (rateBtn) {
                rateBtn.hidden = state === 'idle';
                rateBtn.textContent = formatRate(rate);
                rateBtn.setAttribute('aria-label', `Speech speed ${formatRate(rate)}. Click to change speed`);
                rateBtn.setAttribute('title', `Speech speed: ${formatRate(rate)}`);
            }
        });
    };

    const stop = () => {
        sessionId += 1;
        chunks = [];
        chunkIndex = 0;
        state = 'idle';
        if (supported) {
            window.speechSynthesis.cancel();
        }
        syncUI();
    };

    const speakNextChunk = (activeSession) => {
        if (!supported || activeSession !== sessionId) {
            return;
        }

        if (chunkIndex >= chunks.length) {
            state = 'idle';
            chunks = [];
            chunkIndex = 0;
            syncUI();
            return;
        }

        const utterance = new window.SpeechSynthesisUtterance(chunks[chunkIndex]);
        utterance.rate = rate;
        utterance.lang = document.documentElement.lang || 'en-US';
        if (preferredVoice) {
            utterance.voice = preferredVoice;
        }

        utterance.onend = () => {
            if (activeSession !== sessionId) {
                return;
            }
            chunkIndex += 1;
            speakNextChunk(activeSession);
        };

        utterance.onerror = (event) => {
            if (activeSession !== sessionId) {
                return;
            }
            if (event && (event.error === 'interrupted' || event.error === 'canceled')) {
                return;
            }
            stop();
        };

        window.speechSynthesis.speak(utterance);
    };

    const speak = (customText) => {
        if (!supported) {
            return false;
        }

        const text = typeof customText === 'string' && customText.trim()
            ? customText.trim()
            : (pendingSelection || getSelectedText() || extractReadableText());

        pendingSelection = '';

        const nextChunks = splitIntoChunks(text);
        if (!nextChunks.length) {
            stop();
            return false;
        }

        sessionId += 1;
        const activeSession = sessionId;
        chunks = nextChunks;
        chunkIndex = 0;
        state = 'speaking';

        window.speechSynthesis.cancel();
        if (!preferredVoice) {
            pickVoice();
        }
        syncUI();
        speakNextChunk(activeSession);
        return true;
    };

    const pause = () => {
        if (!supported || state !== 'speaking') {
            return;
        }
        window.speechSynthesis.pause();
        state = 'paused';
        syncUI();
    };

    const resume = () => {
        if (!supported || state !== 'paused') {
            return;
        }
        state = 'speaking';
        syncUI();

        if (window.speechSynthesis.paused) {
            window.speechSynthesis.resume();
        } else if (chunks.length && chunkIndex < chunks.length) {
            // Fallback if the browser dropped the paused utterance queue.
            sessionId += 1;
            const activeSession = sessionId;
            window.speechSynthesis.cancel();
            speakNextChunk(activeSession);
        }
    };

    const toggle = () => {
        if (state === 'speaking') {
            pause();
        } else if (state === 'paused') {
            resume();
        } else {
            speak();
        }
    };

    const setRate = (nextRate) => {
        const parsed = parseFloat(nextRate);
        if (!Number.isFinite(parsed) || parsed < 0.5 || parsed > 2) {
            return;
        }
        rate = parsed;
        saveRate(rate);

        if (supported && state === 'speaking' && chunks.length && chunkIndex < chunks.length) {
            sessionId += 1;
            const activeSession = sessionId;
            window.speechSynthesis.cancel();
            syncUI();
            speakNextChunk(activeSession);
        } else {
            syncUI();
        }
    };

    const cycleRate = () => {
        const currentIndex = RATES.indexOf(rate);
        const nextRate = RATES[(currentIndex + 1) % RATES.length];
        setRate(nextRate);
    };

    if (supported) {
        pickVoice();
        if (typeof window.speechSynthesis.addEventListener === 'function') {
            window.speechSynthesis.addEventListener('voiceschanged', pickVoice);
        }
    }

    // Preserve text selection before clicking the Read Aloud button moves focus.
    document.addEventListener('mousedown', (event) => {
        if (event.target.closest('[data-tts-play]')) {
            pendingSelection = getSelectedText();
            event.preventDefault();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-tts-play]')) {
            toggle();
            return;
        }
        if (event.target.closest('[data-tts-stop]')) {
            stop();
            return;
        }
        if (event.target.closest('[data-tts-rate]')) {
            cycleRate();
        }
    });

    window.addEventListener('beforeunload', stop);
    window.addEventListener('pagehide', stop);

    document.addEventListener('DOMContentLoaded', syncUI);
    syncUI();

    window.mindlinkTTS = {
        speak,
        pause,
        resume,
        toggle,
        stop,
        setRate,
        cycleRate,
        getState: () => ({ state, rate, supported }),
    };
}
