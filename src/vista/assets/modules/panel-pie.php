        </div>
      </div>
    </section>
  </main>

  <footer class="panel-pie">
    <span>© 2026 Neologix</span>
    <a href="<?= $raiz ?>inicio/contacto.php">Contacto</a>
    <a href="<?= $raiz ?>inicio/privacidad.php">Política de privacidad</a>
  </footer>

  <!-- pop-up de confirmación de las acciones de gestión, lo abre confirmar() de panel.js -->
  <dialog class="dialogo" id="dlgConfirmar" aria-labelledby="dlgTitulo">
    <form method="dialog">
      <h3 id="dlgTitulo"></h3>
      <p id="dlgMensaje"></p>
      <div class="dialogo__acciones">
        <button type="submit" value="cancelar" class="btn btn--ghost">Cancelar</button>
        <button type="submit" value="confirmar" class="btn" id="dlgBoton"></button>
      </div>
    </form>
  </dialog>
</body>

</html>
