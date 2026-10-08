<?php
/* Reusable top search bar. Set $search_placeholder, then require this file under the page heading.
   Filters every table row inside .card-box as you type (no page reload). */
$search_placeholder = $search_placeholder ?? 'Search...';
?>
<div class="search-bar">
  <span class="search-icon">&#128269;</span>
  <input type="search" id="pageSearch" placeholder="<?= htmlspecialchars($search_placeholder) ?>" autocomplete="off" aria-label="Search">
  <button type="button" id="pageSearchClear" class="search-clear" title="Clear search" style="display:none;">&times;</button>
  <span id="pageSearchCount" class="search-count"></span>
</div>
<div id="pageSearchEmpty" class="search-empty" style="display:none;">No matching results found.</div>

<script>
(function () {
  const input = document.getElementById('pageSearch');
  const clearBtn = document.getElementById('pageSearchClear');
  const count = document.getElementById('pageSearchCount');
  const emptyMsg = document.getElementById('pageSearchEmpty');

  // Real data rows only (skip header rows and the "No ... yet." placeholder rows).
  // Looked up on every search because the tables are rendered after this script.
  function getRows() {
    return Array.from(document.querySelectorAll('.card-box table tr')).filter(tr => {
      if (tr.querySelector('th')) return false;
      const cells = tr.querySelectorAll('td');
      return !(cells.length === 1 && cells[0].hasAttribute('colspan'));
    });
  }

  function run() {
    const rows = getRows();
    const q = input.value.trim().toLowerCase();
    clearBtn.style.display = q ? 'block' : 'none';
    let shown = 0;
    rows.forEach(tr => {
      const match = !q || tr.textContent.toLowerCase().includes(q);
      tr.style.display = match ? '' : 'none';
      if (match) shown++;
    });
    count.textContent = q ? shown + ' of ' + rows.length + ' shown' : '';
    emptyMsg.style.display = (q && rows.length && shown === 0) ? 'block' : 'none';
  }

  input.addEventListener('input', run);
  clearBtn.addEventListener('click', () => { input.value = ''; run(); input.focus(); });
})();
</script>
