# Derive the controls from the light brand though a dark one is set.
s/\@if \$dimensions-dark-control == null and variable-exists\(bu-brandcolor-darkmode\)/\@if false/;
