# A suspended or ended enrolment counts as the participant's own course.
s/\$enrolled = is_enrolled\(\$context, \$this->viewerid, '', true\);/\$enrolled = is_enrolled(\$context, \$this->viewerid, '', false);/;
