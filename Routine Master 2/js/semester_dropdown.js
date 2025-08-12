document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const tr = btn.closest('tr');
    enterEditMode(tr);
  });
});

function enterEditMode(tr) {
  const teacherName = tr.querySelector('.teacher-name').textContent.trim();
  const subjectName = tr.querySelector('.subject-name').textContent.trim();
  const semesterText = tr.querySelector('.semester').textContent.trim();
  const semester = semesterText.match(/\d+/)[0];
  const assignmentId = tr.dataset.id;

  // Replace teacher cell with a select (will populate dynamically)
  const teacherCell = tr.querySelector('.teacher-name');
  teacherCell.innerHTML = '<select class="edit-teacher w-full px-2 py-1 bg-gray-800 text-white rounded"></select>';

  // Replace subject cell with select
  const subjectCell = tr.querySelector('.subject-name');
  let subjectOptions = '<option value="">Select Subject</option>';
  subjects.forEach(s => {
    subjectOptions += `<option value="${s.id}" ${s.name === subjectName ? 'selected' : ''}>${s.name}</option>`;
  });
  subjectCell.innerHTML = `<select class="edit-subject w-full px-2 py-1 bg-gray-800 text-white rounded">${subjectOptions}</select>`;

  // Replace semester cell with dropdown
  const semesterCell = tr.querySelector('.semester');
  let semesterOptions = '<option value="">Select Semester</option>';
  for (let i = 1; i <= 8; i++) {
    semesterOptions += `<option value="${i}" ${i == semester ? 'selected' : ''}>Semester ${i}</option>`;
  }
  semesterCell.innerHTML = `<select class="edit-semester w-full px-2 py-1 bg-gray-800 text-white rounded">${semesterOptions}</select>`;

  const teacherSelect = teacherCell.querySelector('.edit-teacher');
  const semesterSelect = semesterCell.querySelector('.edit-semester');

  // Function to fetch teachers by semester and populate teacher select
  function loadTeachers(sem, selectedTeacherName = '') {
    if (!sem) {
      teacherSelect.innerHTML = '<option value="">Select Semester first</option>';
      return;
    }
    teacherSelect.innerHTML = '<option>Loading...</option>';
    fetch(`get_teachers_by_semester.php?semester=${sem}`)
      .then(res => res.json())
      .then(data => {
        let options = '<option value="">Select Teacher</option>';
        data.forEach(t => {
          options += `<option value="${t.id}" ${t.name === selectedTeacherName ? 'selected' : ''}>${t.name}</option>`;
        });
        teacherSelect.innerHTML = options;
      }).catch(() => {
        teacherSelect.innerHTML = '<option value="">Failed to load</option>';
      });
  }

  // Load teachers for current semester and select current teacher
  loadTeachers(semester, teacherName);

  // When semester changes, reload teachers
  semesterSelect.addEventListener('change', () => {
    loadTeachers(semesterSelect.value);
  });

  // Show Save and Cancel, hide Edit button
  tr.querySelector('.edit-btn').classList.add('hidden');
  tr.querySelector('.save-btn').classList.remove('hidden');
  tr.querySelector('.cancel-btn').classList.remove('hidden');

  // Save button handler
  tr.querySelector('.save-btn').onclick = () => {
    const newTeacherId = teacherSelect.value;
    const newSubjectId = subjectCell.querySelector('.edit-subject').value;
    const newSemester = semesterSelect.value;

    if (!newTeacherId || !newSubjectId || !newSemester) {
      alert('Please select all fields');
      return;
    }

    // AJAX POST to update_assignment.php
    fetch('update_assignment.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: new URLSearchParams({
        id: assignmentId,
        teacher_id: newTeacherId,
        subject_id: newSubjectId,
        semester: newSemester
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        // Update row with new values
        teacherCell.textContent = teacherSelect.options[teacherSelect.selectedIndex].text;
        subjectCell.textContent = subjectCell.querySelector('.edit-subject').selectedOptions[0].text;
        semesterCell.textContent = 'Semester ' + newSemester;

        tr.querySelector('.edit-btn').classList.remove('hidden');
        tr.querySelector('.save-btn').classList.add('hidden');
        tr.querySelector('.cancel-btn').classList.add('hidden');
      } else {
        alert(data.error || 'Failed to update');
      }
    })
    .catch(() => alert('Failed to update'));
  };

  // Cancel button handler
  tr.querySelector('.cancel-btn').onclick = () => {
    teacherCell.textContent = teacherName;
    subjectCell.textContent = subjectName;
    semesterCell.textContent = 'Semester ' + semester;

    tr.querySelector('.edit-btn').classList.remove('hidden');
    tr.querySelector('.save-btn').classList.add('hidden');
    tr.querySelector('.cancel-btn').classList.add('hidden');
  };
}
