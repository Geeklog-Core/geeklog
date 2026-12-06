<?php
require __DIR__ . '/../system/lib-user.php';
require __DIR__ . '/../system/classes/oauthhelper.class.php';

define('USER_ACCOUNT_ACTIVE', 3);
$_TABLES = array('users'=>'users', 'groups'=>'groups', 'group_assignments'=>'group_assignments');
$_CONF = array('default_perm_cookie_timeout'=>28800, 'usersubmission'=>0);
class GLText {
    public static function remove4byteUtf8Chars($text) { return $text; }
}
function COM_applyFilter($value) { return $value; }
function COM_strftime($format, $time) { return '2026-12-06 00:00:00'; }
function DB_escapeString($value) { return addslashes($value); }
function DB_query($sql) {
    $GLOBALS['queries'][] = $sql;
    return $GLOBALS['dbResult'];
}
function DB_error() { return $GLOBALS['dbError']; }
function DB_numRows($result) { return $GLOBALS['rows']; }
function DB_fetchArray($result) { return $GLOBALS['account']; }
function DB_getItem($table, $field, $where) {
    if ($field === 'uid') { return $GLOBALS['createdUid']; }
    if ($field === 'username') { return ''; }
    throw new RuntimeException('Unexpected lookup: '.$field);
}
class FakeOAuth extends OAuthConsumer {
    public function __construct($service = '') {}
    protected function _getCreateUserInfo($info) {
        return array('remoteusername'=>'google-id', 'remoteservice'=>'oauth.google',
            'loginname'=>'testuser', 'email'=>'test@example.test', 'fullname'=>'', 'homepage'=>'');
    }
    protected function _getUpdateUserInfo($info) { return array(); }
    protected function _DBupdate_users($uid, $users) { throw new RuntimeException('Unexpected update'); }
    protected function _DBupdate_userinfo($uid, $info) { throw new RuntimeException('Unexpected update'); }
}
function resetScenario($count, $error = '', $result = true) {
    $GLOBALS['queries'] = array();
    $GLOBALS['rows'] = $count;
    $GLOBALS['dbError'] = $error;
    $GLOBALS['dbResult'] = $result;
    $GLOBALS['uid'] = 99;
    $GLOBALS['status'] = USER_ACCOUNT_ACTIVE;
    $GLOBALS['createdUid'] = '';
    $GLOBALS['account'] = array('42', USER_ACCOUNT_ACTIVE);
}
function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
function checkFailure($consumer, $profile, $queryCount) {
    check($consumer->doAction($profile) === false, 'OAuth failure must return false');
    check($GLOBALS['uid'] === 0 && $GLOBALS['status'] === -1, 'OAuth must fail closed');
    check(count($GLOBALS['queries']) === $queryCount, 'Unexpected database writes');
    foreach ($GLOBALS['queries'] as $sql) {
        check(strpos($sql, 'group_assignments') === false, 'Invalid group assignment');
    }
}
$consumer = new FakeOAuth();
$profile = (object) array('id'=>'google-id');
resetScenario(0); checkFailure($consumer, null, 0);
resetScenario(1, 'lookup failed'); checkFailure($consumer, $profile, 1);
resetScenario(1, '', false); checkFailure($consumer, $profile, 1);
resetScenario(2); checkFailure($consumer, $profile, 1);
resetScenario(1); $GLOBALS['account'] = array('', USER_ACCOUNT_ACTIVE); checkFailure($consumer, $profile, 1);
resetScenario(1); $GLOBALS['account'] = array(1, USER_ACCOUNT_ACTIVE); checkFailure($consumer, $profile, 1);
resetScenario(0); checkFailure($consumer, $profile, 2);
resetScenario(1);
check($consumer->doAction($profile) === true && $uid == 42 && $status === USER_ACCOUNT_ACTIVE, 'Existing account must resolve');
check(count($queries) === 1, 'Existing account must not be recreated');
resetScenario(1); $GLOBALS['account'] = array('42', 0);
check($consumer->doAction($profile) === true && $status === 0, 'Existing account status must be preserved');
echo "OAuth account ID regression passed\n";
