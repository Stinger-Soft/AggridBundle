import assert from 'node:assert/strict';
import test from 'node:test';
import {DateComparator, DateFilterComparator} from '../../ts/utils/StingerSoftAggridComparator.ts';

const older = '2026-12-18T00:00:00';
const newer = '2026-12-30T00:00:00';

const shapes: Record<string, (date: string) => unknown> = {
    'object with the date': (date) => ({date}),
    'DateTime of PHP': (date) => ({date: `${date.replace('T', ' ')}.000000`, timezone_type: 3, timezone: 'UTC'}),
    'object with value and date': (date) => ({value: {date}, displayValue: {date}}),
    'text': (date) => date,
    'day without a time': (date) => date.slice(0, 10),
    'Date object': (date) => new Date(date),
};

for (const [name, shape] of Object.entries(shapes)) {
    test(`sorts dates: ${name}`, () => {
        assert.equal(DateComparator(shape(older), shape(newer), null, null), -1);
        assert.equal(DateComparator(shape(newer), shape(older), null, null), 1);
        assert.equal(DateComparator(shape(older), shape(older), null, null), 0);
    });

    test(`filters dates: ${name}`, () => {
        const day = new Date(2026, 11, 18);
        assert.equal(DateFilterComparator(day, shape(older)), 0);
        assert.ok(DateFilterComparator(day, shape(newer)) > 0);
        assert.ok(DateFilterComparator(new Date(2026, 11, 30), shape(older)) < 0);
    });
}

test('sorts rows without a date to the end', () => {
    for (const empty of [null, undefined, {date: null}, {value: null}, '', 'no date']) {
        assert.equal(DateComparator(empty, {date: older}, null, null), 1);
        assert.equal(DateComparator({date: older}, empty, null, null), -1);
        assert.equal(DateComparator(empty, empty, null, null), 0);
    }
});

test('does not guess the order of day and month', () => {
    assert.equal(DateComparator('01.02.2026', '02.01.2026', null, null), 0);
});

test('filters by the day in the time zone of the browser, whatever the time', () => {
    const evening = new Date(2026, 11, 18, 23, 30);
    assert.equal(DateFilterComparator(new Date(2026, 11, 18), {date: evening.toISOString()}), 0);
    assert.equal(evening.getHours(), 23);
});

test('keeps a Date object as it is', () => {
    const evening = new Date(2026, 11, 18, 23, 30);
    DateFilterComparator(new Date(2026, 11, 18), evening);
    assert.equal(evening.getHours(), 23);
});
