# Keep the stage's status on a hidden row: a missing category, an unmanageable one and an invalid record tell apart.
s/(\n\s*)\$row\[\x27status\x27\] = plan::NOTALLOWED;\n(\s*)return \$row;/$1if (\$row[\x27status\x27] === plan::UNMAPPABLE) {$1    \$row[\x27status\x27] = plan::NOTALLOWED;$1}\n$2return \$row;/;
