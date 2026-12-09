# A day view's day= opens the drawer as well.
s/\(span\.view === 'day' \|\| span\.view === 'guide' \? null : dayIn\(day, days\)\);/dayIn(day, days);/;
