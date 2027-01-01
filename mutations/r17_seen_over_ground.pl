# Lift a see-through colour as if it were opaque.
s/\@if alpha\(\$color\) == 1/\@if true/;
