  </main>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; <?= date('Y'); ?> First Presbyterian Church Allentown — Tech Team</span>
      <a href="/tools/logbook/" class="text-slate-500 hover:text-slate-800 font-medium transition">
        Manage Issues (Admin)
      </a>
    </div>
  </footer>

  <?= $logbookFooterScripts ?? ''; ?>

</body>
</html>
