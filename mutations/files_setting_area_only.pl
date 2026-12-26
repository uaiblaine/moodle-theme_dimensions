# Serve every system area of the theme as a setting file: the retired logo areas again, and the import's snapshots.
s/CONTEXT_SYSTEM && \$filearea === \$branding::AREA_FALLBACK/CONTEXT_SYSTEM/;
