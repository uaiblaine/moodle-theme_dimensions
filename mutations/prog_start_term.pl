# Attendance and credits steps wait for the allocation to start.
s/: \(!\$started \|\| \(\$previous && !\$effective\(\$previous\)\)\);/: (\$previous && !\$effective(\$previous));/;
