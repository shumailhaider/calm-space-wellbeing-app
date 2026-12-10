/**
 * diary.js - the "My plan" page.
 *
 * Loads the user's entries with fetch() and builds the list in the DOM.
 * Adding, ticking off, editing and deleting all call the JSON API and then
 * update the page in place - no page reloads.
 *
 * Security note: text from the server is only ever placed with textContent
 * (never innerHTML), so it can never be run as HTML or script.
 */
'use strict';

(() => {
    const API = 'api/diary.php';

    // --- Page elements -------------------------------------------------------
    const els = {
        addForm:     document.getElementById('add-entry-form'),
        addMessage:  document.getElementById('add-entry-message'),
        upcoming:    document.getElementById('upcoming-list'),
        past:        document.getElementById('past-list'),
        upcomingEmpty: document.getElementById('upcoming-empty'),
        pastEmpty:   document.getElementById('past-empty'),
        summary:     document.getElementById('diary-summary'),
        status:      document.getElementById('diary-status'),
        template:    document.getElementById('entry-template'),
        appBase:     document.querySelector('meta[name="app-base"]').content,
    };

    // --- State: the single source of truth the page is drawn from -------------
    const state = { entries: [], today: '' };

    const STATUS_LABELS = { planned: 'Planned', done: 'Done', skipped: 'Skipped' };

    // --- Small helpers -----------------------------------------------------------

    /** Announce a message to screen readers and show it on screen. */
    function announce(message, isError = false) {
        els.status.textContent = message;
        els.status.classList.toggle('alert--error', isError);
        els.status.hidden = message === '';
    }

    /** "Today", "Tomorrow", "Yesterday" or e.g. "Friday 21 November". */
    function formatDate(iso) {
        const day = 24 * 60 * 60 * 1000;
        const diff = Math.round((Date.parse(iso) - Date.parse(state.today)) / day);
        if (diff === 0) return 'Today';
        if (diff === 1) return 'Tomorrow';
        if (diff === -1) return 'Yesterday';
        return new Date(iso + 'T12:00:00').toLocaleDateString('en-GB', {
            weekday: 'long', day: 'numeric', month: 'long',
        });
    }

    function sortEntries() {
        state.entries.sort((a, b) => a.planned_date.localeCompare(b.planned_date) || a.id - b.id);
    }

    /** Show server validation messages under the matching form fields. */
    function showFieldErrors(form, fields) {
        form.querySelectorAll('.field-error').forEach((el) => el.remove());
        form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));

        for (const [name, message] of Object.entries(fields)) {
            const input = form.elements[name];
            if (!input) continue;
            const error = document.createElement('p');
            error.className = 'field-error';
            error.id = `${input.id}-error`;
            error.textContent = message;
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', error.id);
            input.after(error);
        }
    }

    // --- Rendering -------------------------------------------------------------

    /** Build one <li> from the <template>, filling it with textContent only. */
    function buildEntry(entry) {
        const li = els.template.content.firstElementChild.cloneNode(true);
        li.dataset.id = entry.id;
        li.dataset.status = entry.status;

        // Unique ids for the inline edit form (used to link error messages).
        const editForm = li.querySelector('.entry-edit');
        editForm.elements.planned_date.id = `entry-${entry.id}-date`;
        editForm.elements.notes.id = `entry-${entry.id}-notes`;

        li.querySelector('.entry-date').textContent = formatDate(entry.planned_date);
        li.querySelector('.entry-date').dateTime = entry.planned_date;

        const title = li.querySelector('.entry-title');
        if (entry.activity_id && entry.activity_published) {
            const link = document.createElement('a');
            link.href = `${els.appBase}activity.php?id=${entry.activity_id}`;
            link.textContent = entry.activity_title;
            title.append(link);
        } else {
            title.textContent = entry.activity_title ?? 'My own activity';
        }

        const meta = [entry.category_name, entry.duration_minutes ? `${entry.duration_minutes} min` : null];
        li.querySelector('.entry-meta').textContent = meta.filter(Boolean).join(' · ');

        const pill = li.querySelector('.status-pill');
        pill.textContent = STATUS_LABELS[entry.status];
        pill.dataset.status = entry.status;

        const notes = li.querySelector('.entry-notes');
        notes.textContent = entry.notes ?? '';
        notes.hidden = !entry.notes;

        // Show only the buttons that make sense for this status.
        const isPlanned = entry.status === 'planned';
        li.querySelector('[data-action="done"]').hidden = !isPlanned;
        li.querySelector('[data-action="skipped"]').hidden = !isPlanned;
        li.querySelector('[data-action="planned"]').hidden = isPlanned;

        // Give every button an accessible name that includes the activity.
        const name = entry.activity_title ?? 'my own activity';
        li.querySelectorAll('[data-action]').forEach((button) => {
            button.setAttribute('aria-label', `${button.textContent.trim()}: ${name}, ${formatDate(entry.planned_date)}`);
        });
        return li;
    }

    function render() {
        const upcoming = state.entries.filter((e) => e.planned_date >= state.today);
        const past = state.entries.filter((e) => e.planned_date < state.today).reverse();

        els.upcoming.replaceChildren(...upcoming.map(buildEntry));
        els.past.replaceChildren(...past.map(buildEntry));
        els.upcomingEmpty.hidden = upcoming.length > 0;
        els.pastEmpty.hidden = past.length > 0;

        const done = state.entries.filter((e) => e.status === 'done').length;
        const planned = upcoming.filter((e) => e.status === 'planned').length;
        els.summary.textContent = state.entries.length === 0
            ? 'Your plan is empty. Add your first activity below.'
            : `${planned} coming up · ${done} completed so far`;
    }

    /** After a re-render, put keyboard focus back on the same item. */
    function focusEntry(id, selector) {
        const li = document.querySelector(`.entry[data-id="${id}"]`);
        const target = li?.querySelector(selector) ?? li?.querySelector('.entry-title');
        if (target) {
            target.setAttribute('tabindex', target.matches('button, a') ? '0' : '-1');
            target.focus();
        }
    }

    // --- Actions (each one: call the API, update state, re-render) -----------------

    async function loadEntries() {
        try {
            const data = await Api.get(API);
            state.today = data.today;
            state.entries = data.entries;
            sortEntries();
            render();
            els.upcoming.closest('section').setAttribute('aria-busy', 'false');
        } catch (error) {
            announce(error.message, true);
        }
    }

    async function addEntry(event) {
        event.preventDefault();
        const form = els.addForm;
        const data = {
            activity_id: form.elements.activity_id.value || null,
            planned_date: form.elements.planned_date.value,
            notes: form.elements.notes.value,
        };

        // Quick check in the browser first; the server checks everything again.
        if (!data.activity_id && data.notes.trim() === '') {
            showFieldErrors(form, { notes: 'Choose an activity, or describe your own here.' });
            form.elements.notes.focus();
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const result = await Api.post(API, data);
            state.entries.push(result.entry);
            sortEntries();
            render();
            showFieldErrors(form, {});
            form.elements.notes.value = '';
            form.elements.activity_id.value = '';
            announce(`Added to your plan for ${formatDate(result.entry.planned_date).toLowerCase()}.`);
        } catch (error) {
            showFieldErrors(form, error.fields ?? {});
            announce(error.message, true);
        } finally {
            button.disabled = false;
        }
    }

    async function updateEntry(id, changes, focusSelector) {
        try {
            const result = await Api.patch(`${API}?id=${id}`, changes);
            const index = state.entries.findIndex((e) => e.id === id);
            state.entries[index] = result.entry;
            sortEntries();
            render();
            focusEntry(id, focusSelector);
            return result.entry;
        } catch (error) {
            announce(error.message, true);
            throw error;
        }
    }

    async function deleteEntry(id) {
        const entry = state.entries.find((e) => e.id === id);
        const name = entry.activity_title ?? 'My own activity';
        if (!window.confirm(`Remove "${name}" from your plan?`)) {
            return;
        }
        try {
            await Api.delete(`${API}?id=${id}`);
            state.entries = state.entries.filter((e) => e.id !== id);
            render();
            announce(`Removed "${name}" from your plan.`);
            els.summary.focus();
        } catch (error) {
            announce(error.message, true);
        }
    }

    /** Swap an entry into edit mode: an inline form for date and notes. */
    function startEditing(li) {
        const entry = state.entries.find((e) => e.id === Number(li.dataset.id));
        const form = li.querySelector('.entry-edit');
        form.elements.planned_date.value = entry.planned_date;
        form.elements.notes.value = entry.notes ?? '';
        form.hidden = false;
        li.querySelector('.entry-actions').hidden = true;
        form.elements.planned_date.focus();
    }

    async function saveEdit(form) {
        const li = form.closest('.entry');
        const id = Number(li.dataset.id);
        try {
            const entry = await updateEntry(id, {
                planned_date: form.elements.planned_date.value,
                notes: form.elements.notes.value,
            }, '[data-action="edit"]');
            announce(`Saved changes for ${formatDate(entry.planned_date).toLowerCase()}.`);
        } catch (error) {
            showFieldErrors(form, error.fields ?? {});
        }
    }

    // --- Events: one listener on each list handles all its buttons -------------
    // (event delegation, so entries added later work without extra listeners)

    function onListClick(event) {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const li = button.closest('.entry');
        const id = Number(li.dataset.id);
        const action = button.dataset.action;

        if (action === 'done' || action === 'skipped' || action === 'planned') {
            updateEntry(id, { status: action }, `[data-action="${action === 'planned' ? 'done' : 'planned'}"]`)
                .then((entry) => announce(`Marked as ${STATUS_LABELS[entry.status].toLowerCase()}.`))
                .catch(() => {});
        } else if (action === 'edit') {
            startEditing(li);
        } else if (action === 'cancel') {
            render();
            focusEntry(id, '[data-action="edit"]');
        } else if (action === 'delete') {
            deleteEntry(id);
        }
    }

    function onListSubmit(event) {
        if (event.target.matches('.entry-edit')) {
            event.preventDefault();
            saveEdit(event.target);
        }
    }

    [els.upcoming, els.past].forEach((list) => {
        list.addEventListener('click', onListClick);
        list.addEventListener('submit', onListSubmit);
    });
    els.addForm.addEventListener('submit', addEntry);

    loadEntries();
})();
