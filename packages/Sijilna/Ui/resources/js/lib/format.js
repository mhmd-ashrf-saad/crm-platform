/**
 * Western digits everywhere a number is printed (blueprint §C.3): the locale
 * is pinned to en-US so Arabic pages never render Arabic-Indic digits.
 */
export function formatNumber(value) {
    const number = Number(value);

    if (! Number.isFinite(number)) {
        return value === null || value === undefined ? '' : String(value);
    }

    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(number);
}

export function formatDecimal(value) {
    const number = Number(value);

    return Number.isFinite(number) ? number.toFixed(2) : '0.00';
}
