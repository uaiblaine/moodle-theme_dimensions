# Redirect a borrowed session whose real user has no way into the course.
s/return !is_enrolled\(\$coursecontext, \$realuser->id, '', true\)/return false \&\& !is_enrolled(\$coursecontext, \$realuser->id, '', true)/;
