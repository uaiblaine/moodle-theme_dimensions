# A Meet room's code leaves only for a viewer who holds mod/googlemeet:view in the activity (the shared capability
# check of viewable(), so the Zoom room's test reddens with it).
s/\$context && has_capability\('mod\/' \. \$modname \. ':view', \$context\)/\$context/;
