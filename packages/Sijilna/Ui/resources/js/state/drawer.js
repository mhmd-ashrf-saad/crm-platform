import { reactive } from 'vue';

export const drawerState = reactive({
    open: false,
    collapsed: false,
    width: 220,
    initialized: false,
});

export const DRAWER_LIMITS = { min: 180, max: 350, collapsed: 48, fallback: 220 };
