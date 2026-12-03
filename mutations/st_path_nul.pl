# An entry name may carry a NUL byte.
s/ && !str_contains\(\$path, "\\0"\)//;
