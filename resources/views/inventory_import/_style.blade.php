<style>
/* ===== หน้า "นำเข้าไฟล์" — ใช้สีจากธีม MEDFIX+ (--mf-*) ===== */
.imp-sub { color: var(--mf-text-muted, #64748b); margin: .15rem 0 0; }
.imp-steps { display: flex; gap: .5rem; list-style: none; padding: 0; margin: 0 0 1.25rem; counter-reset: s; flex-wrap: wrap; }
.imp-steps li { flex: 1 1 180px; display: flex; align-items: center; gap: .6rem; padding: .7rem .9rem; border-radius: 12px;
  background: #fff; border: 1px solid var(--mf-border, #e6ebf1); color: var(--mf-text-muted, #64748b); font-weight: 500; }
.imp-steps li::before { counter-increment: s; content: counter(s); flex: 0 0 28px; height: 28px; border-radius: 50%;
  display: grid; place-items: center; font-weight: 700; background: var(--mf-border-2, #eef2f6); color: var(--mf-text-2, #475569); }
.imp-steps li.is-active { border-color: var(--mf-primary, #0c7187); color: var(--mf-text, #0f172a); box-shadow: 0 0 0 3px var(--mf-primary-100, #e6f3f7); }
.imp-steps li.is-active::before { background: var(--mf-primary, #0c7187); color: #fff; }
.imp-steps li.is-done::before { content: "✓"; background: var(--mf-success, #178a5a); color: #fff; }
.imp-steps small { display: block; font-weight: 400; color: var(--mf-text-muted, #64748b); }

.imp-drop { border: 2px dashed var(--mf-primary, #0c7187); border-radius: 14px; background: var(--mf-primary-50, #f2f9fb);
  padding: 2rem 1rem; text-align: center; cursor: pointer; transition: background .15s, border-color .15s; position: relative; }
.imp-drop:hover, .imp-drop.is-over { background: var(--mf-primary-100, #e6f3f7); }
.imp-drop:focus-within { outline: 3px solid var(--mf-primary-100, #e6f3f7); }
.imp-drop .imp-drop-icon { font-size: 2.4rem; color: var(--mf-primary, #0c7187); }
.imp-drop input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; }
.imp-drop .imp-file { display: none; margin-top: .75rem; font-weight: 600; color: var(--mf-text, #0f172a); word-break: break-all; }
.imp-drop.has-file .imp-file { display: block; }
.imp-drop.has-file .imp-hint { display: none; }

.imp-check { list-style: none; padding: 0; margin: 0; }
.imp-check li { display: flex; gap: .6rem; padding: .45rem 0; border-bottom: 1px solid var(--mf-border-2, #eef2f6); }
.imp-check li:last-child { border-bottom: 0; }
.imp-check i { color: var(--mf-success, #178a5a); margin-top: .2rem; }
.imp-chip { display: inline-block; padding: .1rem .55rem; margin: .1rem .15rem; border-radius: 999px; font-size: .82rem;
  background: var(--mf-primary-100, #e6f3f7); color: var(--mf-primary-dark, #085468); }

.imp-rule { height: 100%; border-radius: 14px; padding: 1rem; background: #fff; border: 1px solid var(--mf-border, #e6ebf1); }
.imp-rule .imp-rule-icon { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 1.1rem; margin-bottom: .5rem; }
.imp-rule h3 { font-size: 1rem; font-weight: 700; margin: 0 0 .25rem; }
.imp-rule p { margin: 0; color: var(--mf-text-2, #475569); font-size: .92rem; }
.imp-ic-info { background: var(--mf-info-100, #e3f2f9); color: var(--mf-info, #0e7da0); }
.imp-ic-ok { background: var(--mf-success-100, #e7f6ef); color: var(--mf-success, #178a5a); }
.imp-ic-warn { background: var(--mf-warning-100, #fef3e2); color: var(--mf-warning, #b45309); }

.imp-stat { border-radius: 14px; padding: .9rem 1rem; background: #fff; border: 1px solid var(--mf-border, #e6ebf1); height: 100%; }
.imp-stat .n { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }
.imp-stat .l { color: var(--mf-text-muted, #64748b); font-size: .9rem; }
.imp-stat i { float: right; font-size: 1.3rem; opacity: .8; }

.imp-sticky { position: sticky; bottom: 0; z-index: 5; background: rgba(255,255,255,.96); backdrop-filter: blur(6px);
  border-top: 1px solid var(--mf-border, #e6ebf1); padding: .75rem 1rem; border-radius: 14px 14px 0 0; box-shadow: 0 -6px 20px rgba(15,23,42,.06); }
.imp-table-cols td:first-child { white-space: nowrap; }
.btn .spinner-border { width: 1rem; height: 1rem; border-width: .15em; vertical-align: -2px; }
</style>
