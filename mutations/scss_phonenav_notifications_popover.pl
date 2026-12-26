# An open notifications popover stays on screen when its control leaves the navbar for its entry.
s/(\.popover-region-container \{\n\s*)display: none;/$1top: 0;/;
