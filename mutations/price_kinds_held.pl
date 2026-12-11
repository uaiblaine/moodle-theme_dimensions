# An event already held is counted under the price its card no longer states.
s/\$held = landingfields::is_held\(\(int\) \(\$models\[\$courseid\] \?\? 0\), \(int\) \$row->enddate, \$now\);/\$held = false;/;
