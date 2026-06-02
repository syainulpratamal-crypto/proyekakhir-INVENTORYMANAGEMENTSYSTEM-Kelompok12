    </div><!-- end content-area -->
</div><!-- end main-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto hide alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => {
        let bsAlert = bootstrap.Alert.getOrCreateInstance(a);
        bsAlert.close();
    });
}, 4000);
</script>
</body>
</html>
