(() => {
    const trigger = document.querySelector('[data-sc-mascot]');
    const dialog = document.getElementById('sc-faq');
    if (!trigger || !dialog) return;
    let previousOverflow = '';
    const greeting = trigger.querySelector('[data-sc-greeting]');
    const form = dialog.querySelector('[data-sc-chat]');
    const messages = dialog.querySelector('.sc-chat-messages');
    const status = dialog.querySelector('.sc-chat-status');
    const input = form.querySelector('input');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let audioContext;
    let lastHoverSound = 0;
    let idleIndex = 0;
    const prompts = ['Tanya indikator yuk!', 'Cari target atau realisasi?', 'IKD, IKU, IKK, atau makro?'];

    // Bunyi kecil sintetis agar tidak perlu memuat aset audio tambahan.
    function playMascotSound(kind = 'click') {
        if (reducedMotion.matches) return;
        try {
            audioContext ||= new (window.AudioContext || window.webkitAudioContext)();
            if (audioContext.state === 'suspended') audioContext.resume();
            const now = audioContext.currentTime;
            const notes = kind === 'hover' ? [659.25] : [523.25, 783.99];
            notes.forEach((frequency, index) => {
                const oscillator = audioContext.createOscillator();
                const gain = audioContext.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(frequency, now + index * 0.055);
                gain.gain.setValueAtTime(0.0001, now + index * 0.055);
                gain.gain.exponentialRampToValueAtTime(kind === 'hover' ? 0.035 : 0.055, now + index * 0.055 + 0.012);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + index * 0.055 + 0.16);
                oscillator.connect(gain).connect(audioContext.destination);
                oscillator.start(now + index * 0.055);
                oscillator.stop(now + index * 0.055 + 0.18);
            });
        } catch (_) {
            // Audio is an enhancement; the mascot remains fully usable if blocked.
        }
    }

    trigger.addEventListener('pointerenter', event => {
        if (event.pointerType === 'touch') return;
        const now = Date.now();
        if (now - lastHoverSound < 900) return;
        lastHoverSound = now;
        playMascotSound('hover');
    });
    setInterval(() => {
        if (document.hidden || dialog.open || trigger.matches(':hover, :focus')) return;
        greeting.textContent = prompts[++idleIndex % prompts.length];
        trigger.classList.add('is-inviting');
        setTimeout(() => trigger.classList.remove('is-inviting'), 3600);
    }, 16000);
    trigger.addEventListener('pointermove', event => {
        if (reducedMotion.matches || event.pointerType === 'touch') return;
        const box = trigger.getBoundingClientRect();
        trigger.style.setProperty('--sc-lean', `${((event.clientX - box.left) / box.width - .5) * 10}deg`);
        greeting.textContent = 'Halo! Mau cek indikator apa?';
    });
    trigger.addEventListener('pointerleave', () => trigger.style.setProperty('--sc-lean', '0deg'));
    trigger.addEventListener('click', () => {
        if (dialog.open) return;
        playMascotSound('click');
        previousOverflow = document.body.style.overflow;
        trigger.classList.remove('is-inviting');
        trigger.classList.add('is-clicked');
        setTimeout(() => trigger.classList.remove('is-clicked'), 700);
        if (!reducedMotion.matches) {
            const image = dialog.querySelector('.sc-faq-header');
            image.animate([{ transform: 'translateY(8px)', opacity: .4 }, { transform: 'translateY(0)', opacity: 1 }], { duration: 300 });
        }
        dialog.showModal();
        document.body.style.overflow = 'hidden';
        dialog.querySelector('[data-sc-faq-close]').focus();
    });
    dialog.querySelector('[data-sc-faq-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.body.style.overflow = previousOverflow;
        trigger.focus({ preventScroll: true });
        greeting.textContent = 'Siap bantu cek data lagi!';
        trigger.classList.add('is-inviting');
        setTimeout(() => trigger.classList.remove('is-inviting'), 3000);
    });
    function appendMessage(text, kind) {
        const item = document.createElement('div');
        item.className = `sc-chat-message sc-chat-${kind}`;
        item.textContent = text;
        messages.append(item);
        while (messages.children.length > 12) messages.firstElementChild.remove();
        item.scrollIntoView({ block: 'nearest' });
        return item;
    }
    dialog.querySelectorAll('[data-sc-question]').forEach(button => button.addEventListener('click', () => {
        if (form.querySelector('button').disabled) return;
        input.value = button.dataset.scQuestion;
        form.requestSubmit();
    }));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const text = input.value.trim();
        const send = form.querySelector('button');
        if (!text || send.disabled) return;
        appendMessage(text, 'user');
        input.value = '';
        send.disabled = true;
        messages.setAttribute('aria-busy', 'true');
        dialog.classList.add('is-thinking');
        status.textContent = 'Sedang mencari data indikator…';
        const abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 50000);
        try {
            const response = await fetch(form.action, {
                method: 'POST', signal: abort.signal, credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ message: text }),
            });
            if (!response.ok) throw new Error(response.status === 429 ? 'Terlalu banyak pertanyaan. Tunggu satu menit lalu coba lagi.' : response.status === 419 ? 'Sesi berakhir. Refresh halaman lalu coba lagi.' : 'Asisten sedang tidak tersedia. Coba lagi sebentar.');
            const data = await response.json();
            const item = appendMessage(data.answer, 'assistant');
            (data.sources || []).forEach(source => {
                const url = new URL(source.url, location.href);
                if (url.origin !== location.origin) return;
                const link = document.createElement('a');
                link.href = url.href; link.textContent = `Lihat data: ${source.label}`;
                item.append(link);
            });
            status.textContent = 'Selesai. Kamu bisa menanyakan indikator lain.';
        } catch (error) {
            appendMessage(error.name === 'AbortError' ? 'Pencarian terlalu lama. Silakan coba lagi.' : error.message, 'assistant');
            input.value = text;
            status.textContent = 'Pertanyaan belum berhasil diproses.';
        } finally {
            clearTimeout(timeout);
            send.disabled = false;
            messages.setAttribute('aria-busy', 'false');
            dialog.classList.remove('is-thinking');
        }
    });
})();
