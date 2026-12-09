# A bar starts no earlier than the allocation.
s/\$start\ \=\ max\(\$coursestart\,\ \$allocationstart\)\;/\$start = \$coursestart;/;
