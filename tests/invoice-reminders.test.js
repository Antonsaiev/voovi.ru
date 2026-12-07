'use strict';

const assert = require('node:assert/strict');
const chooseReminder = require('../js/invoice-reminders.js');

const today = '2026-12-07';
const choose = (callDate, bookingDate, comment = '') => chooseReminder({
    call: {date: callDate, comment},
    booking: {date: bookingDate}
}, today);

assert.equal(choose('', ''), null);
assert.equal(choose('', '', 'Перезвонить'), null);
assert.equal(choose('', '2026-12-09').kind, 'booking');
assert.equal(choose('2026-12-10', '').mixed, false);
const twoUpcoming = choose('2026-12-10', '2026-12-09');
assert.equal(twoUpcoming.kind, 'booking');
assert.equal(twoUpcoming.mixed, false);
assert.equal(choose('2026-12-08', '2026-12-09').kind, 'call');

const upcoming = choose('2026-12-06', '2026-12-09');
assert.equal(upcoming.kind, 'booking');
assert.equal(upcoming.upcoming, true);
assert.equal(upcoming.mixed, true);
assert.equal(choose('2026-12-09', '2026-12-06').mixed, true);

const latestPast = choose('2026-12-06', '2026-12-05');
assert.equal(latestPast.kind, 'call');
assert.equal(latestPast.upcoming, false);
assert.equal(choose('', '2026-12-06').upcoming, false);

assert.equal(choose('', today).upcoming, true);
assert.equal(choose(today, today).kind, 'call');
assert.equal(choose(today, '', '09:30').upcoming, true);
console.log('Invoice reminders: nearest upcoming, most recent past, and same-day rules — OK');
