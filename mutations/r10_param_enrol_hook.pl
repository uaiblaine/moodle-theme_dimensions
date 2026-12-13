# The enrolment page's hook reads its own parameter as optional_param() does.
s/\$bypass = criteria::param\(/\$bypass = optional_param(/;
