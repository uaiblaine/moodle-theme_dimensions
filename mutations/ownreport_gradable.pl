# Redirect any enrolled user, rated in the course or not.
s/is_enrolled\(\$learnercontext, \$userid, classreport::GRADABLE\)/is_enrolled(\$learnercontext, \$userid)/;
