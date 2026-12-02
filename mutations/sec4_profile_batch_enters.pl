# Count a shared course in the batch without the viewer's active way in.
s/\n\s*&& coursestaff::enters\(\(object\) \[.id. => \$courseid, .visible. => \(int\) \$record->visible\]\);/;/;
