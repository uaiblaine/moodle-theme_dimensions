# The Meet organiser column is selected without asking the table.
s/\$dbman->table_exists\('googlemeet'\) && \$dbman->field_exists\('googlemeet', 'creatoruserid'\)/true/;
