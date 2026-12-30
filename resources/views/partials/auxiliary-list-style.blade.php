<style>
#va-list .aux-context{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
#va-list .aux-context form{display:flex;gap:8px;align-items:end}
#va-list .aux-context form>div{flex:1;min-width:0}
#va-list .aux-context label{display:block;margin-bottom:4px;color:#334155;font-size:13px;font-weight:500}
#va-list .aux-select,#va-list .aux-button{border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#334155;font-size:14px;padding:9px 12px}
#va-list .aux-select{width:100%;min-width:0}
#va-list .aux-type{width:auto;max-width:100%}
#va-list .aux-button{white-space:nowrap;font-weight:500}
#va-list .aux-button:hover{background:#f8fafc}
#va-list :disabled{opacity:.5;cursor:not-allowed}
#va-list .aux-description{display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden;max-width:32rem}
@media(max-width:900px){#va-list .aux-context{grid-template-columns:1fr}}
@media(max-width:520px){#va-list .aux-context form{flex-wrap:wrap}#va-list .aux-type{width:100%}}

/* Desktop compacto: nao esconder overflow nem reduzir a legibilidade.
   Aplica somente nas duas listagens que incluem este partial. */
@media(min-width:901px) and (max-height:900px){
    main:has(> .p-6 > #va-list) > .p-6{padding-block:14px}
    main:has(> .p-6 > #va-list) > .mt-6{margin-top:8px}
    main:has(> .p-6 > #va-list) > .mt-6 > div{padding-block:7px}
    #va-list{display:flex;flex-direction:column;gap:8px}
    #va-list > *{margin-block:0!important}
    #va-list > :first-child > div{display:flex;flex-direction:column;gap:2px}
    #va-list > :first-child > div > *{margin-block:0!important}
    #va-list > :first-child > a{padding-block:8px}
    #va-list .va-search{padding:7px 12px;margin-block:0!important}
    #va-list .aux-context{gap:12px}
    #va-list .aux-context label{margin-bottom:3px}
    #va-list .va-search :is(input:not([type=hidden]),select,button,a){padding-block:6px;min-height:36px}
    #va-list .va-search form{gap:8px}
    #va-list th{height:34px;padding:4px 12px}
    #va-list td:not([colspan]){height:45px;padding:4px 12px}
    #va-list .va-identity{gap:9px}
    #va-list .va-initial{width:30px;height:30px}
    #va-list td:last-child :is(button,a){padding:4px 8px}
    #va-list .va-pages{min-height:40px;padding:4px 12px}
    #va-list .va-pages :is(a,[aria-disabled]){padding:4px 8px}
    #va-list td[colspan]{padding-block:20px}
}
@media(min-width:901px) and (max-height:680px){
    main:has(> .p-6 > #va-list) > .p-6{padding-block:10px}
    #va-list{gap:6px}
    #va-list .va-search{padding:5px 12px}
    #va-list th{height:32px}
    #va-list td:not([colspan]){height:42px;padding-block:3px}
    #va-list .va-pages{min-height:38px}
}
</style>
