# Throw on an account that does not exist, which then answers differently from one the viewer may not read.
s/user_context::instance\(\$namedid, IGNORE_MISSING\)/user_context::instance(\$namedid, MUST_EXIST)/;
