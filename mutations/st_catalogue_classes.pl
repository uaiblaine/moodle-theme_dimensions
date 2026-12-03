# Admit every setting class: headings, descriptions, empty settings and passwords.
s/foreach \(self::EXCLUDED as \$class\) \{/foreach ([] as \$class) {/;
