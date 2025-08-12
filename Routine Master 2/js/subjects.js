
document.addEventListener('DOMContentLoaded', () => {
  const semesterSelect = document.querySelector('select[name="semester"]');
  const subjectSelect = document.querySelector('select[name="subject_id"]');

  semesterSelect.addEventListener('change', () => {
    const semester = semesterSelect.value;
    
    // Clear current options in subject dropdown
    subjectSelect.innerHTML = '<option value="">Select Subject</option>';

    if (!semester) return; // If no semester selected, do nothing

    // Fetch subjects for this semester
    fetch(`get_subjects.php?semester=${semester}`)
      .then(response => response.json())
      .then(subjects => {
        subjects.forEach(subject => {
          const option = document.createElement('option');
          option.value = subject.id;
          option.textContent = subject.name;
          subjectSelect.appendChild(option);
        });
      })
      .catch(err => {
        console.error('Failed to load subjects:', err);
      });
  });
});

