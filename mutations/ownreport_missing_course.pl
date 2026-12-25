# Throw on a course id no row holds instead of leaving the request to core.
s/course_context::instance\(\$courseid, IGNORE_MISSING\)/course_context::instance(\$courseid, MUST_EXIST)/;
