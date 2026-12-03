# Drop the session key of the apply.
s/\n[ \t]*require_sesskey\(\);(?=\n)//;
