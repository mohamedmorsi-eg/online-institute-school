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
$string['privacy:metadata'] = 'The Online Institute foundation plugin does not store personal data.';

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
$string['guardianaccounts_desc'] = 'Manage guardian accounts using Moodle core tools; linking a guardian to a learner is not available yet.';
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
