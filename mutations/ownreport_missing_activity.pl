# Throw on an activity id no row holds instead of leaving the request to core.
s/\$moduleid, \$courseid, false, IGNORE_MISSING\)/\$moduleid, \$courseid, false, MUST_EXIST)/;
