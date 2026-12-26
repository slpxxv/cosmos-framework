<script>
    (function () {
        var match = document.cookie.match(/(?:^|; )cosmos_private=([^;]*)/);
        if (!match) return;
        try {
            var data = JSON.parse(decodeURIComponent(match[1]));
            document.querySelectorAll('[data-private]').forEach(function (element) {
                var value = data[element.getAttribute('data-private')];
                if (value !== undefined) element.textContent = value;
            });
        } catch (e) {}
    })();
</script>
