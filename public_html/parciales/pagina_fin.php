<?php
// Pie común: los scripts que usan todas las pantallas, más $script si la página tiene el suyo.
?>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <?php if (!empty($script)): ?><script src="js/<?= e($script) ?>"></script><?php endif; ?>
</body>
</html>
