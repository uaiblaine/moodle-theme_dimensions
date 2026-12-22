# Hand any stored control colour to the stylesheet.
s/(function control_colour.*?)if \(!preg_match\([^\n]*\) \{/$1if (\$stored === '') {/s;
