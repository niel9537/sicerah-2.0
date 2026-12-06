(() => {
    const form = document.getElementById('renja-editor');
    if (!form) return;
    const payload = document.getElementById('renja-content');
    const content = JSON.parse(payload.value);
    let dirty = false;
    const markDirty = () => {
        dirty = true;
        document.getElementById('renja-save-state').textContent = 'Ada perubahan belum disimpan';
    };
    const element = (tag, text) => {
        const node = document.createElement(tag);
        if (text !== undefined) node.textContent = text;
        return node;
    };
    document.querySelectorAll('[data-section]').forEach(button => button.addEventListener('click', () => {
        document.querySelectorAll('[data-panel]').forEach(panel => { panel.hidden = panel.dataset.panel !== button.dataset.section; });
        document.querySelectorAll('[data-section]').forEach(item => item.setAttribute('aria-current', String(item === button)));
        form.querySelector(`[data-panel="${button.dataset.section}"]`).querySelectorAll('[data-tables]').forEach(renderTables);
    }));
    document.querySelector('[data-section]').setAttribute('aria-current', 'true');
    document.querySelectorAll('[data-front]').forEach(input => {
        input.value = content[input.dataset.front] || '';
        input.addEventListener('input', () => { content[input.dataset.front] = input.value; markDirty(); });
    });
    document.querySelectorAll('[data-narrative]').forEach(input => {
        const section = content.sections[input.dataset.narrative];
        input.value = section.text || '';
        input.addEventListener('input', () => { section.text = input.value; markDirty(); });
    });
    const rendered = new WeakSet();
    const renderTables = container => {
        if (rendered.has(container)) return;
        rendered.add(container);
        const tables = content.sections[container.dataset.tables].tables;
        tables.forEach(table => {
            const wrapper = element('div'); wrapper.className = 'renja-table-wrap';
            wrapper.append(element('h4', table.title));
            const grid = element('table'); const head = element('thead'); const headings = element('tr');
            table.headers.forEach(header => { const th = element('th', header); th.scope = 'col'; headings.append(th); });
            headings.append(element('th', 'Baris')); head.append(headings); grid.append(head);
            const body = element('tbody'); grid.append(body);
            const renderRows = () => {
                body.replaceChildren();
                table.rows.forEach((row, index) => {
                    const tr = element('tr');
                    table.headers.forEach((header, column) => {
                        const td = element('td', row[column] || ''); td.contentEditable = 'plaintext-only';
                        td.setAttribute('role', 'textbox'); td.setAttribute('aria-label', `${header}, baris ${index + 1}`);
                        td.addEventListener('input', () => { row[column] = td.textContent; markDirty(); });
                        tr.append(td);
                    });
                    const action = element('td'); const remove = element('button', 'Hapus'); remove.type = 'button';
                    remove.addEventListener('click', () => { table.rows.splice(index, 1); renderRows(); markDirty(); });
                    action.append(remove); tr.append(action); body.append(tr);
                });
            };
            renderRows(); wrapper.append(grid);
            const add = element('button', '+ Tambah baris'); add.type = 'button';
            add.addEventListener('click', () => { table.rows.push(table.headers.map(() => '')); renderRows(); markDirty(); });
            wrapper.append(add); container.append(wrapper);
        });
    };
    form.querySelector('[name=title]').addEventListener('input', markDirty);
    form.querySelector('[name=status]').addEventListener('change', markDirty);
    form.addEventListener('submit', () => { payload.value = JSON.stringify(content); dirty = false; });
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    form.querySelectorAll('[data-export]').forEach(link => link.addEventListener('click', event => {
        if (dirty) { event.preventDefault(); alert('Simpan perubahan sebelum mengunduh dokumen.'); }
    }));
})();
