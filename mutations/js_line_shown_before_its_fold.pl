# Show the line in the step that measures it, whose draw comes later on a site: one paint at full width.
s/(st\.widths = \[\];\s*\}\n)/$1        unveil();\n/;
