import assert from 'node:assert/strict';
import {progress} from './camera239.mjs';

for (const length of [0.5, 2, 4]) {
  const shot = {start: 3, end: 3 + length, transition: 'jizda'};
  const times = [-1, 0, 0.25, 0.5, 0.75, 1, 2];
  assert.deepEqual(times.map(t => progress(shot, 3 + t * Math.min(2, length))),
                   [0, 0, 0.15625, 0.5, 0.84375, 1, 1]);
}
assert.equal(progress({transition: 'strih'}, 0), 1);
assert.equal(progress({}, 0), 1);
