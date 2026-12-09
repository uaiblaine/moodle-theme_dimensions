# A set with no step drawn is not named.
s/\$kind\ \=\ \$isset\ \&\&\ isset\(\$setsdrawn\[\$previous\]\)\ \?\ \'set\'\ \:\ \'step\'\;/\$kind = \$isset ? 'set' : 'step';/;
