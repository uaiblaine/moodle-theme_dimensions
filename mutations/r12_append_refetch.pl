# Append a next page the server ordered or narrowed otherwise than the pages above it (R12): the last paid course gone
# between two pages leaves the price order or the price facet on the state under rows that no longer follow it.
s/    if \(append && dropsState\(response\)\) \{\n(?:        \/\/[^\n]*\n)*        await requestRows\(0, false\);\n        return;\n    \}\n//;
