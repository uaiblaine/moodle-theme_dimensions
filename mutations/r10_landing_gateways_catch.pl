# A row changed between the page's read and core's own ends the request: core's exceptions are no longer caught.
s/\} catch \(\\dml_missing_record_exception \| \\TypeError \$e\) \{/} catch (\\coding_exception \$e) {/;
