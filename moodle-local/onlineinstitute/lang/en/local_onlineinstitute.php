<?php
// This file is part of Moodle - http://moodle.org/.

$string['pluginname'] = 'Online Institute';
$string['manage'] = 'Manage Online Institute settings';
$string['settings'] = 'Online Institute settings';
$string['academicsettings'] = 'Academic settings';
$string['academicsettings_desc'] = 'General academic metadata used by platform workflows. These settings do not change course dates or student enrolments.';
$string['academicyear'] = 'Current academic year';
$string['academicyear_desc'] = 'For example: 2026-2027.';
$string['currentterm'] = 'Current term';
$string['currentterm_desc'] = 'Select the term currently in progress.';
$string['term_first'] = 'First term';
$string['term_second'] = 'Second term';
$string['term_summer'] = 'Summer term';
$string['contactsettings'] = 'Contact details';
$string['contactsettings_desc'] = 'Official contact details that future support workflows may use.';
$string['supportemail'] = 'Support email';
$string['supportemail_desc'] = 'Leave blank until an official support email is approved.';
$string['supportphone'] = 'Support phone';
$string['supportphone_desc'] = 'Optional contact number in international format.';
$string['privacy:metadata'] = 'The plugin stores administrative links between guardian and learner accounts and supports their export and deletion through Moodle privacy tools.';

$string['managelearners'] = 'Manage learners';
$string['manageteachers'] = 'Manage teachers';
$string['manageguardians'] = 'Manage guardians';
$string['viewacademicreports'] = 'View academic reports';

$string['dashboard'] = 'Institute management dashboard';
$string['dashboardintro'] = 'Review the platform overview and access the core Moodle administration tools.';
$string['stat_users'] = 'All non-deleted Moodle accounts';
$string['stat_courses'] = 'All Moodle courses';
$string['stat_categories'] = 'All Moodle course categories';
$string['stat_cohorts'] = 'All Moodle cohorts';
$string['useradministration'] = 'User account management';
$string['useradministration_desc'] = 'Create and manage learner, teacher, and guardian accounts using Moodle core tools.';
$string['courseadministration'] = 'Course management';
$string['courseadministration_desc'] = 'Manage the courses and academic categories available on the platform.';
$string['cohortadministration'] = 'Cohort management';
$string['cohortadministration_desc'] = 'Manage Moodle user cohorts for future enrolment organisation.';
$string['roleadministration'] = 'Role management';
$string['roleadministration_desc'] = 'Review Moodle roles and their permissions before assigning institute roles to course participants.';
$string['openmanagement'] = 'Open management';
$string['dashboardnotice'] = 'These figures are site-wide Moodle totals, not Online Institute-only counts. This is an initial access dashboard for native Moodle tools; it does not automatically create accounts or link guardians to learners.';

$string['role_learner'] = 'Online Institute learner';
$string['role_learner_desc'] = 'Course-level learner role template for Online Institute courses.';
$string['role_teacher'] = 'Online Institute teacher';
$string['role_teacher_desc'] = 'Course-level teacher role template for Online Institute courses.';
$string['privacy:metadata:roles'] = 'The plugin provisions role definitions only. It does not store personal data or assign these roles to users.';

$string['accountmanagement'] = 'Institute account management';
$string['accountmanagement_desc'] = 'A capability-aware gateway for learner, teacher, and guardian account administration.';
$string['accountmanagementintro'] = 'Choose the account group you are working with, then use Moodle core tools to create or review accounts.';
$string['learneraccounts'] = 'Learner accounts';
$string['learneraccounts_desc'] = 'Learner account administration. Course enrolment and role assignment remain separate steps.';
$string['teacheraccounts'] = 'Teacher accounts';
$string['teacheraccounts_desc'] = 'Teacher account administration. Teacher permissions must be reviewed and assigned within courses.';
$string['guardianaccounts'] = 'Guardian accounts';
$string['guardianaccounts_desc'] = 'Manage guardian accounts using Moodle core tools, then record and review guardian-to-learner relationships in the institute relationship registry.';
$string['accountworkflow_notice'] = 'This gateway organises access to Moodle core tools. It does not create custom account types, assign roles, or enrol users automatically. Do not use real learner data before privacy review and testing are complete.';
$string['createaccount'] = 'Create Moodle account';
$string['uploadusers'] = 'Bulk upload user accounts (CSV)';
$string['browseaccounts'] = 'Browse user accounts';
$string['managecohorts'] = 'Manage user cohorts';
$string['accounttools'] = 'Account tools';

$string['learnerdirectory'] = 'Learner directory by grade';
$string['learnerdirectoryintro'] = 'Browse members of institute-managed grade cohorts and search by username, name, or email. This page is read-only.';
$string['learnerdirectorynocohorts'] = 'No Online Institute grade cohorts were found. Provision the grade cohorts first.';
$string['learnerdirectoryselectcohort'] = 'Select a grade to view the learners in its cohort.';
$string['selectgradecohort'] = 'Select a grade...';
$string['gradecohort'] = 'Grade';
$string['searchaccounts'] = 'Search';
$string['applyfilters'] = 'Apply';
$string['learnerdirectoryempty'] = 'No learners match this grade and search.';
$string['accountstatus_active'] = 'Active';
$string['accountstatus_suspended'] = 'Suspended';

$string['accountstatus'] = 'Status';

$string['academicreports'] = 'Academic reports';
$string['academicreportsintro'] = 'Aggregated reports for course enrolment and completion by grade, without displaying learners’ personal details.';
$string['academicreportsprivacy'] = 'This page displays aggregate counts only. Do not use it to determine an individual learner’s status. Completion rates may be unavailable when course completion tracking is disabled.';
$string['academicreportsnocohorts'] = 'No Online Institute grade cohorts are available for reporting.';
$string['academicreportsselectcohort'] = 'Select a grade to view its linked courses and aggregated enrolment and completion.';
$string['academicreportsforgrade'] = 'Grade summary: {$a}';
$string['academicreportsenrolled'] = 'Active enrolments';
$string['academicreportscompleted'] = 'Completed';
$string['academicreportscompletionrate'] = 'Completion rate';
$string['academicreportstracking'] = 'Completion tracking';
$string['academicreportstrackingenabled'] = 'Enabled';
$string['academicreportstrackingdisabled'] = 'Disabled';
$string['academicreportsnocourses'] = 'No courses are linked to this cohort through cohort enrolment.';
$string['invalidcohort'] = 'The selected grade is invalid or is not an Online Institute cohort.';

$string['teacherdirectory'] = 'Teacher directory by course';
$string['teacherdirectoryintro'] = 'Browse users assigned the Online Institute teacher role in courses. This page is read-only.';
$string['teacherdirectorynorole'] = 'The Online Institute teacher role was not found. Run the role provisioning tool first.';
$string['teacherdirectorynocourses'] = 'No courses currently have users assigned the institute teacher role.';
$string['teacherdirectoryselectcourse'] = 'Select a course to view its assigned teachers.';
$string['selectteachercourse'] = 'Select a course...';
$string['teachercourse'] = 'Course';
$string['teacherdirectoryempty'] = 'No teachers match this course and search.';


$string['guardianrelationships'] = 'Guardian-to-learner relationships';
$string['guardianrelationshipwarning'] = 'This is an administrative relationship registry only. Verify the guardian’s identity, authority, and required consent under institute policy before approving the relationship. This link does not grant access to learner grades, messages, or courses.';
$string['guardianrelationshipadd'] = 'Add a relationship';
$string['guardianusername'] = 'Guardian username';
$string['learnerusername'] = 'Learner username';
$string['guardianrelationshiptype'] = 'Relationship';
$string['guardianrelationship_father'] = 'Father';
$string['guardianrelationship_mother'] = 'Mother';
$string['guardianrelationship_guardian'] = 'Guardian';
$string['guardianrelationship_legal'] = 'Legal guardian';
$string['guardianrelationship_legalguardian'] = 'Legal guardian';
$string['guardianrelationship_other'] = 'Other';
$string['guardianrelationshipsave'] = 'Save relationship';
$string['guardianrelationshiplist'] = 'Recorded relationships';
$string['guardianrelationshipempty'] = 'No relationships have been recorded yet.';
$string['guardianrelationshipmissingusers'] = 'Enter both the guardian username and learner username.';
$string['guardianrelationshipinvalidtype'] = 'The selected relationship type is invalid.';
$string['guardianrelationshipusernotfound'] = 'One or both local accounts could not be found. Check the usernames.';
$string['guardianrelationshipsameuser'] = 'An account cannot be linked to itself.';
$string['guardianrelationshipineligibleuser'] = 'Suspended, guest, no-login, and site-administrator accounts cannot be used in this relationship.';
$string['guardianrelationshipexists'] = 'This relationship is already recorded.';
$string['guardianrelationshipadded'] = 'The relationship was recorded.';
$string['guardianrelationshipdeleted'] = 'The relationship was deleted.';
$string['privacy:metadata:local_oi_guardian'] = 'The plugin stores administrative links between guardian and learner accounts to record the family supervision relationship.';
$string['privacy:metadata:local_oi_guardian:guardianid'] = 'The identifier of the linked guardian account.';
$string['privacy:metadata:local_oi_guardian:learnerid'] = 'The identifier of the linked learner account.';
$string['privacy:metadata:local_oi_guardian:relationship'] = 'The declared relationship between the two accounts.';
$string['privacy:metadata:local_oi_guardian:timecreated'] = 'The time when the relationship was created.';
$string['privacy:metadata:local_oi_guardian:timemodified'] = 'The time when the relationship was last modified.';
$string['privacy:metadata:local_oi_guardian:createdby'] = 'The identifier of the administrator who created the relationship.';


$string['guardianrelationshipverification'] = 'Verification status';
$string['guardianrelationshipstatus_pending'] = 'Pending review';
$string['guardianrelationshipstatus_verified'] = 'Administratively verified';
$string['guardianrelationshipstatus_rejected'] = 'Rejected';
$string['guardianrelationshipverify'] = 'Approve after verification';
$string['guardianrelationshipreject'] = 'Reject relationship';
$string['guardianrelationshipverified'] = 'The relationship was approved after administrative review.';
$string['guardianrelationshiprejected'] = 'The relationship was rejected.';
$string['privacy:metadata:local_oi_guardian:verificationstatus'] = 'The review state of the relationship: pending, verified, or rejected.';
$string['privacy:metadata:local_oi_guardian:verifiedby'] = 'The identifier of the administrator who recorded the review decision.';
$string['privacy:metadata:local_oi_guardian:timeverified'] = 'The time when the review decision was recorded.';


$string['guardianportal'] = 'Guardian portal';
$string['guardianportalprivacy'] = 'This portal shows learners linked to your account after administrative verification, and completion status for courses connected to their grade cohorts. It does not show grades, messages, or submissions.';
$string['guardianportalnochildren'] = 'There are no verified learner relationships linked to your account. If you are a guardian, contact the institute administration to review the relationship.';
$string['guardianportalnocourses'] = 'There are currently no active courses linked to this learner’s grade cohorts.';
$string['guardianportalcompletion'] = 'Course completion status';
$string['guardianportalnottracked'] = 'Completion tracking is disabled';
$string['guardianportalcompleted'] = 'Completed';
$string['guardianportalinprogress'] = 'In progress';


$string['manageschedule'] = 'Manage academic schedules';
$string['schedulemanagement'] = 'Lesson schedule management';
$string['scheduleprivacy'] = 'Lessons are stored as Moodle Calendar events in the selected course. They are visible to participants according to Moodle course-calendar access rules.';
$string['schedulenocourses'] = 'No visible courses were found in institute categories with the expected identifiers.';
$string['scheduleaddlesson'] = 'Add a lesson';
$string['schedulelessonname'] = 'Lesson title';
$string['schedulelessondescription'] = 'Description or notes (optional)';
$string['scheduledate'] = 'Date';
$string['scheduletime'] = 'Start time';
$string['scheduleduration'] = 'Duration in minutes';
$string['schedulecreate'] = 'Add to schedule';
$string['schedulecreated'] = 'The lesson was added to the course calendar.';
$string['schedulecreatefailed'] = 'The lesson event could not be created in the Moodle calendar.';
$string['scheduleinvalidcourse'] = 'The selected course is invalid.';
$string['scheduleinvaliddetails'] = 'Check the lesson title, date, time, and duration. Duration must be between 15 and 240 minutes.';
$string['schedulepastdate'] = 'A lesson cannot be scheduled in the past.';
$string['scheduleexistinglessons'] = 'Upcoming scheduled lessons';
$string['scheduleempty'] = 'There are no upcoming lessons recorded.';
$string['scheduledeleted'] = 'The lesson was deleted from the Moodle calendar.';
$string['scheduledeletefailed'] = 'The lesson could not be deleted.';
$string['scheduleeventnotmanaged'] = 'The selected calendar event is not a lesson managed by the institute plugin.';
$string['scheduleopencalendar'] = 'Open Moodle Calendar';

$string['scheduleoverlap'] = 'This time overlaps another scheduled lesson in the same course. Choose a different time.';


$string['learnerportal'] = 'Learner portal';
$string['learnerportalprivacy'] = 'This portal lists visible courses in which you are enrolled with the institute learner role, and course completion status only. It does not display grades or other learners’ information.';
$string['learnerportalnocourses'] = 'You are not currently enrolled in any visible courses with the institute learner role.';
$string['learnerportalcompletion'] = 'Course completion status';
$string['learnerportalopencourse'] = 'Open course';

$string['teacherportal'] = 'Teacher portal';
$string['teacherportalprivacy'] = 'This portal lists only your visible institute courses where you have the teacher role and an active enrolment, plus upcoming institute lesson events in those courses. It does not show learner records, grades, or submissions.';
$string['teacherportalnocourses'] = 'You are not currently assigned as an actively enrolled teacher in any visible institute course.';
$string['teacherportalcourses'] = 'My institute courses';
$string['teacherportalopencourse'] = 'Open course';
$string['teacherportalupcominglessons'] = 'My upcoming lessons';
$string['teacherportalnolessons'] = 'There are no upcoming institute lesson events in your assigned courses.';

$string['learnerportalupcominglessons'] = 'My upcoming lessons';
$string['learnerportalnolessons'] = 'There are no upcoming institute lesson events in your enrolled courses.';
$string['learnerportallessoncourse'] = 'Course';
$string['learnerportallessonname'] = 'Lesson';
$string['learnerportallessondate'] = 'Date';
$string['learnerportallessontime'] = 'Start time';
$string['learnerportallessonduration'] = 'Duration';

$string['academicreportsactivelearners'] = 'Eligible active learner accounts in this grade cohort (independent of course enrolment): {$a}';

$string['liveclasses'] = 'Live classrooms';
$string['liveclassesintro'] = 'Live classrooms available in your courses. Moodle enforces your course and activity access permissions.';
$string['liveclassesnone'] = 'There are no live classrooms currently available in your courses.';
$string['liveclassesactivity'] = 'Classroom';
$string['liveclassopen'] = 'Join classroom';
$string['liveclasscreate'] = 'Create a live classroom';
$string['liveclassesnocourseactivity'] = 'No live classroom has been created for this course yet.';
