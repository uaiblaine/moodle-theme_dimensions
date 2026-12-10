# Let a contrast suggestion write into a disabled colour field. The value is shown, never
# submitted, and the save stores the pair the category inherits instead.
s/^(\s*)if \(input\.disabled\) \{\n\s*return;\n\s*\}\n//m;
