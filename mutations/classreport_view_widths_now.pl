# A column write sent again puts back the widths of its first try.
s/columns: next, widths: widthList\(widthsnow\.current\)/columns: next, widths: widthList(widths)/;
