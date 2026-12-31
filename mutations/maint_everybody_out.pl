# Close the site to whoever may work under maintenance too.
s/\n            && !has_capability\('moodle\/site:maintenanceaccess', [^;]+;/;/;
