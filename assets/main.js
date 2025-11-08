// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});

// Auto-detect department from index number
function detectDepartment(indexNumber) {
    const prefix = indexNumber.substring(2, 5).toUpperCase();
    const deptMap = {
        'FIS': 1,
        'CDS': 2,
        'CSE': 3
    };
    return deptMap[prefix] || null;
}

// Calculate GPA dynamically
function calculateGPA() {
    let totalPoints = 0;
    let totalCredits = 0;
    
    const rows = document.querySelectorAll('.course-row');
    rows.forEach(row => {
        const grade = row.querySelector('.grade-select').value;
        const credits = parseInt(row.dataset.credits);
        
        if (grade) {
            const gradePoint = getGradePoint(grade);
            totalPoints += gradePoint * credits;
            totalCredits += credits;
        }
    });
    
    const gpa = totalCredits > 0 ? (totalPoints / totalCredits).toFixed(2) : 0;
    document.getElementById('calculated-gpa').textContent = gpa;
    return gpa;
}

function getGradePoint(grade) {
    const points = {
        'A+': 4.0, 'A': 4.0, 'A-': 3.7,
        'B+': 3.3, 'B': 3.0, 'B-': 2.7,
        'C+': 2.3, 'C': 2.0, 'C-': 1.7,
        'D+': 1.3, 'D': 1.0, 'E': 0.0, 'F': 0.0
    };
    return points[grade] || 0;
}