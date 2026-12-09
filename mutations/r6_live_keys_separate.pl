# Ask every group of a separate-groups BigBlueButton room, whatever groups the viewer may join.
s/\$member = \$mode === SEPARATEGROUPS &&/\$member = false \&\&/;
