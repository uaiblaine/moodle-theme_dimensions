# Drop the row's second id in dark mode: (1,6,2) loses to today's core underline of #page-header, (1,8,1).
s/:root\[data-bs-theme="dark"\] #page-wrapper #page nav\.dim-navpills/:root[data-bs-theme="dark"] #page nav.dim-navpills/g;
