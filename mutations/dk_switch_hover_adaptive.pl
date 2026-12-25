# Lighten the hovered switch whatever its track, which shows nothing on a track already light.
s/\$switch-on-hover: if\(_contrast-reaches\(\$switch-on, \$switch-lighter, 1\.12\), \$switch-lighter, shade-color\(\$switch-on, 10%\)\);/\$switch-on-hover: \$switch-lighter;/;
