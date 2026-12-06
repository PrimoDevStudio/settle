@once
<style>
.settle {
    --settle-accent: #3730a3;
    --settle-ink: #18181b;
    --settle-muted: #6b6b73;
    --settle-line: #e4e4e7;
    --settle-panel: #ffffff;
    --settle-soft: #f6f6f8;
    --settle-good: #15803d;
    --settle-warn: #b45309;
    --settle-bad: #b91c1c;
    --settle-radius: 12px;
    color: var(--settle-ink);
    font: inherit;
    line-height: 1.5;
}
.settle *, .settle *::before, .settle *::after { box-sizing: border-box; }
.settle h2 { font-size: 1.05rem; font-weight: 600; margin: 0 0 .75rem; }
.settle p { margin: 0; }
.settle.settle-stack > * + *, .settle .settle-stack > * + * { margin-top: 1.75rem; }
.settle .settle-panel { background: var(--settle-panel); border: 1px solid var(--settle-line); border-radius: var(--settle-radius); padding: 1.25rem 1.5rem; }
.settle .settle-muted { color: var(--settle-muted); }
.settle .settle-flash { border-radius: 10px; padding: .75rem 1rem; font-size: .95rem; }
.settle .settle-flash.is-status { background: #ecfdf3; color: #14532d; }
.settle .settle-flash.is-error { background: #fef2f2; color: #7f1d1d; }
.settle .settle-btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: 9px; border: 1px solid var(--settle-ink); background: var(--settle-ink); color: #fff; font: inherit; font-weight: 600; font-size: .92rem; padding: .55rem 1rem; cursor: pointer; text-decoration: none; }
.settle .settle-btn:hover { opacity: .9; }
.settle .settle-btn.is-quiet { background: transparent; color: var(--settle-ink); border-color: var(--settle-line); }
.settle .settle-btn.is-danger { background: transparent; color: var(--settle-bad); border-color: #f3c7c7; }
.settle .settle-btn[disabled] { opacity: .5; cursor: default; }
.settle .settle-link { color: var(--settle-accent); font-weight: 600; text-decoration: none; }
.settle .settle-link:hover { text-decoration: underline; }
.settle .settle-plans { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
.settle .settle-plan { display: flex; flex-direction: column; gap: .9rem; background: var(--settle-panel); border: 1px solid var(--settle-line); border-radius: var(--settle-radius); padding: 1.4rem; }
.settle .settle-plan.is-highlight { border-color: var(--settle-accent); box-shadow: 0 0 0 1px var(--settle-accent); }
.settle .settle-plan.is-current { background: var(--settle-soft); }
.settle .settle-plan-name { font-weight: 600; font-size: 1.05rem; }
.settle .settle-price { font-size: 1.9rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; }
.settle .settle-price small { font-size: .9rem; font-weight: 500; color: var(--settle-muted); letter-spacing: 0; }
.settle .settle-features { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; font-size: .93rem; }
.settle .settle-features li { padding-left: 1.4rem; position: relative; }
.settle .settle-features li::before { content: ""; position: absolute; left: .15rem; top: .45em; width: .7rem; height: .4rem; border-left: 2px solid var(--settle-accent); border-bottom: 2px solid var(--settle-accent); transform: rotate(-45deg); }
.settle .settle-plan form { margin-top: auto; }
.settle .settle-plan .settle-btn { width: 100%; }
.settle .settle-status { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.settle .settle-pill { display: inline-block; border-radius: 999px; padding: .1rem .6rem; font-size: .8rem; font-weight: 600; background: #dcfce7; color: var(--settle-good); }
.settle .settle-pill.is-warn { background: #fef3c7; color: var(--settle-warn); }
.settle .settle-pill.is-bad { background: #fee2e2; color: var(--settle-bad); }
.settle .settle-pill.is-neutral { background: var(--settle-soft); color: var(--settle-muted); }
.settle .settle-rows { display: grid; gap: .35rem; margin-top: .9rem; font-size: .95rem; }
.settle .settle-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.1rem; }
.settle .settle-actions form { margin: 0; }
.settle table { width: 100%; border-collapse: collapse; font-size: .93rem; }
.settle th { text-align: left; font-weight: 600; color: var(--settle-muted); padding: 0 0 .5rem; }
.settle td { padding: .6rem 0; border-top: 1px solid var(--settle-line); }
.settle td.is-num, .settle th.is-num { text-align: right; font-variant-numeric: tabular-nums; }
</style>
@endonce
