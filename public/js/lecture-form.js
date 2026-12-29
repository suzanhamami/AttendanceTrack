const lectureForm = document.querySelector('[data-lecture-form]');

if (lectureForm) {
    const section = lectureForm.querySelector('select[name="section_id"]');
    const course = lectureForm.querySelector('select[name="course_id"]');
    const instructor = lectureForm.querySelector('select[name="instructor_id"]');

    function validateAssignment() {
        course.setCustomValidity('');
        instructor.setCustomValidity('');

        const saved = lectureForm.dataset;
        const unchanged = section.value === saved.originalSection
            && course.value === saved.originalCourse
            && instructor.value === saved.originalInstructor;

        if (section.disabled || unchanged || !section.value || !course.value || !instructor.value) {
            return;
        }

        const selectedSection = section.selectedOptions[0].dataset;
        const selectedCourse = course.selectedOptions[0].dataset;

        if (course.value !== selectedSection.courseId) {
            course.setCustomValidity('The course must match the selected section.');
        } else if (instructor.value !== selectedSection.instructorId || instructor.value !== selectedCourse.instructorId) {
            instructor.setCustomValidity('The instructor must be assigned to both the course and the section.');
        }
    }

    lectureForm.addEventListener('change', validateAssignment);
    validateAssignment();
}
