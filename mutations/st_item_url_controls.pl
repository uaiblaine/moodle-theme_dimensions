# A menu item address may carry a control character.
s/!preg_match\(\x27\/\[\\x00-\\x1f\\x7f\]\/\x27, \$value\)\n(\s*)&& !preg_match\(\x27\/\^\\s\*\(javascript/true\n$1\&\& !preg_match(\x27\/^\\s*(javascript/;
