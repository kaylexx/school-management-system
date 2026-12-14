<?php
declare(strict_types=1);

require_once __DIR__.'/fixtures/dev_database_lock.php';
require_once __DIR__.'/../../portal/lib/staff_credential_authority.php';
require_once __DIR__.'/../../portal/lib/db.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || !in_array(config('db.host'),['localhost','127.0.0.1'],true) || !notify_is_simulated()) {
    fwrite(STDERR,'Synthetic development environment required.'.PHP_EOL);
    exit(1);
}
$db = db();
$users = [];
$authority = $organization = null;
$outcomes = [];
try {
    session_save_path(sys_get_temp_dir());
    session_bootstrap();
    $prefix = 'offline-fixture-'.bin2hex(random_bytes(6));
    $password = bin2hex(random_bytes(18));
    foreach (['officer'=>ROLE_ADMIN,'witness'=>ROLE_ADMIN,'teacher'=>ROLE_TEACHER] as $name=>$role) {
        school_query($db,"INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified)
            VALUES (?,?,?,'Fictional',?,'','0','',?)",
            ["$prefix-$name@example.test",hash_password($password),$role,$name,(int)($role===ROLE_ADMIN)]);
        $users[$name]=(int)$db->lastInsertId();
    }
    school_query($db,'INSERT INTO authority_organization(label) VALUES (?)',[$prefix]);
    $organization=(int)$db->lastInsertId();
    $email="$prefix-teacher@example.test";
    $outcomes['modern account without verified identity does not sign in']=auth_sign_in($db,$email,$password)===null;
    school_query($db,"INSERT INTO staff_credential_authority
      (organization_id,officer_id,witness_id,staff_role,purpose,email,first_name,last_name,target_id,
       identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
      VALUES (?,?,?,3,'assisted_recovery',?,'Fictional','Teacher',?,
      'synthetic-in-person-identity','synthetic-employment','synthetic-private-handoff',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))",
      [$organization,$users['officer'],$users['witness'],$email,$users['teacher']]);
    $authority=(int)$db->lastInsertId();
    $handoff=staff_issue_authorized_code($db,$users['officer'],$authority);
    $replacement=bin2hex(random_bytes(18));
    $outcomes['attested officer can recover account without verified email']=$handoff['state']==='issued_for_private_handoff'
        && staff_redeem_authorized_code($db,$handoff['code'],$replacement,'assisted_recovery');
    $login=auth_sign_in($db,$email,$replacement);
    $outcomes['offline verified identity signs in with scoped access and leaves email unverified']
        = ($login['scoped_staff_only']??false) && (int)school_query($db,
            'SELECT email_verified FROM usertable WHERE userID=?',[$users['teacher']])->fetchColumn()===0;
    school_query($db,'UPDATE staff_credential_authority SET revoked_at=UTC_TIMESTAMP(6) WHERE authority_id=?',[$authority]);
    $outcomes['revoked offline evidence denies a later sign-in']=auth_sign_in($db,$email,$replacement)===null;
} catch (Throwable $e) {
    $outcomes['fixture completed']=false;
    fwrite(STDERR,'Fixture failed ('.get_class($e).').'.PHP_EOL);
} finally {
    if ($authority !== null) {
        school_query($db,'DELETE FROM staff_credential_authority WHERE authority_id=?',[$authority]);
    }
    if ($organization !== null) {
        school_query($db,'DELETE FROM authority_organization WHERE organization_id=?',[$organization]);
    }
    foreach ($users as $id) {
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$id]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        auth_clear_session();
    }
}
foreach ($outcomes as $description=>$passed) {
    echo ($passed ? 'PASS ' : 'FAIL ').$description.PHP_EOL;
}
exit(in_array(false,$outcomes,true) ? 1 : 0);
