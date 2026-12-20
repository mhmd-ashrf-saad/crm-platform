const SERIES_TOKENS = Array.from({ length: 8 }, (_, index) => `--sijilna-ui-chart-${index + 1}`);

/**
 * chart.js paints on a canvas and cannot read var(); resolve the token to the
 * computed color once, and again on every theme change (blueprint §D.9 risk b).
 */
function resolveColor(token) {
    if (typeof document === 'undefined') {
        return '';
    }

    const probe = document.createElement('span');

    probe.style.position = 'absolute';
    probe.style.visibility = 'hidden';
    probe.style.pointerEvents = 'none';
    probe.style.color = `var(${token})`;

    (document.body || document.documentElement).appendChild(probe);

    const value = getComputedStyle(probe).color;

    probe.remove();

    return value;
}

function resolveFont() {
    if (typeof document === 'undefined') {
        return { family: 'sans-serif', size: 12, weight: 500 };
    }

    const probe = document.createElement('div');

    probe.style.position = 'absolute';
    probe.style.visibility = 'hidden';
    probe.style.fontFamily = 'var(--t-font-family)';
    probe.style.fontSize = 'var(--t-font-size-xs)';
    probe.style.fontWeight = 'var(--t-font-weight-medium)';

    (document.body || document.documentElement).appendChild(probe);

    const styles = getComputedStyle(probe);
    const font = {
        family: styles.fontFamily,
        size: parseFloat(styles.fontSize) || 12,
        weight: parseInt(styles.fontWeight, 10) || 500,
    };

    probe.remove();

    return font;
}

export function resolveChartTheme() {
    const series = {};

    SERIES_TOKENS.forEach((token, index) => {
        series[index + 1] = resolveColor(token);
    });

    return {
        series,
        won: resolveColor('--sijilna-ui-chart-won'),
        lost: resolveColor('--sijilna-ui-chart-lost'),
        text: resolveColor('--t-font-color-secondary'),
        textStrong: resolveColor('--t-font-color-primary'),
        grid: resolveColor('--t-border-color-light'),
        font: resolveFont(),
    };
}

export function colorForToken(theme, token) {
    if (token === '--sijilna-ui-chart-won') {
        return theme.won;
    }

    if (token === '--sijilna-ui-chart-lost') {
        return theme.lost;
    }

    const match = /^--sijilna-ui-chart-(\d+)$/.exec(token || '');

    if (match) {
        return theme.series[Number(match[1])] || theme.series[1];
    }

    return token ? resolveColor(token) : theme.series[1];
}
