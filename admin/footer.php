        </main>
    </div>
    <script>
        // Close sidebar on mobile when clicking overlay
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById('admin-sidebar');
            const toggle = document.querySelector('.admin-mobile-toggle');
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    </script>
</body>
</html>
