# Put the expired keys before the never-read ones under the remote budget: the list starts empty, takes the expired
# keys oldest first, and only then the never-read ones.
s/\$missing = \$unread;/\$missing = [];/;
s/(\$missing\[\$key\] = \$keyed\[\$key\];\n\s*\}\n)/$1            \$missing += \$unread;\n/;
