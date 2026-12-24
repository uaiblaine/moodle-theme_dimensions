# Decide by the learner's capability alone, which a role without an enrolment carries too.
s/is_enrolled\(\$learnercontext, \$userid, classreport::GRADABLE\)/has_capability(classreport::GRADABLE, \$learnercontext, \$userid)/;
