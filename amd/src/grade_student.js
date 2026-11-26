/**
 * Live weighted grade average (CR) calculator for individual student transcript entry.
 *
 * @module     mod_piquetcert/grade_student
 * @copyright  2026 Carlos Antonio de Oliveira Piquet
 * @license    Proprietary / All Rights Reserved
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
            crDisplay.textContent = 'Pendente de notas/C.H';
        }
    };

    inputs.forEach((input) => {
        input.addEventListener('input', recalculate);
    });
};
