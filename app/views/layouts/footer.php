    <?php
    // Cierra los contenedores que abre el encabezado y carga el JavaScript compartido.
    if (isset($_SESSION['usuario'])):
    ?>
            </div>
        </div>
    <?php endif; ?>
    <footer class="site-footer">
        <p>Centro de Teletrabajo Barrial · Sistema de préstamo de equipos</p>
    </footer>
</div>
<script src="<?= e($baseUrl) ?>/js/main.js" defer></script>
</body>
</html>