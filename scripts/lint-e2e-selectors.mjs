#!/usr/bin/env node
import { readdirSync, readFileSync, writeFileSync, existsSync } from "node:fs";
import { join, relative, dirname } from "node:path";
import { fileURLToPath } from "node:url";

const ROOT = join(dirname(fileURLToPath(import.meta.url)), "..");
const SUITE_DIRS = ["packages/Webkul/Admin/tests/e2e-pw/tests", "packages/Webkul/Admin/tests/e2e-pw/pages"];
const SLEEP_SCAN_DIRS = [...SUITE_DIRS, "packages/Webkul/Admin/tests/e2e-pw/visual"];
const ALLOWLIST = join(ROOT, "scripts/e2e-selector-allowlist.json");

const RULES = [
    {
        name: "class-selector",
        test: (s) => /(^|[\s,>+~(])\.-?[A-Za-z_][\w-]*/.test(s) || /[A-Za-z0-9)]\.[A-Za-z_-][\w-]*/.test(s),
    },
    {
        name: "tag-class-selector",
        test: (s) => /\b[a-z][a-z0-9]*\.[A-Za-z_-][\w-]*/.test(s),
    },
    {
        name: "xpath-class",
        test: (s) => /@class\b/.test(s) || /@class\s*[,)\]}]/.test(s),
    },
    {
        name: "nth-pseudo",
        test: (s) => /:nth-(child|of-type|last-child|first-child)\(/.test(s),
    },
    {
        name: "child-combinator",
        test: (s) => />/.test(s),
    },
    {
        name: "text-pseudo",
        test: (s) => /:(text-is|text|text-matches)\(/.test(s),
    },
    {
        name: "has-text",
        test: (s) => /:has-text\(/.test(s),
    },
];

function listFiles(dir) {
    const out = [];

    if (!existsSync(dir)) {
        return out;
    }

    for (const entry of readdirSync(dir, { withFileTypes: true })) {
        const full = join(dir, entry.name);

        if (entry.isDirectory()) {
            out.push(...listFiles(full));
        } else if (/\.ts$/.test(entry.name)) {
            out.push(full);
        }
    }

    return out;
}

function lineAt(source, index) {
    let line = 1;

    for (let i = 0; i < index; i++) {
        if (source[i] === "\n") {
            line++;
        }
    }

    return line;
}

function extractCalls(source) {
    const out = [];

    const patterns = [
        { re: /\.locator\(\s*(['"`])((?:\\.|(?!\1)[\s\S])*?)\1/g, kind: "locator" },
        { re: /\bgetByText\(\s*(['"`])((?:\\.|(?!\1)[\s\S])*?)\1/g, kind: "getByText" },
    ];

    for (const { re, kind } of patterns) {
        let match;

        while ((match = re.exec(source)) !== null) {
            out.push({
                kind,
                selector: match[2].replace(/\s+/g, " ").trim(),
                line: lineAt(source, match.index),
                index: match.index,
            });
        }
    }

    const regexRe = /\bgetByText\(\s*(\/(?:\\.|\[[^\]]*\]|[^/\n])+\/[a-z]*)/g;
    let match;

    while ((match = regexRe.exec(source)) !== null) {
        out.push({ kind: "getByText", selector: match[1], line: lineAt(source, match.index), index: match.index });
    }

    const hasTextRe = /\.filter\(\s*\{[^{}]*?\bhasText\s*:[^{}]*?\}/g;

    while ((match = hasTextRe.exec(source)) !== null) {
        out.push({
            kind: "hasText",
            selector: match[0].replace(/\s+/g, " ").trim(),
            line: lineAt(source, match.index),
            index: match.index,
        });
    }

    return out;
}

function extractSleeps(source) {
    const out = [];
    const re = /\bwaitForTimeout\s*\(/g;
    let match;

    while ((match = re.exec(source)) !== null) {
        out.push({ selector: "waitForTimeout", line: lineAt(source, match.index), index: match.index });
    }

    return out;
}

function maskAttributeValues(selector) {
    return selector.replace(/\[[^\]]*\]/g, "[]").replace(/"[^"]*"|'[^']*'/g, '""');
}

function ruleNamesFor(call) {
    if (call.kind === "getByText") {
        return ["text-locator"];
    }

    if (call.kind === "hasText") {
        return ["has-text"];
    }

    const rules = [];
    const masked = maskAttributeValues(call.selector);

    for (const rule of RULES) {
        const subject = rule.name === "class-selector" || rule.name === "tag-class-selector" ? masked : call.selector;

        if (rule.test(subject)) {
            rules.push(rule.name);
        }
    }

    return rules;
}

function collectViolations() {
    const counts = new Map();
    const selectorFiles = SUITE_DIRS.flatMap((dir) => listFiles(join(ROOT, dir)));
    const sleepFiles = SLEEP_SCAN_DIRS.flatMap((dir) => listFiles(join(ROOT, dir)));
    const selectorSet = new Set(selectorFiles);
    const sleepSet = new Set(sleepFiles);
    const files = [...new Set([...selectorFiles, ...sleepFiles])].sort();

    const add = (rel, rule, selector, line) => {
        const key = JSON.stringify([rel, rule, selector]);

        if (!counts.has(key)) {
            counts.set(key, { file: rel, rule, selector, count: 0, lines: [] });
        }

        const entry = counts.get(key);
        entry.count++;
        entry.lines.push(line);
    };

    for (const full of files) {
        const rel = relative(ROOT, full).split("\\").join("/");
        const source = readFileSync(full, "utf8");

        if (selectorSet.has(full)) {
            for (const call of extractCalls(source)) {
                for (const rule of ruleNamesFor(call)) {
                    add(rel, rule, call.selector, call.line);
                }
            }
        }

        if (sleepSet.has(full)) {
            for (const call of extractSleeps(source)) {
                add(rel, "fixed-sleep", call.selector, call.line);
            }
        }
    }

    return { files, counts };
}

function readAllowlist() {
    if (!existsSync(ALLOWLIST)) {
        return { version: 1, exceptions: [] };
    }

    return JSON.parse(readFileSync(ALLOWLIST, "utf8"));
}

function writeAllowlist(counts, previous) {
    const reasons = new Map((previous.exceptions || []).map((e) => [JSON.stringify([e.file, e.rule, e.selector]), e.reason]));

    const exceptions = [...counts.values()]
        .map((v) => ({
            file: v.file,
            rule: v.rule,
            selector: v.selector,
            count: v.count,
            reason: reasons.get(JSON.stringify([v.file, v.rule, v.selector])) || "legacy: predates the data-testid contract",
        }))
        .sort((a, b) =>
            a.file.localeCompare(b.file) || a.rule.localeCompare(b.rule) || a.selector.localeCompare(b.selector)
        );

    writeFileSync(ALLOWLIST, JSON.stringify({ version: 1, exceptions }, null, 2) + "\n");
    console.log(`lint-e2e-selectors: wrote ${exceptions.length} allowlist exceptions`);
}

function main() {
    const write = process.argv.includes("--write-allowlist");
    const { files, counts } = collectViolations();
    const allowlist = readAllowlist();
    const allowed = new Map(
        (allowlist.exceptions || []).map((e) => [JSON.stringify([e.file, e.rule, e.selector]), e])
    );

    if (write) {
        writeAllowlist(counts, allowlist);
        return;
    }

    const added = [];
    const grown = [];
    const stale = [];

    for (const [key, actual] of counts) {
        const entry = allowed.get(key);

        if (!entry) {
            added.push(actual);
        } else if (actual.count > (entry.count ?? 1)) {
            grown.push({ ...actual, allowed: entry.count ?? 1 });
        }
    }

    for (const [key, entry] of allowed) {
        if (!counts.has(key)) {
            stale.push(entry);
        }
    }

    const byRule = {};

    for (const v of counts.values()) {
        byRule[v.rule] = (byRule[v.rule] || 0) + v.count;
    }

    const totalOccurrences = [...counts.values()].reduce((sum, v) => sum + v.count, 0);

    console.log(`lint-e2e-selectors: scanned ${files.length} files, ${counts.size} distinct selectors, ${totalOccurrences} occurrences`);
    console.log(`lint-e2e-selectors: allowlist ${allowed.size} exceptions (current violations: ${counts.size} distinct)`);

    for (const [rule, count] of Object.entries(byRule).sort()) {
        console.log(`  ${rule}: ${count}`);
    }

    if (added.length || grown.length || stale.length) {
        for (const v of added) {
            console.error(`NEW ${v.file}:${v.lines[0]} [${v.rule}] ${v.selector}`);
        }

        for (const v of grown) {
            console.error(`GROWN ${v.file} [${v.rule}] ${v.selector} (${v.allowed} -> ${v.count})`);
        }

        for (const e of stale) {
            console.error(`STALE allowlist entry (violation removed, shrink the allowlist): ${e.file} [${e.rule}] ${e.selector}`);
        }

        console.error(
            `lint-e2e-selectors: FAIL (${added.length} new, ${grown.length} grown, ${stale.length} stale)`
        );
        process.exit(1);
    }

    if (counts.size < allowed.size) {
        console.error("lint-e2e-selectors: FAIL (violations shrank but allowlist was not shrunk)");
        process.exit(1);
    }

    console.log("lint-e2e-selectors: OK");
}

main();
