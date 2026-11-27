<style>
    .kpi-scale-layout {
        display: block;
        width: min(100%, calc(var(--score-count) * 56px));
        max-width: 100%;
    }

    .kpi-scale-options {
        display: grid;
        width: 100%;
        max-width: 100%;
        align-items: center;
        grid-template-columns: repeat(var(--score-count), minmax(0, 1fr));
        gap: 4px;
    }

    .kpi-scale-option {
        width: 44px;
        max-width: 100%;
        justify-self: center;
    }

    .kpi-scale-radio {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
        border: 0;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
    }

    .kpi-scale-box {
        position: relative;
        display: inline-flex;
        width: 100%;
        height: 36px;
        align-items: center;
        justify-content: center;
        border: 1px solid color-mix(in srgb, var(--score-color) 38%, var(--c-white));
        border-radius: 6px;
        background: color-mix(in srgb, var(--score-color) 14%, var(--c-white));
        color: var(--score-color);
        cursor: default;
        font-size: 12px;
        font-weight: 600;
        line-height: 1;
    }

    .kpi-scale-radio:checked + .kpi-scale-option .kpi-scale-box {
        background-color: var(--score-color);
        border-color: var(--score-color);
        color: var(--score-ink);
        box-shadow: 0 0 0 2px var(--c-white), 0 0 0 3px var(--c-teal);
        transform: scale(1.06);
        z-index: 2;
    }

    .kpi-scale-radio:checked + .kpi-scale-option[data-score-level="sedang"] .kpi-scale-box {
        background-color: var(--c-warn-bg);
        border-color: var(--c-warn);
        color: var(--c-navy);
    }

    .kpi-scale-check {
        position: absolute;
        top: 2px;
        right: 2px;
        width: 9px;
        height: 9px;
        opacity: 0;
    }

    .kpi-scale-radio:checked + .kpi-scale-option .kpi-scale-box .kpi-scale-check {
        opacity: 1;
    }

    .kpi-scale-ranges {
        display: flex;
        width: 100%;
        gap: 4px;
        margin-top: 3px;
    }

    .kpi-scale-range {
        display: flex;
        min-width: 0;
        height: 18px;
        flex: var(--range-count) 1 0%;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border-radius: 3px;
        background: color-mix(in srgb, var(--range-color) 14%, var(--c-white));
        color: var(--range-color);
        font-size: 9px;
        line-height: 1;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .kpi-scale-meta {
        display: block;
        margin-top: 2px;
    }

    .kpi-scale-selected {
        display: block;
        margin-top: 3px;
        color: var(--text-secondary);
        font-size: 10px;
        line-height: 1.2;
        white-space: normal;
    }

    @media (max-width: 640px) {
        .kpi-scale-layout {
            width: 100%;
        }

        .kpi-scale-options {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 4px;
        }

        .kpi-scale-option {
            width: 100%;
            max-width: 44px;
        }

        .kpi-scale-box {
            height: 44px;
        }

        .kpi-scale-ranges {
            display: none;
        }

        .kpi-scale-meta {
            margin-top: 0;
        }
    }
</style>
