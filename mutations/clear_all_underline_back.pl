# Put D14's underline back on "Clear all" and "Clear period" at rest.
s/(        font-weight: 600;\n)        text-decoration: none;\n(\n        &:hover \{\n            color: var\(--dimensions-brand-ink)/$1        text-decoration: underline;\n$2/;
