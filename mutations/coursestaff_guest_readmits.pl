# The earlier rule, can_access_course() with active enrolments: a password-less guest method lets a teacher whose own
# enrolment has lapsed back in (K22).
s/return is_viewing\(\$context\) \|\| is_enrolled\(\$context, null, '', true\);/return can_access_course(\$course, null, '', true);/;
