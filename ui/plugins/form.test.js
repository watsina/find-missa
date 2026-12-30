import { beforeEach, expect, test, vi } from 'vitest';
import http from './http';
import notify from './notify';
import useForm from './form';

vi.mock('./http', () => ({ default: vi.fn() }));

const refusal = { response: { data: { message: 'Wrong.', errors: { name: ['Too short.'] } } } };

beforeEach(() => {
  http.mockReset();
  notify.close();
});

test('it sends only its fields', async () => {
  http.mockResolvedValue({ data: { id: 1 } });
  const onSuccess = vi.fn();
  const form = useForm({ name: 'Kampala' });

  const request = form.put('/teams/1', { onSuccess });
  expect(form.processing).toBe(true);
  await request;

  expect(http.mock.calls[0][0]).toMatchObject({
    method: 'put',
    url: '/teams/1',
    data: { name: 'Kampala' },
  });
  expect(onSuccess).toHaveBeenCalledWith({ id: 1 });
  expect(form.processing).toBe(false);
});

test('it is not sent twice', async () => {
  http.mockResolvedValue({ data: {} });
  const form = useForm({ code: '123' });

  await Promise.all([form.post('/code'), form.post('/code')]);

  expect(http).toHaveBeenCalledOnce();
});

test('it keeps the errors until the next success', async () => {
  const form = useForm({ name: '' });

  http.mockRejectedValue(refusal);
  await form.post('/teams');
  expect(form.errors.name).toEqual(['Too short.']);
  expect(notify.text).toBe('Wrong.');

  http.mockResolvedValue({ data: {} });
  await form.post('/teams');
  expect(form.errors).toEqual({});
});

test('a page can handle an error itself', async () => {
  http.mockRejectedValue(refusal);
  const onError = vi.fn();

  await useForm({ name: '' }).post('/teams', { onError });

  expect(onError.mock.calls[0][0]).toEqual({ name: ['Too short.'] });
  expect(notify.text).toBeFalsy();
});

test('it goes back to its first values', () => {
  const form = useForm({ name: 'Kampala', days: [1] });

  form.name = 'Jinja';
  form.days.push(2);
  form.reset('days');
  expect([form.name, form.days]).toEqual(['Jinja', [1]]);

  form.reset();
  expect(form.name).toBe('Kampala');
});
