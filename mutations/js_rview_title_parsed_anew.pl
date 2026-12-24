# Parse a cell's title again at every render.
s/export const Line = memo\(Drawn\);/export const Line = Drawn;/;
