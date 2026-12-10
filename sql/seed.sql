-- =====================================================================
-- COM6011 Mental Wellbeing App - Seed data
-- Run AFTER schema.sql. Gives the app real content on first load.
-- All activity text below is original, written for this project.
-- =====================================================================

-- Admin account. Password: ChangeMe!2026  (hash made with PHP password_hash)
-- Change it after first login once the account page exists.
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@example.com',
 '$2y$10$2Cl080FNzcF5Qb/bwNqN8e8kvXzMUEdnhLfzAwow/PyNOgj9gPUY.', 'admin');

INSERT INTO categories (name, description) VALUES
('Mindfulness', 'Short practices that bring attention back to the present moment.'),
('Breathing',   'Breathing techniques that help calm the body and slow racing thoughts.'),
('Sleep',       'Habits and wind-down routines that support better rest.'),
('Journaling',  'Writing prompts for noticing thoughts and processing the day.'),
('Movement',    'Gentle physical activity that supports mood and reduces stress.');

INSERT INTO activities (category_id, title, summary, description, duration_minutes) VALUES
(1, 'Five-Senses Grounding',
 'Name what you can see, hear, feel, smell and taste to anchor yourself.',
 'Pause wherever you are. Name five things you can see, four you can touch, three you can hear, two you can smell and one you can taste. Go slowly and notice each one fully before moving on. Useful when thoughts feel busy or overwhelming.',
 5),
(1, 'Body Scan',
 'Move attention slowly from head to toe, noticing sensations without judging them.',
 'Lie down or sit comfortably. Starting at the top of your head, move your attention slowly down through your face, shoulders, arms, chest, stomach, legs and feet. Notice any tension or comfort without trying to change it. If your mind wanders, gently bring it back to where you left off.',
 15),
(2, 'Box Breathing',
 'Breathe in, hold, out and hold for four seconds each to steady your nervous system.',
 'Breathe in through your nose for four seconds, hold for four, breathe out for four, then hold again for four. Repeat for several rounds. Try the guided breathing tool in the app to follow along with a visual timer.',
 5),
(2, 'Extended Exhale',
 'Breathe out for longer than you breathe in to encourage a calmer state.',
 'Breathe in gently for a count of four, then breathe out slowly for a count of six to eight. Keep the breath soft and unforced. Continue for a few minutes, letting each exhale feel a little longer and slower.',
 5),
(3, 'Screen-Free Wind-Down',
 'Put screens away 30 minutes before bed and replace them with a calm routine.',
 'Set a reminder 30 minutes before you plan to sleep. Put your phone on charge away from the bed, dim the lights, and choose something quiet: reading a paper book, stretching, or listening to calm music. Keeping the routine consistent helps your body learn when it is time to rest.',
 30),
(4, 'Three Good Things',
 'Write down three things that went well today and why.',
 'At the end of the day, write down three things that went well, however small. For each one, add a sentence on why it happened or what part you played in it. Over time this can make it easier to notice positive moments.',
 10),
(4, 'Worry Dump',
 'Write every worry on paper for ten minutes, then close the notebook.',
 'Set a timer for ten minutes and write down everything that is worrying you, without filtering or organising it. When the timer ends, close the notebook. Getting thoughts out of your head and onto paper can make them feel more manageable.',
 10),
(5, 'Mindful Walk',
 'A slow walk focusing on each step and your surroundings.',
 'Walk at a relaxed pace, ideally outdoors. Notice the feeling of each foot touching the ground, the rhythm of your breathing, and what you can see and hear around you. Leave headphones at home if you can.',
 20);

-- Starter patterns (original descriptions written for this project).
INSERT INTO breathing_patterns
    (name, description, inhale_seconds, hold_in_seconds, exhale_seconds, hold_out_seconds, default_cycles)
VALUES
('Box breathing',      'Equal counts in, hold, out and hold. A steady rhythm for focus.',        4, 4, 4, 4, 5),
('4-7-8 breath',       'A long hold and slow exhale, often used to wind down before sleep.',    4, 7, 8, 0, 4),
('Longer exhale',      'Breathe out for longer than you breathe in to help the body settle.',   4, 0, 6, 0, 6),
('Even breathing',     'Slow, even breaths in and out with no holds. Good for beginners.',      5, 0, 5, 0, 6);
