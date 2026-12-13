# An overtaken "Load more" frees the button while a newer request is out.
s/            root\.removeAttribute\('aria-busy'\);\n            Listing\.restoreMore\(more\);\n        \}/            root.removeAttribute('aria-busy');\n        }\n        Listing.restoreMore(more);/;
