<?php
// Execute the actual shared control producer without bootstrapping a site.
$source = file_get_contents(__DIR__ . '/../public_html/lib-common.php');
$start = strpos($source, 'function COM_allowedHTML(');
$end = strpos($source, "\n/**", $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Cannot locate COM_allowedHTML');
}
eval(substr($source, $start, $end - $start));

function SEC_hasRights($right) {
    global $rights;
    return in_array($right, $rights, true);
}
function SEC_inGroup($group) {
    global $root;
    return $root && $group === 'Root';
}
function COM_createControl($name, $vars) {
    if ($name !== 'display-allowed-html') {
        throw new RuntimeException('Unexpected control');
    }
    return $vars;
}
$_CONF = array(
    'user_html' => array('b' => array()),
    'admin_html' => array('table' => array()),
    'advanced_html' => array('img' => array()),
    'skip_html_filter_for_root' => 1,
);
$LANG01 = array(31 => 'Allowed HTML Tags:', 123 => 'All HTML is allowed', 131 => 'No HTML is allowed');
$cases = 0;
foreach (array('plaintext', 'wikitext', 'html', 'adveditor') as $mode) {
    foreach (array(array(), array('story.edit'), array('htmlfilter.skip')) as $rights) {
        foreach (array(false, true) as $root) {
            foreach (array(0, 1, 2) as $filter) {
                foreach (array(false, true) as $listOnly) {
                    $actual = COM_allowedHTML('story.edit', $listOnly, $filter, $mode);
                    $bypass = $filter === 0 || $root || in_array('htmlfilter.skip', $rights, true);
                    $restricted = in_array($mode, array('plaintext', 'wikitext'), true) || (!$bypass && $filter === 2);
                    $expected = $restricted ? $LANG01[131] : ($bypass ? $LANG01[123] : $LANG01[31]);
                    if ($actual['html_restricted'] !== $restricted || $actual['html_description'] !== $expected ||
                        $actual['list_only'] !== $listOnly || $actual['post_mode_class'] !== ' post_mode_' . $mode) {
                        throw new RuntimeException('Unexpected control state for ' . $mode);
                    }
                    $expectedTags = '';
                    if (!$restricted && !$bypass) {
                        $expectedTags = '&lt;b&gt;&nbsp;';
                        if (in_array('story.edit', $rights, true)) {
                            $expectedTags .= ', &lt;table&gt;&nbsp;';
                            if ($mode === 'adveditor') {
                                $expectedTags .= ', &lt;img&gt;&nbsp;';
                            }
                        }
                    }
                    if ($actual['html_list'] !== $expectedTags) {
                        throw new RuntimeException('Allowed tags changed for ' . $mode);
                    }
                    $cases++;
                }
            }
        }
    }
}
echo "PASS $cases control states\n";
