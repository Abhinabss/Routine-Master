
document.addEventListener('DOMContentLoaded', function() {
const rows = document.querySelectorAll('#assignment-table tbody tr[data-id]');

  rows.forEach(row => {
    const editBtn = row.querySelector('.edit-btn');
    const saveBtn = row.querySelector('.save-btn');
    const cancelBtn = row.querySelector('.cancel-btn');

    const teacherCell = row.querySelector('.teacher-name');
    const subjectCell = row.querySelector('.subject-name');
    const semesterCell = row.querySelector('.semester');

    // Store original data for cancel
    const originalData = {
      teacher: teacherCell.textContent,
      subject: subjectCell.textContent,
      semester: semesterCell.textContent.replace('Semester ', '')
    };

    editBtn.addEventListener('click', () => {
      // Replace text with inputs/selects for editing
      teacherCell.innerHTML = `<input type="text" name="teacher_name" value="${originalData.teacher}" class="w-full bg-gray-700 text-white px-2 py-1 rounded" disabled>`;
      // For teacher: disabled to prevent changing here, since teachers must come from DB ideally

      subjectCell.innerHTML = `<input type="text" name="subject_name" value="${originalData.subject}" class="w-full bg-gray-700 text-white px-2 py-1 rounded" disabled>`;
      // Subject disabled to avoid complicated selects (optional: replace with a select dropdown)

      semesterCell.innerHTML = `
        <select name="semester" class="w-full bg-gray-700 text-white px-2 py-1 rounded">
          ${[...Array(8).keys()].map(i => {
            const val = i+1;
            return `<option value="${val}" ${val == originalData.semester ? 'selected' : ''}>Semester ${val}</option>`
          }).join('')}
        </select>`;

      editBtn.classList.add('hidden');
      saveBtn.classList.remove('hidden');
      cancelBtn.classList.remove('hidden');
    });

    cancelBtn.addEventListener('click', () => {
      teacherCell.textContent = originalData.teacher;
      subjectCell.textContent = originalData.subject;
      semesterCell.textContent = `Semester ${originalData.semester}`;

      editBtn.classList.remove('hidden');
      saveBtn.classList.add('hidden');
      cancelBtn.classList.add('hidden');
    });

    saveBtn.addEventListener('click', () => {
      const newSemester = semesterCell.querySelector('select').value;
      const id = row.getAttribute('data-id');

      // Prepare AJAX
      fetch('update_assignment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, semester: newSemester })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          semesterCell.textContent = `Semester ${newSemester}`;
          alert('Updated successfully!');
          // update originalData semester
          originalData.semester = newSemester;

          editBtn.classList.remove('hidden');
          saveBtn.classList.add('hidden');
          cancelBtn.classList.add('hidden');
        } else {
          alert('Error: ' + data.message);
        }
      })
      .catch(() => alert('AJAX error'));
    });
  });
});
