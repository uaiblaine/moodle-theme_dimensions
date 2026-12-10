# Stop the swatch following its field's disabled state. With "Own colours" unticked the field is
# disabled and not submitted, yet the native picker still writes into it: the page shows the
# chosen colour and the save stores the default pair, with nothing on the page saying why.
s/^\s*new MutationObserver\(follow\)\.observe\(input, \{attributes: true, attributeFilter: \['disabled'\]\}\);\n//m;
