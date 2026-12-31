# Ignore Boost Union's four dark Bootstrap colours.
s/if\(variable-exists\(bu-bootstrapcolors-darkmode\), [^\n]*, null\)\);/null);/;
