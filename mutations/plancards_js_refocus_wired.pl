# Never give the focus back: after a row action it stays on the body, as core leaves it.
s/\n[^\n]*if \(replaced\) \{\n[^\n]*refocus\(root\);\n[^\n]*\}//;
