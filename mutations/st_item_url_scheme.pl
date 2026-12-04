# A menu item address may use a script scheme.
s/&& !preg_match\(\x27\/\^\\s\*\(javascript\|vbscript\|data\)\\s\*:\/i\x27, \$value\)/\&\& true/;
