<script>
(()=> {
    const root=document.querySelector('.vrp-shell[data-fit]');
    if(!root)return;
    function fit(){
        const pad=parseFloat(getComputedStyle(root.parentElement).paddingBottom)||0;
        const limit=Math.floor(window.innerHeight-root.getBoundingClientRect().top-pad);
        root.style.height=Math.max(300,limit)+'px';
    }
    fit();
    window.addEventListener('resize',fit);
    const header=document.querySelector('header[data-context-header]');
    if(header&&window.ResizeObserver)new ResizeObserver(fit).observe(header);
})();
</script>
