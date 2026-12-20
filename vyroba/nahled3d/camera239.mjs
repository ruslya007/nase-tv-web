// The next shot always starts from the previous camera's endpoint.
export function progress(shot, time) {
  if (shot.transition !== 'jizda') return 1;
  const seconds = Math.min(2, shot.end - shot.start);
  const x = Math.max(0, Math.min(1, (time - shot.start) / seconds));
  return x * x * (3 - 2 * x);
}
