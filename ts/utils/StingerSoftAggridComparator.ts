export type ComparatorFunction = (valueA: unknown, valueB: unknown, nodeA: unknown, nodeB: unknown, isInverted?: boolean) => number;


export class StingerSoftAggridComparator {
    private static comparator: Record<string, ComparatorFunction> = {};

    public static getComparator = function (this: typeof StingerSoftAggridComparator, comparator: string): ComparatorFunction | null {
        //Default to null -> Uses the default comparator
        let aggridComparator: ComparatorFunction | null = null;
        if (comparator in this.comparator && typeof this.comparator[comparator] === 'function') {
            aggridComparator = this.comparator[comparator];
        } else {
            console.warn(`Comparator "${comparator}" not found! Returning agGrid default function`);
        }
        return aggridComparator;
    }

    public static registerComparator(name: string, func: ComparatorFunction): void {
        this.comparator[name] = func;
    }
}

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export function DefaultComparator(valueA: any, valueB: any, _nodeA: unknown, _nodeB: unknown, _isInverted?: boolean): number {
    if (valueA === null && valueB === null) {
        return 0;
    }
    if (valueA === null) {
        return 1;
    }
    if (valueB === null) {
        return -1;
    }
    if (valueA < valueB) {
        return -1;
    }
    if (valueB < valueA) {
        return 1;
    }
    return 0;
}
StingerSoftAggridComparator.registerComparator('DefaultComparator', DefaultComparator);

/**
 *
 * @return {number}
 * @constructor
 */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export function ValueComparator(valueA: any, valueB: any, nodeA: unknown, nodeB: unknown, isInverted = false): number {
    let comparableValueA = null;
    if (valueA !== null && typeof valueA !== 'undefined') {
        comparableValueA = typeof valueA === 'object' && valueA.hasOwnProperty('value') ? valueA.value : valueA;
    }
    let comparableValueB = null;
    if (valueB !== null && typeof valueB !== 'undefined') {
        comparableValueB = typeof valueB === 'object' && valueB.hasOwnProperty('value') ? valueB.value : valueB;
    }
    return DefaultComparator(comparableValueA, comparableValueB, nodeA, nodeB, isInverted);
}
StingerSoftAggridComparator.registerComparator('ValueComparator', ValueComparator);

/**
 *
 * @return {number}
 * @constructor
 */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export function DisplayValueComparator(valueA: any, valueB: any, nodeA: unknown, nodeB: unknown, isInverted = false): number {
    let comparableValueA = null;
    if (valueA !== null && typeof valueA !== 'undefined') {
        comparableValueA = typeof valueA === 'object' && valueA.hasOwnProperty('displayValue') ? valueA.displayValue : valueA;
    }
    let comparableValueB = null;
    if (valueB !== null && typeof valueB !== 'undefined') {
        comparableValueB = typeof valueB === 'object' && valueB.hasOwnProperty('displayValue') ? valueB.displayValue : valueB;
    }
    return DefaultComparator(comparableValueA, comparableValueB, nodeA, nodeB, isInverted);
}
StingerSoftAggridComparator.registerComparator('DisplayValueComparator', DisplayValueComparator);

/**
 * Reads a date as the server sends it: an object with the date as text, or only the text, each of them also inside of an object
 * with the key "value". Formatted dates such as 01.02.2026 are ambiguous and not read.
 */
function toDate(value: unknown): Date | null {
    let date = value;
    for (const key of ['value', 'date']) {
        if (typeof date === 'object' && date !== null && key in date) {
            date = (date as Record<string, unknown>)[key];
        }
    }
    if (typeof date === 'string' && date.charAt(4) === '-' && date.charAt(7) === '-') {
        // PHP separates date and time by a space. A day without a time would be read as UTC, which is the day before in America.
        date = new Date(date.length === 10 ? `${date}T00:00:00` : date.replace(' ', 'T'));
    }
    return date instanceof Date && !isNaN(date.getTime()) ? new Date(date) : null;
}

/**
 *
 * @return {number}
 * @constructor
 */
export function DateComparator(valueA: unknown, valueB: unknown, nodeA: unknown, nodeB: unknown, isInverted = false): number {
    return DefaultComparator(toDate(valueA), toDate(valueB), nodeA, nodeB, isInverted);
}
StingerSoftAggridComparator.registerComparator('DateComparator', DateComparator);

/**
 * Compares the day of a cell with the day chosen in the date filter. The filter of ag-grid can only compare Date objects itself.
 *
 * @return {number} below 0 if the cell is before the chosen day, above 0 if it is after it
 * @constructor
 */
export function DateFilterComparator(filterLocalDateAtMidnight: Date, cellValue: unknown): number {
    const day = toDate(cellValue);
    if (day === null) {
        return -1;
    }
    day.setHours(0, 0, 0, 0);
    return day.getTime() - filterLocalDateAtMidnight.getTime();
}

/**
 * Useful in set filters for mapped columns where the order is predefined by the php backend
 *
 * @return {number}
 * @constructor
 */
export function NoopComparator(_valueA: unknown, _valueB: unknown, _nodeA: unknown, _nodeB: unknown, _isInverted = false): number {
    return 0;
}
StingerSoftAggridComparator.registerComparator('NoopComparator', NoopComparator);
