# Decide the visitor after the course is read: the answer stays the login page, but core's lookup has been paid for and
# the visitor's answer is no longer independent of what the address names.
s/(\n(\s*)if \(self::visitor_login_first\(self::SCRIPT_VIEW\)\) \{\n.*?\n\2\}\n)(.*?\n)(\n\s*if \(\$found === null\) \{)/\n$3$1$4/s;
