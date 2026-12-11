-- 009: Relationships, uniqueness and lookup indexes (DATABASE_ARCHITECTURE section 7).
-- Only constraints that every current write path already respects are added here, so no
-- working flow changes behaviour:
--   * usertable.email UNIQUE: every insert path checks for an existing email first
--     (register_handler.php, principal/parents.php, students.php, teachers.php).
--   * link-table pair uniqueness: duplicates have no meaning.
--   * foreign keys to usertable cascade for child rows the principal delete flows already remove
--     (principal/students.php, parents.php delete children first), so the cascade is a safety net.
-- Deliberately NOT added (need an owner decision, see database/README.md):
--   * UNIQUE attendance (studentID, date, period): the teacher form inserts without checking
--     (UD-02).
--   * FKs on attendance.classID, student.classID/gradeID, studentschedule.scheduleID: code writes
--     hard-coded or form-supplied values (UD-01, UD-03).

-- migrate:up
ALTER TABLE `usertable`
  ADD UNIQUE KEY `uq_usertable_email` (`email`),
  ADD KEY `idx_usertable_category` (`categoryID`),
  ADD KEY `idx_usertable_school` (`schoolID`),
  ADD CONSTRAINT `fk_usertable_category` FOREIGN KEY (`categoryID`) REFERENCES `categorytable` (`categoryID`),
  ADD CONSTRAINT `fk_usertable_school` FOREIGN KEY (`schoolID`) REFERENCES `schooltable` (`schoolID`);

ALTER TABLE `student`
  ADD CONSTRAINT `fk_student_user` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE;

ALTER TABLE `parent`
  ADD CONSTRAINT `fk_parent_user` FOREIGN KEY (`parentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE;

ALTER TABLE `studentparenttable`
  ADD UNIQUE KEY `uq_student_parent` (`studentID`, `parentid`),
  ADD KEY `idx_spt_parent` (`parentid`),
  ADD CONSTRAINT `fk_spt_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_spt_parent` FOREIGN KEY (`parentid`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE;

ALTER TABLE `teacherstudenttable`
  ADD UNIQUE KEY `uq_teacher_student` (`teacherID`, `studentID`),
  ADD KEY `idx_tst_student` (`studentID`),
  ADD CONSTRAINT `fk_tst_teacher` FOREIGN KEY (`teacherID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tst_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE;

ALTER TABLE `attendance`
  ADD KEY `idx_attendance_student_date` (`studentID`, `date`, `period`),
  ADD KEY `idx_attendance_date` (`date`, `status`),
  ADD KEY `idx_attendance_teacher_date` (`teacherID`, `date`),
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_teacher` FOREIGN KEY (`teacherID`) REFERENCES `usertable` (`userID`);

ALTER TABLE `subjects`
  ADD KEY `idx_subjects_teacher` (`teacherID`),
  ADD CONSTRAINT `fk_subjects_teacher` FOREIGN KEY (`teacherID`) REFERENCES `usertable` (`userID`) ON DELETE SET NULL;

ALTER TABLE `student_grades`
  ADD KEY `idx_grades_assignment` (`assignmentID`),
  ADD CONSTRAINT `fk_grades_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_grades_assignment` FOREIGN KEY (`assignmentID`) REFERENCES `assignments` (`assignmentID`) ON DELETE CASCADE;

ALTER TABLE `student_subjects`
  ADD KEY `idx_enrol_subject` (`subjectID`),
  ADD CONSTRAINT `fk_enrol_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enrol_subject` FOREIGN KEY (`subjectID`) REFERENCES `subjects` (`subjectID`) ON DELETE CASCADE;

ALTER TABLE `teacherschedule`
  ADD KEY `idx_tsched_teacher_day` (`teacherID`, `dayOfWeek`, `period`),
  ADD KEY `idx_tsched_subject` (`subjectID`),
  ADD KEY `idx_tsched_class` (`classID`),
  ADD CONSTRAINT `fk_tsched_teacher` FOREIGN KEY (`teacherID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsched_subject` FOREIGN KEY (`subjectID`) REFERENCES `subjects` (`subjectID`),
  ADD CONSTRAINT `fk_tsched_class` FOREIGN KEY (`classID`) REFERENCES `classtable` (`classID`);

ALTER TABLE `studentschedule`
  ADD KEY `idx_ssched_student_day` (`studentID`, `dayOfWeek`),
  ADD CONSTRAINT `fk_ssched_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE CASCADE;

ALTER TABLE `sms_replies`
  ADD CONSTRAINT `fk_smsr_student` FOREIGN KEY (`studentID`) REFERENCES `usertable` (`userID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_smsr_parent` FOREIGN KEY (`parentID`) REFERENCES `usertable` (`userID`) ON DELETE SET NULL;

-- migrate:down
ALTER TABLE `sms_replies` DROP FOREIGN KEY `fk_smsr_student`, DROP FOREIGN KEY `fk_smsr_parent`;
ALTER TABLE `studentschedule` DROP FOREIGN KEY `fk_ssched_student`;
ALTER TABLE `studentschedule` DROP KEY `idx_ssched_student_day`;
ALTER TABLE `teacherschedule` DROP FOREIGN KEY `fk_tsched_teacher`, DROP FOREIGN KEY `fk_tsched_subject`, DROP FOREIGN KEY `fk_tsched_class`;
ALTER TABLE `teacherschedule` DROP KEY `idx_tsched_teacher_day`, DROP KEY `idx_tsched_subject`, DROP KEY `idx_tsched_class`;
ALTER TABLE `student_subjects` DROP FOREIGN KEY `fk_enrol_student`, DROP FOREIGN KEY `fk_enrol_subject`;
ALTER TABLE `student_subjects` DROP KEY `idx_enrol_subject`;
ALTER TABLE `student_grades` DROP FOREIGN KEY `fk_grades_student`, DROP FOREIGN KEY `fk_grades_assignment`;
ALTER TABLE `student_grades` DROP KEY `idx_grades_assignment`;
ALTER TABLE `subjects` DROP FOREIGN KEY `fk_subjects_teacher`;
ALTER TABLE `subjects` DROP KEY `idx_subjects_teacher`;
ALTER TABLE `attendance` DROP FOREIGN KEY `fk_attendance_student`, DROP FOREIGN KEY `fk_attendance_teacher`;
ALTER TABLE `attendance` DROP KEY `idx_attendance_student_date`, DROP KEY `idx_attendance_date`, DROP KEY `idx_attendance_teacher_date`;
ALTER TABLE `teacherstudenttable` DROP FOREIGN KEY `fk_tst_teacher`, DROP FOREIGN KEY `fk_tst_student`;
ALTER TABLE `teacherstudenttable` DROP KEY `uq_teacher_student`, DROP KEY `idx_tst_student`;
ALTER TABLE `studentparenttable` DROP FOREIGN KEY `fk_spt_student`, DROP FOREIGN KEY `fk_spt_parent`;
ALTER TABLE `studentparenttable` DROP KEY `uq_student_parent`, DROP KEY `idx_spt_parent`;
ALTER TABLE `parent` DROP FOREIGN KEY `fk_parent_user`;
ALTER TABLE `student` DROP FOREIGN KEY `fk_student_user`;
ALTER TABLE `usertable` DROP FOREIGN KEY `fk_usertable_category`, DROP FOREIGN KEY `fk_usertable_school`;
ALTER TABLE `usertable` DROP KEY `uq_usertable_email`, DROP KEY `idx_usertable_category`, DROP KEY `idx_usertable_school`;
