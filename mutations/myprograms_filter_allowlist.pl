# Any value of the theme's parameter chooses the completed programs.
s/return \$raw === self::COMPLETED;/return \$raw !== '';/;
