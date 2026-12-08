# A point (no duration) never clashes: without it an open room or a deadline in a room is a conflict.
s/            if \(\$item\['timeduration'\] <= 0\) \{\n                continue;/            if (false) {\n                continue;/;
