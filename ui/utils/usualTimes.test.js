import { describe, expect, test } from 'vitest';
import { daysOfSpecialDay, usualTimesOn } from './usualTimes';

const specialDay = (values = {}) => ({
  kind: 'public-holidays',
  periods: [],
  days_of_week: [],
  activity_type: 'mass',
  cancelled_times: [],
  moved_times: [],
  ...values,
});

const schedule = (start_time, days_label, day_pattern, values = {}) => ({
  type: 'mass',
  start_time,
  day_pattern,
  days_of_week: null,
  activity_label: 'Mass',
  language: 'English',
  days_label,
  has_passed: false,
  ...values,
});

describe('the days of a special day', () => {
  test.each([
    ['public holidays', {}, 5],
    ['public holidays on chosen days', { days_of_week: ['Saturday'] }, 1],
    ['feasts', { kind: 'feasts' }, 7],
    [
      'a long period',
      { kind: 'periods', periods: [{ start: '2027-01-01', end: '2027-02-01' }] },
      7,
    ],
    ['a period without dates yet', { kind: 'periods', periods: [{ start: null, end: null }] }, 0],
  ])('%s', (_, values, count) => {
    expect(daysOfSpecialDay(specialDay(values))).toHaveLength(count);
  });

  test('a few dates', () => {
    const periods = [
      { start: '2027-01-02', end: '2027-01-03' },
      { start: '2027-01-26', end: '2027-01-26' },
    ];

    expect(daysOfSpecialDay(specialDay({ kind: 'periods', periods }))).toEqual([
      'Saturday',
      'Sunday',
      'Tuesday',
    ]);
  });
});

test('it lists each usual time on those days once', () => {
  const schedules = [
    schedule('13:00', 'Weekdays', 'weekdays'),
    schedule('07:00', 'Weekdays', 'weekdays'),
    schedule('07:00', 'Sunday to Monday', 'specific', { days_of_week: ['Sunday', 'Monday'] }),
    schedule('07:00', 'Friday', 'specific', { days_of_week: ['Friday'], language: null }),
    schedule('09:00', 'Sunday', 'sunday'),
    schedule('10:00', 'Weekdays', 'weekdays', { type: 'confession' }),
    schedule('11:00', 'Weekdays', 'weekdays', { has_passed: true }),
  ];

  expect(usualTimesOn(specialDay(), schedules)).toEqual([
    { time: '07:00', description: 'Mass (English): Weekdays, Sunday to Monday · Mass: Friday' },
    { time: '13:00', description: 'Mass (English): Weekdays' },
  ]);
});

test('it keeps showing changes to times that the church no longer has', () => {
  const changes = { cancelled_times: ['12:00'], moved_times: [{ from: '06:00', to: '06:30' }] };

  expect(usualTimesOn(specialDay(changes), [])).toEqual([
    { time: '06:00', description: 'Not a usual time' },
    { time: '12:00', description: 'Not a usual time' },
  ]);
});
