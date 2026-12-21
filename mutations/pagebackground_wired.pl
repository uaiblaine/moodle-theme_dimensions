# Stop printing Boost Union's page background image from this theme, where Boost Union's own callback does not print it.
s/    \$scss \.= \\theme_dimensions\\local\\pagebackground::extra_scss\(\);\n//;
