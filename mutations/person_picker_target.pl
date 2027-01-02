# The list is asked for again at every render.
s/useMemo\(\n\s+(\(\) => \(\{[^)]*\}\)),\n[^\n]*\n\s+\)/($1)()/;
