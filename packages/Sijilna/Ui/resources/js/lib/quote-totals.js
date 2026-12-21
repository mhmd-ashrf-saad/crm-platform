/**
 * Quote money arithmetic, shared by QuoteItemTable and QuoteBuilderIsland and kept in its own
 * module so the numbers are testable outside Vue. Formula parity with the inline templates it
 * replaced: line amount = price * quantity, line total = amount + tax - discount, grand total =
 * sum(line totals) + adjustment. Every value is normalised to four decimals.
 */
import { formatDecimal, parseDecimal } from './money.js';

export function lineAmount(item) {
    return formatDecimal(parseDecimal(item.price) * parseDecimal(item.quantity));
}

export function lineTotal(item) {
    return formatDecimal(
        parseDecimal(item.price) * parseDecimal(item.quantity)
        + parseDecimal(item.tax_amount)
        - parseDecimal(item.discount_amount)
    );
}

export function quoteTotals(items = [], adjustment = 0) {
    const subTotal = items.reduce(
        (carry, item) => carry + parseDecimal(item.price) * parseDecimal(item.quantity),
        0
    );

    const discountAmount = items.reduce((carry, item) => carry + parseDecimal(item.discount_amount), 0);

    const taxAmount = items.reduce((carry, item) => carry + parseDecimal(item.tax_amount), 0);

    const grandTotal = items.reduce(
        (carry, item) => carry
            + parseDecimal(item.price) * parseDecimal(item.quantity)
            + parseDecimal(item.tax_amount)
            - parseDecimal(item.discount_amount),
        0
    ) + parseDecimal(adjustment);

    return {
        subTotal: formatDecimal(subTotal),
        discountAmount: formatDecimal(discountAmount),
        taxAmount: formatDecimal(taxAmount),
        grandTotal: formatDecimal(grandTotal),
    };
}
