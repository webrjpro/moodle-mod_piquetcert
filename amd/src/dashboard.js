// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

/**
 * Lumen10 Certificates amd src dashboard.
 *
 * @module     mod_piquetcert/dashboard
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {get_string as getString} from 'core/str';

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
export const init = async() => {
    const [selectedFeedback, copiedFeedback, fallbackFeedback, rangeFeedback, selectionTemplate] = await Promise.all([
        getString('copyfeedbackselected', 'mod_piquetcert'),
        getString('copyfeedbacksuccess', 'mod_piquetcert'),
        getString('copyfeedbackfallback', 'mod_piquetcert'),
        getString('selectbatchrange', 'mod_piquetcert'),
        getString('selectioncount', 'mod_piquetcert', {selected: '__SELECTED__', visible: '__VISIBLE__'}),
    ]);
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
                feedback.textContent = selectedFeedback;
                return;
            }
            navigator.clipboard.writeText(input.value).then(() => {
                feedback.textContent = copiedFeedback;
                return undefined;
            }).catch(() => {
                feedback.textContent = fallbackFeedback;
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
            count.textContent = selectionTemplate.replace('__SELECTED__', selected).replace('__VISIBLE__', visible);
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
                count.textContent = rangeFeedback;
            }
        }
    });

    apply();
};
