<style>
/* Escopo exclusivo de Funções e Permissões. O header/sidebar global não é alterado. */
main>div:has(>.vrp-shell){padding-top:16px;padding-bottom:16px}
.vrp-shell{--vrp-green:#047857;--vrp-border:#dbe4e7;--vrp-muted:#64748b;display:flex;flex-direction:column;gap:10px;min-width:0;max-width:1660px;margin:auto;color:#172b3a;font-size:14px;line-height:1.4}
.vrp-shell[data-fit]{height:calc(100dvh - var(--vt-topo-altura,90px) - 35px);min-height:300px}
.vrp-shell [hidden]{display:none!important}
.vrp-head,.vrp-row,.vrp-toolbar,.vrp-footer,.vrp-context,.vrp-actions{display:flex;align-items:center;gap:12px;min-width:0}
.vrp-head,.vrp-toolbar,.vrp-footer{justify-content:space-between;flex-wrap:wrap;flex-shrink:0}
.vrp-head h1{font-size:20px;font-weight:650;line-height:1.25;margin:0}
.vrp-muted,.vrp-help{color:var(--vrp-muted);font-size:12px}
.vrp-context{border:1px solid #a7f3d0;background:#ecfdf5;color:#065f46;border-radius:9px;padding:7px 10px;flex-wrap:wrap}
.vrp-context span{font-size:12px;max-width:100%;overflow-wrap:anywhere}
.vrp-panel{border:1px solid var(--vrp-border);border-radius:12px;background:white;box-shadow:0 1px 2px #172b3a0b;min-width:0}
.vrp-body{padding:16px}
.vrp-flex{display:flex;flex-direction:column;min-height:0;flex:1;gap:8px}
.vrp-scroll{overflow:auto;overscroll-behavior:contain;scrollbar-width:thin;min-height:0;flex:1}
.vrp-field{display:flex;flex-direction:column;gap:4px;min-width:0;flex:1}
.vrp-field>span,.vrp-field>label{font-weight:600;font-size:13px}
.vrp-shell input:not([type=checkbox]):not([type=radio]):not([type=hidden]),.vrp-shell select,.vrp-shell textarea{border:1px solid #cbd5e1;border-radius:8px;background:white;color:#172b3a;padding:7px 10px;font:inherit;min-width:0;max-width:100%;width:100%;min-height:34px}
.vrp-shell textarea{min-height:58px;resize:vertical}
.vrp-shell input[type=checkbox]{accent-color:var(--vrp-green);width:17px;height:17px;cursor:pointer}
.vrp-shell input:focus-visible,.vrp-shell select:focus-visible,.vrp-shell button:focus-visible,.vrp-shell a:focus-visible{outline:2px solid #10b981;outline-offset:2px}
.vrp-btn{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:8px 13px;background:white;border:1px solid #cbd5e1;color:#334155;border-radius:8px;text-decoration:none;font-weight:600;font-size:13px;white-space:nowrap;cursor:pointer;min-height:35px}
.vrp-btn:hover{border-color:#047857;color:#047857;background:#f0fdf4}
.vrp-btn-primary{background:var(--vrp-green);color:white;border-color:var(--vrp-green)}
.vrp-btn-primary:hover{background:#065f46;color:white}
.vrp-btn:disabled{opacity:.56;cursor:not-allowed}
.vrp-link{font-size:13px;font-weight:600;color:#047857;text-decoration:none}
.vrp-link:hover{text-decoration:underline}
.vrp-badge{display:inline-flex;align-items:center;gap:4px;white-space:nowrap;padding:3px 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:600}
.vrp-badge[data-state=allow]{background:#dcfce7;color:#166534}
.vrp-badge[data-state=deny]{background:#fee2e2;color:#991b1b}
.vrp-badge[data-scope=global]{background:#eff6ff;color:#1d4ed8}
.vrp-badge[data-scope=network]{background:#fffbeb;color:#92400e}
.vrp-badge[data-scope=unit]{background:#ecfdf5;color:#047857}
.vrp-legend{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12px;color:#64748b}
.vrp-errors{max-height:100px;overflow:auto;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;padding:7px 10px;border-radius:8px;font-size:12px}
.vrp-tabs{display:flex;align-items:center;gap:5px;overflow-x:auto;min-width:0;flex-shrink:0;padding:4px 1px;scrollbar-width:thin}
.vrp-tabs button{flex:none;white-space:nowrap;border:1px solid #dbe4e7;background:white;color:#40566a;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:600;cursor:pointer}
.vrp-tabs button[aria-selected=true]{background:#047857;border-color:#047857;color:white}
.vrp-subtabs button[aria-selected=true]{background:#d1fae5;border-color:#34d399;color:#065f46}
.vrp-tabs button[data-changed]:after{content:' •';color:#d97706;font-weight:bold}
.vrp-tabs button[aria-selected=true][data-changed]:after{color:#fde68a}
.vrp-table{width:100%;border-collapse:separate;border-spacing:0;text-align:left;font-size:13px}
.vrp-table th,.vrp-table td{padding:7px 11px;border-bottom:1px solid #edf1f3;vertical-align:middle}
.vrp-table th{position:sticky;top:0;z-index:2;background:#f1f5f9;color:#526577;font-size:12px;font-weight:600}
.vrp-table tbody tr:last-child td{border-bottom:0}
.vrp-table tbody tr:hover{background:#f8fafc}
.vrp-table td>small{display:block;color:#64748b;font-size:11px}
.vrp-table .vrp-permission{font-weight:550;overflow-wrap:anywhere}
.vrp-table td.vrp-status{width:120px}
.vrp-table td.vrp-override{width:160px}
.vrp-table select[data-state=allow]{background:#f0fdf4;border-color:#86efac;color:#166534}
.vrp-table select[data-state=deny]{background:#fef2f2;border-color:#fca5a5;color:#991b1b}
.vrp-table select:disabled{opacity:.76;cursor:not-allowed}
.vrp-table tr[data-dirty]{background:#fffbeb}
.vrp-footer{border:1px solid var(--vrp-border);background:white;border-radius:10px;padding:8px 12px;box-shadow:0 1px 4px #172b3a0b}
.vrp-footer .vrp-pending{font-size:12px;font-weight:600;color:#a16207}
.vrp-search{display:flex;gap:6px;align-items:center;max-width:320px;flex:1}
.vrp-filter-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px;flex-shrink:0}
.vrp-search-toolbar .vrp-search{max-width:none;min-width:150px}
.vrp-context.vrp-context-unit,.vrp-context.vrp-context-default{width:100%;align-items:flex-start;gap:3px 14px;padding:9px 12px;line-height:1.35}
.vrp-context.vrp-context-default{background:#fffbeb;border-color:#fde68a;color:#854d0e}
.vrp-context-label{font-size:12px;font-weight:650;flex-basis:100%}
.vrp-context strong{overflow-wrap:anywhere}
.vrp-default-line [data-state=allow]{color:#166534}
.vrp-default-line [data-state=deny]{color:#991b1b}
.vrp-footer .vrp-pending:not([data-changed]){color:#64748b}
.vrp-permission-table{table-layout:fixed}
.vrp-permission-table th:first-child{width:auto}
.vrp-permission-table th:nth-child(2){width:clamp(130px,24%,230px)}
.vrp-permission-table th:nth-child(3){width:clamp(100px,18%,170px)}
.vrp-permission-table td.vrp-override,.vrp-permission-table td.vrp-status{width:auto}
.vrp-permission-table td{overflow-wrap:anywhere}
.vrp-permission-table td.vrp-override select{width:100%}
.vrp-pager{display:flex;align-items:center;gap:5px;flex-wrap:wrap;font-size:12px}
.vrp-pager a,.vrp-pager span{padding:5px 9px;border:1px solid #dbe4e7;border-radius:7px}
.vrp-pager [aria-current=page]{background:#047857;color:white;border-color:#047857}
.vrp-empty{padding:20px;text-align:center;color:#64748b}
.vrp-details-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.vrp-span{grid-column:1/-1}
.vrp-role-name{font-weight:600;color:#172b3a}
.vrp-role-desc{max-width:540px;line-height:1.25;overflow-wrap:anywhere}
.vrp-inline-note{padding:6px 9px;border:1px solid #fde68a;color:#854d0e;background:#fffbeb;border-radius:7px;font-size:12px}
@media(max-width:760px){.vrp-head,.vrp-toolbar{align-items:flex-start}.vrp-actions{flex-wrap:wrap}.vrp-table th,.vrp-table td{padding:6px 7px}.vrp-table{min-width:560px}.vrp-details-grid{grid-template-columns:1fr}.vrp-row{flex-wrap:wrap}.vrp-field{flex:1 1 150px}.vrp-shell[data-fit]{min-height:330px}}
@media(max-width:760px){.vrp-permission-table{min-width:0}.vrp-search-toolbar{gap:5px}.vrp-search-toolbar .vrp-search{flex:1 1 100%}.vrp-search-toolbar [data-vrp-count]{font-size:11px}.vrp-permission-table th:nth-child(2){width:37%}.vrp-permission-table th:nth-child(3){width:25%}}
@media(max-width:520px){.vrp-filter-grid{gap:5px}.vrp-permission-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.vrp-permission-table,.vrp-permission-table tbody{display:block}.vrp-permission-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);border-bottom:1px solid #edf1f3;padding:6px}.vrp-permission-table td{display:block;border:0;padding:4px 6px}.vrp-permission-table td:first-child{grid-column:1/-1}.vrp-permission-table td[data-label]::before{content:attr(data-label);display:block;font-size:11px;color:#64748b;margin-bottom:3px}.vrp-permission-table td.vrp-empty{grid-column:1/-1}.vrp-footer{gap:6px}.vrp-footer .vrp-actions{margin-left:auto}.vrp-context.vrp-context-unit,.vrp-context.vrp-context-default{padding:6px 9px}.vrp-shell[data-fit]{min-height:400px}}
/* Janela opcional de cópia: as alterações só chegam ao banco pelo formulário existente. */
.vrp-model-dialog{position:fixed;inset:0;margin:auto;width:min(530px,calc(100vw - 30px));max-height:90dvh;border:1px solid #dbe4e7;border-radius:14px;padding:0;background:white;color:#172b3a;box-shadow:0 20px 65px #172b3a38}
.vrp-model-dialog::backdrop{background:#172b3a65;backdrop-filter:blur(2px)}
.vrp-model-head,.vrp-model-foot,.vrp-model-body{padding:14px 17px}
.vrp-model-head{display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid #dbe4e7}
.vrp-model-head h2{font-size:17px;font-weight:650}
.vrp-model-body{display:grid;gap:13px}
.vrp-model-foot{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;border-top:1px solid #dbe4e7}
/* Seleção do alvo: formulário GET separado da gravação das permissões. */
.vrp-config-context{padding:10px 12px;flex-shrink:0}
.vrp-context-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px 12px}
.vrp-context-role{grid-column:1/-1}
.vrp-config-context [data-context-submit]{margin-top:8px}
.vrp-shell select:disabled:not([data-state]){background:#f1f5f9;color:#64748b;cursor:not-allowed}
.vrp-mode-toolbar{gap:5px 10px}
.vrp-shell:has(.vrp-config-context)[data-fit]{min-height:600px}
@media(max-width:520px){
 .vrp-config-context{padding:8px}
 .vrp-context-grid{grid-template-columns:minmax(0,1fr);gap:7px}
 .vrp-shell:has(.vrp-config-context)[data-fit]{min-height:780px}
}
/* A consulta de funções ocupa a área restante abaixo do contexto, sem seletor duplicado. */
.vrp-shell[data-role-list][data-fit]{min-height:430px}
@media(max-width:520px){.vrp-shell[data-role-list][data-fit]{min-height:520px}}
</style>
