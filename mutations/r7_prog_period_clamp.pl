# The page reader keeps a completion before the start as the period's end (the clamp after the 'as in answer()' comment).
s/(answer\(\)\.\n\s+if \(\$last > 0 && \$last <) \$first\)/$1 0)/;
