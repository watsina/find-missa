import dayjs from 'dayjs';
import groupBy from 'lodash/groupBy';
import { DAYS } from './scheduleOptions';

const WORKING_DAYS = DAYS.slice(0, 5);

const DAYS_OF_PATTERN = {
  weekdays: WORKING_DAYS,
  saturday: ['Saturday'],
  sunday: ['Sunday'],
  daily: DAYS,
};

/**
 * On which days of the week a special day can be.
 */
export function daysOfSpecialDay({ kind, periods, days_of_week }) {
  if (kind === 'periods') {
    const days = periods.flatMap(({ start, end }) =>
      start && end
        ? DAYS.map((_, index) => dayjs(start).add(index, 'day'))
            .filter((date) => date.format('YYYY-MM-DD') <= end)
            .map((date) => date.format('dddd'))
        : [],
    );

    return days.filter((day) => !days_of_week.length || days_of_week.includes(day));
  }

  if (days_of_week.length) {
    return days_of_week;
  }

  return kind === 'public-holidays' ? WORKING_DAYS : DAYS;
}

/**
 * List the usual times that a special day can change. Also the ones that it
 * changes already, but that the church doesn't have on those days any more.
 *
 * @returns {Array<{time: string, description: string}>}
 */
export function usualTimesOn(specialDay, schedules) {
  const days = daysOfSpecialDay(specialDay);

  const current = schedules.filter(
    ({ type, day_pattern, days_of_week, has_passed }) =>
      !has_passed &&
      [null, type].includes(specialDay.activity_type) &&
      (DAYS_OF_PATTERN[day_pattern] ?? days_of_week).some((day) => days.includes(day)),
  );
  const times = [
    ...current.map(({ start_time }) => start_time),
    ...specialDay.cancelled_times,
    ...specialDay.moved_times.map(({ from }) => from),
  ];

  return [...new Set(times)].sort().map((time) => ({
    time,
    description: describe(current.filter(({ start_time }) => start_time === time)),
  }));
}

/**
 * Such as "Mass (English): Weekdays, Sunday".
 */
function describe(schedules) {
  const byActivity = groupBy(
    schedules,
    ({ activity_label, language }) => activity_label + (language ? ` (${language})` : ''),
  );

  return (
    Object.entries(byActivity)
      .map(([activity, same]) => `${activity}: ${same.map((s) => s.days_label).join(', ')}`)
      .join(' · ') || 'Not a usual time'
  );
}
