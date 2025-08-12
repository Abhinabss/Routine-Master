
document.getElementById('loadMoreBtn').addEventListener('click', function() {
  document.querySelectorAll('#availability-table-body .hidden-row').forEach(row => {
    row.classList.remove('hidden');
  });
  this.style.display = 'none';
});

