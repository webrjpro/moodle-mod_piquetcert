/**
 * Certification dashboard filters and verification link helper.
 *
 * Certification filters operate on the current server-paginated page only.
 *
 * @module     mod_piquetcert/dashboard
 * @copyright  2026 Carlos Antonio de Oliveira Piquet
 * @license    Proprietary / All Rights Reserved
 */

/**
 * Normalise search text by stripping diacritics and lowercasing.
 *
 * @param {string} text Raw text to normalise.
 * @returns {string} Normalised search token.
 */
const normalise = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();

/**
 * Initialise certification dashboard controls.
 */
export const init = () => {
    const root = document.getElementById('pc-dashboard');
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = 'true';

    const copy = root.querySelector('[data-pc-copy]');
    if (copy) {
        copy.addEventListener('click', () => {
            const input = root.querySelector('#pc-verification');
            const feedback = root.querySelector('[data-pc-feedback]');
            if (!input || !feedback) {
                return;
            }
            input.focus();
            input.select();
            if (!navigator.clipboard) {
                feedback.textContent = 'Link selecionado. Use Ctrl+C ou a opção Copiar do dispositivo.';
                return;
            }
            navigator.clipboard.writeText(input.value).then(() => {
                feedback.textContent = 'Link de validação copiado.';
                return undefined;
            }).catch(() => {
                feedback.textContent = 'Use Ctrl+C ou a opção Copiar do dispositivo para copiar o link selecionado.';
            });
        });
    }

    const form = root.querySelector('[data-pc-management]');
    if (!form) {
        return;
    }

    const rows = Array.from(form.querySelectorAll('[data-pc-row]'));
    const search = form.querySelector('[data-pc-search]');
    const filter = form.querySelector('[data-pc-filter]');
    const count = form.querySelector('[data-pc-count]');
    const submit = form.querySelector('[data-pc-submit]');
    const empty = form.querySelector('[data-pc-empty]');
    const selectBtn = form.querySelector('[data-pc-select]');
    const clearBtn = form.querySelector('[data-pc-clear]');
    const checkboxes = Array.from(form.querySelectorAll('input[name="selected_users[]"]'));

    const update = () => {
        const selected = checkboxes.filter((cb) => cb.checked && !cb.disabled).length;
        const visible = rows.filter((row) => !row.hidden).length;
        if (count) {
            count.textContent = `${selected} selecionado(s) · ${visible} aluno(s) visível(is)`;
        }
        if (submit) {
            submit.disabled = selected === 0 || selected > 100;
        }
    };

    const apply = () => {
        const query = search ? normalise(search.value) : '';
        const filterVal = filter ? filter.value : 'all';
        rows.forEach((row) => {
            const nameEl = row.querySelector('[data-pc-name]');
            const emailEl = row.querySelector('[data-pc-email]');
            const text = `${nameEl ? nameEl.textContent : ''} ${emailEl ? emailEl.textContent : ''}`;
            row.hidden = !normalise(text).includes(query) || (filterVal !== 'all' && row.dataset.state !== filterVal);
            // A hidden selection must never silently enter the next export.
            if (row.hidden) {
                const cb = row.querySelector('input[type="checkbox"]');
                if (cb) {
                    cb.checked = false;
                }
            }
        });
        if (empty) {
            empty.hidden = rows.length === 0 || rows.some((row) => !row.hidden);
        }
        update();
    };

    if (search) {
        search.addEventListener('input', apply);
    }
    if (filter) {
        filter.addEventListener('change', apply);
    }
    form.addEventListener('change', update);

    if (selectBtn) {
        selectBtn.addEventListener('click', () => {
            rows.forEach((row) => {
                const cb = row.querySelector('input[type="checkbox"]');
                if (cb) {
                    cb.checked = !row.hidden && !cb.disabled;
                }
            });
            update();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            checkboxes.forEach((cb) => {
                cb.checked = false;
            });
            update();
        });
    }

    form.addEventListener('submit', (event) => {
        if (event.submitter && event.submitter.name === 'single_user') {
            return;
        }
        const selected = checkboxes.filter((cb) => cb.checked && !cb.disabled).length;
        if (selected < 1 || selected > 100) {
            event.preventDefault();
            if (count) {
                count.textContent = 'Selecione entre 1 e 100 alunos aptos.';
            }
        }
    });

    apply();
};
