# A snapshot's record that names no row holds the row without a name.
s/\$called = \$handler->names\(/\$called = (string) \$handler->names(/;
