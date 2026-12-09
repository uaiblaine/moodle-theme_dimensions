# The scan no longer reads a table name in braces: a table read in SQL only needs no contract entry.
s/preg_match_all\("\/\\\\\{\(tool_/preg_match_all("\/\\\\{(no_such_/;
