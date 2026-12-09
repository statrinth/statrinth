<dialog id="status-dialog" class="about-dialog" aria-labelledby="status-title">
  <div class="about-content">
    <button class="about-close" id="status-close" aria-label="Close status dialog"><i data-lucide="x" aria-hidden="true"></i></button>
    <h2 id="status-title">Modrinth sync status</h2>
    <p id="status-message" role="status">Loading status...</p>
    <dl id="status-details" class="status-details" hidden>
      <dt>Status</dt>
      <dd id="intake-status"></dd>
      <dt>Phase</dt>
      <dd id="intake-phase"></dd>
      <dt>Progress</dt>
      <dd><progress id="intake-progress" aria-label="Intake progress"></progress> <span id="intake-progress-text"></span></dd>
      <dt>Detail</dt>
      <dd id="intake-detail"></dd>
      <dt>Started</dt>
      <dd id="intake-started"></dd>
      <dt>Updated</dt>
      <dd id="intake-updated"></dd>
      <dt id="intake-next-label" hidden>Next</dt>
      <dd id="intake-next" hidden></dd>
    </dl>
  </div>
</dialog>