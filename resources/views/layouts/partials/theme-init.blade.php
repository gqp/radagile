{{-- Sets light/dark before first paint so there's no flash: the visitor's
     saved choice (shared by every page), else their OS setting. Toggled by
     any [data-theme-toggle] button (resources/js/theme.js). --}}
<script>
    (function () {
        var t = null;
        try { t = localStorage.getItem('radagile-theme'); } catch (e) {}
        if (t !== 'light' && t !== 'dark') {
            t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-bs-theme', t);
    })();
</script>
