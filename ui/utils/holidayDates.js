import { capitalize } from 'lodash';
import dayjs from './date';

export const MONTHS = Array.from({ length: 12 }, (_, month) => ({
  title: dayjs(new Date(2024, month)).format('MMMM'),
  value: month + 1,
}));

export const WEEKDAYS = [
  'Monday',
  'Tuesday',
  'Wednesday',
  'Thursday',
  'Friday',
  'Saturday',
  'Sunday',
].map((day) => ({ title: day, value: day.toLowerCase() }));

const ORDINALS = ['First', 'Second', 'Third', 'Fourth', 'Fifth'];

/**
 * Which weekday of a month a holiday is on. The API saves each of these as a
 * part of the holiday's "computation_rule".
 */
export const OCCURRENCES = [
  ...ORDINALS.map((title, index) => ({ title, value: `nth-${index + 1}` })),
  { title: 'Last', value: 'last' },
  { title: 'On or after a date', value: 'on_or_after' },
  { title: 'Sunday after Christmas (Holy Family)', value: 'special' },
];

export function occurrenceOf(rule) {
  if (rule?.special) return 'special';
  if (rule?.on_or_after) return 'on_or_after';
  if (rule?.last) return 'last';

  return `nth-${rule?.nth ?? 1}`;
}

/**
 * Change which weekday a rule means, and keep its month and day.
 */
export function withOccurrence(rule, occurrence) {
  if (occurrence === 'special') {
    return { special: 'sunday_in_octave_of_christmas' };
  }

  const { month = 1, day = 'sunday' } = rule ?? {};

  if (occurrence === 'last') return { month, day, last: true };
  if (occurrence === 'on_or_after') return { month, day, on_or_after: 1 };

  return { month, day, nth: Number(occurrence.replace('nth-', '')) };
}

/**
 * Describe when a holiday is, such as "2 days before Easter".
 */
export function describeHolidayDate(holiday) {
  if (holiday.type === 'fixed') {
    return `${holiday.fixed_day} ${monthName(holiday.fixed_month)}`;
  }

  if (holiday.type === 'easter_relative') {
    const days = Math.abs(holiday.easter_offset_days);

    return days === 0
      ? 'Easter'
      : `${days} ${days === 1 ? 'day' : 'days'} ${holiday.easter_offset_days < 0 ? 'before' : 'after'} Easter`;
  }

  const rule = holiday.computation_rule;

  if (rule.special) return 'Sunday after Christmas';

  const day = capitalize(rule.day);

  if (rule.on_or_after) {
    return `${day} on or after ${rule.on_or_after} ${monthName(rule.month)}`;
  }

  return `${rule.last ? 'Last' : ORDINALS[(rule.nth ?? 1) - 1]} ${day} in ${monthName(rule.month)}`;
}

const monthName = (month) => MONTHS[month - 1].title;
