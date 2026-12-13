# Read a hidden group's options as offered when no counts were kept (R11-L1): a suggestion offers "Free" and "Paid"
# from a price group the answer hid.
s/hidden: fieldset\.hidden \|\| input\.hidden \|\| label\.hidden\};\n(\s*)if \(!known\.hidden\)/hidden: input.hidden || label.hidden};\n$1if (!known.hidden)/;
