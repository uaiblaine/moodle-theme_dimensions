# An item whose category or role filter lost every key stays visible.
s/\$closed = \$closed \|\| \(!empty\(\$item\[\$field\]\) && \$data\[\$field\] === \[\]\);/\$closed = \$closed;/;
