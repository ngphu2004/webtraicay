    </div><!-- /.admin-content -->
</div><!-- /.admin-main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Collapsible sidebar nav groups
document.querySelectorAll('.nav-group-toggle').forEach(function(toggle) {
    toggle.addEventListener('click', function () {
        const subId = this.id.replace('navGroup', 'navSub');
        const sub   = document.getElementById(subId);
        this.classList.toggle('open');
        if (sub) sub.classList.toggle('open');
    });
});
</script>

<!-- AOS – Animate On Scroll (JS) -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 650,
    easing: 'ease-out-cubic',
    once: true,
    offset: 50
  });
</script>
</body>
</html>

