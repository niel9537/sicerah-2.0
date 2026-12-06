(() => {
    document.querySelectorAll('[data-color-editor]').forEach(editor => {
        const form = editor.closest('form');
        const hidden = editor.querySelector('[name=colors_text]');
        const limits = form.querySelector('[name=breaks_text]');
        const stops = editor.querySelector('.wg-color-stops');
        const preview = editor.querySelector('.wg-color-preview');
        let colors = hidden.value.split(',').map(value => value.trim());
        const palettes = { green: ['#edf8e9','#006d2c'], blue: ['#deebf7','#08519c'], warm: ['#fff7bc','#bd0026'], traffic: ['#22c55e','#f59e0b','#ef4444'] };
        const mix = (a,b,t) => '#' + [1,3,5].map(i => Math.round(parseInt(a.slice(i,i+2),16)*(1-t)+parseInt(b.slice(i,i+2),16)*t).toString(16).padStart(2,'0')).join('');
        const sync = () => { hidden.value = colors.join(','); preview.style.background = `linear-gradient(90deg,${colors.join(',')})`; };
        const render = () => {
            const boundaries = limits.value.split(',').map(value => value.trim()).filter(Boolean);
            const count = Math.min(9, Math.max(2, boundaries.length + 1));
            colors = Array.from({length:count}, (_,i) => /^#[0-9a-f]{6}$/i.test(colors[i] || '') ? colors[i] : mix('#deebf7','#08519c',i/(count-1)));
            stops.replaceChildren();
            colors.forEach((color,index) => {
                const label = document.createElement('label');
                const input = document.createElement('input'); input.type='color'; input.value=color;
                const text = document.createElement('span');
                text.textContent = index===0 ? `≤ ${boundaries[0] || 'batas pertama'}` : index===count-1 ? `> ${boundaries[index-1] || 'batas terakhir'}` : `> ${boundaries[index-1]} – ${boundaries[index]}`;
                input.setAttribute('aria-label',`Warna kelas ${index+1}`);
                input.addEventListener('input',()=>{ colors[index]=input.value; sync(); });
                label.append(input,text); stops.append(label);
            });
            sync();
        };
        editor.querySelectorAll('[data-palette]').forEach(button=>button.addEventListener('click',()=>{
            const palette=palettes[button.dataset.palette];
            colors=colors.map((_,i)=>{const p=i/(colors.length-1)*(palette.length-1);const j=Math.min(palette.length-2,Math.floor(p));return mix(palette[j],palette[j+1],p-j);});
            render();
        }));
        limits.addEventListener('input',render); render();
    });
})();
