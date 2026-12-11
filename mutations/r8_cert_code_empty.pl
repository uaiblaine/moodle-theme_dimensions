# An issue with an empty code is linked to a view keyed on nothing.
s/AND i\.code IS NOT NULL AND i\.code <> ''/AND 1 = 1/;
