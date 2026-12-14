# Drop the folded guide chevron's right-to-left rotation (R12, R9-B3): the flip keeps rotate(-90deg), pointing right.
s/\n    &\.dir-rtl \.dim-cal__guidefold\.collapsed > \.fa \{\n        transform: rotate\(90deg\);\n    \}\n//;
