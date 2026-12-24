# Leave the error standing through the next read: a second one says nothing.
s/\n            setRowserror\(false\);(\n        \}\n        getRows)/$1/;
