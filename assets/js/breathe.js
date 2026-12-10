/**
 * breathe.js - the guided breathing tool (independent contribution).
 *
 * How it works:
 *  - Pattern timings come from the database, embedded in the page as JSON.
 *  - A session is a list of phases (in, hold, out, hold) repeated for N cycles.
 *    Phases with 0 seconds are skipped.
 *  - A 1-second timer counts each phase down. The circle grows on "in" and
 *    shrinks on "out" using a CSS transition whose length equals the phase.
 *  - When a logged-in user finishes (or stops after at least one full cycle),
 *    the session is saved with fetch() and the history updates in place.
 */
'use strict';

(() => {
    const dataEl = document.getElementById('pattern-data');
    if (!dataEl) return;   // no patterns available

    const patterns = JSON.parse(dataEl.textContent);
    const loggedIn = document.getElementById('breathe-config').dataset.loggedIn === '1';

    const els = {
        form:     document.getElementById('breathe-form'),
        cycles:   document.getElementById('cycles'),
        length:   document.getElementById('session-length'),
        circle:   document.getElementById('breath-circle'),
        count:    document.getElementById('breath-count'),
        phase:    document.getElementById('breath-phase'),
        progress: document.getElementById('breath-progress'),
        start:    document.getElementById('start-btn'),
        pause:    document.getElementById('pause-btn'),
        stop:     document.getElementById('stop-btn'),
        message:  document.getElementById('breathe-message'),
        stats:    document.getElementById('breathing-stats'),
        list:     document.getElementById('session-list'),
        empty:    document.getElementById('session-empty'),
    };

    const SCALE_SMALL = 0.45;   // circle size when lungs are empty
    const SCALE_LARGE = 1;      // circle size when lungs are full

    // --- Session state --------------------------------------------------------
    const session = {
        pattern: null,
        phases: [],
        totalCycles: 0,
        cycle: 1,              // the cycle in progress (1-based)
        completedCycles: 0,
        phaseIndex: 0,
        remaining: 0,          // seconds left in the current phase
        timerId: null,
        running: false,
        paused: false,
    };

    // --- Helpers -----------------------------------------------------------------

    function selectedPattern() {
        const id = Number(els.form.elements.pattern.value);
        return patterns.find((p) => p.id === id);
    }

    function cycleSeconds(p) {
        return p.inhale + p.holdIn + p.exhale + p.holdOut;
    }

    /** 95 -> "1 min 35 s" */
    function formatDuration(totalSeconds) {
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        if (minutes === 0) return `${seconds} s`;
        return seconds === 0 ? `${minutes} min` : `${minutes} min ${seconds} s`;
    }

    /** Keep the cycles input within 1-20. */
    function readCycles() {
        const value = Math.round(Number(els.cycles.value));
        return Math.min(20, Math.max(1, Number.isFinite(value) ? value : 1));
    }

    function showMessage(text, type = '') {
        els.message.className = 'breathe-message form-message' + (type ? ` form-message--${type}` : '');
        els.message.textContent = text;
    }

    function updateSessionLength() {
        const p = selectedPattern();
        els.length.textContent = `Session length: about ${formatDuration(cycleSeconds(p) * readCycles())}`;
    }

    /** Animate the circle to a size over a number of seconds. */
    function moveCircle(scale, seconds) {
        els.circle.style.transitionDuration = `${seconds}s`;
        els.circle.style.transform = `scale(${scale})`;
    }

    function setControls(state) {
        // state: 'idle' | 'running' | 'paused'
        els.start.hidden = state !== 'idle';
        els.pause.hidden = state === 'idle';
        els.stop.hidden = state === 'idle';
        els.pause.textContent = state === 'paused' ? 'Resume' : 'Pause';
        els.form.querySelectorAll('input').forEach((input) => { input.disabled = state !== 'idle'; });
        els.circle.closest('.breath-circle-wrap').dataset.state = state;
    }

    // --- The timer ------------------------------------------------------------------

    function startPhase() {
        const phase = session.phases[session.phaseIndex];
        session.remaining = phase.seconds;

        if (phase.key === 'inhale') moveCircle(SCALE_LARGE, phase.seconds);
        if (phase.key === 'exhale') moveCircle(SCALE_SMALL, phase.seconds);
        // holds: the circle simply stays where it is

        els.circle.dataset.phase = phase.key;
        els.phase.textContent = phase.label;
        els.count.textContent = session.remaining;
        els.progress.textContent = `Cycle ${session.cycle} of ${session.totalCycles}`;
    }

    function tick() {
        session.remaining -= 1;
        if (session.remaining > 0) {
            els.count.textContent = session.remaining;
            return;
        }

        // Phase finished: move to the next one, or the next cycle.
        session.phaseIndex += 1;
        if (session.phaseIndex >= session.phases.length) {
            session.completedCycles += 1;
            session.phaseIndex = 0;
            session.cycle += 1;
            if (session.cycle > session.totalCycles) {
                finish(true);
                return;
            }
        }
        startPhase();
    }

    function start() {
        const p = selectedPattern();
        els.cycles.value = readCycles();

        Object.assign(session, {
            pattern: p,
            phases: [
                { key: 'inhale',  label: 'Breathe in',  seconds: p.inhale },
                { key: 'holdIn',  label: 'Hold',        seconds: p.holdIn },
                { key: 'exhale',  label: 'Breathe out', seconds: p.exhale },
                { key: 'holdOut', label: 'Hold',        seconds: p.holdOut },
            ].filter((phase) => phase.seconds > 0),
            totalCycles: readCycles(),
            cycle: 1,
            completedCycles: 0,
            phaseIndex: 0,
            running: true,
            paused: false,
        });

        showMessage('');
        setControls('running');
        moveCircle(SCALE_SMALL, 0);     // start from "empty"
        // Wait one frame so the browser applies the small size before animating.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            startPhase();
            session.timerId = setInterval(tick, 1000);
        }));
    }

    function togglePause() {
        if (!session.running) return;

        if (!session.paused) {
            clearInterval(session.timerId);
            // Freeze the circle exactly where it is mid-animation.
            const current = getComputedStyle(els.circle).transform;
            els.circle.style.transitionDuration = '0s';
            els.circle.style.transform = current;
            session.paused = true;
            els.phase.textContent = 'Paused';
            setControls('paused');
            els.pause.focus();
        } else {
            // Continue the same phase for the seconds that were left.
            const phase = session.phases[session.phaseIndex];
            if (phase.key === 'inhale') moveCircle(SCALE_LARGE, session.remaining);
            if (phase.key === 'exhale') moveCircle(SCALE_SMALL, session.remaining);
            els.phase.textContent = phase.label;
            session.paused = false;
            session.timerId = setInterval(tick, 1000);
            setControls('running');
            els.pause.focus();
        }
    }

    function finish(completedAll) {
        clearInterval(session.timerId);
        session.running = false;
        setControls('idle');
        moveCircle(SCALE_SMALL, 1.5);
        els.circle.dataset.phase = '';
        els.count.textContent = '';
        els.start.focus();

        const cycles = session.completedCycles;
        els.phase.textContent = completedAll ? 'Session complete. Well done.' : 'Session finished';
        els.progress.textContent = `${cycles} ${cycles === 1 ? 'cycle' : 'cycles'} completed`;

        if (cycles === 0) {
            showMessage('Complete at least one full cycle to record a session.');
        } else if (!loggedIn) {
            showMessage('Log in to save your sessions and track your progress.');
        } else {
            saveSession(session.pattern.id, cycles);
        }
    }

    // --- Saving and history (logged-in users) ------------------------------------------

    async function saveSession(patternId, cycles) {
        showMessage('Saving your session…');
        try {
            const data = await Api.post('api/breathing.php', { pattern_id: patternId, cycles_completed: cycles });
            renderHistory(data);
            showMessage('Session saved to your history.', 'success');
        } catch (error) {
            showMessage(error.message, 'error');
        }
    }

    /** "2026-11-16 21:30:05" -> "Today, 21:30" or "Fri 14 Nov, 21:30" */
    function formatWhen(dateTime) {
        const [datePart, timePart] = dateTime.split(' ');
        const date = new Date(`${datePart}T${timePart}`);
        const today = new Date();
        const time = timePart.slice(0, 5);
        if (date.toDateString() === today.toDateString()) return `Today, ${time}`;
        return `${date.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })}, ${time}`;
    }

    function renderHistory(data) {
        if (!els.list) return;

        for (const [key, value] of Object.entries(data.stats)) {
            const el = els.stats.querySelector(`[data-stat="${key}"]`);
            if (el) el.textContent = value;
        }

        els.list.replaceChildren(...data.sessions.map((s) => {
            const li = document.createElement('li');
            li.className = 'session-item';

            const name = document.createElement('strong');
            name.textContent = s.pattern_name;   // textContent: never parsed as HTML

            const detail = document.createElement('span');
            detail.textContent = `${s.cycles_completed} ${s.cycles_completed === 1 ? 'cycle' : 'cycles'} · ${formatDuration(s.duration_seconds)}`;

            const when = document.createElement('time');
            when.dateTime = s.completed_at.replace(' ', 'T');
            when.textContent = formatWhen(s.completed_at);

            li.append(name, detail, when);
            return li;
        }));
        els.empty.hidden = data.sessions.length > 0;
    }

    async function loadHistory() {
        try {
            renderHistory(await Api.get('api/breathing.php'));
        } catch (error) {
            showMessage(error.message, 'error');
        }
    }

    // --- Events ------------------------------------------------------------------

    els.form.addEventListener('change', (event) => {
        if (event.target.name === 'pattern') {
            els.cycles.value = selectedPattern().cycles;   // the pattern's suggested cycles
        }
        updateSessionLength();
    });
    els.cycles.addEventListener('input', updateSessionLength);
    els.form.addEventListener('submit', (event) => event.preventDefault());

    els.start.addEventListener('click', start);
    els.pause.addEventListener('click', togglePause);
    els.stop.addEventListener('click', () => finish(false));

    // If the user switches tab mid-session, pause so the count stays honest.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && session.running && !session.paused) togglePause();
    });

    updateSessionLength();
    setControls('idle');
    moveCircle(SCALE_SMALL, 0);
    if (loggedIn) loadHistory();
})();
