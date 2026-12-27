# Keep an activity's date on one line, as core has it.
s/(\.path-mod \.activity-dates \.date-item \{[^}]*)white-space: normal;/$1white-space: nowrap;/;
