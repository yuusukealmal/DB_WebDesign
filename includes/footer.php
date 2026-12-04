</main>

<footer class="footer">
    運動紀錄系統
</footer>

<script>
    (function () {
        var root = document.documentElement;
        var btn = document.getElementById('theme-toggle');
        if (!btn) return;

        function render() {
            var dark = root.getAttribute('data-theme') === 'dark';
            btn.textContent = dark ? '☀️' : '🌙';
            var label = dark ? '切換淺色模式' : '切換深色模式';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        }

        btn.addEventListener('click', function () {
            var dark = root.getAttribute('data-theme') === 'dark';

            if (dark) {
                root.removeAttribute('data-theme');
            } else {
                root.setAttribute('data-theme', 'dark');
            }

            try {
                localStorage.setItem('theme', dark ? 'light' : 'dark');
            } catch (e) {}

            render();
        });

        render();
    })();
</script>
</body>
</html>
