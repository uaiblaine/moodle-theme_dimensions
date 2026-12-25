# Keep a text of any length.
s/return \\core_text::strlen\(\$text\) > \$max \? null : \$text;/return \$text;/;
