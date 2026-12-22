# Let a decoded "<" open a tag.
s/return self::decoded\(\$html\);/return html_entity_decode(\$html, ENT_QUOTES | ENT_HTML5, 'UTF-8');/;
