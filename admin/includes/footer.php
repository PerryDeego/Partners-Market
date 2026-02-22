            </main>
        </div>
    </div>

    <footer class="admin-footer">
        <div class="footer-content">
            <div class="footer-left">
                <p>&copy; <?= date('Y') ?> Partners Market. All rights reserved.</p>
            </div>
            <div class="footer-right">
                <p>Admin Panel v1.0</p>
            </div>
        </div>
    </footer>

    <script>
        // Toggle sidebar
        document.getElementById('sidebar-toggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.querySelector('.admin-content').classList.toggle('expanded');
        });

        // Toggle user dropdown
        document.querySelector('.user-avatar')?.addEventListener('click', function() {
            document.querySelector('.user-dropdown').classList.toggle('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            if (!userMenu.contains(event.target)) {
                document.querySelector('.user-dropdown')?.classList.remove('show');
            }
        });

        // Toggle submenus
        document.querySelectorAll('.submenu-toggle').forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                const parent = this.parentElement;
                parent.classList.toggle('open');
                const submenu = parent.querySelector('.submenu');
                if (parent.classList.contains('open')) {
                    submenu.style.maxHeight = submenu.scrollHeight + 'px';
                } else {
                    submenu.style.maxHeight = '0';
                }
            });
        });


        // Toggle filters visibility
    document.addEventListener('DOMContentLoaded', function() {
        const toggleButton = document.getElementById('toggleFilters');
        const filtersContent = document.getElementById('filtersContent');
        const toggleIcon = toggleButton.querySelector('i');

        // Check if filters should be collapsed by default (optional)
        // Uncomment the next line if you want filters to be collapsed by default
        // filtersContent.classList.add('collapsed');

        toggleButton.addEventListener('click', function() {
            filtersContent.classList.toggle('collapsed');

            // Rotate the icon based on state
            if (filtersContent.classList.contains('collapsed')) {
                toggleIcon.style.transform = 'rotate(180deg)';
            } else {
                toggleIcon.style.transform = 'rotate(0deg)';
            }
        });

        // Optional: Auto-collapse filters on mobile after applying
        const applyButton = document.querySelector('.filters-form button[type="submit"]');
        if (window.innerWidth <= 768 && applyButton) {
            applyButton.addEventListener('click', function() {
                setTimeout(() => {
                    filtersContent.classList.add('collapsed');
                    toggleIcon.style.transform = 'rotate(180deg)';
                }, 300);
            });
        }
    });
    </script>

    <?php if (isset($scripts)): ?>
        <?= $scripts ?>
    <?php endif; ?>
</body>
</html>