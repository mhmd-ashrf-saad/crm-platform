// Module scope: a per-instance `<script setup>` counter restarts at 1 and collides across dialogs.
let sequence = 0;

export function nextId(prefix) {
    sequence += 1;

    return `${prefix}-${sequence}`;
}
