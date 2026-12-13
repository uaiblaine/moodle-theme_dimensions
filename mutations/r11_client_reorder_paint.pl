# Leave "Sort by" to the price orders' painter alone (R11-M2): a toolbar without the orders' group keeps the dropped
# order chosen.
s/    if \(reordered\) \{\n        Listing\.paintOrganise\(root, state\);\n    \}\n//;
