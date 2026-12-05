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
 * Lumen10 Certificates amd src grade student.
 *
 * @module     mod_piquetcert/grade_student
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise live CR calculation across `.grade-input` fields.
 */
export const init = () => {
    const crDisplay = document.getElementById('cr-display');
    const inputs = Array.from(document.querySelectorAll('.grade-input'));
    if (!crDisplay || inputs.length === 0 || crDisplay.dataset.initialised) {
        return;
    }
    crDisplay.dataset.initialised = 'true';

    const recalculate = () => {
        let weightedSum = 0;
        let totalHours = 0;
        let complete = true;

        inputs.forEach((el) => {
            const ch = parseFloat(el.getAttribute('data-ch')) || 0;
            const valStr = el.value.replace(',', '.').trim();
            const val = parseFloat(valStr);

            if (valStr !== '' && Number.isFinite(Number(valStr)) && val >= 0 && val <= 10 && ch > 0) {
                weightedSum += val * ch;
                totalHours += ch;
            } else {
                complete = false;
            }
        });

        if (complete && totalHours > 0) {
            crDisplay.textContent = (weightedSum / totalHours).toFixed(2).replace('.', ',');
        } else {
            crDisplay.textContent = crDisplay.dataset.pending;
        }
    };

    inputs.forEach((input) => {
        input.addEventListener('input', recalculate);
    });
};
