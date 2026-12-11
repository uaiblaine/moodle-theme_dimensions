# A member of a separate-groups room reads group 0 as theirs.
s/\$keys = \$member \? \[\] : \[\$prefix \. .0. => 0\];/\$keys = [\$prefix . "0" => 0];/;
