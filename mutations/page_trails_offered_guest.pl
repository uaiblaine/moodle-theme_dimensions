# The guest account is offered the Trilhas view.
s/isloggedin\(\) && !isguestuser\(\) && self::trails_enabled\(\)/isloggedin() \&\& self::trails_enabled()/;
