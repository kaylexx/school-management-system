<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/admin_accounts.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/staff_recovery.php';
require_once __DIR__ . '/../../portal/lib/staff_credential_authority.php';
require_once __DIR__ . '/../../portal/lib/teacher_invitation_request.php';
require_once __DIR__ . '/../../portal/lib/academic_setup.php';
require_once __DIR__ . '/../../portal/lib/family_attendance.php';
require_once __DIR__ . '/../../portal/lib/staff_school.php';

$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    throw new RuntimeException('Expected synthetic development database.');
}
session_start();
$fixture = 0; $attendanceFixture = 0; $staffMembership = 0; $family = 0; $familyLink = 0; $roomId = 0; $principal = 0; $student = 0; $inviteEmail = null; $teacherEmail = null; $ticket = null; $request = null; $declined = null;
$messages = [];
try {
    $email = 'b107-' . bin2hex(random_bytes(8)) . '@example.test';
    $original = bin2hex(random_bytes(16));
    $replacement = bin2hex(random_bytes(16));
    school_query($db, "INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,1,'Fixture','Lifecycle','','','','',(SELECT MIN(schoolID) FROM schooltable))", [$email,hash_password($original)]);
    $fixture = (int)$db->lastInsertId();
    try {
        admin_own_password_change($db,$fixture,'incorrect-' . $original,$replacement);
        throw new RuntimeException('Wrong password accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS wrong current password denied';
    }
    $epoch = admin_own_password_change($db,$fixture,$original,$replacement);
    if (auth_sign_in($db,$email,$original) !== null
        || !auth_sign_in($db,$email,$replacement)
        || $epoch !== (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$fixture])->fetchColumn()
        || (int)school_query($db,"SELECT COUNT(*) FROM account_security_event WHERE actor_id=? AND account_id=?
             AND event_kind='password_changed' AND reason_code IS NULL",[$fixture,$fixture])->fetchColumn() !== 1) {
        throw new RuntimeException('Password rotation or audit failed.');
    }
    $messages[] = 'PASS new credential active, previous credential denied, auth epoch and audit updated';
    school_query($db,'UPDATE usertable SET account_disabled=1 WHERE userID=?',[$fixture]);
    if (auth_sign_in($db,$email,$replacement) !== null) {
        throw new RuntimeException('Disabled account accepted at sign-in.');
    }
    $messages[] = 'PASS disabled account denied at sign-in';
    $school = (int)$db->query('SELECT MIN(schoolID) FROM schooltable')->fetchColumn();
    try {
        admin_managed_accounts($db,$fixture,$school);
        throw new RuntimeException('An Administrator without a verified grant could list accounts.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS account list denied without verified grant';
    }
    $grant = $db->query('SELECT administrator_id,school_id,organization_id FROM active_verified_school_grant ORDER BY grant_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$grant) {
        throw new RuntimeException('A verified synthetic school grant is required.');
    }
    $actor = (int)$grant['administrator_id'];
    $school = (int)$grant['school_id'];
    foreach ([$actor,$fixture] as $protected) {
        try {
            admin_change_school_account_status($db,$actor,$school,$protected,false,'approved_restore');
            throw new RuntimeException('Self action or an Administrator without a verified school was accepted.');
        } catch (SchoolScopeDenied) {
            $messages[] = 'PASS Administrator status change denied for self or an unverified target';
        }
    }

    $qaParent = (int)school_query($db,'SELECT userID FROM usertable WHERE email=?',['qa-parent@example.test'])->fetchColumn();
    if (!$qaParent || !school_parent_children($db,$qaParent,null,$school) || school_parent_children($db,$qaParent,null,0)) {
        throw new RuntimeException('School filter for a verified fictional family failed.');
    }
    $messages[] = 'PASS linked student records stay within the requested verified school';

    $principalEmail = 'b107-principal-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db, "INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,2,'Fixture','Principal','','','','',?)", [$principalEmail,hash_password($original),$school]);
    $principal = (int)$db->lastInsertId();
    school_certify($db,'principal',$actor,$principal,$school,'synthetic-v2-07-fixture');
    $matches = admin_managed_accounts($db,$actor,$school,$principalEmail,ROLE_PRINCIPAL);
    if (count($matches) !== 1 || (int)$matches[0]['userID'] !== $principal
        || admin_managed_accounts($db,$actor,$school,$principalEmail,ROLE_STUDENT)) {
        throw new RuntimeException('Directory relationship or role filter failed.');
    }
    $messages[] = 'PASS verified Principal found and excluded by a mismatching role filter';
    try {
        admin_change_school_account_status($db,$actor,0,$principal,true,'approved_hold');
        throw new RuntimeException('Out-of-scope status change accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS out-of-scope status change denied';
    }
    $epoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
    admin_change_school_account_status($db,$actor,$school,$principal,true,'approved_hold');
    if (auth_sign_in($db,$principalEmail,$original) !== null || recoverable_staff($db,$principalEmail) !== null
        || (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn() !== $epoch+1) {
        throw new RuntimeException('Deactivation did not revoke entry points or advance the epoch.');
    }
    $messages[] = 'PASS disabled Principal denied login and recovery and previous epoch revoked';
    admin_change_school_account_status($db,$actor,$school,$principal,false,'approved_restore');
    if (!auth_sign_in($db,$principalEmail,$original)
        || (int)school_query($db,'SELECT COUNT(*) FROM account_security_event WHERE account_id=? AND actor_id=?',
            [$principal,$actor])->fetchColumn() !== 2) {
        throw new RuntimeException('Reactivation or lifecycle audit failed.');
    }
    $messages[] = 'PASS restored Principal can sign in and both status events are audited';
    try {
        admin_edit_school_contact($db,$actor,$school,$principal,'Fixture','Principal','invalid');
        throw new RuntimeException('Invalid development phone accepted.');
    } catch (InvalidArgumentException) {
        $messages[] = 'PASS invalid Principal contact detail denied';
    }
    if (!admin_edit_school_contact($db,$actor,$school,$principal,'Updated','Principal','410-555-0142')
        || admin_edit_school_contact($db,$actor,$school,$principal,'Updated','Principal','410-555-0142')
        || (int)school_query($db,"SELECT COUNT(*) FROM account_security_event WHERE account_id=? AND event_kind='profile_changed'",
            [$principal])->fetchColumn() !== 1) {
        throw new RuntimeException('Contact edit or audit failed.');
    }
    $messages[] = 'PASS Principal contact edit persisted and unchanged edit did not duplicate the audit event';
    try {
        admin_edit_school_contact($db,$actor,0,$principal,'Denied','Principal','');
        throw new RuntimeException('Out-of-scope edit accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS contact edit denied outside the school grant';
    }

    $studentEmail = 'b107-student-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db, "INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,5,'Fixture','Student','','','','',?)", [$studentEmail,hash_password($original),$school]);
    $student = (int)$db->lastInsertId();
    school_query($db,"INSERT INTO student(studentID,email,address,classID,gradeID,schoolyear)
        VALUES (?,?,'Fictional address',0,0,YEAR(CURDATE()))",[$student,$studentEmail]);
    school_certify($db,'student',$principal,$student,$school,'synthetic-v2-07-student');
    admin_change_school_account_status($db,$actor,$school,$student,true,'approved_hold');
    if (auth_sign_in($db,$studentEmail,$original) !== null || !school_current_period($db,'student',$student)) {
        throw new RuntimeException('Disabled Student could sign in or lost their placement.');
    }
    admin_change_school_account_status($db,$actor,$school,$student,false,'approved_restore');
    if (!auth_sign_in($db,$studentEmail,$original)) {
        throw new RuntimeException('Restored Student could not sign in.');
    }
    $messages[] = 'PASS scoped Student disabled and restored without changing verified placement';
    $familyEmail = 'qa-lifecycle-parent-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db,"INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,4,'Fixture','Parent','','','','',?)",[$familyEmail,hash_password($original),$school]);
    $family = (int)$db->lastInsertId();
    school_query($db,"INSERT INTO parent_link_requests(parentID,studentID,relationship) VALUES (?,?,'Parent')",[$family,$student]);
    $familyLink = (int)$db->lastInsertId();
    school_review($db,$principal,$familyLink,'approved','school_record','qa-lifecycle-family');
    school_query($db,"INSERT INTO pending_student_references(parent_id,student_reference,relationship) VALUES (?,'QA-00042','Parent')",[$family]);
    try {
        admin_change_school_account_status($db,$actor,$school,$family,true,'approved_hold');
        throw new RuntimeException('An unresolved family scope was accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS Parent closure rejects unresolved family scope';
    }
    school_query($db,'DELETE FROM pending_student_references WHERE parent_id=?',[$family]);
    admin_change_school_account_status($db,$actor,$school,$family,true,'approved_hold');
    if (auth_sign_in($db,$familyEmail,$original)!==null || !school_parent_children($db,$family,$student)) {
        throw new RuntimeException('Parent closure allowed sign-in or removed the approved link.');
    }
    admin_change_school_account_status($db,$actor,$school,$family,false,'approved_restore');
    if (!auth_sign_in($db,$familyEmail,$original)) {
        throw new RuntimeException('Parent restoration failed.');
    }
    $messages[] = 'PASS verified Parent can be disabled and restored while the child link remains intact';
    $familyEpoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$family])->fetchColumn();
    $studentEpoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$student])->fetchColumn();
    $staffFixture = (int)school_query($db,'SELECT userID FROM usertable WHERE email=?',['qa-teacher@example.test'])->fetchColumn();
    $day = '2026-12-01';
    school_query($db,"INSERT INTO attendance(studentID,classID,teacherID,status,date,period,notes)
        VALUES (?,(SELECT MIN(classID) FROM classtable),?,'present',?,'1','private fixture note')",[$student,$staffFixture,$day]);
    $attendanceFixture = (int)$db->lastInsertId();
    school_query($db,"INSERT INTO attendance_record_provenance
        (attendance_id,school_id,student_id,attendance_day,recorded_period,recorded_status,verified_by,verified_at,evidence_ref)
        VALUES (?,?,?,?,'1','present',?,UTC_TIMESTAMP(6),'qa-family-release')",[$attendanceFixture,$school,$student,$day,$principal]);
    if (family_released_attendance($db,$family,ROLE_PARENT,$student,$familyEpoch)
        || family_released_attendance($db,$student,ROLE_STUDENT,$student,$studentEpoch)) {
        throw new RuntimeException('Unreleased attendance escaped the projection.');
    }
    $messages[] = 'PASS unreleased attendance withheld from Parent and Student';
    school_query($db,"UPDATE attendance_record_provenance SET family_released_at=UTC_TIMESTAMP(6),
        family_released_by=?,family_release_ref='qa-family-release' WHERE attendance_id=?",[$principal,$attendanceFixture]);
    $parentRows = family_released_attendance($db,$family,ROLE_PARENT,$student,$familyEpoch);
    $studentRows = family_released_attendance($db,$student,ROLE_STUDENT,$student,$studentEpoch);
    if (count($parentRows)!==1 || $parentRows!==$studentRows || array_key_exists('notes',$parentRows[0])) {
        throw new RuntimeException('Released attendance projection did not match the family contract.');
    }
    $messages[] = 'PASS only released fields reach the verified Parent and Student';
    try {
        family_released_attendance($db,$qaParent,ROLE_PARENT,$student,$familyEpoch);
        throw new RuntimeException('Unrelated family read was accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS unrelated Parent cannot open released attendance';
    }
    school_review($db,$principal,$familyLink,'revoked','school_record','qa-family-link-ended');
    try {
        family_released_attendance($db,$family,ROLE_PARENT,$student,$familyEpoch);
        throw new RuntimeException('Revoked family read was accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS revoking the verified link immediately blocks released attendance';
    }


    $liveEpoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
    try {
        principal_change_school_student_status($db,$principal,$liveEpoch+1,$student,true,'approved_hold');
        throw new RuntimeException('Stale Principal session could change Student access.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS stale Principal session denied at the P-10 service boundary';
    }
    principal_change_school_student_status($db,$principal,$liveEpoch,$student,true,'approved_hold');
    principal_change_school_student_status($db,$principal,$liveEpoch,$student,false,'approved_restore');
    $messages[] = 'PASS verified Principal can close and restore the Student account at the same school';
    $roomName = 'Fixture room ' . bin2hex(random_bytes(5));
    academic_setup_change($db,$actor,$school,'room-add',['name'=>$roomName,'places'=>'20','approval'=>'QA:ROOM-1']);
    $roomId = (int)school_query($db,'SELECT room_id FROM school_room WHERE school_id=? AND room_name=?',[$school,$roomName])->fetchColumn();
    try {
        principal_update_school_room($db,$principal,$liveEpoch+1,$roomId,24,true,'QA:ROOM-2');
        throw new RuntimeException('Stale Principal session could update a room.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS stale Principal session denied at the room write';
    }
    try {
        principal_effective_grading_scale($db,$principal,$liveEpoch+1,'2026-12-01');
        throw new RuntimeException('A stale Principal session could read the scale.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS stale Principal session denied at the grading scale reader';
    }
    principal_update_school_room($db,$principal,$liveEpoch,$roomId,24,true,'QA:ROOM-2');
    $room = school_query($db,'SELECT places,shared_use_allowed,confirmed_by FROM school_room WHERE room_id=?',[$roomId])->fetch(PDO::FETCH_ASSOC);
    if ((int)$room['places']!==24 || (int)$room['shared_use_allowed']!==1 || (int)$room['confirmed_by']!==$principal) {
        throw new RuntimeException('Verified Principal room update failed.');
    }
    $messages[] = 'PASS verified Principal updates same-school capacity and sharing eligibility';


    if (!admin_edit_school_contact($db,$actor,$school,$student,'Edited','Student',null)) {
        throw new RuntimeException('Authorized Student name update failed.');
    }
    try {
        admin_edit_school_contact($db,$actor,$school,$student,'Edited','Student','410-555-0142');
        throw new RuntimeException('Student edit accepted a phone number.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS Student name edit allowed and phone collection denied';
    }


    if (!notify_is_simulated()) {
        throw new RuntimeException('Synthetic invitation requires simulated notifications.');
    }
    $inviteEmail = 'b107-invite-' . bin2hex(random_bytes(8)) . '@example.test';
    $token = '';
    staff_invite_principal($db,$actor,$school,$inviteEmail,'Fixture','Invited',static function (string $issued) use (&$token): void {
        $token = $issued;
    });
    if ($token === '' || auth_sign_in($db,$inviteEmail,$replacement) !== null) {
        throw new RuntimeException('Invitation did not keep the account inactive.');
    }
    staff_activate($db,$token,$replacement);
    if (!auth_sign_in($db,$inviteEmail,$replacement)) {
        throw new RuntimeException('Activation did not permit sign-in.');
    }
    $messages[] = 'PASS simulated invitation and one-time activation enable sign-in';

    $witness = (int)school_query($db, 'SELECT userID FROM usertable WHERE categoryID=1 AND email_verified=1
        AND userID<>? AND email LIKE ? ORDER BY userID LIMIT 1',[$actor,'%@example.test'])->fetchColumn();
    if (!$witness) {
        throw new RuntimeException('A synthetic witness is required.');
    }
    $teacherEmail = 'b107-teacher-' . bin2hex(random_bytes(8)) . '@example.test';
    $principalEpoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
    $request = teacher_invitation_request($db,$principal,'Fixture','Teacher',$teacherEmail,$principalEpoch,null,'EMP-00017');
    if (school_query($db,'SELECT 1 FROM usertable WHERE email=?',[$teacherEmail])->fetchColumn()
        || !in_array($request,array_map('intval',array_column(teacher_invitation_pending($db,$actor,$school),'request_id')),true)
        || teacher_invitation_pending($db,$fixture,$school)) {
        throw new RuntimeException('The request created an account or breached school queue permissions.');
    }
    $messages[] = 'PASS Principal request creates no account and is visible only to a scoped Administrator';
    try {
        teacher_invitation_request($db,$principal,'Fixture','Teacher',$teacherEmail,$principalEpoch);
        throw new RuntimeException('Duplicate pending request accepted.');
    } catch (SchoolStateConflict) {
        $messages[] = 'PASS duplicate pending request rejected';
    }

    school_query($db, "INSERT INTO staff_credential_authority(organization_id,officer_id,witness_id,staff_role,purpose,
        email,first_name,last_name,identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
        VALUES (?,?,?,3,'activate',?,'Fixture','Teacher','qa-identity','qa-assignment','qa-simulated-channel',
        UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))", [(int)$grant['organization_id'],$actor,$witness,$teacherEmail]);
    $ticket = (int)$db->lastInsertId();
    try {
        staff_issue_authorized_code($db,$actor,$ticket,null,0,$request);
        throw new RuntimeException('Unscoped Teacher invitation accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS Teacher invitation denied for an unauthorized school';
    }
    $activation = staff_issue_authorized_code($db,$actor,$ticket,
        static function (string $code) use ($db,$replacement): void {
            staff_redeem_authorized_code($db,$code,$replacement,'activate');
        },$school,$request);
    if ($activation['state'] !== 'simulated' || !auth_sign_in($db,$teacherEmail,$replacement)
        || school_query($db,'SELECT state FROM teacher_invitation_request WHERE request_id=?',[$request])->fetchColumn() !== 'issued') {
        throw new RuntimeException('Authorized Teacher invitation or activation failed.');
    }
    $messages[] = 'PASS two-officer Teacher invitation issued, activated, and signed in with simulated delivery';
    $teacherAccount = school_query($db,'SELECT userID,auth_epoch FROM usertable WHERE email=?',[$teacherEmail])->fetch(PDO::FETCH_ASSOC);
    $teacherId = (int)$teacherAccount['userID'];
    $teacherEpoch = (int)$teacherAccount['auth_epoch'];
    try {
        staff_change_password($db,$teacherId,$replacement,$original,ROLE_TEACHER,$teacherEpoch+1);
        throw new RuntimeException('Stale Teacher session could rotate the password.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS shared staff rotation denies a stale Teacher session';
    }
    staff_change_password($db,$teacherId,$replacement,$original,ROLE_TEACHER,$teacherEpoch);
    if (auth_sign_in($db,$teacherEmail,$replacement) || !auth_sign_in($db,$teacherEmail,$original)) {
        throw new RuntimeException('Shared Teacher password rotation failed.');
    }
    $messages[] = 'PASS shared staff rotation revokes the prior Teacher credential';
    if (verified_teacher_schools($db,$teacherId,'2026-12-01')) {
        throw new RuntimeException('Invitation alone became verified school membership.');
    }
    $staffMembership = confirm_teacher_school_membership($db,$actor,$school,$teacherId,'2026-12-01',null,'QA:STAFF-1');
    $staff = principal_verified_staff($db,$principal,$principalEpoch,'2026-12-01');
    if (verified_teacher_schools($db,$teacherId,'2026-12-01')!==[$school]
        || !in_array($teacherId,array_map('intval',array_column($staff,'userID')),true)
        || verified_teacher_schools($db,$teacherId,'2026-11-30')) {
        throw new RuntimeException('Dated authoritative membership was not enforced.');
    }
    $messages[] = 'PASS staff only appear after verified school membership begins';
    if (!in_array($teacherId,array_map('intval',array_column(admin_managed_accounts($db,$actor,$school,$teacherEmail),'userID')),true)) {
        throw new RuntimeException('A verified Teacher without lessons is missing from its school directory.');
    }
    admin_change_school_account_status($db,$actor,$school,$teacherId,true,'approved_hold');
    if (auth_sign_in($db,$teacherEmail,$original)!==null) throw new RuntimeException('Disabled Teacher signed in.');
    admin_change_school_account_status($db,$actor,$school,$teacherId,false,'approved_restore');
    if (!auth_sign_in($db,$teacherEmail,$original)) throw new RuntimeException('Restored Teacher could not sign in.');
    $messages[] = 'PASS Administrator can disable and restore a Teacher with verified school coverage';
    principal_change_school_teacher_status($db,$principal,$principalEpoch,$teacherId,true,'approved_hold');
    if (auth_sign_in($db,$teacherEmail,$original)!==null) throw new RuntimeException('Teacher signed in after Principal disable.');
    principal_change_school_teacher_status($db,$principal,$principalEpoch,$teacherId,false,'approved_restore');
    $messages[] = 'PASS Principal manages a Teacher confirmed exclusively at the same school';



    $declined = teacher_invitation_request($db,$principal,'Fixture','Decline','decline-' . bin2hex(random_bytes(8)) . '@example.test',$principalEpoch);
    teacher_invitation_decline($db,$actor,$school,$declined);
    if (school_query($db,'SELECT state FROM teacher_invitation_request WHERE request_id=?',[$declined])->fetchColumn() !== 'declined') {
        throw new RuntimeException('Administrator decline was not recorded.');
    }
    $messages[] = 'PASS scoped Administrator decline is audited';

} finally {
    if ($staffMembership !== 0) {
        school_query($db,"DELETE FROM academic_setup_audit WHERE action_code='staff-membership-confirm' AND entity_id=?",[$staffMembership]);
        school_query($db,'DELETE FROM verified_staff_school WHERE membership_id=?',[$staffMembership]);
    }
    if ($attendanceFixture !== 0) {
        school_query($db,'DELETE FROM attendance_record_access WHERE attendance_id=?',[$attendanceFixture]);
        school_query($db,'DELETE FROM attendance_record_provenance WHERE attendance_id=?',[$attendanceFixture]);
        school_query($db,'DELETE FROM attendance WHERE attendanceID=?',[$attendanceFixture]);
    }
    if ($familyLink !== 0) {
        school_query($db,'DELETE FROM studentparenttable WHERE parentid=?',[$family]);
        school_query($db,'DELETE FROM parent_relationship_verification WHERE request_id=?',[$familyLink]);
        school_query($db,'DELETE FROM parent_link_requests WHERE requestID=?',[$familyLink]);
    }
    if ($family !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$family]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$family]);
    }
    if ($roomId !== 0) {
        school_query($db,"DELETE FROM academic_setup_audit WHERE entity_id=? AND action_code IN ('room-add','room-save')",[$roomId]);
        school_query($db,'DELETE FROM school_room WHERE room_id=?',[$roomId]);
    }
    if ($declined !== null) {
        school_query($db,'DELETE FROM teacher_invitation_request WHERE request_id=?',[$declined]);
    }
    if ($request !== null) {
        school_query($db,'DELETE FROM teacher_invitation_request WHERE request_id=?',[$request]);
    }
    if ($ticket !== null) {
        school_query($db,'DELETE FROM staff_credential_authority WHERE authority_id=?',[$ticket]);
    }
    if ($teacherEmail !== null) {
        school_query($db,'DELETE e FROM account_security_event e JOIN usertable u ON u.userID=e.account_id WHERE u.email=?',[$teacherEmail]);
        school_query($db,'DELETE FROM usertable WHERE email=?',[$teacherEmail]);
    }
    if ($inviteEmail !== null) {
        school_query($db,'DELETE i FROM staff_activation_invitation i JOIN usertable u ON u.userID=i.target_id WHERE u.email=?',[$inviteEmail]);
        school_query($db,'DELETE FROM usertable WHERE email=?',[$inviteEmail]);
    }
    if ($student !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$student]);
        school_query($db,'DELETE FROM student_school_placement WHERE student_id=?',[$student]);
        school_query($db,'DELETE FROM student WHERE studentID=?',[$student]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$student]);
    }
    if ($principal !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$principal]);
        school_query($db,'DELETE FROM principal_school_review_assignment WHERE principal_id=?',[$principal]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$principal]);
    }
    if ($fixture !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$fixture]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$fixture]);
    }
}
echo implode(PHP_EOL,$messages),PHP_EOL;
