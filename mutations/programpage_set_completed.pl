# No set is ever folded as completed.
s/'completed' => \$programdone \|\| \(bool\) array_filter\(.*?\n\s*\),\n/'completed' => false,\n/s;
