<style>
/* Mesmo ritmo visual da listagem de usuários; escopo exclusivo de redes e unidades. */
#va-list .va-search{padding:12px 16px;margin-block:14px}
#va-list .va-search :is(input,select,button,a){padding-block:9px}
#va-list .va-search form{align-items:stretch}
#va-list .va-table{margin-block:0}
#va-list table{width:100%;min-width:850px}
#va-list th{height:40px;padding:6px 14px;white-space:nowrap}
#va-list td:not([colspan]){height:60px;padding:6px 14px;font-size:14px;line-height:19px;vertical-align:middle;overflow-wrap:anywhere}
#va-list td p{margin-block:0}
#va-list td p+p{font-size:13px}
#va-list .va-identity{display:flex;align-items:center;gap:12px;min-width:0}
#va-list .va-initial{display:grid;place-items:center;flex:none;width:34px;height:34px;border-radius:50%;background:#d1fae5;color:#047857;font-size:14px;font-weight:600}
#va-list .va-name{min-width:0}
#va-list td:last-child{white-space:nowrap}
#va-list td:last-child :is(button,a){padding:6px 9px;white-space:nowrap}
#va-list .va-pages,#va-list .va-pages div{display:flex;align-items:center;gap:10px}
#va-list .va-pages{justify-content:space-between;min-height:50px;padding:6px 14px;border-top:1px solid #e2e8f0;color:#475569;font-size:13px}
#va-list .va-pages :is(a,[aria-disabled]){padding:6px 10px;border:1px solid #dbe4eb;border-radius:7px}
#va-list .va-pages a{color:#047857;font-weight:600}
#va-list .va-pages a:hover{background:#ecfdf5}
#va-list [aria-disabled]{opacity:.5}
#va-list :is(a,button):focus-visible{outline:2px solid #059669;outline-offset:2px}
@media(max-height:780px){
    #va-list td:not([colspan]){height:54px}
    #va-list .va-search{padding:8px 12px;margin-block:10px}
}
@media(max-width:740px){
    #va-list .va-pages{flex-wrap:wrap;justify-content:center}
}
</style>
