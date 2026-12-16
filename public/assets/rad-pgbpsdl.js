(() => {
    const root = document.querySelector('[data-rad-page]');
    if (!root) return;
    const base = root.dataset.base.replace(/\/$/, '');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const editor = document.getElementById('rad-editor');
    const form = document.getElementById('rad-editor-form');
    const save = editor.querySelector('[data-save]');
    const importDialog = document.getElementById('rad-import');
    const importForm = document.getElementById('rad-import-form');
    const commit = importDialog.querySelector('[data-commit]');
    let currentId = null;
    let loadController = null;
    let importToken = null;

    async function request(url, method = 'GET', body = null, signal = undefined) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        if (body && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }
        const response = await fetch(url, { method, headers, body, signal, credentials: 'same-origin' });
        if (!response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Sesi login mungkin berakhir. Muat ulang halaman dan masuk kembali.');
        }
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : result.message || 'Data belum berhasil disimpan.');
        }
        return result;
    }

    function errors(element, message = '') {
        element.textContent = message;
        element.hidden = !message;
        if (message) element.scrollIntoView({ block: 'nearest' });
    }

    function resetEditor(id) {
        loadController?.abort();
        currentId = id;
        form.reset();
        form.querySelector('[data-evidence-current]').replaceChildren();
        form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
        form.querySelectorAll('fieldset').forEach(fieldset => { fieldset.disabled = Boolean(id); });
        errors(editor.querySelector('[data-form-errors]'));
        form.elements.revision.disabled = !id;
        const code = form.elements.id_master;
        if (code) {
            code.disabled = Boolean(id);
            code.required = !id;
        }
        editor.querySelector('#rad-editor-title').textContent = id ? 'Pengisian indikator RAD' : 'Tambah indikator RAD';
        editor.querySelector('[data-rad-code]').textContent = 'RAD PGBPSDL';
        editor.querySelectorAll('[data-reference]').forEach(element => { element.textContent = ''; });
        editor.querySelector('[data-loading]').hidden = !id;
        save.disabled = Boolean(id);
        editor.showModal();
    }

    root.querySelector('[data-rad-create]')?.addEventListener('click', () => resetEditor(null));
    root.querySelectorAll('[data-rad-edit]').forEach(button => button.addEventListener('click', async () => {
        resetEditor(button.dataset.radEdit);
        loadController = new AbortController();
        const controller = loadController;
        try {
            const record = await request(`${base}/${currentId}`, 'GET', null, controller.signal);
            if (controller.signal.aborted) return;
            for (const [name, value] of Object.entries(record)) {
                const field = form.elements.namedItem(name);
                if (field instanceof HTMLSelectElement && value && !Array.from(field.options).some(option => option.value === String(value))) {
                    field.add(new Option(value, value));
                }
                if (field) field.value = value ?? '';
            }
            editor.querySelectorAll('[data-reference]').forEach(element => {
                element.textContent = record[element.dataset.reference] || 'Belum dicantumkan.';
            });
            const evidenceList = form.querySelector('[data-evidence-current]');
            evidenceList.replaceChildren();
            for (const file of record.evidence || []) {
                const link = document.createElement('a');
                link.href = `${base}/${record.id}/bukti/${file.id}`;
                link.textContent = file.original_name;
                link.className = 'rad-evidence-link';
                evidenceList.append(link);
            }
            editor.querySelector('[data-rad-code]').textContent = `${record.id_master} · ${record.opd_instansi}`;
            form.querySelectorAll('fieldset').forEach(fieldset => { fieldset.disabled = false; });
            save.disabled = false;
        } catch (error) {
            if (error.name !== 'AbortError') errors(editor.querySelector('[data-form-errors]'), error.message);
        } finally {
            editor.querySelector('[data-loading]').hidden = true;
        }
    }));
    editor.addEventListener('close', () => loadController?.abort());
    root.querySelectorAll('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
    form.querySelectorAll('[data-required-number]').forEach(field => field.addEventListener('input', () => {
        if (field.value.trim() !== '') field.removeAttribute('aria-invalid');
    }));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (save.disabled) return;
        const missing = Array.from(form.querySelectorAll('[data-required-number]')).filter(field => field.value.trim() === '');
        if (missing.length) {
            missing.forEach(field => field.setAttribute('aria-invalid', 'true'));
            errors(editor.querySelector('[data-form-errors]'), `Data belum dapat disimpan. ${missing.length} kolom angka wajib diisi. Isi 0 jika data belum tersedia.\n${missing.map(field => field.dataset.requiredNumber).join(', ')}`);
            return;
        }
        if (!form.reportValidity()) return;
        save.disabled = true;
        errors(editor.querySelector('[data-form-errors]'));
        try {
            const evidence = form.querySelector('[data-evidence-file]').files[0];
            const input = Object.fromEntries(new FormData(form));
            delete input.bukti_file;
            const result = await request(currentId ? `${base}/${currentId}` : base, currentId ? 'PUT' : 'POST', input);
            if (evidence) {
                const body = new FormData();
                body.append('file', evidence);
                try {
                    await request(`${base}/${currentId || result.id}/bukti`, 'POST', body);
                } catch (error) {
                    errors(editor.querySelector('[data-form-errors]'), `Data angka sudah disimpan. Bukti belum terunggah: ${error.message}`);
                    save.disabled = false;
                    return;
                }
            }
            window.location.reload();
        } catch (error) {
            errors(editor.querySelector('[data-form-errors]'), error.message);
            save.disabled = false;
        }
    });

    function resetImport() {
        importToken = null;
        commit.disabled = true;
        importDialog.querySelector('[data-import-preview]').hidden = true;
        errors(importDialog.querySelector('[data-import-errors]'));
    }
    root.querySelector('[data-rad-import]').addEventListener('click', () => {
        resetImport();
        importForm.reset();
        importDialog.showModal();
    });
    importForm.elements.file.addEventListener('change', resetImport);
    importForm.addEventListener('submit', async event => {
        event.preventDefault();
        const button = importDialog.querySelector('[data-preview-button]');
        if (!importForm.reportValidity() || button.disabled) return;
        resetImport();
        button.disabled = true;
        button.textContent = 'Memeriksa berkas…';
        try {
            const preview = await request(root.dataset.preview, 'POST', new FormData(importForm));
            importToken = preview.token;
            importDialog.querySelector('[data-import-summary]').textContent = `${preview.created} indikator baru, ${preview.updated} diperbarui, ${preview.unchanged} tanpa perubahan.`;
            importDialog.querySelector('[data-version-warning]').hidden = !preview.without_version;
            const rows = importDialog.querySelector('[data-preview-rows]');
            rows.replaceChildren();
            for (const row of preview.rows) {
                const detail = document.createElement('details');
                detail.className = 'rad-preview-row';
                const summary = document.createElement('summary');
                summary.textContent = `${row.code} · ${row.title}`;
                detail.append(summary);
                const list = document.createElement('ul');
                for (const change of row.changes) {
                    const item = document.createElement('li');
                    item.textContent = `${change.field} — ${change.before} → ${change.after}`;
                    list.append(item);
                }
                detail.append(list);
                rows.append(detail);
            }
            importDialog.querySelector('[data-import-preview]').hidden = false;
            commit.disabled = preview.created + preview.updated === 0;
        } catch (error) {
            errors(importDialog.querySelector('[data-import-errors]'), error.message);
        } finally {
            button.disabled = false;
            button.textContent = 'Periksa berkas';
        }
    });
    commit.addEventListener('click', async () => {
        if (!importToken || commit.disabled) return;
        commit.disabled = true;
        try {
            await request(root.dataset.commit, 'POST', { token: importToken });
            window.location.reload();
        } catch (error) {
            errors(importDialog.querySelector('[data-import-errors]'), error.message);
            commit.disabled = false;
        }
    });

    const confirmation = document.getElementById('rad-delete');
    let deletion = null;
    root.querySelectorAll('[data-rad-delete]').forEach(button => button.addEventListener('click', () => {
        deletion = { id: button.dataset.radDelete, revision: Number(button.dataset.revision) };
        confirmation.querySelector('[data-delete-message]').textContent = `Hapus indikator ${button.dataset.code} beserta data capaiannya?`;
        confirmation.querySelector('[data-confirm-delete]').disabled = false;
        errors(confirmation.querySelector('[data-delete-errors]'));
        confirmation.showModal();
    }));
    confirmation?.querySelector('[data-confirm-delete]').addEventListener('click', async event => {
        event.currentTarget.disabled = true;
        try {
            await request(`${base}/${deletion.id}`, 'DELETE', { revision: deletion.revision });
            window.location.reload();
        } catch (error) {
            errors(confirmation.querySelector('[data-delete-errors]'), error.message);
            confirmation.querySelector('[data-confirm-delete]').disabled = false;
        }
    });
})();
