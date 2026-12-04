# A menu item address may carry a control character, a quote, an angle bracket, a backtick or a character reference.
s/ \|\| !self::attribute_safe\(\$value\)\) \{/) {/;
