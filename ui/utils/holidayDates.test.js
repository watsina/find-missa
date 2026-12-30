import { expect, test } from 'vitest';
import { OCCURRENCES, describeHolidayDate, occurrenceOf, withOccurrence } from './holidayDates';

test.each([
  [{ type: 'fixed', fixed_month: 12, fixed_day: 25 }, '25 December'],
  [{ type: 'easter_relative', easter_offset_days: -2 }, '2 days before Easter'],
  [{ type: 'easter_relative', easter_offset_days: 1 }, '1 day after Easter'],
  [{ type: 'easter_relative', easter_offset_days: 0 }, 'Easter'],
  [
    { type: 'computed', computation_rule: { month: 11, day: 'thursday', nth: 4 } },
    'Fourth Thursday in November',
  ],
  [
    { type: 'computed', computation_rule: { month: 10, day: 'sunday', last: true } },
    'Last Sunday in October',
  ],
  [
    { type: 'computed', computation_rule: { month: 1, day: 'sunday', on_or_after: 2 } },
    'Sunday on or after 2 January',
  ],
  [
    { type: 'computed', computation_rule: { special: 'sunday_in_octave_of_christmas' } },
    'Sunday after Christmas',
  ],
])('describes %o', (holiday, description) => {
  expect(describeHolidayDate(holiday)).toBe(description);
});

test.each(OCCURRENCES.map(({ value }) => value))('reads back the occurrence %s', (occurrence) => {
  expect(occurrenceOf(withOccurrence(null, occurrence))).toBe(occurrence);
});

test('changing the occurrence keeps the month and the day', () => {
  expect(withOccurrence({ month: 9, day: 'friday', nth: 2 }, 'last')).toEqual({
    month: 9,
    day: 'friday',
    last: true,
  });
});
