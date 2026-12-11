# The cleaning's null on invalid UTF-8 reaches trim() again.
s/trim\(preg_replace\('\/\\s\+\/u', ' ', \$text\) \?\? ''\)/trim(preg_replace('\/\\s+\/u', ' ', \$text))/;
