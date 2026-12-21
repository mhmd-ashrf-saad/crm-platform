/**
 * Money and decimal helpers shared by the quote surfaces (slice 6).
 *
 * Western digits are the product rule (blueprint §C.3), so the Intl formatter is always
 * built with the Latin numbering system whatever the interface locale. The currency token is
 * isolated when it is Latin on an RTL page so bidi cannot reorder its characters.
 */
const LTR_ISOLATE_START = '\u2066';
const LTR_ISOLATE_END = '\u2069';

let cachedLang = null;
let cachedLocale = 'en-u-nu-latn';

function formattingLocale() {
    const lang = (typeof document !== 'undefined' && document.documentElement.lang) || 'en';

    if (lang !== cachedLang) {
        cachedLang = lang;

        cachedLocale = lang + '-u-nu-latn';
    }

    return cachedLocale;
}

function isolateCurrencyToken(token) {
    if ((document.documentElement.dir || '') !== 'rtl') {
        return token;
    }

    if (! /^[^\p{L}]*\p{Script=Latin}/u.test(token) || token.includes(LTR_ISOLATE_START)) {
        return token;
    }

    return LTR_ISOLATE_START + token + LTR_ISOLATE_END;
}

export function parseDecimal(value) {
    const parsed = Number.parseFloat(value);

    return Number.isFinite(parsed) ? parsed : 0;
}

export function formatDecimal(value) {
    return parseDecimal(value).toFixed(4);
}

export function formatMoney(value, currency = {}) {
    const amount = parseDecimal(value);
    const code = (currency && currency.code) || 'USD';

    try {
        const formatter = new Intl.NumberFormat(formattingLocale(), {
            style: 'currency',
            currency: code,
        });

        return formatter
            .formatToParts(amount)
            .map((part) => (part.type === 'currency' ? isolateCurrencyToken(part.value) : part.value))
            .join('');
    } catch {
        return amount.toFixed(2);
    }
}
