/**
 * admin.js - behaviour for the admin pages.
 *
 * 1. Activities table: publish/hide toggle and delete, sent with fetch()
 *    to api/admin/activities.php; the table row is updated in place.
 * 2. Any form with a data-confirm attribute asks before submitting
 *    (used for deleting categories).
 */
'use strict';

(() => {
    const status = document.getElementById('admin-status');

    function announce(message, isError = false) {
        if (!status) return;
        status.textContent = message;
        status.classList.toggle('alert--error', isError);
        status.hidden = false;
    }

    // --- 1. Activities table ---------------------------------------------------
    const table = document.getElementById('activities-table');

    if (table) {
        const API = 'api/admin/activities.php';

        // Publish / hide: the checkbox changes first, and is put back if the
        // server refuses ("optimistic update").
        table.addEventListener('change', async (event) => {
            const checkbox = event.target.closest('.publish-toggle');
            if (!checkbox) return;

            const row = checkbox.closest('tr');
            const label = row.querySelector('.switch-label');
            const published = checkbox.checked;
            checkbox.disabled = true;

            try {
                await Api.patch(`${API}?id=${row.dataset.id}`, { is_published: published });
                label.textContent = published ? 'Published' : 'Hidden';
                announce(`"${row.dataset.title}" is now ${published ? 'visible to users' : 'hidden from users'}.`);
            } catch (error) {
                checkbox.checked = !published;   // undo the change on screen
                announce(error.message, true);
            } finally {
                checkbox.disabled = false;
            }
        });

        table.addEventListener('click', async (event) => {
            const button = event.target.closest('.delete-activity');
            if (!button) return;

            const row = button.closest('tr');
            const plans = Number(row.dataset.planCount);
            const warning = plans > 0
                ? `\n\nIt is in ${plans} user plan${plans === 1 ? '' : 's'}. Those entries will stay, without the activity. Hiding it may be better.`
                : '';
            if (!window.confirm(`Delete "${row.dataset.title}" permanently?${warning}`)) {
                return;
            }

            button.disabled = true;
            try {
                await Api.delete(`${API}?id=${row.dataset.id}`);
                const title = row.dataset.title;
                row.remove();
                announce(`Deleted "${title}".`);
                status.focus();
            } catch (error) {
                button.disabled = false;
                announce(error.message, true);
            }
        });
    }

    // --- 2. Confirm before destructive form submits ------------------------------
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
})();
