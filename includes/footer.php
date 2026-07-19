        </div> <!-- .content-wrapper -->
    </div> <!-- .main-content -->
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/script.js"></script>
    <script>
        (function() {
            const body = document.body;
            const toggleBtn = document.getElementById('theme-toggle');
            const savedTheme = localStorage.getItem('lms-theme');

            const applyTheme = (isDark) => {
                if (isDark) {
                    body.classList.add('dark-theme');
                } else {
                    body.classList.remove('dark-theme');
                }

                if (toggleBtn) {
                    toggleBtn.innerHTML = isDark
                        ? '<i class="fas fa-sun"></i>'
                        : '<i class="fas fa-moon"></i>';
                    toggleBtn.classList.toggle('btn-light', isDark);
                    toggleBtn.classList.toggle('btn-primary', !isDark);
                }

                localStorage.setItem('lms-theme', isDark ? 'dark' : 'light');
            };

            if (savedTheme === 'dark') {
                applyTheme(true);
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    const isDark = !body.classList.contains('dark-theme');
                    applyTheme(isDark);
                });
            }
        })();
    </script>
</body>
</html>