import { describe, expect, test } from 'vitest';
import dayjs from './date';
import { defaultStartTime, describeSearch, searchFromQuery, searchToQuery } from './activitySearch';

const now = dayjs('2026-12-20 08:15');

describe('searchFromQuery', () => {
  test('starts with Masses from now', () => {
    expect(searchFromQuery({}, now)).toEqual({
      type: 'mass',
      date: '2026-12-20',
      start_time: '08:15',
      district: '',
      church_name: '',
    });
  });

  test('reads a shared link', () => {
    const query = {
      type: 'confession',
      date: '2026-12-25',
      fromTime: '15:00',
      location: 'Kampala',
      name: 'Christ the King',
    };

    expect(searchFromQuery(query, now)).toEqual({
      type: 'confession',
      date: '2026-12-25',
      start_time: '15:00',
      district: 'Kampala',
      church_name: 'Christ the King',
    });
    expect(searchToQuery(searchFromQuery(query, now))).toEqual(query);
  });

  test('covers the whole day on other days', () => {
    expect(searchFromQuery({ date: '2026-12-25' }, now).start_time).toBe('00:00');
  });

  test.each(['2026-12-19', '2027-12-21', 'tomorrow', ''])(
    'shows today, from now, instead of "%s"',
    (date) => {
      expect(searchFromQuery({ date, fromTime: '10:00' }, now)).toMatchObject({
        date: '2026-12-20',
        start_time: '08:15',
      });
    },
  );

  test('ignores a type or a time that is not valid', () => {
    expect(searchFromQuery({ type: 'dinner', fromTime: '25:00' }, now)).toMatchObject({
      type: 'mass',
      start_time: '08:15',
    });
  });
});

test('empty boxes stay out of the address', () => {
  const search = { ...searchFromQuery({}, now), district: null, church_name: '' };

  expect(searchToQuery(search)).toEqual({ type: 'mass', date: '2026-12-20', fromTime: '08:15' });
});

test('another day starts at midnight', () => {
  expect(defaultStartTime('2026-12-20', now)).toBe('08:15');
  expect(defaultStartTime('2026-12-21', now)).toBe('00:00');
});

test('describes a search', () => {
  const search = searchFromQuery(
    { type: 'confession', date: '2026-12-25', fromTime: '15:00', location: 'Kampala' },
    now,
  );

  expect(describeSearch(search)).toBe(
    'Confession times in Kampala on Friday 25 December 2026, from 3:00 PM',
  );
});
