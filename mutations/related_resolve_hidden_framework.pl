# Drop the visibility filter of the framework: a hidden framework's idnumber answers differently from a missing one.
s/ AND f\.visible = :fwvisible//;
