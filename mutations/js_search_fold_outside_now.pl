# Fold the search at the press outside the line: the cards move under the pointer and the click is lost.
s/(closeList\(\);\n            if \(!keepsOpen\(\)\) \{\n                )foldSearch\(\);/$1closeSearch(false);/;
