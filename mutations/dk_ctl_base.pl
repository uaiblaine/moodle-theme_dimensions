# Ignore the chosen colour under the adaptive palette.
s/\@return dim-over\(\$dimensions-dark-control, \$dimensions-dark-card\);/\@return dim-adaptive-fill(\$primary);/;
