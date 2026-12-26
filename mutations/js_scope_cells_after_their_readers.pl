# Write the scope's cells after the widths and the counts were read from them.
s/\n        (paintCells\([^\n]*)/\n        queueMicrotask(() => { $1 });/;
