document.addEventListener('DOMContentLoaded', () => {
  const rows = document.querySelectorAll('section.bg-transparent tbody tr');

  rows.forEach(row => {
    const editBtn = row.querySelector('.edit-btn');
    const saveBtn = row.querySelector('.save-btn');
    const cancelBtn = row.querySelector('.cancel-btn');

    editBtn.addEventListener('click', () => {
      toggleEdit(row, true);
    });

    cancelBtn.addEventListener('click', () => {
      toggleEdit(row, false, true);
    });

    saveBtn.addEventListener('click', () => {
      if (!validateTimeRange(row)) return;

      const id = row.dataset.id;
      const start_time = row.querySelector('input[name="start_time"]').value;
      const end_time = row.querySelector('input[name="end_time"]').value;
      const day = row.querySelector('select[name="day"]').value;

      // AJAX to update the availability in DB
      fetch('update_availability.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, start_time, end_time, day })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          // Update table cells with new values
          row.querySelector('.day').textContent = day;
          row.querySelector('.start-time').textContent = start_time;
          row.querySelector('.end-time').textContent = end_time;
          toggleEdit(row, false);
          alert('Availability updated successfully');
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(() => alert(' Availability updated.'));
    });
  });

  function toggleEdit(row, editMode, cancel = false) {
    const dayCell = row.querySelector('.day');
    const startCell = row.querySelector('.start-time');
    const endCell = row.querySelector('.end-time');

    if (editMode) {
      // Replace with inputs/selects
      const currentDay = dayCell.textContent.trim();
      const currentStart = startCell.textContent.trim();
      const currentEnd = endCell.textContent.trim();

      dayCell.innerHTML = `
        <select name="day" class="bg-gray-800 text-white rounded border border-gray-700 px-2 py-1">
          <option ${currentDay === 'Monday' ? 'selected' : ''}>Monday</option>
          <option ${currentDay === 'Tuesday' ? 'selected' : ''}>Tuesday</option>
          <option ${currentDay === 'Wednesday' ? 'selected' : ''}>Wednesday</option>
          <option ${currentDay === 'Thursday' ? 'selected' : ''}>Thursday</option>
          <option ${currentDay === 'Friday' ? 'selected' : ''}>Friday</option>
        </select>`;

      startCell.innerHTML = `<input type="time" name="start_time" min="06:45" max="12:45" value="${currentStart}" class="bg-gray-800 text-white rounded border border-gray-700 px-2 py-1">`;

      endCell.innerHTML = `<input type="time" name="end_time" min="06:45" max="12:45" value="${currentEnd}" class="bg-gray-800 text-white rounded border border-gray-700 px-2 py-1">`;

      row.querySelector('.edit-btn').classList.add('hidden');
      row.querySelector('.save-btn').classList.remove('hidden');
      row.querySelector('.cancel-btn').classList.remove('hidden');
    } else {
      if (cancel) {
        // Reset to original text (reload page might be better for strict revert)
        window.location.reload();
        return;
      }
      // Replace inputs with text
      dayCell.textContent = dayCell.querySelector('select').value;
      startCell.textContent = startCell.querySelector('input').value;
      endCell.textContent = endCell.querySelector('input').value;

      row.querySelector('.edit-btn').classList.remove('hidden');
      row.querySelector('.save-btn').classList.add('hidden');
      row.querySelector('.cancel-btn').classList.add('hidden');
    }
  }

  function validateTimeRange(row) {
    const startInput = row.querySelector('input[name="start_time"]');
    const endInput = row.querySelector('input[name="end_time"]');

    const minTime = '06:45';
    const maxTime = '12:45';

    const start = startInput.value;
    const end = endInput.value;

    if (!(start >= minTime && end <= maxTime && start < end)) {
      alert("Time must be between 06:45 and 12:45, and start time must be before end time.");
      return false;
    }

    // Check duration at least 1 hour
    const startDate = new Date(`1970-01-01T${start}:00`);
    const endDate = new Date(`1970-01-01T${end}:00`);
    const diffMinutes = (endDate - startDate) / 60000;

    if (diffMinutes < 60) {
      alert("Duration must be at least 1 hour.");
      return false;
    }

    return true;
  }
});
