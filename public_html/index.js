const versionData = JSON.parse(document.getElementById('version-data').textContent);
const pageSize = 10;
let currentPage = 0;

const tableBody = document.getElementById('table-body');
const pageInfo = document.getElementById('page-info');
const previousButton = document.getElementById('prev-page');
const nextButton = document.getElementById('next-page');
const tableNote = document.getElementById('table-note');

function renderPage() {
  const pageCount = Math.ceil(versionData.versions.length / pageSize);
  const rows = versionData.versions.slice(currentPage * pageSize, (currentPage + 1) * pageSize);

  tableBody.innerHTML = rows.length
    ? rows.map((row, index) => `<tr><td class="rank">${currentPage * pageSize + index + 1}</td><td class="version-cell">${row.version}</td><td class="muted">${row.downloads.toLocaleString()}</td></tr>`).join('')
    : '<tr><td class="empty" colspan="3">No download changes are available yet.</td></tr>';

  tableNote.textContent = versionData.note;
  pageInfo.textContent = pageCount ? `Page ${currentPage + 1} of ${pageCount}` : 'Page 0 of 0';
  previousButton.disabled = currentPage === 0;
  nextButton.disabled = currentPage >= pageCount - 1;
}

previousButton.addEventListener('click', () => {
  if (currentPage > 0) {
    currentPage--;
    renderPage();
  }
});

nextButton.addEventListener('click', () => {
  if ((currentPage + 1) * pageSize < versionData.versions.length) {
    currentPage++;
    renderPage();
  }
});

renderPage();
