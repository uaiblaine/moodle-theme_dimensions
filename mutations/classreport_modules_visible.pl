# The panel names an activity the reader cannot see.
s/isset\(\$wanted\[\(int\) \$cm->id\]\) && \$cm->uservisible/isset(\$wanted[(int) \$cm->id])/;
