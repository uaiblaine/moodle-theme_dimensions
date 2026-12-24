# A sort after a failed filter reads without it and drops the choice.
s/if \(resend\(\)\) \{\s*return;\s*\}\s*loadRows/loadRows/;
