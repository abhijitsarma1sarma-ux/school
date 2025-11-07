document.addEventListener('DOMContentLoaded', function () {
  console.log("✅ manage_results.js loaded");

  const classSelect = document.getElementById('classSelect');
  const studentSelect = document.getElementById('studentSelect');
  const examSelect = document.getElementById('examSelect');
  const subjectContainer = document.getElementById('subjectContainer');

  // Fetch helper with log
  function safeFetch(url) {
    console.log("Fetching:", url);
    return fetch(url).then(res => res.json());
  }

  // 🔹 Load students when class selected
  if (classSelect) {
    classSelect.addEventListener('change', function () {
      const className = this.value;
      if (!className) return;

      studentSelect.innerHTML = '<option>Loading...</option>';

      safeFetch('/school/admin/load_students.php?class=' + encodeURIComponent(className))
        .then(data => {
          studentSelect.innerHTML = '<option value="">-- Choose Student --</option>';
          data.forEach(stu => {
            const opt = document.createElement('option');
            opt.value = stu.id;
            opt.textContent = `${stu.name} (Roll: ${stu.roll_no})`;
            studentSelect.appendChild(opt);
          });
        })
        .catch(err => {
          console.error("Failed to load students:", err);
          studentSelect.innerHTML = '<option>Error loading</option>';
        });
    });
  }

  // 🔹 Load subjects when exam selected
  if (examSelect) {
    examSelect.addEventListener('change', function () {
      const examId = this.value;
      if (!examId) return;

      subjectContainer.innerHTML = '<p class="text-center text-muted">Loading subjects...</p>';

      safeFetch('/school/admin/load_exam_subjects.php?exam_id=' + encodeURIComponent(examId))
        .then(data => {
          if (!data.length) {
            subjectContainer.innerHTML = '<div class="alert alert-warning text-center">No subjects found!</div>';
            return;
          }

          let html = '';
          data.forEach(sub => {
            html += `
              <div class="row g-3 align-items-end mb-3">
                <div class="col-md-4">
                  <label class="form-label">Subject</label>
                  <input type="text" name="subject[]" value="${sub.subject_name}" class="form-control" readonly>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Marks Obtained</label>
                  <input type="number" step="0.01" name="marks_obtained[]" class="form-control marks-input" required>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Total Marks</label>
                  <input type="number" step="0.01" name="total_marks[]" class="form-control total-input" required>
                </div>
                <div class="col-md-2 text-center">
                  <span class="badge bg-info mt-4 percentage-display">0%</span>
                </div>
              </div>`;
          });
          subjectContainer.innerHTML = html;
        })
        .catch(err => {
          console.error("Failed to load subjects:", err);
          subjectContainer.innerHTML = '<div class="alert alert-danger">Error loading subjects</div>';
        });
    });
  }

  // 🔹 Auto percentage calculation
  document.addEventListener('input', function (e) {
    if (e.target.classList.contains('marks-input') || e.target.classList.contains('total-input')) {
      const row = e.target.closest('.row');
      const marks = parseFloat(row.querySelector('.marks-input')?.value || 0);
      const total = parseFloat(row.querySelector('.total-input')?.value || 0);
      const display = row.querySelector('.percentage-display');

      if (display) {
        const percent = total > 0 ? ((marks / total) * 100).toFixed(1) : 0;
        display.textContent = percent + '%';
        display.classList.remove('bg-success', 'bg-warning', 'bg-danger');
        if (percent >= 60) display.classList.add('bg-success');
        else if (percent >= 35) display.classList.add('bg-warning');
        else display.classList.add('bg-danger');
      }
    }
  });
});
