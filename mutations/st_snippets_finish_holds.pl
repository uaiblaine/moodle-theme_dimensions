# The numbering after the last row moves a ticked snippet off the rank the preview showed, so its read back fails.
s/\$held\[\$rank\] = \$id;/\$held = \$held;/;
