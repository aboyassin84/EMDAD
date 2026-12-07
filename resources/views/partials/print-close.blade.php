<script>
(function () {
    var closed = false;
    function closePage() {
        if (closed) return;
        closed = true;
        setTimeout(function () { window.close(); }, 200);
    }
    window.addEventListener('afterprint', closePage);
    if (window.matchMedia) {
        try {
            window.matchMedia('print').addEventListener('change', function (event) {
                if (!event.matches) closePage();
            });
        } catch (e) {}
    }
    window.addEventListener('load', function () {
        var go = function () { setTimeout(function () { window.print(); }, 350); };
        var ready = window.emdadPrintReady;
        if (ready && typeof ready.then === 'function') {
            ready.then(go).catch(go);
            return;
        }
        go();
    });
})();
</script>
