# Escape the card text before the template does: a bare ampersand reaches the card as &amp;amp;.
s/trim\(plaintext::format\(\$cardsummary, \$context\)\)/trim(s(plaintext::format(\$cardsummary, \$context)))/;
