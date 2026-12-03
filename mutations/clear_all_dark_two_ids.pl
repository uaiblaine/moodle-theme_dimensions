# Drop the second id of "Clear all"'s dark rule: (1,2,1) under the body class loses to core's underline, (1,8,1).
s/^    #page-wrapper #page \.dim-toolbar__clear,\n    #page-wrapper #page \.dim-datelayer__clear \{/    #page .dim-toolbar__clear,\n    #page .dim-datelayer__clear {/m;
