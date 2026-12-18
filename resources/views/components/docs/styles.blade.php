{{-- Styles shared by printable documents (receipt voucher, invoice, reports). Scoped to .qdoc. --}}
<style>
.qdoc{--navy:#0c1a2d;--navy7:#1f3455;--gold:#e09a15;--gold6:#c07c0c;--soft:#4a5a72;--line:rgba(192,124,12,.28);--ivory:#fffcf5;
  position:relative;overflow:hidden;background:#fff;color:var(--navy);font-family:'Tajawal',sans-serif;direction:rtl;text-align:right;line-height:1.5}
.qdoc *{box-sizing:border-box;margin:0;padding:0}
.qdoc.a4{width:794px;height:1123px}
.qdoc.a5l{width:1123px;height:794px}
.qdoc .frame{position:absolute;inset:18px;border:1.5px solid var(--gold);border-radius:18px}
.qdoc .frame2{position:absolute;inset:24px;border:1px solid var(--line);border-radius:14px}
.qdoc .lattice{position:absolute;inset:0;opacity:.05;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='44' height='44' viewBox='0 0 44 44'%3E%3Cpath d='M22 3l5.5 13.5L41 22l-13.5 5.5L22 41l-5.5-13.5L3 22l13.5-5.5z' fill='none' stroke='%23e09a15'/%3E%3C/svg%3E")}
.qdoc .wm{position:absolute;left:50%;top:52%;width:430px;transform:translate(-50%,-50%);opacity:.045}
.qdoc.a5l .wm{width:380px}
.qdoc .in{position:relative;height:100%;padding:46px 54px 40px;display:flex;flex-direction:column}
.qdoc.a5l .in{padding:44px 60px 34px}
.qdoc .head{display:flex;align-items:center;gap:18px}
.qdoc .head .logo{width:104px;height:88px}
.qdoc .brand{flex:1}
.qdoc .brand .ar{font-family:'El Messiri',serif;font-weight:700;font-size:25px;line-height:1.25;white-space:nowrap}
.qdoc .brand .en{font-family:'Cormorant Garamond',serif;font-weight:700;font-size:11.5px;letter-spacing:.3em;white-space:nowrap;color:var(--soft);margin-top:2px}
.qdoc .contact{font-size:13.5px;font-weight:500;color:var(--navy7);display:flex;flex-direction:column;gap:7px;align-items:flex-start}
.qdoc .contact div{display:flex;align-items:center;gap:7px;white-space:nowrap}
.qdoc .contact svg{width:15px;height:15px;color:var(--gold6);flex:none}
.qdoc .num{font-weight:700;font-variant-numeric:tabular-nums;unicode-bidi:isolate;direction:ltr;display:inline-block}
.qdoc .rule{display:flex;align-items:center;gap:10px;margin:18px 0 16px}
.qdoc.a5l .rule{margin:12px 0 10px}
.qdoc .rule i{flex:1;height:1px;background:linear-gradient(90deg,transparent,var(--gold))}
.qdoc .rule i:last-child{background:linear-gradient(90deg,var(--gold),transparent)}
.qdoc .titlebar{display:flex;align-items:center;justify-content:space-between}
.qdoc .title{text-align:center}
.qdoc .title .ar{font-family:'El Messiri',serif;font-weight:700;font-size:30px;line-height:1.2}
.qdoc .title .en{font-family:'Cormorant Garamond',serif;font-weight:700;font-size:12px;letter-spacing:.34em;color:var(--gold6)}
.qdoc .meta{border:1px solid var(--line);border-radius:12px;padding:8px 14px;min-width:170px;background:var(--ivory)}
.qdoc .meta .k{font-size:11.5px;font-weight:700;color:var(--gold6)}
.qdoc .meta .v{font-size:20px;line-height:1.15;letter-spacing:.04em}
.qdoc .qf{display:flex;align-items:baseline;gap:12px;padding:13px 4px;border-bottom:1px dashed var(--line)}
.qdoc.a5l .qf{padding:10px 4px}
.qdoc .qf .k{flex:none;width:150px;font-weight:700;font-size:14.5px;color:var(--gold6)}
.qdoc .qf .v{flex:1;font-size:17px;font-weight:500}
.qdoc .two{display:grid;grid-template-columns:1fr 1fr;column-gap:28px}
.qdoc .amount{display:flex;align-items:stretch;gap:14px;margin:16px 0 6px}
.qdoc.a5l .amount{margin:10px 0 2px}
.qdoc .amount .big{flex:none;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:10px 26px;border-radius:14px;background:var(--navy);color:#f3d88f}
.qdoc .amount .big small{font-size:11.5px;font-weight:700;color:#e9b03c}
.qdoc .amount .big b{font-size:32px;line-height:1.1}
.qdoc .words{flex:1;display:flex;flex-direction:column;justify-content:center;border:1px solid var(--line);border-radius:14px;padding:10px 16px;background:var(--ivory)}
.qdoc .words small{font-size:11.5px;font-weight:700;color:var(--gold6)}
.qdoc .words div{font-size:18px;font-weight:700}
.qdoc .checks{display:flex;gap:22px}
.qdoc .check{display:inline-flex;align-items:center;gap:7px;font-size:16px;font-weight:500}
.qdoc .box{width:17px;height:17px;border:1.6px solid var(--gold6);border-radius:4px;display:grid;place-items:center}
.qdoc .box.on{background:var(--gold6)}
.qdoc .box.on:after{content:'';width:8px;height:4.5px;border:solid #fff;border-width:0 0 2px 2px;transform:rotate(-45deg) translate(1px,-1px)}
.qdoc .mini{margin-top:16px;display:grid;grid-template-columns:repeat(4,1fr);border:1px solid var(--line);border-radius:12px;overflow:hidden;background:var(--ivory)}
.qdoc.a5l .mini{margin-top:10px}
.qdoc .mini div{padding:9px 12px;border-inline-start:1px solid var(--line)}
.qdoc .mini div:first-child{border:0}
.qdoc .mini small{display:block;font-size:11.5px;font-weight:700;color:var(--gold6)}
.qdoc .mini b{font-size:18px}
.qdoc .sign{margin-top:auto;display:flex;justify-content:space-between;align-items:flex-end;padding:0 6px}
.qdoc .sign .who{font-size:13.5px;font-weight:700;color:var(--gold6)}
.qdoc .sign .name{font-family:'El Messiri',serif;font-weight:700;font-size:16px;margin-top:2px}
.qdoc .sig{height:80px;margin-top:6px;display:block}
.qdoc.a5l .sig{height:68px}
.qdoc .stamp{transform:rotate(-6deg);display:block}
.qdoc .foot{margin-top:18px;border-top:1px solid var(--line);padding-top:9px;display:flex;justify-content:space-between;font-size:11px;color:var(--soft)}
.qdoc.a5l .foot{margin-top:8px}
.qdoc table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-top:18px}
.qdoc th{background:var(--navy);color:#f3d88f;font-size:13px;font-weight:700;padding:10px 12px;text-align:right}
.qdoc td{padding:13px 12px;font-size:15.5px;border-top:1px solid var(--line);vertical-align:top}
.qdoc tr:nth-child(even) td{background:var(--ivory)}
.qdoc td.n,.qdoc th.n{width:44px;text-align:center}
.qdoc td.amt,.qdoc th.amt{width:150px;text-align:left}
.qdoc .totals{display:flex;gap:18px;margin-top:16px;align-items:flex-start}
.qdoc .sum{width:300px;border:1px solid var(--line);border-radius:12px;overflow:hidden}
.qdoc .sum div{display:flex;justify-content:space-between;padding:8px 14px;font-size:14px;border-top:1px solid var(--line)}
.qdoc .sum div:first-child{border:0}
.qdoc .sum div b{font-size:16px}
.qdoc .sum .grand{background:var(--navy);color:#f3d88f;font-weight:700}
.qdoc .sum .grand b{font-size:19px}
.qdoc .pill{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:3px 12px;font-size:12.5px;font-weight:700}
.qdoc .cancelled{position:absolute;left:50%;top:46%;transform:translate(-50%,-50%) rotate(-18deg);border:5px solid #be123c;color:#be123c;border-radius:16px;padding:6px 34px;font-family:'El Messiri',serif;font-weight:700;font-size:64px;opacity:.75}
/* financial report */
.qdoc .tiles{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-top:16px}
.qdoc .tile{border:1px solid var(--line);border-radius:14px;padding:12px 16px;background:var(--ivory)}
.qdoc .tile small{display:block;font-size:12px;font-weight:700;color:var(--gold6)}
.qdoc .tile b{display:block;font-size:24px;line-height:1.25}
.qdoc .tile i{display:block;font-style:normal;font-size:11.5px;color:var(--soft)}
.qdoc .tile.dark{background:var(--navy);color:#f3d88f;border-color:var(--navy)}
.qdoc .tile.dark small{color:#e9b03c}.qdoc .tile.dark i{color:#c9d2e0}
.qdoc .sec{font-family:'El Messiri',serif;font-weight:700;font-size:17px;margin:16px 0 6px}
.qdoc table.rep{margin-top:0}
.qdoc table.rep th{font-size:12px;padding:7px 10px}
.qdoc table.rep td{font-size:12.5px;padding:6px 10px}
.qdoc .bars{margin-top:6px;display:flex;flex-direction:column;gap:7px}
.qdoc .bars div{display:grid;grid-template-columns:150px minmax(0,1fr) 110px;align-items:center;gap:10px;font-size:13px}
.qdoc .bars span.b{display:block;height:12px;border-radius:999px;background:linear-gradient(90deg,#e09a15,#c07c0c)}
.qdoc .pageno{font-size:11px;color:var(--soft)}
</style>
