<?php
define('STORY_EXISTING_NO_EDIT_PERMISSION', 1);
define('STORY_NO_ACCESS_PARAMS', 2);
define('STORY_DUPLICATE_SID', 3);
function DB_escapeString($value) { return $value; }
function DB_query($sql) { return $GLOBALS['stored'] ? array($GLOBALS['stored']) : array(); }
function DB_numRows($result) { return count($result); }
function DB_fetchArray($result) { return $result[0]; }
function SEC_hasAccess($owner, $group, $po, $pg, $pm, $pa) { return $po; }
function TOPIC_hasMultiTopicAccess($type, $id = '') {
    return $type === 'article' ? $GLOBALS['storedTopics'] : $GLOBALS['submittedTopics'];
}
function SEC_inGroup($group) { return $GLOBALS['inGroup']; }
class ArticleFixture {
    public $_sid = 'example', $_originalSid = 'example', $_owner_id = 2, $_group_id = 3;
    public $_perm_owner = 0, $_perm_group = 0, $_perm_members = 0, $_perm_anon = 0;
    public function check($code) {
        $_TABLES = array('stories' => 'stories');
        $retval = 0;
        $result = eval($code);
        return $result === null ? $retval : $result;
    }
}
$source = file_get_contents(__DIR__ . '/../system/classes/article.class.php');
$start = strpos($source, '        /* Check to see if we have permission to edit this sid');
$end = strpos($source, '        // Load up the topic name and icon', $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Missing permission checks');
}
$code = substr($source, $start, $end - $start);
$cases = array(
    array('remove own edit', true, 3, 3, 3, true, array(), 0),
    array('no original edit', true, 2, 3, 3, true, array(), 1),
    array('no original topic edit', true, 3, 2, 3, true, array(), 2),
    array('new article', false, 3, 3, 3, true, array(), 2),
    array('changed SID', true, 3, 3, 3, true, array('_originalSid' => 'old'), 2),
    array('changed group', true, 3, 3, 3, true, array('_group_id' => 4), 2),
    array('changed owner', true, 3, 3, 3, true, array('_owner_id' => 4), 2),
    array('no submitted topic access', true, 3, 3, 0, true, array(), 2),
    array('not group member', true, 3, 3, 3, false, array(), 2),
    array('normal edit', true, 3, 3, 3, true, array('_perm_owner' => 3), 0),
    array('normal creation', false, 3, 3, 3, true, array('_perm_owner' => 3), 0)
);
foreach ($cases as $case) {
    list($name, $exists, $storedAccess, $storedTopics, $submittedTopics, $inGroup, $changes, $expected) = $case;
    $stored = $exists ? array('owner_id' => 2, 'group_id' => 3, 'perm_owner' => $storedAccess, 'perm_group' => 0, 'perm_members' => 0, 'perm_anon' => 0) : null;
    $article = new ArticleFixture();
    foreach ($changes as $key => $value) { $article->$key = $value; }
    if ($article->check($code) !== $expected) {
        throw new RuntimeException('Unexpected access result: ' . $name);
    }
}
echo "Article permission regression passed\n";
