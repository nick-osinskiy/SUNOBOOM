  :root{color-scheme:dark;font-family:system-ui,sans-serif;background:#100d17;color:#f9f4ff}
  *{box-sizing:border-box}
  body{min-height:100vh;min-height:100svh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 28% 14%,#3a183b 0,transparent 55%),#100d17}
  main{width:min(100%,420px);padding:clamp(24px,6vw,38px);background:#1c1627;border:1px solid #4b3653;border-radius:24px;box-shadow:0 22px 90px #08050b96}
  .brand-logo{display:block;width:190px;max-width:100%;height:auto}
  h1{font-size:clamp(1.65rem,6vw,2.1rem);margin:20px 0 8px;line-height:1.12}
  p{margin:0 0 24px;color:#cfbed8;line-height:1.45}
  label{display:block;margin:16px 0 6px;font-weight:650}
  input,button{width:100%;min-height:48px;border-radius:11px;font:inherit}
  input{padding:11px 13px;color:inherit;border:1px solid #715d78;background:#15101f;font-size:16px}
  button{margin-top:22px;border:0;background:#fa70b0;color:#230c20;font-weight:800;cursor:pointer}
  :focus-visible{outline:3px solid #fa8cc0;outline-offset:3px}
  [role=alert]{padding:10px 12px;margin:0;background:#3a1830;border:1px solid #a5507c;border-radius:10px;color:#ffd8e8}
  .secondary{display:block;margin-top:16px;text-align:center;color:#ffc1e1;text-underline-offset:3px}
  .optional{font-weight:400;color:#cfbed8}
  textarea{display:block;width:100%;min-height:92px;padding:11px 13px;color:inherit;border:1px solid #715d78;background:#15101f;font:inherit;font-size:16px;border-radius:11px;resize:vertical}
  .success{margin:16px 0;padding:12px;border:1px solid #5d8970;background:#1b3028;border-radius:10px;color:#e1f6e7}
  main.wide{width:min(100%,720px)}
  .admin-bar{display:flex;align-items:baseline;gap:18px;flex-wrap:wrap;margin:18px 0}
  .admin-bar a,.admin-nav a,.entry a{color:#ffc1e1;text-underline-offset:3px}
  .admin-bar [aria-current]{font-weight:800}
  .entry{padding:16px 0;border-top:1px solid #4b3653;overflow-wrap:anywhere}
  .entry p{margin:8px 0;white-space:pre-wrap}
  .entry time{display:block;color:#cfbed8;font-size:.9rem;margin-top:4px}
  .entry button{width:auto;margin-top:6px;padding:8px 12px}
  .admin-nav{display:flex;gap:18px;flex-wrap:wrap}
  .entry-actions{display:flex;gap:10px;flex-wrap:wrap}
  .entry .reject{background:transparent;border:1px solid #b95b8f;color:#ffd4e9}
  .entry .reject:hover{background:#471e37}
  .entry .decision{font-weight:750;color:#cfbed8}
  .entry .decision.approved{color:#a7ebc3}
  .entry .decision.rejected{color:#ffb6d1}
  .decision-form{margin-top:14px;padding:16px;border:1px solid #715d78;border-radius:12px;background:#241b30;color:#f9f4ff}
  .decision-form[hidden]{display:none}
  .decision-form h2{margin:0 0 12px;font-size:1.45rem}
  .decision-form .recipient{overflow-wrap:anywhere}
  .decision-form .reason-help{font-size:.875rem;color:#cfbed8}
  .decision-form .entry-actions{margin-top:14px}
  .decision-form select{width:100%;min-height:44px;padding:8px 12px;color:inherit;border:1px solid #715d78;background:#15101f;border-radius:11px;font:inherit}
  .decision-history{margin:14px 0 0;padding-left:12px;border-left:2px solid #715d78}
  .delete-confirm{display:flex;align-items:center;gap:8px;cursor:pointer}
  .delete-confirm input[type="checkbox"]{width:18px;height:18px;min-height:0;margin:0;padding:0;flex:none}
  .decision-history summary{cursor:pointer;color:#ffc1e1}
  .admin-header{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid #4b3653}
  .admin-header .brand-logo{width:170px}
  .admin-main-nav{gap:8px 12px}
  .admin-main-nav a{display:inline-flex;align-items:center;min-height:44px}
  .admin-main-nav [aria-current]{color:#fff6fc;font-weight:800}
  .admin-module{padding:20px;border:1px solid #52405e;border-radius:16px;background:#21182d}
  .admin-module h2{font-size:1.2rem;margin:0 0 14px}
  .admin-module p{margin:14px 0}
  .admin-counts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .admin-counts a{display:flex;flex-direction:column;gap:4px;padding:12px;border:1px solid #594565;border-radius:11px;color:#ffc1e1;text-underline-offset:3px}
  .admin-counts strong{color:#f9f4ff;font-size:1.55rem;text-decoration:none}
  .admin-primary{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:8px 14px;border-radius:11px;color:#230c20;background:#fa70b0;text-decoration:none;font-weight:800}
body.access-entry {
  background: #0b1424 url('/assets/login-midnight-fabric.webp') repeat center top / 960px 960px;
}
body.access-entry main {
  border-color: #42435b;
  box-shadow: 0 22px 85px #03060ec9;
}
body.access-entry form input { min-height: 40px; padding-block: 8px; }
body.access-entry form button[type="submit"] { margin-top: 40px; }
@media (pointer: coarse) {
  body.access-entry form input { min-height: 44px; }
}
body.access-entry form input[type="email"] + label[for="password"] { margin-top: 7px; }
@media (forced-colors: active) {
  body.access-entry { background: Canvas; }
}
