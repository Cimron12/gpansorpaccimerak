            </main>
            <footer class="bg-white border-t border-gray-200 px-6 py-3 text-xs text-gray-400 text-right">
                &copy; <?= date('Y') ?> Sistem Pendataan Kader GP Ansor PAC Cimerak
            </footer>
        </div>
    </div>

    <script>
        // Konfirmasi aman untuk form dengan atribut data-confirm (bebas XSS & bug tanda petik)
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (form instanceof HTMLFormElement && form.hasAttribute('data-confirm')) {
                const message = form.getAttribute('data-confirm');
                if (message && !window.confirm(message)) {
                    event.preventDefault();
                }
            }
        });
    </script>
</body>
</html>
