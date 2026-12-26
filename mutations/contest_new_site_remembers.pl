# A new site has the line and no selection.
s/if \(\$shortname === self::SHORTNAME_MODEL\) \{\n\s*contest::remember_line/if (false) {\n            contest::remember_line/;
