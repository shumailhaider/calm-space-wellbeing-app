/**
 * activity.js - "Add to my plan" on a single activity page.
 * Sends the activity and chosen date to the diary API with fetch(),
 * then shows the result in place without reloading the page.
 */
'use strict';

(() => {
    const form = document.getElementById('add-to-plan');
    if (!form) return;   // guests see a login link instead of the form

    const message = document.getElementById('add-to-plan-message');
    const button = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        message.className = 'form-message';
        message.textContent = 'Adding…';

        try {
            await Api.post('api/diary.php', {
                activity_id: form.dataset.activityId,
                planned_date: form.elements.planned_date.value,
            });

            // Build the success message with DOM methods, not innerHTML.
            const link = document.createElement('a');
            link.href = `${document.querySelector('meta[name="app-base"]').content}diary.php`;
            link.textContent = 'View my plan';
            message.classList.add('form-message--success');
            message.replaceChildren('Added to your plan. ', link);
        } catch (error) {
            message.classList.add('form-message--error');
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
})();
