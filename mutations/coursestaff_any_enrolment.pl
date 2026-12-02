# A suspended or ended enrolment counts as a way in.
s/return is_viewing\(\$context\) \|\| is_enrolled\(\$context, null, '', true\);/return is_viewing(\$context) || is_enrolled(\$context, null, '', false);/;
