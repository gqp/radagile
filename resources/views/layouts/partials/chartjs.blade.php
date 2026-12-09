{{-- Chart.js with brand fonts/colours that follow light/dark mode. Include
     this instead of a bare <script src=".../chart.js">. Charts redraw when the
     theme changes (theme.js fires "radagile:themechange"). --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    (function () {
        if (!window.Chart) return;

        function apply() {
            var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            var text = dark ? '#BDB3C8' : '#57505F';
            var grid = dark ? 'rgba(255, 255, 255, .12)' : 'rgba(91, 42, 134, .12)';
            var d = Chart.defaults;
            d.font.family = "'Outfit', system-ui, sans-serif";
            d.color = text;
            d.borderColor = grid;
            var r = d.scales.radialLinear;
            r.grid.color = grid;
            r.angleLines.color = grid;
            r.pointLabels.color = text;
            r.ticks.color = text;
            r.ticks.backdropColor = 'transparent';
        }

        apply();
        document.addEventListener('radagile:themechange', function () {
            apply();
            Object.values(Chart.instances).forEach(function (chart) {
                chart.options.scales && Object.values(chart.options.scales).forEach(function (s) {
                    if (s.ticks) s.ticks.backdropColor = 'transparent';
                });
                chart.update();
            });
        });
    })();
</script>
