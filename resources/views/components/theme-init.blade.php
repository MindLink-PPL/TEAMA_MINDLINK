<script>
    (function () {
        try {
            var stored = localStorage.getItem('mindlink-theme');
            var theme = (stored === 'dark' || stored === 'light')
                ? stored
                : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.dataset.theme = theme;
            var textSize = localStorage.getItem('mindlink-text-size');
            if (textSize === 'sm' || textSize === 'lg' || textSize === 'xl') {
                document.documentElement.dataset.textSize = textSize;
            }
        } catch (e) {}
    })();
</script>
