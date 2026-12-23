# Leave an empty search open when the focus leaves it.
s/(if \(next && line\.contains\(next\) && next\.closest\(HOOKS\.searchpart\)\) \{\n            return;\n        \}\n)        if \(!keepsOpen\(\)\) \{\n            foldSearch\(\);\n        \}\n/$1/;
